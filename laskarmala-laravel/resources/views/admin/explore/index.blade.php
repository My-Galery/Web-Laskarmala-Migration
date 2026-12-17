@extends('layouts.berita-admin')
@section('title', 'Explore')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-deep">Pengelolaan konten</p><h1 class="mt-1 text-2xl font-extrabold tracking-tight">Explore</h1><p class="mt-1 text-sm text-ink-soft">Kelola modul, materi, versi, dan aktivitas penerbitan Explore.</p></div><a href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-brand-deep underline underline-offset-4">← Ringkasan admin</a></div>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    @foreach([
        ['label'=>'Modul', 'value'=>$modules->count()],
        ['label'=>'Kategori', 'value'=>$modules->sum('categories_count')],
        ['label'=>'Draft', 'value'=>$modules->sum('drafts_count')],
        ['label'=>'Published aktif', 'value'=>$modules->sum('published_count')],
    ] as $stat)
        <div class="rounded-2xl border border-slate-200 bg-white p-5"><p class="text-sm text-ink-soft">{{ $stat['label'] }}</p><p class="mt-2 text-3xl font-extrabold">{{ $stat['value'] }}</p></div>
    @endforeach
</div>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="module-list-title">
    <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 id="module-list-title" class="font-bold">Modul dan kategori</h2><p class="mt-1 text-sm text-ink-soft">Status dan versi aktif bersumber dari data Explore.</p></div></div>
    @if($modules->isEmpty())<p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-surface p-5 text-sm text-ink-soft">Belum ada modul. Buat modul pertama untuk mulai menyiapkan konten.</p>@else
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @foreach($modules as $module)
                <article class="rounded-xl border border-slate-200 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-brand-deep">{{ ['quiz'=>'Kuis Pramuka','semaphore'=>'Simulator Semaphore'][$module->type] ?? $module->type }}</p><h3 class="mt-1 text-lg font-bold">{{ $module->name }}</h3></div><span class="rounded-full px-3 py-1 text-xs font-bold {{ $module->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $module->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
                    <div class="mt-4 grid grid-cols-2 gap-3 text-sm"><p><span class="text-ink-soft">Kategori:</span> <strong>{{ $module->categories_count }}</strong></p><p><span class="text-ink-soft">Draft:</span> <strong>{{ $module->drafts_count }}</strong></p><p><span class="text-ink-soft">Published aktif:</span> <strong>{{ $module->published_count }}</strong></p><p><span class="text-ink-soft">Versi aktif:</span> <strong>{{ $module->releases->first()?->version_label ?? '—' }}</strong></p></div>
                    <a href="{{ route('admin.dashboard.explore.modules.show', $module) }}" class="btn btn-soft mt-5">Kelola modul <span aria-hidden="true">→</span></a>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="module-create-title">
    <h2 id="module-create-title" class="font-bold">Buat modul</h2><p class="mt-1 text-sm text-ink-soft">Tipe modul bersifat tetap setelah release dibuat.</p>
    <form class="mt-4 grid gap-4 sm:grid-cols-2" data-explore-api data-method="POST" action="{{ route('admin.dashboard.explore.modules.store') }}" data-redirect-template="{{ route('admin.dashboard.explore.modules.show', ['module' => '__ID__']) }}">
        @csrf
        <div><label for="module-name" class="block text-sm font-semibold">Nama modul</label><input id="module-name" name="name" required maxlength="120" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm" placeholder="Kuis Pramuka"></div>
        <div><label for="module-type" class="block text-sm font-semibold">Jenis</label><select id="module-type" name="type" required class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm"><option value="">Pilih jenis</option><option value="quiz">Kuis Pramuka</option><option value="semaphore">Simulator Semaphore</option></select></div>
        <div class="sm:col-span-2"><label for="module-slug" class="block text-sm font-semibold">Slug</label><input id="module-slug" name="slug" required maxlength="80" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm" placeholder="kuis-pramuka"></div>
        <div class="sm:col-span-2"><button class="btn btn-primary">Buat modul</button></div>
    </form>
</section>

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="audit-title">
    <h2 id="audit-title" class="font-bold">Aktivitas terbaru</h2>
    @if($audits->isEmpty())<p class="mt-3 text-sm text-ink-soft">Belum ada aktivitas pengelolaan Explore.</p>@else
        <div class="mt-4 overflow-x-auto"><table class="w-full min-w-[640px] text-left text-sm"><thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-ink-soft"><tr><th class="py-3 pr-4">Waktu</th><th class="py-3 pr-4">Modul</th><th class="py-3 pr-4">Aktivitas</th><th class="py-3">Ringkasan</th></tr></thead><tbody class="divide-y divide-slate-100">@foreach($audits as $audit)<tr><td class="py-3 pr-4 whitespace-nowrap">{{ $audit->created_at?->format('d M Y H:i') }}</td><td class="py-3 pr-4">{{ $audit->module?->name ?? '—' }}</td><td class="py-3 pr-4 font-semibold">{{ $audit->action }}</td><td class="py-3">{{ $audit->summary ?? '—' }}</td></tr>@endforeach</tbody></table></div>
    @endif
</section>
<p class="mt-5 hidden rounded-xl px-4 py-3 text-sm" data-explore-notice role="status" aria-live="polite"></p>
@endsection

