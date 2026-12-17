@extends('layouts.public-pramuka49')

@section('document_title', 'Hasil '.$quiz->title.' | Kuis Pramuka')
@section('seo_title', 'Hasil kuis | Explore Pramuka49')
@section('description', 'Hasil pengerjaan kuis '.$quiz->title.' di Explore Pramuka49.')
@section('robots', 'noindex,nofollow')
@section('canonical_url', \App\Support\PublicSiteUrl::base().route('explore.quiz.start', $quiz->id, false))

@section('content')
<section class="container-public py-10 md:py-14">
    <a href="{{ route('explore.quiz.index') }}" class="text-sm font-semibold text-brand-deep underline decoration-brand underline-offset-4">← Daftar kuis</a>
    <div class="mx-auto mt-8 max-w-3xl" data-explore-quiz-result data-release-id="{{ $quiz->id }}" data-daily-date="{{ $dailyDate ?? '' }}">
        <header class="rounded-2xl border border-brand-deep/15 bg-brand-tint p-6 sm:p-9">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Hasil {{ $quiz->version_label }}</p>
            <h1 class="font-display mt-3 text-3xl font-medium sm:text-4xl">{{ $quiz->title }}</h1>
            <div class="mt-7 grid grid-cols-2 gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-white p-4"><p class="text-sm text-ink-soft">Nilai</p><p class="font-display mt-1 text-3xl font-medium">{{ $score }}<span class="text-lg">/100</span></p></div>
                <div class="rounded-xl bg-white p-4"><p class="text-sm text-ink-soft">Benar</p><p class="font-display mt-1 text-3xl font-medium">{{ $correct_count }}<span class="text-lg">/{{ $details->count() }}</span></p></div>
                <div class="col-span-2 rounded-xl bg-white p-4 sm:col-span-1"><p class="text-sm text-ink-soft">Salah atau kosong</p><p class="font-display mt-1 text-3xl font-medium">{{ $incorrect_count }}<span class="text-lg">/{{ $details->count() }}</span></p></div>
            </div>
            <p class="mt-5 leading-7">@if($score === 100) Hebat, semua jawabanmu tepat! @elseif($score >= 70) Bagus, pemahamanmu sudah kuat. @elseif($score > 0) Terus berlatih dan pelajari pembahasannya. @else Coba pelajari kembali materi lalu ulangi kuis. @endif</p>
            @if($unanswered_count > 0)<p class="mt-2 text-sm text-ink-soft">{{ $unanswered_count }} soal tidak dijawab dan dihitung salah.</p>@endif
        </header>

        <section class="mt-10" aria-labelledby="review-title">
            <h2 id="review-title" class="font-display text-2xl font-medium">Pembahasan</h2>
            <ol class="mt-5 space-y-4">
                @foreach($details as $index => $item)
                    <li class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div class="flex items-start gap-3">
                            <span @class(['grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-bold', 'bg-emerald-100 text-emerald-800' => $item['is_correct'], 'bg-rose-100 text-rose-800' => ! $item['is_correct']]) aria-label="{{ $item['is_correct'] ? 'Benar' : 'Salah' }}">{{ $index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <h3 class="font-semibold leading-7">{{ $item['question']->prompt }}</h3>
                                <p class="mt-3 text-sm text-ink-soft">Jawabanmu: <span class="font-semibold text-ink">{{ $item['selected']?->label ?? 'Tidak dijawab' }}</span></p>
                                <p class="mt-1 text-sm text-ink-soft">Jawaban benar: <span class="font-semibold text-emerald-800">{{ $item['correct']?->label ?? 'Belum tersedia' }}</span></p>
                                @if(filled($item['question']->explanation))<p class="mt-4 rounded-xl bg-surface p-4 text-sm leading-6"><span class="font-bold">Pembahasan.</span> {{ $item['question']->explanation }}</p>@endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('explore.quiz.start', $quiz->id) }}" class="btn btn-primary">Ulangi kuis</a>
            <a href="{{ route('explore.quiz.index') }}" class="btn btn-soft">Pilih kuis lain</a>
            <a href="{{ route('explore.index') }}" class="btn btn-soft">Kembali ke Explore</a>
        </div>
    </div>
</section>
@endsection
