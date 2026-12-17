<?php

namespace Tests\Feature;

use App\Models\Berita;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicEffectsParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_layout_renders_global_effects_and_print_exclusions(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="cine-intro"', false)
            ->assertSee('id="nav-loader"', false)
            ->assertSee('id="scroll-progress"', false)
            ->assertSee('id="cursor-glow"', false)
            ->assertSee('class="no-print sticky', false)
            ->assertSee('class="no-print mt-24', false)
            ->assertSee('class="page-in"', false);
    }

    public function test_galeri_detail_keeps_galeri_active_without_marking_other_menu_items(): void
    {
        Berita::query()->create([
            'slug' => 'uji-parity-route-detail',
            'title' => 'Uji Parity Route Detail',
            'excerpt' => 'Ringkasan pengujian route detail.',
            'category_label' => 'Giat Latihan',
            'published_at' => now(),
            'author_name' => 'Dewan Ambalan',
            'tags' => [],
            'content' => [['type' => 'p', 'text' => 'Konten uji.']],
            'status' => 'published',
        ]);

        $this->get('/galeri/uji-parity-route-detail')
            ->assertOk()
            ->assertSee('data-nav-href="/galeri"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('data-nav-href="/dewan" aria-current="page"', false);
    }
}
