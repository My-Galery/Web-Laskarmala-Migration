@extends('layouts.berita-admin')
@section('title', ($release->status === 'draft' ? 'Edit draft' : ($release->version_label.' ·')) .' '.$release->module->name)
@section('content')
<nav class="mb-4 text-sm text-ink-soft" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}" class="hover:text-brand-deep">Ringkasan</a><span class="px-2">/</span><a href="{{ route('admin.dashboard.explore.index') }}" class="hover:text-brand-deep">Explore</a><span class="px-2">/</span><a href="{{ route('admin.dashboard.explore.modules.show', $release->module) }}" class="hover:text-brand-deep">{{ $release->module->name }}</a><span class="px-2">/</span><span class="font-semibold text-ink">{{ $release->status === 'draft' ? 'Draft' : $release->version_label }}</span></nav>
<div class="mb-6 flex flex-wrap items-end justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-deep">{{ $release->status === 'draft' ? 'Editor draft' : ($release->withdrawn_at ? 'Snapshot published · ditarik dari publik' : 'Snapshot published · hanya baca') }}</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">{{ $release->title }}</h1><p class="mt-1 text-sm text-ink-soft">{{ $release->module->name }} · {{ $release->version_label ?? 'Belum memiliki versi' }}</p></div><a href="{{ route('admin.dashboard.explore.modules.show', $release->module) }}" class="text-sm font-semibold text-brand-deep underline underline-offset-4">← Kembali ke modul</a></div>

@if($release->status !== 'draft')
    <div class="mb-5 rounded-xl bg-slate-100 p-4 text-sm leading-6 text-ink-soft">Release published bersifat immutable. Untuk memperbarui materi, buat draft baru atau pulihkan snapshot ini menjadi draft baru.</div>
@endif

