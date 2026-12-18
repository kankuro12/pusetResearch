<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookArtical;
use SimpleXMLElement;

class CrossrefXmlGenerator
{
    /**
     * Generate Crossref-compliant XML for DOI deposit.
     *
     * @param Book $book
     * @param \Illuminate\Support\Collection|array $articles
     * @return array
     */
    public function generate(Book $book, $articles)
    {
        $timestamp = now()->format('YmdHis');
        $batchId = 'batch_' . $book->id . '_' . $timestamp;

        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><doi_batch xmlns="http://www.crossref.org/schema/5.3.0" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" version="5.3.0" xsi:schemaLocation="http://www.crossref.org/schema/5.3.0 http://www.crossref.org/schemas/crossref5.3.0.xsd"/>');

        // Head
        $head = $xml->addChild('head');
        $head->addChild('doi_batch_id', $batchId);
        $head->addChild('timestamp', $timestamp);
        
        $depositor = $head->addChild('depositor');
        $depositor->addChild('depositor_name', config('crossref.depositor_name'));
        $depositor->addChild('email_address', config('crossref.depositor_email'));
        
        $head->addChild('registrant', config('crossref.depositor_name'));

        // Body
        $body = $xml->addChild('body');
        $journal = $body->addChild('journal');

        // Journal Metadata
        $journalMetadata = $journal->addChild('journal_metadata');
        $journalMetadata->addAttribute('language', 'en');
        $journalMetadata->addChild('full_title', htmlspecialchars($book->title));
        
        if (!empty($book->issn)) {
            $journalMetadata->addChild('issn', htmlspecialchars($book->issn));
        }

        // Journal Issue (Volume & Issue Info)
        $journalIssue = $journal->addChild('journal_issue');
        if ($book->published_date) {
            $pubDate = $journalIssue->addChild('publication_date');
            $pubDate->addAttribute('media_type', 'online');
            $pubDate->addChild('year', date('Y', strtotime($book->published_date)));
            $pubDate->addChild('month', date('m', strtotime($book->published_date)));
            $pubDate->addChild('day', date('d', strtotime($book->published_date)));
        }
        
        $journalVolume = $journalIssue->addChild('journal_volume');
        $journalVolume->addChild('volume', htmlspecialchars($book->volume ?? '1'));
        
        if ($book->issue) {
            $journalIssue->addChild('issue', htmlspecialchars(date('m', strtotime($book->issue))));
        }

        // Add Articles
        foreach ($articles as $article) {
            $journalArticle = $journal->addChild('journal_article');
            $journalArticle->addAttribute('publication_type', 'full_text');

            $titles = $journalArticle->addChild('titles');
            $titles->addChild('title', htmlspecialchars($article->title));

            // Contributors
            if ($article->articleAuthors && $article->articleAuthors->count() > 0) {
                $contributors = $journalArticle->addChild('contributors');
                foreach ($article->articleAuthors as $index => $artAuthor) {
                    $person = $contributors->addChild('person_name');
                    $person->addAttribute('sequence', $index === 0 ? 'first' : 'additional');
                    $person->addAttribute('contributor_role', 'author');
                    
                    // Split author name into given name and surname
                    $parts = explode(' ', trim($artAuthor->author_name));
                    if (count($parts) > 1) {
                        $surname = array_pop($parts);
                        $given = implode(' ', $parts);
                    } else {
                        $given = '';
                        $surname = $artAuthor->author_name;
                    }
                    
                    if ($given) {
                        $person->addChild('given_name', htmlspecialchars($given));
                    }
                    $person->addChild('surname', htmlspecialchars($surname));
                }
            }

            // Publication date of article
            if ($book->published_date) {
                $artPubDate = $journalArticle->addChild('publication_date');
                $artPubDate->addAttribute('media_type', 'online');
                $artPubDate->addChild('year', date('Y', strtotime($book->published_date)));
                $artPubDate->addChild('month', date('m', strtotime($book->published_date)));
                $artPubDate->addChild('day', date('d', strtotime($book->published_date)));
            }

            // Pages
            if ($article->st_page_no && $article->en_page_no) {
                $pages = $journalArticle->addChild('pages');
                $pages->addChild('first_page', htmlspecialchars($article->st_page_no));
                $pages->addChild('last_page', htmlspecialchars($article->en_page_no));
            }

            // DOI data
            $doiData = $journalArticle->addChild('doi_data');
            $doiData->addChild('doi', htmlspecialchars($article->doi));
            $doiData->addChild('resource', route('articleSingle', $article->slug ?? $article->id));
        }

        return [
            'xml' => $xml->asXML(),
            'batch_id' => $batchId
        ];
    }
}
