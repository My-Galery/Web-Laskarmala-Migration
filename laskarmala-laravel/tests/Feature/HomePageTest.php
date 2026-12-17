<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\Hack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_optional_home_sections_are_hidden_when_content_is_empty(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Isi buku saku')
            ->assertSee('Kalender kegiatan')
            ->assertDontSee('Catatan hari ini')
            ->assertDontSee('Warta terbaru');
    }

    public function test_published_news_and_hack_are_shown_on_the_homepage(): void
    {
        Hack::query()->create([
            'slug' => 'simpul-pangkal',
            'title' => 'Trik Simpul Pangkal',
            'category_label' => 'Tali Temali',
            'summary' => 'Cara membuat simpul pangkal.',
            'keywords' => ['simpul'],
            'steps' => ['Silangkan tali.', 'Kunci simpul.'],
            'quick' => 'Silang lalu kunci.',
            'status' => 'published',
        ]);

        Berita::query()->create([
            'slug' => 'latihan-rutin',
            'title' => 'Latihan Rutin Ambalan',
            'excerpt' => 'Anggota berlatih keterampilan kepramukaan bersama.',
            'category_label' => 'Giat Latihan',
            'published_at' => now(),
            'author_name' => 'Dewan Ambalan',
            'tags' => ['latihan'],
            'content' => [['type' => 'p', 'text' => 'Latihan rutin ambalan.']],
            'status' => 'published',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Catatan hari ini')
            ->assertSee('Trik Simpul Pangkal')
            ->assertSee('Warta terbaru')
            ->assertSee('Latihan Rutin Ambalan')
            ->assertSee('/hacks#simpul-pangkal')
            ->assertSee('/galeri/latihan-rutin');
    }
}
