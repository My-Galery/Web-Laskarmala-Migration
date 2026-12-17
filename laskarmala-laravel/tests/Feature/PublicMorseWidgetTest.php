<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PublicMorseWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_morse_widget_is_available_on_each_public_page_using_the_shared_layout(): void
    {
        foreach ([
            route('home'),
            route('tentang'),
            route('dewan'),
            route('kontak'),
            route('hacks.index'),
            route('berita.index'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('x-data="morseWidget"', false)
                ->assertSee('Buka penerjemah sandi Morse')
                ->assertSee('Baru: Penerjemah Sandi Morse')
                ->assertSee('Tulis namamu, dengarkan kodenya dan lihat kedipnya.')
                ->assertSee('Teks → Morse')
                ->assertSee('Morse → Teks')
                ->assertSee('PRAMUKA SMKN 49 JAKARTA')
                ->assertSee('▶ Putar')
                ->assertSee('Kecepatan:')
                ->assertSee('spasi kata')
                ->assertSee("'Tersalin' : 'Salin'", false)
                ->assertSee('>Hapus</button>', false);
        }
    }
}
