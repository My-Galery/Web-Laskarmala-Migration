@extends('layouts.berita-admin')
@section('title', $module->name.' · Explore')
@section('content')
<div data-module-page>
<nav class="mb-4 text-sm text-ink-soft" aria-label="Breadcrumb"><a href="{{ route('admin.dashboard') }}" class="hover:text-brand-deep">Ringkasan</a><span class="px-2">/</span><a href="{{ route('admin.dashboard.explore.index') }}" class="hover:text-brand-deep">Explore</a><span class="px-2">/</span><span class="font-semibold text-ink">{{ $module->name }}</span></nav>
<div class="mb-6 flex flex-wrap items-end justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-deep">{{ ['quiz'=>'Kuis Pramuka','semaphore'=>'Simulator Semaphore','checklist'=>'Checklist Keterampilan'][$module->type] ?? $module->type }}</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">{{ $module->name }}</h1><p class="mt-1 text-sm text-ink-soft">Kategori, draft, versi published, dan audit modul.</p></div><a href="{{ route('admin.dashboard.explore.index') }}" class="text-sm font-semibold text-brand-deep underline underline-offset-4">← Semua modul</a></div>
<p class="mb-6 rounded-xl bg-surface p-4 text-sm leading-6 text-ink-soft">Tantangan Hari Ini mengambil materi dari release published yang memenuhi syarat. Materi di halaman ini dapat menjadi kandidat; tidak ada tanggal terbit khusus yang dijanjikan.</p>

<nav class="mb-6 flex flex-wrap gap-2" aria-label="Jenis modul Explore">@foreach($allModules ?? [] as $other)<a href="{{ route('admin.dashboard.explore.modules.show', $other) }}" @if($other->id === $module->id) aria-current="page" @endif class="rounded-xl border px-3 py-2 text-sm font-semibold {{ $other->id === $module->id ? 'border-brand-deep bg-brand-tint text-brand-deep' : 'border-slate-200 bg-white hover:border-brand' }}">{{ $other->name }}</a>@endforeach</nav>

<section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="module-settings-title">
    <div class="flex flex-wrap items-start justify-between gap-4"><div><h2 id="module-settings-title" class="font-bold">Status modul</h2><p class="mt-1 text-sm text-ink-soft">Jenis dan identitas modul tidak diubah dari halaman ini.</p></div><span class="rounded-full px-3 py-1 text-xs font-bold {{ $module->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $module->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
    <form class="mt-4 flex flex-wrap items-end gap-4" data-explore-api data-method="PATCH" action="{{ route('admin.dashboard.explore.modules.update', $module) }}">
        @csrf<label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_active" value="1" @checked($module->is_active) class="h-5 w-5 rounded border-slate-400 text-brand-deep focus:ring-brand-deep"><span class="text-sm font-semibold">Modul aktif</span></label>
        <input type="hidden" name="sort_order" value="{{ $module->sort_order }}"><button class="btn btn-soft">Simpan status</button>
    </form>
