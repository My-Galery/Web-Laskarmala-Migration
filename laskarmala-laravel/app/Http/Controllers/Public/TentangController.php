<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TentangController extends Controller
{
    public function index(): View
    {
        return view('public.tentang', [
            'unsur' => [
                ['nama' => 'Perisai segi lima', 'makna' => 'Bentuk perisai melambangkan perlindungan dan kehormatan ambalan. Lima sisinya mengingatkan pada lima sila Pancasila sebagai dasar sikap anggota.'],
                ['nama' => 'Tiga bintang', 'makna' => 'Bintang melambangkan cita-cita yang tinggi dan keteladanan. Satu bintang besar di tengah diapit dua bintang yang lebih kecil.'],
                ['nama' => 'Tunas kelapa', 'makna' => 'Tunas kelapa adalah lambang Gerakan Pramuka. Kelapa tumbuh di mana saja, tahan banting, dan bermanfaat bagi sekitarnya, seperti sikap yang diharapkan dari seorang pramuka. Dua tunas yang berdampingan melambangkan kebersamaan anggota putra dan putri.'],
                ['nama' => 'Roda kemudi dan mata angin', 'makna' => 'Lingkaran bergerigi di pusat logo melambangkan arah dan kepemimpinan. Ia juga mengingatkan pada Laksamana Malahayati, panglima armada laut Kesultanan Aceh.'],
                ['nama' => 'Anak panah', 'makna' => 'Anak panah yang tegak lurus melambangkan tujuan yang jelas, keteguhan, dan semangat melaju ke depan.'],
                ['nama' => 'Dua rencong', 'makna' => 'Rencong adalah senjata tradisional Aceh, lambang keberanian dan jati diri Aceh. Dua rencong merujuk pada dua tokoh Aceh yang namanya dipakai ambalan.'],
                ['nama' => 'Dua nama di tepi atas', 'makna' => 'Sultan Iskandar Muda dan Laksamana Malahayati adalah pahlawan dari Aceh yang menjadi nama ambalan. Keduanya diharapkan menjadi teladan keberanian dan kepemimpinan.'],
                ['nama' => 'Pita nama pangkalan', 'makna' => 'Pita kuning memuat nama pangkalan, SMK Negeri 49 Jakarta, tempat ambalan ini tumbuh.'],
                ['nama' => 'Nomor 04.417 - 04.418', 'makna' => 'Nomor Gugus Depan pangkalan, untuk putra dan putri.'],
                ['nama' => 'Tali kuning di tepi', 'makna' => 'Tali yang melingkar di sepanjang tepi perisai melambangkan persatuan dan keterikatan antaranggota.'],
            ],
            'warna' => [
                ['nama' => 'Biru langit', 'hex' => '#6CBCE4', 'makna' => 'Warna utama logo. Melambangkan ketenangan, wawasan yang luas, dan kepercayaan, serta laut yang lekat dengan Laksamana Malahayati.'],
                ['nama' => 'Kuning emas', 'hex' => '#FCC42C', 'makna' => 'Melambangkan semangat, kemuliaan, dan nilai luhur yang dijaga ambalan.'],
                ['nama' => 'Biru laut', 'hex' => '#245C94', 'makna' => 'Dipakai pada panah dan roda kemudi. Memberi kesan teguh, disiplin, dan dalam.'],
                ['nama' => 'Biru malam', 'hex' => '#0C1C54', 'makna' => 'Warna garis tepi dan tulisan. Melambangkan ketegasan dan kesungguhan.'],
                ['nama' => 'Hitam', 'hex' => '#040404', 'makna' => 'Dipakai pada rencong. Melambangkan keberanian, ketegasan, dan kekuatan.'],
                ['nama' => 'Putih', 'hex' => '#FFFFFF', 'makna' => 'Cincin tipis di pusat logo. Melambangkan kesucian niat dan kejujuran.'],
            ],
        ]);
    }
}
