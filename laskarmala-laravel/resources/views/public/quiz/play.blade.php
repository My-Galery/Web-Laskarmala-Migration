@extends('layouts.public-pramuka49')

@section('document_title', $quiz->title.' | Kuis Pramuka')
@section('seo_title', $quiz->title.' | Kuis Pramuka Pramuka49')
@section('description', 'Kerjakan kuis '.$quiz->title.' pada Explore Pramuka49.')
@section('robots', 'noindex,follow')
@section('canonical_url', \App\Support\PublicSiteUrl::base().route('explore.quiz.start', $quiz->id, false))
@section('meta')
    @php($breadcrumb = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => \App\Support\PublicSiteUrl::base().'/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Explore', 'item' => \App\Support\PublicSiteUrl::base().route('explore.index', [], false)],
        ['@type' => 'ListItem', 'position' => 3, 'name' => 'Kuis Pramuka', 'item' => \App\Support\PublicSiteUrl::base().route('explore.quiz.index', [], false)],
        ['@type' => 'ListItem', 'position' => 4, 'name' => $quiz->title, 'item' => \App\Support\PublicSiteUrl::base().route('explore.quiz.start', $quiz->id, false)],
    ]])
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($breadcrumb) !!}</script>
@endsection

@section('content')
<section class="container-public py-8 md:py-12">
    <a href="{{ route('explore.quiz.index') }}" class="text-sm font-semibold text-brand-deep underline decoration-brand underline-offset-4">← Daftar kuis</a>
    <div class="mt-6 flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
        <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">{{ $quiz->version_label }} · {{ $quiz->quizQuestions->count() }} soal</p><h1 class="font-display mt-2 text-3xl font-medium tracking-tight sm:text-4xl">{{ $quiz->title }}</h1></div>
        <a href="{{ route('explore.index') }}" class="text-sm font-semibold text-ink-soft hover:text-brand-deep">Explore</a>
    </div>

    <form id="quiz-form" class="mx-auto mt-8 max-w-3xl" method="POST" action="{{ route('explore.quiz.submit', $quiz->id) }}" data-quiz-form data-question-count="{{ $quiz->quizQuestions->count() }}">
        @csrf
        @if($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">{{ $errors->first() }} Silakan periksa pilihanmu dan coba lagi.</div>
        @endif

        <div class="mb-6 rounded-2xl bg-surface p-4 sm:p-5">
            <div class="flex items-center justify-between gap-4"><span class="text-sm font-semibold">Progres</span><span data-progress-label class="text-sm text-ink-soft">{{ $quiz->quizQuestions->count() }} soal</span></div>
            <progress data-progress class="mt-3 h-2 w-full overflow-hidden rounded-full accent-brand-deep" value="0" max="{{ $quiz->quizQuestions->count() }}" aria-label="Progres jawaban"></progress>
            <nav data-question-navigation hidden class="mt-4 flex flex-wrap gap-2" aria-label="Navigasi soal">
                @foreach($quiz->quizQuestions as $index => $question)
                    <button type="button" data-question-jump="{{ $index }}" class="grid h-10 w-10 place-items-center rounded-lg border border-slate-300 bg-white text-sm font-semibold" aria-label="Ke soal {{ $index + 1 }}">{{ $index + 1 }}</button>
                @endforeach
            </nav>
        </div>

        <div class="space-y-5">
            @foreach($quiz->quizQuestions as $index => $question)
                <fieldset data-question-panel="{{ $index }}" class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-8">
                    <legend class="w-full"><span class="text-xs font-bold uppercase tracking-wide text-brand-deep">Soal {{ $index + 1 }} dari {{ $quiz->quizQuestions->count() }}</span><span class="font-display mt-3 block text-xl font-medium leading-relaxed sm:text-2xl">{{ $question->prompt }}</span></legend>
                    <div class="mt-6 grid gap-3">
                        @foreach($question->options as $option)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-brand-deep has-[:checked]:border-brand-deep has-[:checked]:bg-brand-tint">
                                <input class="mt-1 h-4 w-4 accent-brand-deep" type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" data-answer-question="{{ $index }}">
                                <span class="leading-6">{{ $option->label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <div data-step-controls hidden class="flex gap-2">
                <button type="button" data-previous class="btn btn-soft">Sebelumnya</button>
                <button type="button" data-next class="btn btn-soft">Berikutnya</button>
            </div>
            <button type="submit" class="btn btn-primary ml-auto">Akhiri dan lihat hasil</button>
        </div>
        <p class="mt-4 text-sm leading-6 text-ink-soft">Kamu dapat mengakhiri kuis dengan jawaban yang belum lengkap. Jawaban yang kosong dihitung sebagai salah.</p>
    </form>
</section>

<script>
(() => {
    const form = document.querySelector('[data-quiz-form]');
    if (!form) return;
    const panels = [...form.querySelectorAll('[data-question-panel]')];
    const nav = form.querySelector('[data-question-navigation]');
    const controls = form.querySelector('[data-step-controls]');
    const progress = form.querySelector('[data-progress]');
    const progressLabel = form.querySelector('[data-progress-label]');
    let current = 0;
    const answered = () => form.querySelectorAll('input[type="radio"]:checked').length;
    const update = () => {
        panels.forEach((panel, index) => { panel.hidden = index !== current; });
        form.querySelectorAll('[data-question-jump]').forEach((button, index) => {
            button.setAttribute('aria-current', index === current ? 'step' : 'false');
            button.classList.toggle('bg-brand-deep', index === current);
            button.classList.toggle('text-white', index === current);
            button.classList.toggle('border-brand-deep', index === current);
            button.classList.toggle('ring-2', index === current);
            button.classList.toggle('ring-brand/40', index === current);
        });
        progress.value = current + 1;
        progressLabel.textContent = `Soal ${current + 1} dari ${panels.length} · ${answered()} dijawab`;
        form.querySelector('[data-previous]').disabled = current === 0;
        form.querySelector('[data-next]').disabled = current === panels.length - 1;
    };
    nav.hidden = false;
    controls.hidden = false;
    form.querySelectorAll('[data-question-jump]').forEach(button => button.addEventListener('click', () => {
        current = Number(button.dataset.questionJump); update();
    }));
    form.querySelector('[data-previous]').addEventListener('click', () => { current = Math.max(0, current - 1); update(); });
    form.querySelector('[data-next]').addEventListener('click', () => { current = Math.min(panels.length - 1, current + 1); update(); });
    form.addEventListener('change', event => {
        if (event.target.matches('input[type="radio"]')) {
            const button = form.querySelector(`[data-question-jump="${event.target.dataset.answerQuestion}"]`);
            button?.classList.add('border-brand-deep');
            update();
        }
    });
    form.addEventListener('submit', event => {
        const unanswered = panels.length - answered();
        if (unanswered > 0 && !window.confirm(`Masih ada ${unanswered} soal yang belum dijawab. Akhiri kuis sekarang? Soal kosong dihitung salah.`)) {
            event.preventDefault();
        }
    });
    update();
})();
</script>
@endsection
