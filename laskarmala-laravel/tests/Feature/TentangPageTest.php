<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TentangPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_renders_the_source_sections_and_logo_explanations(): void
    {
        $this->get(route('tentang'))
            ->assertOk()
            ->assertSee('Tentang kami')
            ->assertSee('Sejarah ambalan')
            ->assertSee('Visi dan misi')
            ->assertSee('Makna unsur gambar')
            ->assertSee('Perisai segi lima')
            ->assertSee('Makna warna')
            ->assertSee('Biru langit')
            ->assertSee('Dewan ambalan')
            ->assertSee('Pangkalan SMK Negeri 49 Jakarta')
            ->assertSee('/dewan');
    }
}
