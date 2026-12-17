<?php

namespace Tests\Feature;

use Tests\TestCase;

class KontakPageTest extends TestCase
{
    public function test_contact_page_is_public_and_renders_source_contact_details_and_links(): void
    {
        $this->get(route('kontak'))
            ->assertOk()
            ->assertSee('Kontak')
            ->assertSee('Temui kami di sekretariat sanggar atau hubungi lewat kanal resmi berikut.')
            ->assertSee('SMK Negeri 49 Jakarta')
            ->assertSee('Jl. Sarang Bango No.1, RT.6/RW.4, Marunda, Kec. Cilincing, Jkt Utara, Daerah Khusus Ibukota Jakarta 14150')
            ->assertSee('mailto:pramukainti49@gmail.com', false)
            ->assertSee('https://www.instagram.com/pramuka_49/', false)
            ->assertSee('https://www.youtube.com/@Laskarmala49', false)
            ->assertSee('https://facebook.com/ambalan.contoh', false)
            ->assertSee('https://maps.app.goo.gl/ZPsDt8xAGUUrqyYdA', false)
            ->assertSee('Peta lokasi sekretariat sanggar');
    }
}
