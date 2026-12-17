@extends('layouts.public-pramuka49')

@section('document_title', 'Tantangan Hari Ini | Explore Pramuka49')
@section('seo_title', 'Tantangan Hari Ini | Explore Pramuka49')
@section('description', 'Coba aktivitas belajar Pramuka pilihan hari ini di Explore Pramuka49.')
@section('canonical_url', \App\Support\PublicSiteUrl::base().route('explore.challenge.index', [], false))
@section('og_type', 'website')
@section('meta')
    @php($crumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Beranda','item'=>\App\Support\PublicSiteUrl::base().'/'],['@type'=>'ListItem','position'=>2,'name'=>'Explore','item'=>\App\Support\PublicSiteUrl::base().route('explore.index', [], false)],['@type'=>'ListItem','position'=>3,'name'=>'Tantangan Hari Ini','item'=>\App\Support\PublicSiteUrl::base().route('explore.challenge.index', [], false)]]])
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($crumb) !!}</script>
@endsection

@section('content')
<section class="border-b border-brand-deep/15 bg-surface"><div class="container-public py-12 md:py-16">
    <a href="{{ route('explore.index') }}" class="text-sm font-semibold text-brand-deep underline underline-offset-4">← Kembali ke Explore</a>
    <p class="mt-7 text-xs font-bold uppercase tracking-[0.22em] text-brand-deep">Belajar satu langkah hari ini</p>
    <h1 class="font-display mt-3 text-4xl font-medium tracking-tight md:text-5xl">Tantangan Hari Ini</h1>
    <p class="mt-4 max-w-3xl text-lg leading-8 text-ink-soft">Aktivitas dipilih dari materi Explore yang telah diterbitkan. Tanggal mengikuti waktu Jakarta: <time datetime="{{ $today }}">{{ \Carbon\CarbonImmutable::parse($today)->locale('id')->translatedFormat('j F Y') }}</time>.</p>
</div></section>
<main class="container-public py-10 md:py-14" @if($challenge) data-daily-challenge data-challenge-id="{{ $challenge['id'] }}" data-challenge-date="{{ $today }}" data-challenge-type="{{ $challenge['type'] }}" @endif>
    @if(! $challenge)
        <section class="rounded-2xl border border-dashed border-slate-300 bg-surface p-8 text-center sm:p-12"><h2 class="font-display text-2xl font-medium">Tantangan belum tersedia</h2><p class="mx-auto mt-3 max-w-xl leading-7 text-ink-soft">Belum ada materi Kuis atau Semaphore yang aktif dan telah diterbitkan untuk dijadikan tantangan.</p></section>
    @else
        <article class="mx-auto max-w-3xl rounded-2xl border border-brand-deep/15 bg-white p-6 shadow-sm md:p-9">
            <div class="flex flex-wrap items-center justify-between gap-3"><span class="rounded-full bg-brand-tint px-3 py-1 text-sm font-semibold text-brand-deep">{{ $challenge['category'] }}</span><span class="text-sm font-semibold text-ink-soft">{{ $challenge['version'] }}</span></div>
            <h2 class="font-display mt-6 text-3xl font-medium">{{ $challenge['title'] }}</h2><p class="mt-3 leading-7 text-ink-soft">{{ $challenge['description'] }}</p>
            <div class="mt-6 rounded-xl bg-surface p-5"><h3 class="font-semibold">Petunjuk</h3><p class="mt-2 leading-7 text-ink-soft">{{ $challenge['instruction'] }}</p></div>
            <p class="mt-5 hidden rounded-xl bg-emerald-50 p-4 font-semibold text-emerald-900" data-challenge-verified role="status">Tantangan hari ini selesai berdasarkan hasil yang diperiksa server.</p>
            <a class="btn btn-primary mt-6 flex min-h-12 w-full items-center justify-center gap-2 text-center sm:w-auto" href="{{ $challenge['href'] }}">Mulai tantangan <span aria-hidden="true">→</span></a>
            <p class="mt-4 text-sm text-ink-soft">Catatan aktivitas tersimpan di browser ini saja. Hasil kuis dan jawaban semaphore diperiksa server, tanpa sinkronisasi antarperangkat.</p>
            <p class="mt-2 hidden text-sm font-semibold text-amber-950" data-challenge-storage role="status"></p>
        </article>
    @endif
</main>
@endsection
