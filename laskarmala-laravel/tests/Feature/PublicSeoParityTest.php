<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Hack;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSeoParityTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<array<string, mixed>> */
    private function schemas(string $html): array
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $schemas = [];

        foreach ($document->getElementsByTagName('script') as $script) {
            if ($script->getAttribute('type') !== 'application/ld+json') {
                continue;
            }

            $schemas[] = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
        }

        return $schemas;
    }

    public function test_robots_txt_disallows_admin_and_points_to_configured_sitemap(): void
    {
        config(['app.url' => 'https://pramuka.example/']);

        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSeeText("User-agent: *\nAllow: /\nDisallow: /admin\nSitemap: https://pramuka.example/sitemap.xml");
    }

    public function test_local_app_url_uses_the_source_public_site_fallback_for_crawler_urls(): void
    {
        config(['app.url' => 'http://localhost:8000']);

        $this->get('/robots.txt')->assertOk()
            ->assertSeeText('Sitemap: https://web-laskarmala.vercel.app/sitemap.xml');
        $this->get('/kontak')->assertOk()
            ->assertSee('<link rel="canonical" href="https://web-laskarmala.vercel.app/kontak">', false);
    }

    public function test_public_pages_emit_canonical_open_graph_and_organization_json_ld(): void
    {
        config(['app.url' => 'https://pramuka.example/']);

        foreach ([
            ['/', 'PRAMUKA SMKN 49 JAKARTA | Setia pada Tri Satya, mengabdi pada bangsa dan negara'],
            ['/tentang', 'Tentang Kami | PRAMUKA SMKN 49 JAKARTA'],
            ['/dewan', 'Dewan Ambalan | PRAMUKA SMKN 49 JAKARTA'],
            ['/kontak', 'Kontak | PRAMUKA SMKN 49 JAKARTA'],
        ] as [$path, $title]) {
            $canonical = 'https://pramuka.example'.($path === '/' ? '/' : $path);
            $response = $this->get($path)->assertOk()
                ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
                ->assertSee('<meta property="og:title" content="'.$title.'">', false)
                ->assertSee('<meta property="og:url" content="'.$canonical.'">', false)
                ->assertSee('property="og:image" content="https://pramuka.example/master/og-share.jpg"', false)
                ->assertSee('name="twitter:card" content="summary_large_image"', false)
                ->assertSee('"@type":"Organization"', false);
            $this->assertContains('Organization', array_column($this->schemas($response->getContent()), '@type'));
        }
    }

    public function test_gallery_uses_collection_schema_and_noindexes_only_when_content_is_empty(): void
    {
        config(['app.url' => 'https://pramuka.example']);
        $emptyGallery = $this->get('/galeri')->assertOk()
            ->assertSee('name="robots" content="noindex,follow"', false)
            ->assertSee('"@type":"CollectionPage"', false);
        $this->assertContains('CollectionPage', array_column($this->schemas($emptyGallery->getContent()), '@type'));

        Berita::query()->create([
            'slug' => 'latihan-galeri', 'title' => 'Latihan Galeri', 'excerpt' => 'Berita kegiatan latihan.',
            'category_label' => 'Giat Latihan', 'published_at' => now(), 'author_name' => 'Dewan Ambalan',
            'tags' => ['latihan'], 'content' => [['type' => 'p', 'text' => 'Latihan.']], 'status' => 'published',
        ]);

        $gallery = $this->get('/galeri')->assertOk()
            ->assertSee('name="robots" content="index,follow"', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"headline":"Latihan Galeri"', false);
        $collection = collect($this->schemas($gallery->getContent()))->firstWhere('@type', 'CollectionPage');
        $this->assertSame('https://pramuka.example/galeri/latihan-galeri', $collection['hasPart'][0]['url']);
    }

    public function test_hacks_and_news_keep_their_existing_structured_data_with_matching_metadata(): void
    {
        config(['app.url' => 'https://pramuka.example']);

        $emptyHacks = $this->get('/hacks')->assertOk()
            ->assertSee('name="robots" content="noindex,follow"', false)
            ->assertSee('"@type":"Article"', false);
        $emptyHackGraph = $this->schemas($emptyHacks->getContent())[0]['@graph'];
        $this->assertSame('Organization', $emptyHackGraph[0]['publisher']['@type']);

        Hack::query()->create([
            'slug' => 'simpul-uji', 'title' => 'Simpul Uji', 'category_label' => 'Tali Temali',
            'summary' => 'Cara membuat simpul untuk latihan.', 'keywords' => ['simpul'],
            'steps' => ['Silangkan tali.', 'Kunci simpul.'], 'quick' => 'Silang lalu kunci.', 'status' => 'published',
        ]);
        $hacks = $this->get('/hacks')->assertOk()
            ->assertSee('name="robots" content="index,follow"', false)
            ->assertSee('"@type":"HowTo"', false)
            ->assertSee('https://pramuka.example/hacks', false);
        $this->assertContains('HowTo', array_column($this->schemas($hacks->getContent())[0]['@graph'], '@type'));

        $berita = Berita::query()->create([
            'slug' => 'warta-uji-seo', 'title' => 'Warta Uji SEO', 'excerpt' => 'Ringkasan berita untuk metadata.',
            'category_label' => 'Giat Latihan', 'published_at' => now(), 'author_name' => 'Dewan Ambalan',
            'tags' => ['latihan'], 'content' => [['type' => 'p', 'text' => 'Isi berita.']], 'status' => 'published',
        ]);
        $detail = $this->get('/galeri/'.$berita->slug)->assertOk()
            ->assertSee('<link rel="canonical" href="https://pramuka.example/galeri/warta-uji-seo">', false)
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta name="description" content="Ringkasan berita untuk metadata.">', false)
            ->assertSee('"@type":"Article"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        $this->assertSame(1, substr_count($detail->getContent(), 'rel="canonical"'));
        $detailTypes = array_column($this->schemas($detail->getContent()), '@type');
        $this->assertContains('Article', $detailTypes);
        $this->assertContains('BreadcrumbList', $detailTypes);
    }

    public function test_admin_login_remains_noindex_and_is_not_added_to_sitemap(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertSee('name="robots" content="noindex,nofollow"', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/admin');
    }
}
