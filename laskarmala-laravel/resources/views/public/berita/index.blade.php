@extends('layouts.public-pramuka49')
@section('title', 'Galeri dan Berita Kegiatan')
@section('seo_title', 'Galeri dan Berita Kegiatan | PRAMUKA SMKN 49 JAKARTA')
@section('description', 'Berita dan warta kegiatan ambalan (giat latihan, prestasi, bakti masyarakat, ekspedisi alam) serta foto dan video dokumentasi perkemahan dan kegiatan lapangan.')
@section('keywords', 'galeri pramuka, berita pramuka, warta kepramukaan, dokumentasi perkemahan, foto kegiatan pramuka, ekspedisi alam, bakti masyarakat')
@if($items->isEmpty() && $galleryItems->isEmpty()) @section('robots', 'noindex,follow') @endif
@section('meta')
@php
    $siteUrl = \App\Support\PublicSiteUrl::base();
    $collectionSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => 'Galeri dan Berita Kegiatan',
        'description' => 'Berita dan warta kegiatan ambalan (giat latihan, prestasi, bakti masyarakat, ekspedisi alam) serta foto dan video dokumentasi perkemahan dan kegiatan lapangan.',
        'url' => $siteUrl.'/galeri',
        'inLanguage' => 'id-ID',
        'hasPart' => $items->map(fn ($item) => [
            '@type' => 'Article',
            'headline' => $item->title,
            'datePublished' => $item->published_at?->toDateString(),
            'url' => $siteUrl.'/galeri/'.rawurlencode($item->slug),
        ])->values()->all(),
    ];
@endphp
<script type="application/ld+json">{!! Illuminate\Support\Js::encode($collectionSchema) !!}</script>
@endsection
@section('content')
<section class="page-head">
    <div class="container-public py-14 md:py-20">
        <h1 class="font-display max-w-3xl text-4xl font-medium leading-tight tracking-tight md:text-6xl">Galeri dan berita</h1>
        <p class="mt-4 max-w-2xl text-lg leading-8 text-ink-soft">Kabar terbaru dari lapangan, foto, dan video dokumentasi kegiatan dari tahun ke tahun.</p>
    </div>
</section>

<div class="container-public mt-8">
    <nav aria-label="Bagian halaman" class="flex flex-wrap gap-2">
        <a href="#berita" class="rounded-full bg-brand-tint px-4 py-2 text-sm font-semibold text-brand-deep transition-colors hover:bg-brand-soft">Berita dan warta</a>
        <a href="#galeri" class="rounded-full bg-brand-tint px-4 py-2 text-sm font-semibold text-brand-deep transition-colors hover:bg-brand-soft">Foto dan video</a>
    </nav>
</div>

