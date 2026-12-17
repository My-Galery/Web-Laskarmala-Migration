@extends('layouts.public-pramuka49')
@section('document_title', 'PRAMUKA SMKN 49 JAKARTA | Setia pada Tri Satya, mengabdi pada bangsa dan negara')
@section('seo_title', 'PRAMUKA SMKN 49 JAKARTA | Setia pada Tri Satya, mengabdi pada bangsa dan negara')
@section('description', 'Website resmi Ambalan Sultan Iskandar Muda - Laksamana Malahayati. Pangkalan SMK Negeri 49 Jakarta. Dalam web ini berisi informasi kegiatan, catatan Prestasi, dan kumpulan hacks kepramukaan seperti sandi Morse, semaphore, tali temali, navigasi darat, dan P3K.')
@section('keywords', 'ambalan pramuka, hacks kepramukaan, warta pramuka, sandi morse')
@section('content')
<section class="home-hero border-b border-brand-deep/15">
    @if($heroUrl)<div class="home-hero-photo" style="background-image:url('{{ $heroUrl }}')" aria-hidden="true"></div>@endif
    <div class="home-hero-tint" aria-hidden="true"></div><div class="home-hero-grid" aria-hidden="true"></div>
    <div class="container-page grid items-center gap-12 py-14 lg:grid-cols-[1.05fr_1fr] lg:py-20">
        <div>
            <h1 class="font-display text-5xl font-medium leading-[1.05] tracking-tight sm:text-7xl">PRAMUKA SMKN 49 JAKARTA</h1>
            <p class="font-display mt-3 text-2xl italic text-ink-soft">Setia pada Tri Satya, mengabdi pada bangsa dan negara</p>
            <p class="mt-6 max-w-lg text-lg leading-8 text-ink-soft">Galeri dan Catatan kegiatan Pramuka SMK Negeri 49 Jakarta. Sebuah ambalan dalam SMK yang tidak hanya mengajarkan teori kepramukaan, namun juga solidaritas dan kerja sama.</p>
            <div class="mt-8 flex flex-wrap items-center gap-x-7 gap-y-3"><a href="{{ url('/hacks') }}" class="btn btn-primary">Cek Hacks terbaru</a><a href="{{ url('/tentang') }}" class="inline-flex items-center gap-1.5 font-semibold underline decoration-brand decoration-2 underline-offset-4 hover:text-brand-deep">Tentang Pramuka 49 @include('public.home.partials.icon', ['name' => 'arrow', 'size' => 16])</a></div>
        </div>
        <figure>
            <div class="relative aspect-[4/3] overflow-hidden rounded-sm border border-ink/20 bg-[#BFE2F2]">
                <svg class="absolute inset-0 h-full w-full text-brand-deep/50" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><g fill="none" stroke="currentColor">@foreach($contours as $path)<path d="{{ $path['d'] }}" stroke-width="{{ $path['width'] }}" opacity="{{ $path['opacity'] }}"/>@endforeach</g></svg>
                @if($anggotaUrl)<div role="img" aria-label="Foto bersama anggota ambalan" class="absolute inset-0 bg-cover bg-center" style="background-image:url('{{ $anggotaUrl }}')"></div>@endif
            </div>
            <figcaption class="mt-3 text-sm text-ink-soft">Hari Guru Tahun 2026. Ambalan Sultan Iskandar Muda - Laksamana Malahayati SMK Negeri 49 Jakarta, tahun 2026.</figcaption>
        </figure>
    </div>
</section>

<section aria-labelledby="h-isi">
    <div class="container-page grid items-start gap-10 py-16 lg:grid-cols-2 lg:gap-20 lg:py-20">
        <div><p class="flex items-center gap-4 text-xs font-bold uppercase tracking-[0.25em] text-[#A44A24]"><span class="h-px w-12 bg-[#A44A24]"></span>Hacks Kepramukaan</p><h2 id="h-isi" class="font-display mt-5 text-4xl font-medium leading-[1.1] tracking-tight sm:text-5xl">Isi buku saku</h2></div>
        <div><p class="max-w-xl text-lg leading-8">Empat bab yang paling sering dipakai saat latihan dan ujian, bisa dicari, disalin, dan dicetak.</p>
            <ul class="mt-8 divide-y divide-ink/10 border-y border-ink/10">
                @foreach([['radio','Sandi & Isyarat','Morse, semaphore, dan trik menghafalnya.'],['link','Tali Temali','Simpul dan rumus dasar pionering.'],['compass','Navigasi Darat','Azimuth, kompas, dan mengukur dengan bayangan.'],['pulse','P3K & Survival','Urutan DRSABC dan simulasi tersesat.']] as [$icon,$title,$note])
                    <li><a href="{{ url('/hacks') }}" class="group flex items-center gap-5 py-4 transition-colors hover:text-brand-deep"><span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-brand-tint text-brand-deep sm:h-16 sm:w-16">@include('public.home.partials.icon', ['name' => $icon])</span><span class="min-w-0"><span class="block text-xl font-semibold leading-snug">{{ $title }}</span><span class="mt-0.5 block text-sm leading-6 text-ink-soft">{{ $note }}</span></span>@include('public.home.partials.icon', ['name' => 'arrow', 'size' => 18])</a></li>
                @endforeach
            </ul>
            <div class="mt-6"><a href="{{ url('/hacks') }}" class="inline-flex items-center gap-2 font-bold text-brand-deep hover:underline">Buka buku saku @include('public.home.partials.icon', ['name' => 'arrow', 'size' => 16])</a></div>
        </div>
    </div>
</section>

