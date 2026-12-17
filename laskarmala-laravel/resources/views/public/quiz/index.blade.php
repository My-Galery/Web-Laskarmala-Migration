@extends('layouts.public-pramuka49')

@section('document_title', 'Kuis Pramuka | Explore Pramuka49')
@section('seo_title', 'Kuis Pramuka | Explore Pramuka49')
@section('description', 'Pilih kuis pengetahuan Pramuka yang sudah diterbitkan oleh Pramuka49.')
@section('keywords', 'kuis Pramuka, pengetahuan Pramuka, Explore Pramuka49')
@section('canonical_url', \App\Support\PublicSiteUrl::base().route('explore.quiz.index', [], false))
@section('meta')
    @php($breadcrumb = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => \App\Support\PublicSiteUrl::base().'/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Explore', 'item' => \App\Support\PublicSiteUrl::base().route('explore.index', [], false)],
        ['@type' => 'ListItem', 'position' => 3, 'name' => 'Kuis Pramuka', 'item' => \App\Support\PublicSiteUrl::base().route('explore.quiz.index', [], false)],
    ]])
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($breadcrumb) !!}</script>
@endsection

@section('content')
<section class="page-head border-b border-brand-deep/15" aria-labelledby="quiz-list-title">
    <div class="container-public py-12 md:py-16">
        <a href="{{ route('explore.index') }}" class="text-sm font-semibold text-brand-deep underline decoration-brand underline-offset-4">← Kembali ke Explore</a>
        <p class="mt-8 text-xs font-bold uppercase tracking-[0.22em] text-brand-deep">Latihan pengetahuan</p>
        <h1 id="quiz-list-title" class="font-display mt-3 text-4xl font-medium tracking-tight sm:text-5xl">Kuis Pramuka</h1>
        <p class="mt-4 max-w-2xl text-lg leading-8 text-ink-soft">Pilih kuis yang tersedia, jawab sesuai pemahamanmu, lalu lihat hasil dan pembahasannya.</p>
    </div>
</section>

<section class="container-public py-12 md:py-16" aria-labelledby="quiz-available-title">
    <h2 id="quiz-available-title" class="sr-only">Kuis yang tersedia</h2>
    @if($quizzes->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-surface px-6 py-12 text-center sm:px-12">
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand-tint text-brand-deep" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 5h11v15H5V5h3Z"/><path d="M9 3h5v4H9zM8 11h8M8 15h5"/></svg></span>
            <h2 class="mt-5 text-xl font-bold">Belum ada kuis yang diterbitkan</h2>
            <p class="mx-auto mt-2 max-w-lg leading-7 text-ink-soft">Kuis akan muncul setelah materi disiapkan dan diterbitkan. Silakan kembali lagi nanti atau jelajahi materi Pramuka yang tersedia.</p>
            <a href="{{ route('explore.index') }}" class="btn btn-primary mt-6 inline-flex">Kembali ke Explore</a>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2">
            @foreach($quizzes as $item)
                <article class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase tracking-wide text-brand-deep">
                        <span>Kuis Pramuka</span><span aria-hidden="true">·</span><span>{{ $item['release']->version_label }}</span>
                    </div>
                    <h2 class="font-display mt-4 text-2xl font-medium leading-snug">{{ $item['release']->title }}</h2>
                    <p class="mt-3 leading-7 text-ink-soft">Latihan pengetahuan Pramuka dari {{ $item['module']->name }}. Jawaban dan hasil akan diperiksa oleh server.</p>
                    @if($item['categories']->isNotEmpty())
                        <div class="mt-5 flex flex-wrap gap-2" aria-label="Kategori kuis">
                            @foreach($item['categories'] as $category)<span class="rounded-full bg-surface px-3 py-1 text-xs font-semibold text-ink-soft">{{ $category }}</span>@endforeach
                        </div>
                    @endif
                    <div class="mt-auto flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-6 mt-6">
                        <span class="text-sm text-ink-soft">{{ $item['question_count'] }} soal</span>
                        <a href="{{ route('explore.quiz.start', $item['release']->id) }}" class="btn btn-primary">Mulai kuis <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
