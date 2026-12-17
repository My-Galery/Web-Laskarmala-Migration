<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SystemTestRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UjiSistemController extends Controller
{
    private const MANUAL = [
        'Masuk lewat /admin dengan username dan password, lalu pastikan token 6 angka benar-benar tiba di email admin (uji otomatis tidak mengirim pesan).',
        'Masukkan token yang salah sampai 5 kali, pastikan ditolak. Tunggu 5 menit, token lama harus kedaluwarsa.',
        'Buka situs di ponsel dan periksa tampilan beranda, Hacks, Berita, dan menu.',
        'Buka Google Analytics > Laporan > Real-time lalu buka halaman Hacks di tab lain. Pastikan kunjungan muncul, dan salin satu hack untuk melihat peristiwa salin_hack.',
        'Setelah situs dipublikasikan, kirim alamat berita baru ke Google Search Console (Pemeriksaan URL) dan cek hasilnya.',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()->role !== 'owner') return to_route('admin.dashboard');

        return view('admin.uji.index', ['manualChecks' => self::MANUAL]);
    }

    public function run(Request $request, SystemTestRunner $runner): JsonResponse
    {
        if ($request->user()->role !== 'owner') {
            return response()->json(['results' => [[
                'group' => 'Akses',
                'name' => 'Hak akses',
                'status' => 'gagal',
                'detail' => 'Hanya admin utama yang boleh menjalankan uji sistem.',
            ]]], 403);
        }

        return response()->json(['results' => $runner->run($request->user())]);
    }
}