<section id="berita" aria-labelledby="h-berita" class="scroll-mt-32">
    <div class="container-public mt-12"><h2 id="h-berita" class="font-display text-3xl font-medium tracking-tight sm:text-4xl">Berita dan warta</h2></div>
    <script id="berita-data" type="application/json">@json($newsData)</script>
    <div class="container-public mt-10 pb-6" x-data="beritaList(JSON.parse(document.getElementById('berita-data').textContent))">
        <div x-cloak x-show="items.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-surface p-12 text-center">
            <p class="text-lg font-bold">Belum ada warta yang diterbitkan.</p>
            <p class="mx-auto mt-2 max-w-md text-ink-soft">Berita dan pengumuman akan tampil di sini setelah ditulis oleh admin ambalan.</p>
        </div>
        <div x-cloak x-show="items.length > 0">
            <div class="flex flex-wrap gap-x-7 gap-y-2 border-b border-ink/15" role="group" aria-label="Filter kategori warta">
                @foreach($categories as $item)
                <button type="button" x-on:click="category=@js($item)" x-bind:aria-pressed="category===@js($item)"
                    x-bind:class="category===@js($item) ? 'border-ink text-ink' : 'border-transparent text-ink-soft hover:text-ink'"
                    class="-mb-px border-b-2 pb-3 text-sm font-semibold transition-colors">{{ $item }}</button>
                @endforeach
            </div>
            <p x-cloak x-show="list.length === 0" class="mt-10 rounded-2xl bg-surface p-10 text-center text-ink-soft">Belum ada warta di kategori ini.</p>
            <template x-if="lead">
                <div class="mt-10 grid gap-12 lg:grid-cols-[1.5fr_1fr]">
                    <article class="group relative">
                        <p class="text-sm font-semibold text-brand-deep" x-text="lead.category"></p>
                        <h3 class="mt-3 font-display text-4xl font-medium leading-[1.12] tracking-tight sm:text-5xl"><a x-bind:href="'/galeri/'+lead.slug" class="after:absolute after:inset-0 group-hover:text-brand-deep" x-text="lead.title"></a></h3>
                        <p class="mt-5 max-w-2xl text-lg leading-8 text-ink-soft" x-text="lead.excerpt"></p>
                        <p class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft"><time x-bind:datetime="lead.date" x-text="formatDate(lead.date)"></time><span x-text="lead.readingMinutes+' menit baca'"></span><span x-text="'Oleh '+lead.author"></span></p>
                        <span class="mt-6 inline-flex items-center gap-1.5 font-semibold underline decoration-2 decoration-brand underline-offset-4">Baca selengkapnya <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></span>
                    </article>
                    <ul x-show="side.length > 0" class="self-start border-b border-ink/20">
                        <template x-for="item in side" x-bind:key="item.slug"><li><a x-bind:href="'/galeri/'+item.slug" class="grid grid-cols-[3.6rem_1fr] gap-4 border-t border-ink/20 py-5 transition-colors hover:bg-brand-tint/70">
                            <span class="text-center leading-none"><span class="block font-display text-4xl" x-text="item.date ? String(Number(item.date.slice(8,10))) : ''"></span><span class="mt-1 block text-xs text-ink-soft" x-text="monthShort(item.date)"></span></span>
                            <span><span class="block text-sm font-semibold text-brand-deep" x-text="item.category"></span><span class="mt-0.5 block font-display text-xl leading-snug" x-text="item.title"></span></span>
                        </a></li></template>
                    </ul>
                </div>
            </template>
            <div x-cloak x-show="more.length > 0" class="mt-16">
                <h2 class="mb-6 font-display text-2xl font-medium">Warta sebelumnya</h2>
                <div class="grid gap-x-8 gap-y-10 md:grid-cols-2 lg:grid-cols-3">
                    <template x-for="item in more" x-bind:key="item.slug"><article class="group relative flex h-full flex-col border-t-2 border-ink pt-5">
                        <p class="text-sm font-semibold text-brand-deep" x-text="item.category"></p>
                        <h3 class="mt-2 font-display text-2xl font-medium leading-snug"><a x-bind:href="'/galeri/'+item.slug" class="after:absolute after:inset-0 group-hover:text-brand-deep" x-text="item.title"></a></h3>
                        <p class="mt-3 line-clamp-3 leading-7 text-ink-soft" x-text="item.excerpt"></p>
                        <p class="mt-auto flex flex-wrap gap-x-3 pt-5 text-sm text-ink-soft"><time x-bind:datetime="item.date" x-text="formatDate(item.date)"></time><span x-text="item.readingMinutes+' menit baca'"></span></p>
                    </article></template>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="galeri" aria-labelledby="h-galeri" class="scroll-mt-32 pb-6">
    <div class="container-public mt-16"><h2 id="h-galeri" class="font-display text-3xl font-medium tracking-tight sm:text-4xl">Foto dan video</h2></div>
    @if($galleryItems->isEmpty())<div class="container-public mt-10"><div class="rounded-2xl border border-dashed border-slate-300 bg-surface p-12 text-center">
        <p class="text-lg font-bold">Belum ada dokumentasi.</p><p class="mx-auto mt-2 max-w-md text-ink-soft">Foto dan video kegiatan akan tampil di sini setelah ditambahkan oleh admin ambalan.</p>
    </div></div>@else
    @php($gallerySpans = ['md:col-span-2 md:row-span-2', '', '', '', 'md:col-span-2', ''])
    <div class="container-public mt-10 grid auto-rows-[200px] gap-4 md:grid-cols-4">
        @foreach($galleryItems as $index => $item)
            <figure class="relative overflow-hidden rounded-2xl bg-brand-tint {{ $gallerySpans[$index % count($gallerySpans)] }}">
                @if($item['type'] === 'foto')<img src="{{ $item['url'] }}" alt="{{ $item['title'] }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                @else<a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Tonton: {{ $item['title'] }}" class="block h-full"><span class="absolute left-1/2 top-1/2 grid h-14 w-14 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink"><svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m8 5 12 7-12 7z"/></svg></span></a>@endif
                <figcaption class="absolute inset-x-0 bottom-0 bg-white/85 px-4 py-3 text-sm font-semibold">{{ $item['title'] }}</figcaption>
            </figure>
        @endforeach
    </div>@endif
</section>
@endsection
