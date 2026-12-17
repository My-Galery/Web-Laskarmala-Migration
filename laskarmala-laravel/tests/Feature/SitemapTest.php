<?php

namespace Tests\Feature;

use App\Models\Berita;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_is_valid_xml_with_only_public_pages_and_published_news(): void
    {
        config(['app.url' => 'https://pramuka49.example/']);

        Berita::query()->create([
            'slug' => 'latihan-pasukan',
            'title' => 'Latihan Pasukan',
            'excerpt' => 'Kabar latihan.',
            'published_at' => '2026-12-01 10:00:00',
            'author_name' => 'Admin',
            'tags' => [],
            'content' => [],
            'status' => 'published',
        ]);
        Berita::query()->create([
            'slug' => 'draf-rahasia',
            'title' => 'Draf',
            'excerpt' => 'Belum terbit.',
            'author_name' => 'Admin',
            'tags' => [],
            'content' => [],
            'status' => 'draft',
        ]);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = new \DOMDocument;
        $this->assertTrue($xml->loadXML($response->getContent()));
        $this->assertSame('urlset', $xml->documentElement?->localName);

        $locations = collect($xml->getElementsByTagNameNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'loc'))
            ->map(fn (\DOMElement $element): string => $element->textContent);

        $this->assertSame([
            'https://pramuka49.example',
            'https://pramuka49.example/tentang',
            'https://pramuka49.example/hacks',
            'https://pramuka49.example/galeri',
            'https://pramuka49.example/jelajahi',
            'https://pramuka49.example/jelajahi/kuis',
            'https://pramuka49.example/jelajahi/semaphore',
            'https://pramuka49.example/jelajahi/tantangan',
            'https://pramuka49.example/jelajahi/pencapaian',
            'https://pramuka49.example/dewan',
            'https://pramuka49.example/kontak',
            'https://pramuka49.example/galeri/latihan-pasukan',
        ], $locations->all());
        $this->assertStringNotContainsString('/admin', $response->getContent());
        $this->assertStringNotContainsString('draf-rahasia', $response->getContent());
    }
}
