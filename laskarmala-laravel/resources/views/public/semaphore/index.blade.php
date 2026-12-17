@extends('layouts.public-pramuka49')

@section('document_title', 'Simulator Semaphore | Explore Pramuka49')
@section('seo_title', 'Simulator Semaphore | Explore Pramuka49')
@section('description', 'Pelajari dan latih alfabet semaphore Pramuka melalui simulator interaktif dari Pramuka49.')
@section('canonical_url', \App\Support\PublicSiteUrl::base().route('explore.semaphore.index', [], false))
@section('og_type', 'website')
@section('meta')
    @php($crumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Beranda','item'=>url('/')],['@type'=>'ListItem','position'=>2,'name'=>'Explore','item'=>route('explore.index')],['@type'=>'ListItem','position'=>3,'name'=>'Simulator Semaphore','item'=>route('explore.semaphore.index')]]])
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($crumb) !!}</script>
@endsection

@section('content')
<section class="border-b border-brand-deep/15 bg-surface"><div class="container-public py-10 md:py-14">
    <a href="{{ route('explore.index') }}" class="text-sm font-semibold text-brand-deep underline underline-offset-4">← Kembali ke Explore</a>
    <p class="mt-6 text-xs font-bold uppercase tracking-[0.22em] text-brand-deep">Belajar isyarat Pramuka</p>
    <h1 class="font-display mt-3 text-4xl font-medium tracking-tight md:text-5xl">Simulator Semaphore</h1>
    <p class="mt-4 max-w-3xl text-lg leading-8 text-ink-soft">Semaphore menyampaikan pesan dengan dua bendera yang diarahkan ke posisi tertentu. Gambar menghadap ke arahmu: tangan kanan tubuh berada di kiri layar, sedangkan tangan kiri tubuh berada di kanan layar.</p>
    @if($release)<p class="mt-4 inline-flex rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink-soft">Materi {{ $release->version_label }}</p>@endif
