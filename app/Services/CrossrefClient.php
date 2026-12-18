<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CrossrefClient
{
    protected $baseUrl;
    protected $username;
    protected $password;

    public function __construct()
    {
        $mode = config('crossref.mode');
        $this->baseUrl = $mode === 'production' 
            ? 'https://doi.crossref.org' 
            : 'https://test.crossref.org';
            
        $this->username = config('crossref.username');
        $this->password = config('crossref.password');
    }

    /**
     * Submit XML metadata deposit to Crossref.
     *
     * @param string $xmlContent
     * @param string $filename
     * @return array
     */
    public function deposit($xmlContent, $filename = 'deposit.xml')
    {
        if (empty($this->username) || empty($this->password)) {
            return [
                'success' => false,
                'error' => 'Crossref credentials are not configured in settings or .env file.'
            ];
        }

        try {
            $response = Http::asMultipart()
                ->attach('fname', $xmlContent, $filename)
                ->post($this->baseUrl . '/servlet/deposit', [
                    'login_id' => $this->username,
                    'login_passwd' => $this->password,
                    'operation' => 'doMDUpload'
                ]);

            if ($response->failed()) {
                Log::error("Crossref deposit request failed: " . $response->body());
                return [
                    'success' => false,
                    'error' => 'Crossref API connection failed (HTTP Status: ' . $response->status() . ').'
                ];
            }

            $body = $response->body();
            
            // Extract submission_id using regex
            if (preg_match('/<submission_id>(.*?)<\/submission_id>/', $body, $matches)) {
                return [
                    'success' => true,
                    'submission_id' => $matches[1]
                ];
            }

            // Fallback: search for standard HTML response if not XML
            if (preg_match('/submission ID:\s*(\d+)/i', $body, $matches)) {
                return [
                    'success' => true,
                    'submission_id' => $matches[1]
                ];
            }

            return [
                'success' => false,
                'error' => 'Failed to extract submission ID from Crossref response.'
            ];
        } catch (\Exception $e) {
            Log::error("Crossref deposit exception: " . $e->getMessage());
            return [
                'success' => false,
                'error' => 'An exception occurred: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check submission status from Crossref.
     *
     * @param string $submissionId
     * @return array
     */
    public function checkStatus($submissionId)
    {
        if (empty($this->username) || empty($this->password)) {
            return [
                'status' => 'error',
                'message' => 'Crossref credentials are not configured.'
            ];
        }

        try {
            $response = Http::get($this->baseUrl . '/servlet/submissionDownload', [
                'usr' => $this->username,
                'pwd' => $this->password,
                'doi_batch_id' => $submissionId,
                'type' => 'result'
            ]);

            if ($response->failed()) {
                return [
                    'status' => 'error',
                    'message' => 'Crossref status request failed (HTTP Status: ' . $response->status() . ').'
                ];
            }

            $body = $response->body();

            // Check if status is success
            if (str_contains($body, '<record_diagnostic status="success"')) {
                return [
                    'status' => 'success',
                    'report' => $body
                ];
            } elseif (str_contains($body, '<record_diagnostic status="failure"')) {
                preg_match('/<msg>(.*?)<\/msg>/', $body, $msgMatches);
                return [
                    'status' => 'failed',
                    'message' => $msgMatches[1] ?? 'Deposit validation failed.',
                    'report' => $body
                ];
            }

            // If queue report indicates processing
            return [
                'status' => 'processing',
                'message' => 'Submission is currently processing in Crossref queue.'
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'An exception occurred: ' . $e->getMessage()
            ];
        }
    }
}
