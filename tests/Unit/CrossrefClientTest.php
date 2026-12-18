<?php

namespace Tests\Unit;

use App\Services\CrossrefClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrossrefClientTest extends TestCase
{
    /**
     * Test successful deposit submission parsing.
     *
     * @return void
     */
    public function test_deposit_request_success()
    {
        config([
            'crossref.username' => 'test_user',
            'crossref.password' => 'test_pass',
            'crossref.mode' => 'sandbox',
        ]);

        // Fake response for the upload
        Http::fake([
            'test.crossref.org/servlet/deposit' => Http::response(
                '<html><body><doi_batch_diagnostic msg="OK" status="0"><submission_id>987654321</submission_id></doi_batch_diagnostic></body></html>', 
                200
            )
        ]);

        $client = new CrossrefClient();
        $result = $client->deposit('<xml>test</xml>', 'test.xml');

        $this->assertTrue($result['success']);
        $this->assertEquals('987654321', $result['submission_id']);
    }

    /**
     * Test successful status report checking.
     *
     * @return void
     */
    public function test_check_status_success()
    {
        config([
            'crossref.username' => 'test_user',
            'crossref.password' => 'test_pass',
            'crossref.mode' => 'sandbox',
        ]);

        // Fake report indicating success
        Http::fake([
            'test.crossref.org/servlet/submissionDownload*' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><record_diagnostic status="success"><doi>10.1234/test</doi><msg>Successfully registered</msg></record_diagnostic>',
                200
            )
        ]);

        $client = new CrossrefClient();
        $result = $client->checkStatus('987654321');

        $this->assertEquals('success', $result['status']);
        $this->assertStringContainsString('Successfully registered', $result['report']);
    }

    /**
     * Test failed status report checking.
     *
     * @return void
     */
    public function test_check_status_failed()
    {
        config([
            'crossref.username' => 'test_user',
            'crossref.password' => 'test_pass',
            'crossref.mode' => 'sandbox',
        ]);

        // Fake report indicating failure
        Http::fake([
            'test.crossref.org/servlet/submissionDownload*' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><record_diagnostic status="failure"><doi>10.1234/test</doi><msg>Invalid ISSN specified</msg></record_diagnostic>',
                200
            )
        ]);

        $client = new CrossrefClient();
        $result = $client->checkStatus('987654321');

        $this->assertEquals('failed', $result['status']);
        $this->assertEquals('Invalid ISSN specified', $result['message']);
    }
}
