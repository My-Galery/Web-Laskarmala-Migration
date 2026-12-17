@extends('layouts.berita-admin')

@section('title', 'Analitik')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-extrabold tracking-tight">Analitik</h1>
    <p class="mt-1 text-sm text-ink-soft">Data kunjungan dikumpulkan oleh Google Analytics 4 dan dilihat di situs Google.</p>
</div>

<section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5" aria-label="Status pelacakan">
    <div>
        <p class="font-bold">Status pelacakan:
            @if($trackingActive)<span class="text-emerald-700">aktif</span>@else<span class="text-red-700">belum aktif</span>@endif
        </p>
        <p class="mt-1 text-sm text-ink-soft">
            @if($trackingActive)
                Measurement ID {{ $measurementId }} terpasang di situs publik. Halaman admin tidak dilacak.
            @else
                Isi GA_MEASUREMENT_ID di konfigurasi Laravel (contoh G-ABC123XYZ9), lalu jalankan ulang situs.
            @endif
        </p>
    </div>
    <a href="https://analytics.google.com/" target="_blank" rel="noopener noreferrer" class="btn btn-primary inline-flex items-center gap-2">
        Buka Google Analytics
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg>
    </a>
</section>

<h2 class="mb-3 mt-8 font-bold">Yang dicatat</h2>
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <ul class="divide-y divide-slate-100">
        <li class="grid gap-1 px-5 py-4 sm:grid-cols-[10rem_1fr]"><code class="text-sm font-bold text-brand-deep">page_view</code><p class="text-sm text-ink-soft">Setiap halaman dibuka, termasuk tiap berita. Lihat di Laporan &gt; Keterlibatan &gt; Halaman dan layar.</p></li>
        <li class="grid gap-1 px-5 py-4 sm:grid-cols-[10rem_1fr]"><code class="text-sm font-bold text-brand-deep">baca_berita</code><p class="text-sm text-ink-soft">Berita dibuka. Parameter: berita_judul, berita_slug, kategori.</p></li>
        <li class="grid gap-1 px-5 py-4 sm:grid-cols-[10rem_1fr]"><code class="text-sm font-bold text-brand-deep">lihat_hack</code><p class="text-sm text-ink-soft">Kartu hack tampil minimal 60% di layar pengunjung (dihitung sekali per kunjungan). Parameter: hack_judul, hack_slug, kategori.</p></li>
        <li class="grid gap-1 px-5 py-4 sm:grid-cols-[10rem_1fr]"><code class="text-sm font-bold text-brand-deep">salin_hack</code><p class="text-sm text-ink-soft">Tombol Salin pada sebuah hack ditekan. Parameter sama dengan lihat_hack.</p></li>
    </ul>
</div>

<h2 class="mb-3 mt-8 font-bold">Agar judul berita dan hack muncul di laporan (sekali saja)</h2>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <ol class="list-decimal space-y-2 pl-5 text-sm leading-7">
        <li>Di Google Analytics buka <strong>Admin &gt; Tampilan data &gt; Definisi khusus</strong> (Custom definitions).</li>
        <li>Klik <strong>Buat dimensi khusus</strong>, pilih cakupan <strong>Peristiwa</strong> (Event).</li>
        <li>Buat dua dimensi: nama <em>Judul hack</em> dengan parameter <code>hack_judul</code>, dan <em>Judul berita</em> dengan parameter <code>berita_judul</code>.</li>
        <li>Data baru muncul mulai setelah dimensi dibuat, dan biasanya butuh 24 jam untuk tampil di laporan.</li>
    </ol>
</section>

<h2 class="mb-3 mt-8 font-bold">Cara melihat yang paling sering dikunjungi</h2>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <ul class="list-disc space-y-2 pl-5 text-sm leading-7">
        <li><strong>Berita terpopuler:</strong> Laporan &gt; Keterlibatan &gt; <em>Halaman dan layar</em>. Cari alamat yang diawali <code>/galeri/</code>. Tidak perlu dimensi khusus.</li>
        <li><strong>Hack terpopuler:</strong> Jelajahi (Explore) &gt; <em>Formulir bebas</em>. Baris: <em>Judul hack</em>. Nilai: <em>Jumlah peristiwa</em>. Filter peristiwa: <code>lihat_hack</code> atau <code>salin_hack</code>.</li>
        <li><strong>Pengunjung real-time:</strong> Laporan &gt; Real-time, berguna untuk memastikan pelacakan sudah berjalan.</li>
    </ul>
</section>
<p class="mt-6 text-sm text-ink-soft">Catatan: Google Analytics memakai cookie. Pertimbangkan menambahkan pemberitahuan privasi di situs.</p>
@endsection
