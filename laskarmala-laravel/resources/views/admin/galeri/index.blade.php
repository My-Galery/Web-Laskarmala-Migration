@extends('layouts.berita-admin')
@section('title', 'Dokumentasi')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><h1 class="text-2xl font-extrabold tracking-tight">Dokumentasi</h1><p class="mt-1 text-sm text-ink-soft">Foto dan video kegiatan di halaman Galeri.</p></div>
    <a href="{{ route('admin.dashboard.galeri.create') }}" class="btn btn-primary">Tambah dokumentasi</a>
</div>

<section aria-labelledby="album-heading" class="mt-8">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3"><div><h2 id="album-heading" class="text-sm font-bold uppercase tracking-wider text-ink-soft">Album dokumentasi</h2><p class="mt-1 text-xs text-ink-soft">Album mengelompokkan unggahan; galeri publik tetap menampilkan dokumentasi dalam satu grid.</p></div><a href="{{ route('admin.dashboard.galeri.album.create') }}" class="btn btn-soft">Tambah album</a></div>
    @if($albums->isEmpty())<p class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-ink-soft">Belum ada album.</p>@else
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white"><div class="overflow-x-auto"><table class="w-full min-w-[620px] text-left text-sm"><thead class="bg-surface text-xs uppercase tracking-wide text-ink-soft"><tr><th class="px-4 py-3">Album</th><th class="px-4 py-3">Tanggal kegiatan</th><th class="px-4 py-3">Dokumentasi</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr></thead><tbody class="divide-y divide-slate-100">
        @foreach($albums as $album)<tr><td class="px-4 py-3"><p class="font-semibold">{{ $album->name }}</p><p class="text-xs text-ink-soft">/{{ $album->slug }}</p></td><td class="px-4 py-3">{{ $album->event_date?->format('d M Y') ?? '—' }}</td><td class="px-4 py-3">{{ $album->items_count }}</td><td class="px-4 py-3">{{ $album->is_published ? 'Terbit' : 'Draf' }}</td><td class="px-4 py-3"><div class="flex items-center gap-2"><a class="font-semibold text-brand-deep hover:underline" href="{{ route('admin.dashboard.galeri.album.edit', $album) }}">Edit</a><form method="POST" action="{{ route('admin.dashboard.galeri.album.destroy', $album) }}" onsubmit="return confirm('Hapus album ini? Dokumentasi di dalamnya tetap disimpan.')">@csrf @method('DELETE')<button class="font-semibold text-red-700 hover:underline">Hapus</button></form></div></td></tr>@endforeach
    </tbody></table></div></div>@endif
</section>

<section aria-labelledby="galeri-admin-heading" class="mt-10">
    <div class="mb-3 flex items-center justify-between gap-2"><h2 id="galeri-admin-heading" class="text-sm font-bold uppercase tracking-wider text-ink-soft">Unggahan Admin (Dapat Diganti &amp; Dihapus)</h2><span class="rounded-full bg-brand-tint px-2.5 py-0.5 text-xs font-semibold text-brand-deep">{{ $items->count() }} item</span></div>
    @if($items->isEmpty())<p class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-ink-soft">Belum ada dokumentasi yang diunggah dari admin.</p>@else
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($items as $item)
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white"><div class="relative h-40 bg-gradient-to-br from-brand-soft to-brand-tint">
            @if($item->type === 'foto' && $item->file_path)<img src="{{ Storage::disk('public')->url($item->file_path) }}" alt="{{ $item->alt_text ?: $item->title }}" loading="lazy" class="h-full w-full object-cover">@elseif($item->type === 'video')<a href="{{ $item->external_url }}" target="_blank" rel="noopener noreferrer" class="absolute inset-0 grid place-items-center" aria-label="Tonton {{ $item->title }}"><svg width="30" height="30" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m8 5 12 7-12 7z"/></svg></a>@endif
            <span class="absolute left-2 top-2 rounded-full bg-white/90 px-2.5 py-0.5 text-[11px] font-semibold text-brand-deep shadow-sm">Admin • Bisa diganti/dihapus</span>
        </div><div class="flex items-center justify-between gap-2 p-3"><div class="min-w-0"><p class="truncate text-sm font-semibold">{{ $item->title }}</p><p class="truncate text-xs text-ink-soft">{{ $item->album?->name ?? ($item->type === 'foto' ? 'Foto' : 'Video') }}</p></div><div class="flex shrink-0 items-center gap-3"><a href="{{ route('admin.dashboard.galeri.edit', $item) }}" class="text-sm font-semibold text-brand-deep hover:underline">Edit</a><form method="POST" action="{{ route('admin.dashboard.galeri.destroy', $item) }}" onsubmit="return confirm('Hapus dokumentasi ini?')">@csrf @method('DELETE')<button class="text-sm font-semibold text-red-700 hover:underline">Hapus</button></form></div></div></article>
    @endforeach</div>@endif
</section>

<section aria-labelledby="media-master-heading" class="mt-10">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><div><h2 id="media-master-heading" class="text-sm font-bold uppercase tracking-wider text-ink-soft">Media Master Bawaan (Permanen)</h2><p class="text-xs text-ink-soft">Disimpan di <code class="rounded bg-slate-100 px-1 py-0.5">public/master/</code>. Bersifat permanen dan tidak dapat diganti atau dihapus dari panel admin.</p></div><span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $masterAssets->count() }} aset permanen</span></div>
    @if($masterAssets->isEmpty())<p class="rounded-2xl border border-slate-200 bg-slate-50 p-8 text-center text-sm text-ink-soft">Belum ada media master yang tersedia.</p>@else
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($masterAssets as $asset)
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50/70"><div class="relative flex h-32 items-center justify-center bg-white p-4"><img src="{{ asset($asset['path']) }}" alt="{{ $asset['label'] }}" loading="lazy" class="max-h-full max-w-full object-contain"><span class="absolute left-2 top-2 rounded-full bg-slate-800/85 px-2.5 py-0.5 text-[11px] font-semibold text-white">Permanen</span></div><div class="border-t border-slate-200 p-3"><p class="truncate text-sm font-semibold">{{ $asset['label'] }}</p><p class="mt-0.5 truncate text-xs text-ink-soft">{{ $asset['note'] }}</p><p class="mt-1 truncate font-mono text-[11px] text-slate-500">{{ $asset['path'] }}</p></div></article>
    @endforeach</div>@endif
</section>
@endsection
