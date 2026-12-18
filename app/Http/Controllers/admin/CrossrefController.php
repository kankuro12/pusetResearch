<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookArtical;
use App\Services\CrossrefClient;
use App\Services\CrossrefXmlGenerator;
use Illuminate\Http\Request;

class CrossrefController extends Controller
{
    protected $generator;
    protected $client;

    public function __construct(CrossrefXmlGenerator $generator, CrossrefClient $client)
    {
        $this->generator = $generator;
        $this->client = $client;
    }

    /**
     * Submit an article's metadata to Crossref for DOI registration.
     *
     * @param int $articleId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function depositArticle($articleId)
    {
        $article = BookArtical::with(['book', 'articleAuthors'])->findOrFail($articleId);
        $book = $article->book;

        if (!$book) {
            return back()->with('error', 'Article is not associated with any Issue.');
        }

        if (empty($article->doi)) {
            $prefix = config('crossref.doi_prefix');
            if (empty($prefix)) {
                return back()->with('error', 'Article does not have a DOI assigned, and no DOI prefix is configured. Please configure a DOI prefix or edit the article to assign one manually.');
            }
            $article->doi = trim($prefix, '/') . '/' . ($article->slug ?: $article->id);
            $article->save();
        }

        // Generate Crossref XML for this single article
        $result = $this->generator->generate($book, collect([$article]));
        
        $depositResult = $this->client->deposit($result['xml'], $result['batch_id'] . '.xml');

        if ($depositResult['success']) {
            $article->update([
                'crossref_status' => 'queued',
                'crossref_batch_id' => $depositResult['submission_id'],
                'crossref_submitted_at' => now(),
                'crossref_error' => null
            ]);

            return back()->with('success', 'Article queued for Crossref DOI deposit. Submission ID: ' . $depositResult['submission_id']);
        }

        $article->update([
            'crossref_status' => 'failed',
            'crossref_error' => $depositResult['error']
        ]);

        return back()->with('error', 'Crossref deposit failed: ' . $depositResult['error']);
    }

    /**
     * Check submission status from Crossref API.
     *
     * @param int $articleId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function checkStatus($articleId)
    {
        $article = BookArtical::findOrFail($articleId);
        
        if (!$article->crossref_batch_id) {
            return back()->with('error', 'No Crossref submission ID found for this article.');
        }

        $statusResult = $this->client->checkStatus($article->crossref_batch_id);

        if ($statusResult['status'] === 'success') {
            $article->update([
                'crossref_status' => 'success',
                'crossref_error' => null
            ]);
            return back()->with('success', 'DOI successfully registered with Crossref!');
        } elseif ($statusResult['status'] === 'failed') {
            $article->update([
                'crossref_status' => 'failed',
                'crossref_error' => $statusResult['message']
            ]);
            return back()->with('error', 'Crossref DOI registration failed: ' . $statusResult['message']);
        }

        return back()->with('info', 'DOI submission is still processing in Crossref queue.');
    }
}
