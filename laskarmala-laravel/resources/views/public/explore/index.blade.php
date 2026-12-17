@extends('layouts.public-pramuka49')

@section('document_title', 'Explore Pramuka49 | Belajar dan berlatih kepramukaan')
@section('seo_title', 'Explore Pramuka49 | Belajar dan berlatih kepramukaan')
@section('description', 'Jelajahi pengetahuan dan keterampilan Pramuka melalui Kuis Pramuka dan Simulator Semaphore dari Pramuka49.')
@section('keywords', 'Explore Pramuka49, kuis Pramuka, semaphore')
@section('og_type', 'website')
@section('meta')
    @php
        $exploreBreadcrumb = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Explore', 'item' => route('explore.index')],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($exploreBreadcrumb) !!}</script>
@endsection

@section('content')
<section class="page-head border-b border-brand-deep/15" aria-labelledby="explore-title">
    <div class="container-public py-14 md:py-20">
        <p class="flex items-center gap-3 text-xs font-bold uppercase tracking-[0.25em] text-brand-deep"><span class="h-px w-10 bg-brand-deep"></span>Ruang belajar Pramuka49</p>
        <h1 id="explore-title" class="font-display mt-5 max-w-3xl text-4xl font-medium leading-tight tracking-tight md:text-6xl">Jelajahi, pelajari, praktikkan.</h1>
        <p class="mt-5 max-w-2xl text-lg leading-8 text-ink-soft">Explore mengajakmu belajar dan mencoba berbagai pengetahuan serta keterampilan Pramuka. Pilih materi yang ingin kamu kenali, lalu ikuti perkembangannya di sini.</p>
        <a href="#modul-explore" class="btn btn-primary mt-8 inline-flex">Lihat modul Explore <span aria-hidden="true">↓</span></a>
    </div>
</section>

<section id="modul-explore" class="container-public scroll-mt-24 py-16 md:py-20" aria-labelledby="modul-title">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Belajar sesuai minat</p><h2 id="modul-title" class="font-display mt-3 text-3xl font-medium tracking-tight sm:text-4xl">Modul Explore</h2></div>
        <p class="max-w-md leading-7 text-ink-soft">Materi disiapkan bertahap oleh ambalan. Modul yang belum memiliki aktivitas publik akan ditandai dengan jelas.</p>
    </div>

    @if($modules->isEmpty())
        <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-surface p-8 text-center sm:p-12">
            <h3 class="text-lg font-bold">Modul sedang disiapkan</h3>
            <p class="mx-auto mt-2 max-w-lg leading-7 text-ink-soft">Modul Explore akan tampil di sini setelah disiapkan untuk pengunjung.</p>
        </div>
    @else
        <div class="mt-8 grid gap-5 md:grid-cols-2">
            @foreach($modules as $module)
                <article class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <div class="flex items-start justify-between gap-4">
                        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand-tint text-brand-deep" aria-hidden="true">
                            @if($module['label'] === 'Kuis Pramuka')
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 5h11v15H5V5h3Z"/><path d="M9 3h5v4H9zM8 11h8M8 15h5"/></svg>
                            @else
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="2"/><path d="m12 12-7-7m7 7 7-7m-7 7 7 7m-7-7-7 7M5 5l2-2m12 2-2-2m2 16 2 2M5 19l2 2"/></svg>
                            @endif
                        </span>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-ink-soft">{{ $module['label'] }}</span>
                    </div>
                    <h3 class="font-display mt-6 text-2xl font-medium">{{ $module['name'] }}</h3>
                    <p class="mt-2 leading-7 text-ink-soft">{{ $module['description'] }}</p>
                    <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-6 mt-6">
                        @if($module['version'])
                            <span class="text-sm text-ink-soft">Konten {{ $module['version'] }}</span>
                        @else
                            <span class="text-sm text-ink-soft">Konten sedang disiapkan</span>
                        @endif
                        @if($module['href'])
                            <a href="{{ $module['href'] }}" class="btn btn-primary">{{ $module['label'] === 'Kuis Pramuka' ? 'Lihat kuis' : 'Buka simulator' }} <span aria-hidden="true">→</span></a>
                        @else
                            <span class="rounded-lg bg-brand-tint px-3 py-2 text-sm font-semibold text-brand-deep">Segera hadir</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section class="container-public -mt-8 pb-12 md:pb-16" aria-label="Aktivitas Explore">
    <div class="grid gap-5 md:grid-cols-2">
        <article class="rounded-2xl border border-brand-deep/15 bg-brand-tint p-6 sm:p-8"><p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Aktivitas harian</p><h2 class="font-display mt-3 text-2xl font-medium">Tantangan Hari Ini</h2><p class="mt-2 leading-7 text-ink-soft">Coba aktivitas belajar dari materi Explore yang telah diterbitkan. Tantangan mengikuti tanggal Jakarta.</p><a href="{{ route('explore.challenge.index') }}" class="btn btn-primary mt-5">Lihat tantangan <span aria-hidden="true">→</span></a></article>
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"><p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Catatan lokal</p><h2 class="font-display mt-3 text-2xl font-medium">Pencapaian</h2><p class="mt-2 leading-7 text-ink-soft">Lihat badge aktivitas pribadi yang tercatat di browser ini, beserta kriteria untuk membukanya.</p><a href="{{ route('explore.achievements.index') }}" class="btn btn-primary mt-5">Lihat pencapaian <span aria-hidden="true">→</span></a></article>
    </div>