</section>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="category-title">
    <div class="flex flex-wrap items-end justify-between gap-3"><div><h2 id="category-title" class="font-bold">Kategori</h2><p class="mt-1 text-sm text-ink-soft">Kategori yang terkait konten published dikunci oleh model.</p></div></div>
    @if($module->categories->isEmpty())<p class="mt-4 text-sm text-ink-soft">Belum ada kategori.</p>@else
        <div class="mt-4 space-y-3">@foreach($module->categories->sortBy('sort_order') as $category)
            <form class="grid gap-3 rounded-xl border border-slate-200 p-4 md:grid-cols-[1fr_1fr_2fr_6rem_auto] md:items-end" data-explore-api data-method="PATCH" action="{{ route('admin.dashboard.explore.categories.update', [$module, $category]) }}">
                @csrf<div><label for="category-name-{{ $category->id }}" class="block text-xs font-semibold">Nama</label><input id="category-name-{{ $category->id }}" name="name" required maxlength="120" value="{{ $category->name }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div><label for="category-slug-{{ $category->id }}" class="block text-xs font-semibold">Slug</label><input id="category-slug-{{ $category->id }}" name="slug" required maxlength="140" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" value="{{ $category->slug }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div><label for="category-description-{{ $category->id }}" class="block text-xs font-semibold">Deskripsi</label><input id="category-description-{{ $category->id }}" name="description" maxlength="5000" value="{{ $category->description }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div><label for="category-order-{{ $category->id }}" class="block text-xs font-semibold">Urutan</label><input id="category-order-{{ $category->id }}" name="sort_order" type="number" min="0" max="65535" value="{{ $category->sort_order }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <button class="btn btn-soft">Simpan</button>
            </form>
        @endforeach</div>
    @endif
    <form class="mt-5 grid gap-3 border-t border-slate-100 pt-5 md:grid-cols-2" data-explore-api data-method="POST" action="{{ route('admin.dashboard.explore.categories.store', $module) }}">
        @csrf<div><label for="new-category-name" class="block text-sm font-semibold">Nama kategori</label><input id="new-category-name" name="name" required maxlength="120" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"></div>
        <div><label for="new-category-slug" class="block text-sm font-semibold">Slug</label><input id="new-category-slug" name="slug" required maxlength="140" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"></div>
        <div><label for="new-category-description" class="block text-sm font-semibold">Deskripsi <span class="font-normal text-ink-soft">(opsional)</span></label><input id="new-category-description" name="description" maxlength="5000" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"></div>
        <div><label for="new-category-order" class="block text-sm font-semibold">Urutan</label><input id="new-category-order" name="sort_order" type="number" min="0" max="65535" value="0" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"></div>
        <div class="md:col-span-2"><button class="btn btn-primary">Tambah kategori</button></div>
    </form>
</section>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="draft-title">
    <h2 id="draft-title" class="font-bold">Buat draft release</h2><p class="mt-1 text-sm text-ink-soft">Draft tidak tampil pada fitur publik sampai diterbitkan.</p>
    <form class="mt-4 grid gap-4 sm:grid-cols-2" data-explore-api data-method="POST" action="{{ route('admin.dashboard.explore.drafts.store', $module) }}" data-redirect-template="{{ route('admin.dashboard.explore.releases.show', ['release' => '__ID__']) }}">
        @csrf<div><label for="draft-title-input" class="block text-sm font-semibold">Judul</label><input id="draft-title-input" name="title" required maxlength="180" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"></div>
        <div><label for="draft-notes-input" class="block text-sm font-semibold">Catatan release <span class="font-normal text-ink-soft">(opsional)</span></label><input id="draft-notes-input" name="release_notes" maxlength="20000" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm"></div>
        <div class="sm:col-span-2"><button class="btn btn-primary">Buat draft</button></div>
    </form>
</section>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="release-history-title">
    <h2 id="release-history-title" class="font-bold">Riwayat release</h2>
    @if($releases->isEmpty() && $drafts->isEmpty())<p class="mt-3 text-sm text-ink-soft">Belum ada release untuk modul ini.</p>@endif
    @if($drafts->isNotEmpty())<h3 class="mt-4 text-sm font-bold">Draft</h3><div class="mt-2 divide-y divide-slate-100">@foreach($drafts as $draft)<div class="flex flex-wrap items-center justify-between gap-3 py-3"><div><a class="font-semibold text-brand-deep underline underline-offset-4" href="{{ route('admin.dashboard.explore.releases.show', $draft) }}">{{ $draft->title }}</a><p class="mt-1 text-xs text-ink-soft">Dibuat {{ $draft->created_at?->format('d M Y H:i') }} · {{ $draft->quiz_questions_count + $draft->semaphore_lessons_count + $draft->checklist_items_count }} materi</p></div><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-900">Draft</span></div>@endforeach</div>@endif
    @if($releases->isNotEmpty())
        <h3 class="mt-5 text-sm font-bold">Riwayat published</h3>
        <div class="mt-2 overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-ink-soft"><tr><th class="py-3 pr-4">Versi</th><th class="py-3 pr-4">Judul</th><th class="py-3 pr-4">Diterbitkan</th><th class="py-3 pr-4">Aktor</th><th class="py-3">Tindakan</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($releases as $item)
                        <tr>
                            <td class="py-3 pr-4 font-bold">{{ $item->version_label }} @if($item->withdrawn_at)<span class="ml-1 rounded-full bg-amber-50 px-2 py-1 text-xs font-bold text-amber-900">Ditarik</span>@endif</td>
                            <td class="py-3 pr-4">{{ $item->title }}</td>
                            <td class="py-3 pr-4 whitespace-nowrap">{{ $item->released_at?->format('d M Y H:i') }}</td>
                            <td class="py-3 pr-4">{{ $item->published_by_username ?? '—' }}</td>
                            <td class="py-3">
                                <div class="flex flex-col items-start gap-2">
                                    <a href="{{ route('admin.dashboard.explore.releases.show', $item) }}" class="text-sm font-semibold text-brand-deep underline underline-offset-4">Lihat</a>
                                    @if(! $item->withdrawn_at)
                                        <form method="POST" action="{{ route('admin.dashboard.explore.releases.withdraw', $item) }}" data-explore-withdraw>
                                            @csrf
                                            <label class="sr-only" for="withdrawal-reason-{{ $item->id }}">Alasan menarik {{ $item->version_label }}</label>
                                            <textarea id="withdrawal-reason-{{ $item->id }}" name="reason" rows="2" required maxlength="2000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" placeholder="Alasan penarikan"></textarea>
                                            <button type="submit" class="mt-1 text-sm font-semibold text-red-700 underline underline-offset-4">Tarik dari publik</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.dashboard.explore.releases.restore', $item) }}" data-explore-restore data-redirect-template="{{ route('admin.dashboard.explore.releases.show', ['release'=>'__ID__']) }}">@csrf<button class="text-sm font-semibold text-brand-deep underline underline-offset-4">Pulihkan jadi draft</button></form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="module-audit-title">
    <h2 id="module-audit-title" class="font-bold">Audit aktivitas modul</h2>
    @if($audits->isEmpty())<p class="mt-3 text-sm text-ink-soft">Belum ada aktivitas tercatat.</p>@else
        <div class="mt-4 overflow-x-auto"><table class="w-full min-w-[680px] text-left text-sm"><thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-ink-soft"><tr><th class="py-3 pr-4">Waktu</th><th class="py-3 pr-4">Aktor</th><th class="py-3 pr-4">Aktivitas</th><th class="py-3">Ringkasan</th></tr></thead><tbody class="divide-y divide-slate-100">@foreach($audits as $audit)<tr><td class="py-3 pr-4 whitespace-nowrap">{{ $audit->created_at?->format('d M Y H:i') }}</td><td class="py-3 pr-4">{{ $audit->actor?->username ?? $audit->actor_username }}</td><td class="py-3 pr-4 font-semibold">{{ $audit->action }}</td><td class="py-3">{{ $audit->summary ?? '—' }}</td></tr>@endforeach</tbody></table></div>
    @endif
</section>
<p class="mt-5 hidden rounded-xl px-4 py-3 text-sm" data-explore-notice role="status" aria-live="polite"></p>
</div>
@endsection
