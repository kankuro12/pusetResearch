<?php

namespace Tests\Unit;

use App\Models\Book;
use App\Models\BookArtical;
use App\Models\BookArticalAuthor;
use App\Services\CrossrefXmlGenerator;
use Tests\TestCase;

class CrossrefXmlGeneratorTest extends TestCase
{
    /**
     * Test the CrossrefXmlGenerator creates valid XML structure.
     *
     * @return void
     */
    public function test_xml_generation()
    {
        // Configure fake credentials for crossref
        config([
            'crossref.depositor_name' => 'Test Depositor',
            'crossref.depositor_email' => 'test@depositor.org',
            'crossref.mode' => 'sandbox',
            'crossref.doi_prefix' => '10.1234',
        ]);

        $book = new Book();
        $book->id = 99;
        $book->title = 'Journal of Test Research';
        $book->issn = '1234-5678';
        $book->volume = '2';
        $book->issue = '2026-07-30';
        $book->published_date = '2026-07-30';

        $article = new BookArtical();
        $article->id = 101;
        $article->title = 'Test DOI Article Title';
        $article->doi = '10.1234/test.art.101';
        $article->st_page_no = '10';
        $article->en_page_no = '20';
        $article->slug = 'test-article-slug';

        $author = new BookArticalAuthor();
        $author->author_name = 'John Doe';
        
        // Mock the relationship for authors
        $article->setRelation('articleAuthors', collect([$author]));

        $generator = new CrossrefXmlGenerator();
        $result = $generator->generate($book, collect([$article]));

        $this->assertArrayHasKey('xml', $result);
        $this->assertArrayHasKey('batch_id', $result);
        
        $xmlContent = $result['xml'];
        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $xmlContent);
        $this->assertStringContainsString('Journal of Test Research', $xmlContent);
        $this->assertStringContainsString('1234-5678', $xmlContent);
        $this->assertStringContainsString('John', $xmlContent);
        $this->assertStringContainsString('Doe', $xmlContent);
        $this->assertStringContainsString('10.1234/test.art.101', $xmlContent);
        $this->assertStringContainsString('test-article-slug', $xmlContent);
    }
}