</section>

<section class="border-y border-slate-200 bg-surface" aria-labelledby="rekomendasi-title">
    <div class="container-public py-16 md:py-20">
        <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Bacaan dan catatan lapangan</p><h2 id="rekomendasi-title" class="font-display mt-3 text-3xl font-medium tracking-tight sm:text-4xl">Rekomendasi untukmu</h2><p class="mt-3 max-w-2xl leading-7 text-ink-soft">Lanjutkan eksplorasi lewat warta dan hacks kepramukaan yang sudah terbit.</p></div>

        <div class="mt-10 grid gap-10 lg:grid-cols-2">
            <section aria-labelledby="rekomendasi-berita">
                <div class="flex items-center justify-between gap-3 border-b border-ink/15 pb-3"><h3 id="rekomendasi-berita" class="font-display text-2xl font-medium">Warta terbaru</h3><a href="{{ route('berita.index') }}" class="text-sm font-semibold text-brand-deep underline decoration-brand underline-offset-4">Semua warta</a></div>
                @if($news->isEmpty())
                    <p class="mt-5 rounded-xl border border-dashed border-slate-300 bg-white p-6 text-sm leading-6 text-ink-soft">Belum ada warta yang diterbitkan.</p>
                @else
                    <ul class="divide-y divide-ink/10">
                        @foreach($news as $item)
                            <li><a href="{{ route('berita.show', $item->slug) }}" class="group block py-5"><span class="text-xs font-bold uppercase tracking-wide text-brand-deep">{{ $item->category_name ?? 'Berita' }}@if($item->published_at) · {{ $item->published_at->format('j M Y') }}@endif</span><span class="font-display mt-2 block text-xl font-medium leading-snug group-hover:text-brand-deep">{{ $item->title }}</span><span class="mt-2 block line-clamp-2 text-sm leading-6 text-ink-soft">{{ $item->excerpt }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="rekomendasi-hacks">
                <div class="flex items-center justify-between gap-3 border-b border-ink/15 pb-3"><h3 id="rekomendasi-hacks" class="font-display text-2xl font-medium">Hacks kepramukaan</h3><a href="{{ route('hacks.index') }}" class="text-sm font-semibold text-brand-deep underline decoration-brand underline-offset-4">Semua hacks</a></div>
                @if($hacks->isEmpty())
                    <p class="mt-5 rounded-xl border border-dashed border-slate-300 bg-white p-6 text-sm leading-6 text-ink-soft">Belum ada hacks yang diterbitkan.</p>
                @else
                    <ul class="divide-y divide-ink/10">
                        @foreach($hacks as $hack)
                            <li><a href="{{ route('hacks.index') }}#{{ $hack->slug }}" class="group block py-5"><span class="text-xs font-bold uppercase tracking-wide text-brand-deep">{{ $hack->category?->name ?? $hack->category_label ?? 'Pramuka' }}</span><span class="font-display mt-2 block text-xl font-medium leading-snug group-hover:text-brand-deep">{{ $hack->title }}</span><span class="mt-2 block line-clamp-2 text-sm leading-6 text-ink-soft">{{ $hack->summary }}</span></a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</section>
@endsection