</div></section>
<main class="container-public space-y-8 py-8 md:space-y-10 md:py-12">
    @php($releaseQuery = $release ? ['release' => $release->id] : [])
    <nav class="mx-auto grid max-w-2xl grid-cols-2 gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Mode Simulator Semaphore">
        <a href="{{ route('explore.semaphore.index', array_merge($releaseQuery, ['mode' => 'belajar'])) }}" @if($mode === 'belajar') aria-current="page" @endif class="min-h-12 rounded-xl px-4 py-3 text-center text-sm font-bold {{ $mode === 'belajar' ? 'bg-brand-deep text-white' : 'text-ink-soft hover:bg-surface hover:text-ink' }}">Belajar</a>
        <a href="{{ route('explore.semaphore.index', array_merge($releaseQuery, ['mode' => 'latihan'])) }}" @if($mode === 'latihan') aria-current="page" @endif class="min-h-12 rounded-xl px-4 py-3 text-center text-sm font-bold {{ $mode === 'latihan' ? 'bg-brand-deep text-white' : 'text-ink-soft hover:bg-surface hover:text-ink' }}">Latihan</a>
    </nav>

    @if($mode === 'belajar')
        <section data-semaphore-study data-selected="{{ $selected }}" class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="cara-baca">
                <h2 id="cara-baca" class="font-display text-2xl font-medium">Cara membaca posisi</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <span class="inline-flex items-center gap-2 text-sm"><span class="size-3 rounded-full bg-blue-600" aria-hidden="true"></span><strong>Tangan kanan</strong> · kiri layar</span>
                    <span class="inline-flex items-center gap-2 text-sm"><span class="size-3 rounded-full bg-red-600" aria-hidden="true"></span><strong>Tangan kiri</strong> · kanan layar</span>
                </div>
            </section>

            <section class="grid gap-6 lg:grid-cols-[0.85fr_1.15fr]" aria-labelledby="katalog-title">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Materi Semaphore</p><h2 id="katalog-title" class="font-display mt-2 text-2xl font-medium">Pilih karakter</h2>
                    @php($selectedItem = collect($catalogItems)->firstWhere('symbol', $selected))
                    <div class="semaphore-picker mt-5" data-semaphore-picker>
                        <span id="semaphore-character-label" class="mb-2 block text-sm font-semibold">Pilih karakter</span>
                        <button id="semaphore-character-trigger" type="button" data-semaphore-picker-trigger aria-haspopup="dialog" aria-expanded="false" aria-controls="semaphore-character-panel" class="semaphore-picker-trigger w-full" aria-labelledby="semaphore-character-label semaphore-current-symbol semaphore-current-kind">
                            <span class="semaphore-picker-current"><span id="semaphore-current-symbol" data-semaphore-current-symbol>{{ $selected }}</span><span class="semaphore-picker-current-copy"><span data-semaphore-current-kind>{{ $selectedItem['kind'] === 'angka' ? 'Angka' : 'Huruf' }}</span><span class="semaphore-picker-current-hint">{{ $selectedItem['kind'] === 'angka' ? 'Pilih angka' : 'Pilih alfabet' }}</span></span></span>
                            <svg class="semaphore-picker-chevron" data-semaphore-picker-chevron viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <div class="semaphore-picker-backdrop" data-semaphore-picker-backdrop hidden></div>
                        <div id="semaphore-character-panel" class="semaphore-picker-panel" data-semaphore-picker-panel role="dialog" aria-labelledby="semaphore-picker-title" aria-modal="false" hidden>
                            <div class="semaphore-picker-heading">
                                <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-brand-deep">Katalog Semaphore</p><h3 id="semaphore-picker-title" class="mt-1 text-lg font-bold">Pilih karakter</h3></div>
                                <button type="button" data-semaphore-picker-close class="semaphore-picker-close" aria-label="Tutup pilihan karakter">×</button>
                            </div>
                            <div class="semaphore-picker-groups" role="group" aria-label="Kategori karakter">
                                <button type="button" data-semaphore-group-switch="alfabet" aria-pressed="true" class="semaphore-picker-group">Alfabet <span>A–Z</span></button>
                                <button type="button" data-semaphore-group-switch="angka" aria-pressed="false" class="semaphore-picker-group">Angka <span>0–9</span></button>
                            </div>
                            <div class="semaphore-picker-options" data-semaphore-picker-options aria-label="Pilihan karakter">
                                @foreach($catalogItems as $item)
                                    <button type="button" data-semaphore-choice="{{ $item['symbol'] }}" data-group="{{ $item['group'] }}" aria-pressed="{{ $item['symbol'] === $selected ? 'true' : 'false' }}" aria-label="{{ $item['kind'] === 'angka' ? 'Angka' : 'Huruf' }} {{ $item['symbol'] }}" class="semaphore-picker-option">
                                        <span class="semaphore-picker-option-symbol" aria-hidden="true">{{ $item['symbol'] }}</span><span class="semaphore-picker-option-kind" aria-hidden="true">{{ $item['kind'] === 'angka' ? 'Angka' : 'Huruf' }}</span>
                                    </button>
                                @endforeach
                            </div>
                            <p class="semaphore-picker-help">Gunakan tombol panah untuk berpindah pilihan, lalu Enter untuk memilih.</p>
                        </div>
                    </div>
                    <p data-semaphore-selection-status class="sr-only" role="status" aria-live="polite"></p>
                    <p class="mt-3 text-sm leading-6 text-ink-soft">Pose dan penjelasan berubah langsung saat pilihan diganti. Tanda angka mengawali rangkaian digit; A–I mewakili 1–9 dan K mewakili 0.</p>
                    <div class="mt-5 flex gap-3"><button type="button" data-semaphore-previous class="btn btn-secondary min-h-11 flex-1">← Sebelumnya</button><button type="button" data-semaphore-next class="btn btn-primary min-h-11 flex-1">Berikutnya →</button></div>
                </div>
                <div class="space-y-4">
                    @foreach($catalogItems as $item)
                        <article data-semaphore-card="{{ $item['symbol'] }}" data-group="{{ $item['group'] }}" @if($item['symbol'] !== $selected) hidden @endif class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="karakter-{{ $item['symbol'] }}">
                            <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">{{ $item['kind'] === 'angka' ? 'Angka terpilih' : 'Huruf terpilih' }}</p><h2 id="karakter-{{ $item['symbol'] }}" class="font-display mt-2 text-3xl font-medium">{{ $item['title'] }}</h2></div><span class="rounded-full bg-brand-tint px-3 py-2 text-sm font-semibold text-brand-deep" data-semaphore-position>{{ $item['groupIndex'] + 1 }} / {{ $item['groupTotal'] }}</span></div>
                            <div class="mt-4 rounded-xl bg-surface p-3 sm:p-5"><x-public.semaphore-pose :pose="$item['pose']" :label="'Posisi Semaphore untuk '.$item['title']" /></div>
                            <p class="mt-4 leading-7 text-ink-soft">{{ $item['explanation'] }}</p>
                            @if(isset($item['equivalent']))<p class="mt-2 text-sm font-semibold text-ink">Setelah tanda angka, posenya sama dengan huruf {{ $item['equivalent'] }}.</p>@endif
                            @if(!empty($item['example']))<p class="mt-3 text-sm text-ink-soft">Contoh pada materi rilis aktif: <strong>{{ $item['example'] }}</strong></p>@endif
                        </article>
                    @endforeach
                </div>
            </section>

            @php($specialSignals = ['NUM', 'ALPHA', 'ANNUL'])
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="tanda-khusus">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Panduan isyarat</p><h2 id="tanda-khusus" class="font-display mt-2 text-2xl font-medium">Tanda Khusus Semaphore</h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($specialSignals as $signal)
                        @php($signalEntry = \App\Support\SemaphoreAlphabet::catalogEntry($signal))
                        <article class="rounded-xl border border-slate-200 bg-surface p-4"><x-public.semaphore-pose :pose="$signalEntry['pose']" :label="$signalEntry['title'].' Semaphore'" /><h3 class="mt-3 text-lg font-bold">{{ $signalEntry['title'] }}</h3><p class="mt-1 text-sm leading-6 text-ink-soft">{{ $signalEntry['explanation'] }}</p></article>
                    @endforeach
                </div>
            </section>
        </section>
    @else
        <section class="mx-auto max-w-4xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="latihan-title">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-brand-deep">Mode latihan @if($release) · {{ $release->version_label }} @endif</p><h2 id="latihan-title" class="font-display mt-2 text-2xl font-medium">Kenali pose Semaphore</h2><p class="mt-2 leading-7 text-ink-soft">Pilih cakupan soal. Pose menggunakan peta yang sama dengan materi belajar, dan jawaban diperiksa server.</p>
            @if(request()->boolean('tantangan'))
                <p class="mt-3 rounded-xl bg-brand-tint p-4 text-sm leading-6 text-brand-deep">Tantangan hari ini: jawab pose huruf ini untuk mencatat hasil yang diperiksa server.</p>
            @else
                <form method="GET" action="{{ route('explore.semaphore.index') }}" class="mt-5 flex flex-wrap items-end gap-3">@if($release)<input type="hidden" name="release" value="{{ $release->id }}">@endif<input type="hidden" name="mode" value="latihan"><div class="min-w-[12rem] flex-1"><label for="semaphore-practice-kind" class="block text-sm font-semibold">Cakupan soal</label><select id="semaphore-practice-kind" name="jenis" class="mt-2 min-h-12 w-full rounded-xl border-2 border-slate-300 bg-white px-4 py-3 text-base font-semibold focus:border-brand-deep focus:ring-brand-deep"><option value="alfabet" @selected($practiceMode === 'alfabet')>Alfabet A–Z</option><option value="angka" @selected($practiceMode === 'angka')>Angka 0–9</option><option value="campuran" @selected($practiceMode === 'campuran')>Campuran A–Z dan 0–9</option></select></div><button class="btn btn-secondary min-h-12">Soal baru</button></form>
            @endif
            @if($errors->any())<div class="mt-4 rounded-xl bg-amber-50 p-4 text-sm font-semibold text-amber-950" role="alert">{{ $errors->first() }}</div>@endif
            @if(isset($feedback))<div role="status" class="mt-5 rounded-xl p-4 font-semibold {{ $feedbackCorrect ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-900' }}">{{ $feedback }}</div><span class="hidden" data-explore-semaphore-result data-release-id="{{ $practiceResult['release_id'] }}" data-letter="{{ $practiceResult['letter'] ?? '' }}" data-correct="{{ $practiceResult['correct'] ? 'true' : 'false' }}" data-daily-date="{{ $practiceResult['daily_date'] ?? '' }}"></span>@endif
            @if($challenge && $practicePose)
                <form method="POST" action="{{ route('explore.semaphore.practice') }}" class="mt-5 grid gap-5 md:grid-cols-[minmax(0,1fr)_minmax(16rem,0.8fr)] md:items-center">@csrf<input type="hidden" name="challenge" value="{{ $challenge }}"><input type="hidden" name="jenis" value="{{ $practiceMode }}"><div class="rounded-xl bg-surface p-3 sm:p-5"><x-public.semaphore-pose :pose="$practicePose" label="Pose Semaphore untuk ditebak" /></div><fieldset><legend class="text-base font-semibold">Apa karakter pada pose ini?</legend><div class="mt-3 grid grid-cols-2 gap-3">@foreach($practiceOptions as $option)<label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border border-slate-300 px-4 py-3 font-bold hover:border-brand-deep hover:bg-surface"><input type="radio" name="guess" value="{{ $option }}" required class="h-5 w-5 border-slate-400 text-brand-deep focus:ring-brand-deep"><span>{{ $option }}</span></label>@endforeach</div>@error('guess')<p class="mt-2 text-sm font-semibold text-red-800">{{ $message }}</p>@enderror<button class="btn btn-primary mt-5 min-h-12 w-full sm:w-auto">Periksa jawaban <span aria-hidden="true">→</span></button></fieldset></form>
            @elseif(! $release)
                <p class="mt-5 rounded-xl bg-surface p-4 text-sm leading-6 text-ink-soft">Latihan tersedia saat ada rilis Semaphore aktif. Katalog belajar tetap dapat digunakan.</p>
            @endif
        </section>
    @endif
</main>
@endsection
