<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class KontakController extends Controller
{
    public function index(): View
    {
        return view('public.kontak', [
            'address' => 'Jl. Sarang Bango No.1, RT.6/RW.4, Marunda, Kec. Cilincing, Jkt Utara, Daerah Khusus Ibukota Jakarta 14150',
            'email' => 'pramukainti49@gmail.com',
            'mapEmbed' => 'https://maps.app.goo.gl/ZPsDt8xAGUUrqyYdA',
            'socialLinks' => [
                ['label' => 'Instagram', 'url' => 'https://www.instagram.com/pramuka_49/'],
                ['label' => 'YouTube', 'url' => 'https://www.youtube.com/@Laskarmala49'],
                ['label' => 'Facebook', 'url' => 'https://facebook.com/ambalan.contoh'],
            ],
        ]);
    }
}
