@extends('layouts.public-pramuka49')

@section('document_title', 'Checklist Keterampilan Pramuka | Explore Pramuka49')
@section('seo_title', 'Checklist Keterampilan Pramuka | Explore Pramuka49')
@section('description', 'Pelajari keterampilan Pramuka Penegak dan tandai kemajuan belajar di browser yang sedang kamu gunakan.')
@section('canonical_url', \App\Support\PublicSiteUrl::base().route('explore.checklist.index', [], false))
@section('og_type', 'website')
@section('meta')
    @php($breadcrumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Beranda','item'=>\App\Support\PublicSiteUrl::base().'/'],['@type'=>'ListItem','position'=>2,'name'=>'Explore','item'=>\App\Support\PublicSiteUrl::base().route('explore.index', [], false)],['@type'=>'ListItem','position'=>3,'name'=>'Checklist Keterampilan','item'=>\App\Support\PublicSiteUrl::base().route('explore.checklist.index', [], false)]]])
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($breadcrumb) !!}</script>
@endsection

@section('content')
<section class="border-b border-brand-deep/15 bg-surface" aria-labelledby="checklist-title">
    <div class="container-public py-12 md:py-16">
        <a href="{{ route('explore.index') }}" class="text-sm font-semibold text-brand-deep underline underline-offset-4">← Kembali ke Explore</a>
        <p class="mt-7 text-xs font-bold uppercase tracking-[0.22em] text-brand-deep">Belajar setahap demi setahap</p>
        <h1 id="checklist-title" class="font-display mt-3 text-4xl font-medium tracking-tight md:text-5xl">Checklist Keterampilan Pramuka</h1>
        <p class="mt-4 max-w-3xl text-lg leading-8 text-ink-soft">Gunakan daftar ini untuk menandai materi yang sudah kamu pelajari. Tanda tersimpan hanya di browser dan perangkat ini; checklist bukan tanda kecakapan atau sertifikasi.</p>
        @if($release)<p class="mt-4 inline-flex rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-soft">Materi {{ $release->version_label }}</p>@endif
    </div>
</section>

<main class="container-public py-10 md:py-14" @if($release) id="checklist-app" data-checklist-app data-module-id="{{ $module->id }}" data-release-id="{{ $release->id }}" data-challenge-key="{{ $challengeKey }}" data-challenge-date="{{ $challengeDate }}" @endif>
    @if($items->isEmpty())
        <section class="rounded-2xl border border-dashed border-slate-300 bg-surface p-8 text-center sm:p-12">
            <h2 class="font-display text-2xl font-medium">Materi checklist belum tersedia</h2>
            <p class="mx-auto mt-3 max-w-xl leading-7 text-ink-soft">Belum ada checklist keterampilan yang diterbitkan. Materi akan muncul di sini setelah disiapkan dan dipublikasikan.</p>
        </section>
    @else
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8" aria-labelledby="progress-title">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Progres di browser ini</p><h2 id="progress-title" class="font-display mt-2 text-2xl font-medium">Perjalanan belajarmu</h2></div>
                <button type="button" data-checklist-reset class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-ink hover:bg-surface">Atur ulang progres versi ini</button>
            </div>
            <p class="mt-4 text-lg font-semibold" data-checklist-summary role="status" aria-live="polite">0 dari {{ $items->count() }} keterampilan selesai (0%).</p>
            <div class="mt-3 h-3 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progres seluruh keterampilan" aria-valuemin="0" aria-valuemax="{{ $items->count() }}" aria-valuenow="0" data-checklist-progressbar><div data-checklist-bar class="h-full rounded-full bg-brand-deep" style="width:0%"></div></div>
            <p class="mt-3 text-sm leading-6 text-ink-soft" data-checklist-storage aria-live="polite">Progres tersimpan di browser ini saja.</p>
            <p class="mt-2 hidden rounded-lg bg-amber-50 p-3 text-sm leading-6 text-amber-900" data-checklist-version-notice role="status">Materi versi baru tersedia. Progres dari versi sebelumnya tetap tersimpan terpisah di browser ini; item baru dimulai tanpa tanda selesai.</p>
        </section>

        <nav class="mt-8" aria-label="Kategori keterampilan">
            <h2 class="font-display text-xl font-medium">Kategori</h2>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach($groups as $group)<li><a class="inline-flex min-h-11 items-center rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-surface" href="#checklist-category-{{ $loop->index }}">{{ $group['name'] }}</a></li>@endforeach
            </ul>
        </nav>

        <div class="mt-8 space-y-8">
            @foreach($groups as $group)
                <section id="checklist-category-{{ $loop->index }}" data-checklist-category="{{ $group['key'] }}" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8" aria-labelledby="checklist-category-title-{{ $loop->index }}">
                    <div class="flex flex-wrap items-end justify-between gap-3 border-b border-slate-100 pb-4">
                        <div><h2 id="checklist-category-title-{{ $loop->index }}" class="font-display text-2xl font-medium">{{ $group['name'] }}</h2><p class="mt-1 text-sm text-ink-soft" data-category-progress="{{ $group['key'] }}">0 dari {{ $group['items']->count() }} selesai</p></div>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach($group['items'] as $item)
                            <li id="checklist-item-{{ \Illuminate\Support\Str::slug($item->content_key) }}" class="py-5" data-checklist-item-row>
                                <div class="flex items-start gap-4">
                                    <input id="checklist-{{ $item->id }}" type="checkbox" data-checklist-item value="{{ $item->content_key }}" data-category-key="{{ $group['key'] }}" class="mt-1 h-6 w-6 shrink-0 rounded border-slate-400 text-brand-deep focus:ring-brand-deep">
                                    <div class="min-w-0 flex-1">
                                        <label for="checklist-{{ $item->id }}" class="block cursor-pointer text-lg font-bold">{{ $item->title }}</label>
                                        <p class="mt-2 leading-7 text-ink-soft">{{ $item->description }}</p>
                                        @if($item->learning_objective)<p class="mt-3 text-sm leading-6"><strong>Tujuan:</strong> {{ $item->learning_objective }}</p>@endif
                                        @if($item->instruction)<details class="mt-3 rounded-xl bg-surface p-4"><summary class="cursor-pointer font-semibold">Panduan singkat</summary><p class="mt-2 whitespace-pre-line text-sm leading-6 text-ink-soft">{{ $item->instruction }}</p></details>@endif
                                        <p class="mt-3 text-sm leading-6"><strong>Sudah dikuasai jika:</strong> {{ $item->mastery_criteria }}</p>
                                        <p class="mt-2 hidden text-sm font-semibold text-green-800" data-checklist-done-label>Ditandai selesai</p>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</main>
@endsection
