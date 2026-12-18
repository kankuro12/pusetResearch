<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class DoiUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!function_exists('doiUrl')) {
            require_once __DIR__ . '/../../app/custom.php';
        }
    }

    public function test_doi_without_domain_gets_doi_org_prefix(): void
    {
        $this->assertSame('https://doi.org/10.1234/test.art.101', doiUrl('10.1234/test.art.101'));
        $this->assertSame('https://doi.org/10.1234/test', doiUrl('/10.1234/test'));
        $this->assertSame('https://doi.org/10.1234/test', doiUrl('  10.1234/test  '));
    }

    public function test_doi_with_domain_is_left_unchanged(): void
    {
        $this->assertSame('https://doi.org/10.1234/test', doiUrl('https://doi.org/10.1234/test'));
        $this->assertSame('http://doi.org/10.1234/test', doiUrl('http://doi.org/10.1234/test'));
        $this->assertSame('https://example.com/10.1234/test', doiUrl('https://example.com/10.1234/test'));
        $this->assertSame('//doi.org/10.1234/test', doiUrl('//doi.org/10.1234/test'));
    }

    public function test_doi_prefix_and_bare_host_are_normalised(): void
    {
        $this->assertSame('https://doi.org/10.1234/test', doiUrl('doi:10.1234/test'));
        $this->assertSame('https://doi.org/10.1234/test', doiUrl('doi.org/10.1234/test'));
    }

    public function test_empty_doi_returns_empty_string(): void
    {
        $this->assertSame('', doiUrl(''));
        $this->assertSame('', doiUrl(null));
        $this->assertSame('', doiUrl('   '));
    }
}