@if($catatan)
<section class="bg-brand" aria-labelledby="h-catatan"><div class="container-page grid items-start gap-10 py-16 lg:grid-cols-[1fr_1.5fr]">
    <div><h2 id="h-catatan" class="font-display text-3xl font-medium tracking-tight sm:text-4xl">Catatan hari ini</h2><p class="mt-3 max-w-xs leading-7 text-ink/80">Satu trik dari buku saku. Berganti setiap hari, jadi tidak ada salahnya menengok lagi besok.</p><a href="{{ url('/hacks#'.$catatan['slug']) }}" class="mt-6 inline-flex items-center gap-1.5 font-semibold underline decoration-2 underline-offset-4">Buka di halaman Hacks @include('public.home.partials.icon', ['name' => 'arrow', 'size' => 16])</a></div>
    <article class="home-ruled rounded-sm border border-ink/10 pb-4 pl-8 pr-6 pt-[18px]"><p class="text-sm font-semibold leading-9 text-brand-deep">{{ $catatan['category'] }}</p><h3 class="font-display text-2xl font-medium leading-9">{{ $catatan['title'] }}</h3><ol class="list-decimal pl-5 leading-9">@foreach($catatan['steps'] as $step)<li>{{ $step }}</li>@endforeach</ol><p class="font-semibold leading-9">Ringkas: <span class="font-normal">{{ $catatan['quick'] }}</span></p></article>
</div></section>
@endif

@if($lead)
<section class="container-page py-20" aria-labelledby="h-warta"><div class="flex items-end justify-between gap-4"><h2 id="h-warta" class="font-display text-3xl font-medium tracking-tight sm:text-4xl">Warta terbaru</h2><a href="{{ url('/galeri#berita') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold underline decoration-brand decoration-2 underline-offset-4 hover:text-brand-deep">Semua warta @include('public.home.partials.icon', ['name' => 'arrow', 'size' => 14])</a></div>
    <div class="mt-8 grid gap-10 lg:grid-cols-[1.3fr_1fr]"><article class="group relative"><div class="relative h-60 overflow-hidden rounded-sm border border-ink/20 bg-[#BFE2F2]"><svg class="absolute inset-0 h-full w-full text-brand-deep/50" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><g fill="none" stroke="currentColor">@foreach($contours as $path)<path d="{{ $path['d'] }}" stroke-width="{{ $path['width'] }}" opacity="{{ $path['opacity'] }}"/>@endforeach</g></svg><span class="absolute bottom-4 left-4 rounded-sm bg-white/90 px-3 py-1 text-xs font-semibold">{{ $lead['category'] }}</span></div><p class="mt-5 text-sm text-ink-soft">{{ $lead['dateLabel'] }}</p><h3 class="font-display mt-2 text-3xl font-medium leading-tight"><a href="{{ url('/galeri/'.$lead['slug']) }}" class="after:absolute after:inset-0 group-hover:text-brand-deep">{{ $lead['title'] }}</a></h3><p class="mt-3 max-w-xl leading-7 text-ink-soft">{{ $lead['excerpt'] }}</p></article>
        @if($side->isNotEmpty())<ul class="self-start border-b border-ink/20">@foreach($side as $item)<li><a href="{{ url('/galeri/'.$item['slug']) }}" class="grid grid-cols-[3.6rem_1fr] gap-4 border-t border-ink/20 py-5 transition-colors hover:bg-brand-tint/70"><span class="text-center leading-none"><span class="font-display block text-4xl">{{ $item['day'] }}</span><span class="mt-1 block text-xs text-ink-soft">{{ $item['month'] }}</span></span><span><span class="block text-sm font-semibold text-brand-deep">{{ $item['category'] }}</span><span class="font-display mt-0.5 block text-xl leading-snug">{{ $item['title'] }}</span></span></a></li>@endforeach</ul>@endif
    </div>
</section>
@endif

<section aria-labelledby="h-kalender" class="border-t border-ink/15 bg-surface"><div class="container-page grid items-start gap-10 py-16 lg:grid-cols-2 lg:gap-20 lg:py-20">
    <div><p class="flex items-center gap-4 text-xs font-bold uppercase tracking-[0.25em] text-[#A44A24]"><span class="h-px w-12 bg-[#A44A24]"></span>Agenda ambalan</p><h2 id="h-kalender" class="font-display mt-5 text-4xl font-medium leading-[1.1] tracking-tight sm:text-5xl">Kalender kegiatan</h2></div>
    <div><ul class="divide-y divide-ink/10 border-y border-ink/10">@foreach([['calendar','Setiap Selasa','Latihan rutin di halaman sekolah, pukul 15.10.'],['tent','Perjusa dan Pelantikan Bantara - Laksana','Coming Soon'],['footprints','Pengembaraan','Coming Soon'],['handshake','Penerimaan Tamu Ambalan','Coming Soon']] as [$icon,$when,$what])<li class="flex items-center gap-5 py-4"><span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-brand-tint text-brand-deep sm:h-16 sm:w-16">@include('public.home.partials.icon', ['name' => $icon])</span><span><span class="block text-xl font-semibold leading-snug">{{ $when }}</span><span class="mt-0.5 block text-sm leading-6 text-ink-soft">{{ $what }}</span></span></li>@endforeach</ul><p class="mt-6 text-sm text-ink-soft">Ada koreksi materi atau usulan topik? Sampaikan lewat <a href="{{ url('/kontak') }}" class="font-semibold underline decoration-brand decoration-2 underline-offset-4 hover:text-brand-deep">halaman kontak</a>.</p></div>
</div></section>
@endsection
