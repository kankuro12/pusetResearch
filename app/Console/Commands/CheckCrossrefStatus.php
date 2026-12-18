<?php

namespace App\Console\Commands;

use App\Models\BookArtical;
use App\Services\CrossrefClient;
use Illuminate\Console\Command;

class CheckCrossrefStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crossref:check-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Poll status of queued Crossref DOI submissions';

    /**
     * Execute the console command.
     *
     * @param CrossrefClient $client
     * @return void
     */
    public function handle(CrossrefClient $client)
    {
        $queuedArticles = BookArtical::where('crossref_status', 'queued')->get();

        if ($queuedArticles->isEmpty()) {
            $this->info("No queued Crossref submissions found.");
            return;
        }

        $this->info("Checking status for " . $queuedArticles->count() . " queued articles...");

        foreach ($queuedArticles as $article) {
            if (empty($article->crossref_batch_id)) {
                continue;
            }

            $this->info("Polling status for Article ID {$article->id} (Batch ID: {$article->crossref_batch_id})...");
            $result = $client->checkStatus($article->crossref_batch_id);

            if ($result['status'] === 'success') {
                $article->update([
                    'crossref_status' => 'success',
                    'crossref_error' => null
                ]);
                $this->info("Article ID {$article->id} DOI registration SUCCESS.");
            } elseif ($result['status'] === 'failed') {
                $article->update([
                    'crossref_status' => 'failed',
                    'crossref_error' => $result['message']
                ]);
                $this->error("Article ID {$article->id} DOI registration FAILED: {$result['message']}");
            } else {
                $this->info("Article ID {$article->id} is still PROCESSING in the queue.");
            }
        }
    }
}