<div @if($release->status === 'draft') data-explore-editor data-type="{{ $release->module->type }}" data-release-id="{{ $release->id }}" data-sync-url="{{ route('admin.dashboard.explore.drafts.'.$release->module->type.'.sync', $release) }}" data-preview-url="{{ route('admin.dashboard.explore.drafts.preview', $release) }}" data-publish-url="{{ route('admin.dashboard.explore.drafts.publish', $release) }}" @endif>
    @if($release->status === 'draft')<select hidden data-editor-categories><option value="">Tanpa kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select>@endif
    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="metadata-title">
        <h2 id="metadata-title" class="font-bold">Informasi release</h2>
        @if($release->status === 'draft')
            <form class="mt-4 grid gap-4 sm:grid-cols-2" data-explore-api data-method="PATCH" action="{{ route('admin.dashboard.explore.drafts.update', $release) }}">
                @csrf<div><label for="release-title" class="block text-sm font-semibold">Judul</label><input id="release-title" name="title" required maxlength="180" value="{{ $release->title }}" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"></div>
                <div><label for="release-notes" class="block text-sm font-semibold">Catatan release</label><textarea id="release-notes" name="release_notes" rows="2" maxlength="20000" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ $release->release_notes }}</textarea></div>
                <div class="sm:col-span-2"><button class="btn btn-soft">Simpan informasi</button></div>
            </form>
            <form class="mt-4 border-t border-slate-100 pt-4" data-explore-delete-draft action="{{ route('admin.dashboard.explore.drafts.destroy', $release) }}" data-redirect-url="{{ route('admin.dashboard.explore.modules.show', $release->module) }}">
                @csrf
                <button type="submit" class="text-sm font-semibold text-red-700 underline underline-offset-4">Hapus draft ini</button>
                <p class="mt-1 text-xs text-ink-soft">Penghapusan draft juga menghapus materi yang hanya tersimpan di dalamnya. Snapshot published tidak terpengaruh.</p>
            </form>
        @else
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2"><div><dt class="text-ink-soft">Catatan</dt><dd>{{ $release->release_notes ?: '—' }}</dd></div><div><dt class="text-ink-soft">Diterbitkan</dt><dd>{{ $release->released_at?->format('d M Y H:i') ?? '—' }}</dd></div><div><dt class="text-ink-soft">Dibuat oleh</dt><dd>{{ $release->created_by_username }}</dd></div><div><dt class="text-ink-soft">Diterbitkan oleh</dt><dd>{{ $release->published_by_username ?? '—' }}</dd></div></dl>
            @if($release->withdrawn_at)
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm"><p class="font-semibold text-amber-950">Release ditarik dari publik</p><p class="mt-1 text-amber-900">{{ $release->withdrawn_at->format('d M Y H:i') }} · {{ $release->withdrawer?->username ?? 'Aktor tidak tersedia' }}</p><p class="mt-2 whitespace-pre-line text-amber-950">{{ $release->withdrawal_reason }}</p></div>
            @else
                <form class="mt-4 border-t border-slate-100 pt-4" data-explore-withdraw action="{{ route('admin.dashboard.explore.releases.withdraw', $release) }}">
                    @csrf
                    <label for="withdrawal-reason" class="block text-sm font-semibold">Alasan penarikan</label>
                    <textarea id="withdrawal-reason" name="reason" required maxlength="2000" rows="3" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm" aria-describedby="withdrawal-help"></textarea>
                    <p id="withdrawal-help" class="mt-1 text-xs text-ink-soft">Snapshot tetap immutable dan tersimpan di riwayat. Penarikan hanya berlaku untuk release ini.</p>
                    <button type="submit" class="mt-3 text-sm font-semibold text-red-700 underline underline-offset-4">Tarik release dari publik</button>
                </form>
            @endif
        @endif
    </section>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="content-title">
        <div class="flex flex-wrap items-end justify-between gap-3"><div><h2 id="content-title" class="font-bold">{{ ['quiz'=>'Soal dan pilihan jawaban','semaphore'=>'Materi huruf Semaphore','checklist'=>'Item keterampilan'][$release->module->type] }}</h2><p class="mt-1 text-sm text-ink-soft">Konten disimpan pada draft ini dan divalidasi kembali di server saat disimpan serta dipublikasikan.</p></div>@if($release->status === 'draft')<button type="button" class="btn btn-soft" data-editor-add>Tambah materi</button>@endif</div>
        @if($release->status === 'draft')
            <div class="mt-5 space-y-4" data-editor-items></div>
            <div class="mt-5 flex flex-wrap gap-3"><button type="button" class="btn btn-primary" data-editor-save>Simpan materi</button><button type="button" class="btn btn-soft" data-editor-preview>Preview draft</button><button type="button" class="btn btn-soft" data-editor-publish>Terbitkan release</button></div>
            <script type="application/json" data-editor-state>{!! \Illuminate\Support\Js::encode($editorState) !!}</script>
        @else
            @if($content->isEmpty())
                <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-surface p-5 text-sm text-ink-soft">Release ini tidak memiliki materi.</p>
            @else
                <ol class="mt-4 space-y-3">
                    @foreach($content as $entry)
                        <li class="rounded-xl border border-slate-200 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-brand-deep">{{ $entry->content_key }} · Urutan {{ $entry->sort_order }}</p>
                            <h3 class="mt-1 font-bold">{{ $entry->prompt ?? $entry->title }}</h3>
                            @if($release->module->type === 'quiz')
                                <ul class="mt-2 list-disc pl-5 text-sm text-ink-soft">
                                    @foreach($entry->options as $option)
                                        <li>{{ $option->label }} @if($option->is_correct)<strong>(jawaban benar)</strong>@endif</li>
                                    @endforeach
                                </ul>
                            @elseif($release->module->type === 'semaphore')
                                <p class="mt-2 whitespace-pre-line text-sm text-ink-soft">{{ $entry->instruction }}</p>
                                @if($entry->example_text)<p class="mt-2 text-sm text-ink-soft"><strong>Contoh:</strong> {{ $entry->example_text }}</p>@endif
                            @else
                                <p class="mt-2 text-sm text-ink-soft">{{ $entry->description }}</p>
                                @if($entry->learning_objective)<p class="mt-2 text-sm"><strong>Tujuan:</strong> {{ $entry->learning_objective }}</p>@endif
                                @if($entry->instruction)<p class="mt-2 whitespace-pre-line text-sm text-ink-soft">{{ $entry->instruction }}</p>@endif
                                <p class="mt-2 text-sm"><strong>Kriteria:</strong> {{ $entry->mastery_criteria }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        @endif
    </section>

    @if($release->status === 'draft')
        <div class="mt-5 hidden rounded-xl px-4 py-3 text-sm" data-explore-notice role="status" aria-live="polite"></div>
        <div hidden class="fixed inset-0 z-50 items-center justify-center bg-ink/60 p-4" data-explore-preview-backdrop><section role="dialog" aria-modal="true" aria-labelledby="preview-title" class="max-h-[85vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-5 shadow-xl sm:p-7"><div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-brand-deep">Pratinjau draft</p><h2 id="preview-title" class="mt-1 text-xl font-bold">{{ $release->title }}</h2></div><button type="button" data-preview-close class="grid h-10 w-10 place-items-center rounded-lg border border-slate-200 text-xl" aria-label="Tutup preview">×</button></div><div class="mt-5 space-y-3" data-preview-body></div><div class="mt-5"><button type="button" data-preview-close class="btn btn-soft">Tutup preview</button></div></section></div>
    @endif
</div>
@endsection
