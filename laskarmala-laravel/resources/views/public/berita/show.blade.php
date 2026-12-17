@extends('layouts.public-pramuka49')
@section('title', $berita->seo_title ?: $berita->title)
@section('seo_title', $berita->title.' | PRAMUKA SMKN 49 JAKARTA')
@section('description', $berita->excerpt)
@section('keywords', implode(', ', [...($berita->tags ?? []), mb_strtolower($berita->category_name ?? 'berita'), 'warta pramuka']))
@section('og_type', 'article')
@if($berita->published_at) @section('og_published_time', $berita->published_at->toIso8601String()) @endif
@section('meta')
@php
    $siteUrl = \App\Support\PublicSiteUrl::base();
    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $berita->title,
        'description' => $berita->excerpt,
        'datePublished' => $berita->published_at?->toIso8601String(),
        'dateModified' => $berita->published_at?->toIso8601String(),
        'inLanguage' => 'id-ID',
        'keywords' => implode(', ', $berita->tags ?? []),
        'author' => ['@type' => 'Person', 'name' => $berita->author_name],
        'publisher' => ['@type' => 'Organization', '@id' => $siteUrl.'/#organization', 'name' => 'Pramuka SMKN 49 Jakarta'],
        'mainEntityOfPage' => $siteUrl.'/galeri/'.rawurlencode($berita->slug),
    ];
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $siteUrl.'/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Galeri', 'item' => $siteUrl.'/galeri'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $berita->title, 'item' => $siteUrl.'/galeri/'.rawurlencode($berita->slug)],
        ],
    ];
@endphp
<script type="application/ld+json">{!! Illuminate\Support\Js::encode($articleSchema) !!}</script>
<script type="application/ld+json">{!! Illuminate\Support\Js::encode($breadcrumbSchema) !!}</script>
@endsection
@section('content')
@if(config('services.google_analytics.measurement_id'))<script>document.addEventListener('DOMContentLoaded',function(){if(typeof window.gtag==='function'){window.gtag('event','baca_berita',{berita_slug:@json($berita->slug),berita_judul:@json($berita->title),kategori:@json($berita->category_name)});}});</script>@endif
<article class="container-public py-12">
    <nav aria-label="Breadcrumb" class="mb-6"><a href="{{ route('berita.index') }}#berita" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-deep hover:underline"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>Semua warta</a></nav>
    <header class="max-w-3xl">
        <p class="text-sm font-semibold text-brand-deep">{{ $berita->category_name }}</p>
        <h1 class="mt-2 font-display text-4xl font-medium leading-tight tracking-tight md:text-5xl">{{ $berita->title }}</h1>
        <p class="mt-4 text-lg leading-8 text-ink-soft">{{ $berita->excerpt }}</p>
        <p class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft"><span>Oleh {{ $berita->author_name }}</span><time datetime="{{ $berita->published_at?->format('Y-m-d') }}">{{ $berita->published_at?->format('j F Y') }}</time><span class="inline-flex items-center gap-1"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>{{ $readingMinutes }} menit baca</span></p>
    </header>
    <div class="my-8 border-t border-ink/15"></div>
    <div class="prose-warta">@foreach($berita->content ?? [] as $block)@if(($block['type'] ?? '') === 'h2')<h2>{{ $block['text'] ?? '' }}</h2>@elseif(($block['type'] ?? '') === 'ul')<ul>@foreach($block['items'] ?? [] as $item)<li>{{ $item }}</li>@endforeach</ul>@else<p>{{ $block['text'] ?? '' }}</p>@endif @endforeach</div>
    <ul class="mt-8 flex flex-wrap gap-2" aria-label="Tag">@foreach($berita->tags ?? [] as $tag)<li class="rounded-full bg-brand-tint px-3 py-1 text-sm text-brand-deep">#{{ $tag }}</li>@endforeach</ul>
</article>
@if($related->isNotEmpty())<section class="container-public" aria-labelledby="terkait"><h2 id="terkait" class="text-xl font-bold">Warta terkait</h2><div class="mt-5 grid gap-5 md:grid-cols-2">@foreach($related as $item)<article class="group relative flex h-full flex-col border-t-2 border-ink pt-5"><p class="text-sm font-semibold text-brand-deep">{{ $item->category_name }}</p><h3 class="mt-2 font-display text-2xl font-medium leading-snug"><a class="after:absolute after:inset-0 group-hover:text-brand-deep" href="{{ route('berita.show', $item->slug) }}">{{ $item->title }}</a></h3><p class="mt-3 line-clamp-3 leading-7 text-ink-soft">{{ $item->excerpt }}</p><p class="mt-auto flex flex-wrap gap-x-3 pt-5 text-sm text-ink-soft">{{ $item->published_at?->format('j F Y') }} <span>{{ max(1, (int) ceil(str_word_count(strip_tags(implode(' ', array_column($item->content ?? [], 'text')))) / 200)) }} menit baca</span></p></article>@endforeach</div></section>@endif
@endsection
