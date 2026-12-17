<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DewanPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_dewan_structure_is_public_and_contains_source_nodes_and_legend(): void
    {
        $this->get(route('dewan'))
            ->assertOk()
            ->assertSee('Pengurus ambalan')
            ->assertSee('Sultan Iskandar. M - Laksamana Malahayati')
            ->assertSee('Gugus Depan 04.417 - 04.418')
            ->assertSee('MABIGUS')
            ->assertSee('Pembina Gudep')
            ->assertSee('Dewan Kehormatan')
            ->assertSee('Pemangku Adat')
            ->assertSee('Ketua Komisi C')
            ->assertSee('Struktur Organisasi Dewan Ambalan')
            ->assertSee('Garis Perintah')
            ->assertSee('Anggota Bagian')
            ->assertSee('Bagan struktur organisasi', false);
    }
}
