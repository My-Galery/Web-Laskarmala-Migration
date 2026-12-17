@extends('layouts.public-pramuka49')
@section('title', 'Hacks Kepramukaan: Morse, Semaphore, Pionering, P3K, dan SKU')
@section('description', 'Kumpulan trik cepat dan jembatan keledai kepramukaan: hafalan sandi Morse dan semaphore, rumus pionering, navigasi darat, P3K, serta simulasi taktis SKU.')
@section('seo_title', 'Hacks Kepramukaan: Morse, Semaphore, Pionering, P3K, dan SKU | PRAMUKA SMKN 49 JAKARTA')
@section('keywords', 'hacks pramuka, jembatan keledai pramuka, cara cepat hafal morse, semaphore, rumus pionering, P3K pramuka, SKU, bivak')
@if($hacks->isEmpty()) @section('robots', 'noindex,follow') @endif
@section('meta')
@php
    $article = [
        '@type' => 'Article',
        'headline' => 'Hacks Kepramukaan: Morse, Semaphore, Pionering, P3K, dan SKU',
        'description' => 'Kumpulan trik cepat dan jembatan keledai kepramukaan: hafalan sandi Morse dan semaphore, rumus pionering, navigasi darat, P3K, serta simulasi taktis SKU.',
        'inLanguage' => 'id-ID',
        'mainEntityOfPage' => \App\Support\PublicSiteUrl::base().'/hacks',
        'author' => ['@type' => 'Organization', '@id' => \App\Support\PublicSiteUrl::base().'/#organization', 'name' => 'Pramuka SMKN 49 Jakarta'],
        'publisher' => ['@type' => 'Organization', '@id' => \App\Support\PublicSiteUrl::base().'/#organization', 'name' => 'Pramuka SMKN 49 Jakarta'],
    ];
    $howTos = $hacks->map(fn ($hack) => [
        '@type' => 'HowTo',
        'name' => $hack['title'],
        'description' => $hack['summary'],
        'inLanguage' => 'id-ID',
        'step' => collect($hack['steps'])->values()->map(fn ($step, $index) => [
            '@type' => 'HowToStep', 'position' => $index + 1, 'text' => $step,
        ])->all(),
    ])->all();
    $graph = ['@context' => 'https://schema.org', '@graph' => [$article, ...$howTos]];
@endphp
<script type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection
@section('content')
<section class="page-head"><div class="container-public py-14 md:py-20"><h1 class="font-display max-w-3xl text-4xl font-medium leading-tight tracking-tight md:text-6xl">Hacks kepramukaan</h1><p class="mt-4 max-w-2xl text-lg leading-8 text-ink-soft">Trik hafalan dan rumus cepat yang bisa disalin, dicetak, dan dibawa ke lapangan.</p></div></section>

@if($hacks->isEmpty())
    <div class="container-page mt-10"><div class="rounded-2xl border border-dashed border-slate-300 bg-surface p-12 text-center"><p class="text-lg font-bold">Belum ada hack yang diterbitkan.</p><p class="mx-auto mt-2 max-w-md text-ink-soft">Materi akan tampil di sini setelah ditambahkan oleh admin ambalan.</p></div></div>
@else
    <div class="container-page mt-10" x-data="hacksList(@js($hacks))">
        <div class="no-print space-y-5">
            <div class="relative"><label for="cari-hacks" class="sr-only">Cari hacks</label><svg class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-soft" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg><input id="cari-hacks" type="search" x-model="query" placeholder="Cari: Morse, Semaphore, Bivak, P3K…" class="w-full rounded-2xl border border-slate-300 bg-white py-4 pl-12 pr-4 text-base shadow-sm placeholder:text-slate-500 focus:border-brand-deep"></div>
            <div class="flex flex-wrap items-center justify-between gap-4"><div class="flex flex-wrap gap-2" role="group" aria-label="Filter kategori">
                <button type="button" @click="category='semua'" :aria-pressed="category==='semua'" :class="category==='semua' ? 'chip-active' : ''" class="chip">Semua</button>
                @foreach($categories as $id => $label)<button type="button" @click="category=@js($id)" :aria-pressed="category===@js($id)" :class="category===@js($id) ? 'chip-active' : ''" class="chip">{{ $label }}</button>@endforeach
            </div><div class="flex gap-2"><button type="button" onclick="window.print()" class="btn btn-soft"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v8H6z"/></svg>Cetak</button><button type="button" onclick="window.print()" title="Pada dialog cetak, pilih Simpan sebagai PDF" class="btn btn-primary"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>Unduh PDF</button></div></div>
            <p class="text-sm text-ink-soft" aria-live="polite" x-text="`${results.length} hack ditemukan`"></p>
        </div>
        <div x-show="results.length === 0" x-cloak class="mt-10 rounded-2xl bg-surface p-10 text-center"><p class="font-bold">Tidak ada hasil untuk “<span x-text="query"></span>”.</p><p class="mt-1 text-ink-soft">Coba kata kunci lain seperti morse, simpul, azimuth, atau p3k.</p></div>
        <div class="mt-8 grid gap-5 md:grid-cols-2">
            @foreach($hacks as $hack)<article id="{{ $hack['slug'] }}" x-show="matches(@js($hack['slug']))" data-hack="{{ $hack['slug'] }}" data-title="{{ $hack['title'] }}" data-cat="{{ $hack['category'] }}" class="print-card scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6"><p class="text-sm font-semibold text-brand-deep">{{ $hack['categoryLabel'] }}</p><h2 class="mt-1 text-xl font-bold leading-snug">{{ $hack['title'] }}</h2><p class="mt-2 text-ink-soft">{{ $hack['summary'] }}</p><ol class="mt-4 list-decimal space-y-2 pl-5 leading-7">@foreach($hack['steps'] as $step)<li>{{ $step }}</li>@endforeach</ol><div class="mt-5 rounded-xl bg-brand-tint p-4 text-sm leading-6"><p class="font-semibold text-brand-deep">Ringkasan untuk dicatat</p><p class="mt-1">{{ $hack['quick'] }}</p><button type="button" @click="copy(@js($hack))" class="no-print btn btn-primary mt-3 !px-4 !py-2"><span x-text="copied === @js($hack['slug']) ? 'Tersalin' : 'Salin'"></span></button></div></article>@endforeach
        </div>
        <p class="mt-8 text-sm text-ink-soft">Cocokkan selalu dengan buku panduan resmi dan arahan pembina sebelum dipakai di ujian atau kegiatan lapangan.</p>
    </div>
@endif
@endsection
