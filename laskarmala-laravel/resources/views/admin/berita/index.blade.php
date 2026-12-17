@extends('layouts.berita-admin')
@section('title', 'Berita')
@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div><h1 class="text-2xl font-extrabold tracking-tight">Berita</h1><p class="mt-1 text-sm text-ink-soft">Tulis, ubah, dan hapus warta kegiatan.</p></div>
    <a href="{{ route('admin.dashboard.berita.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-ink px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-brand-deep">Tulis berita</a>
</div>
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white" x-data="{q:'', matches:{{ $berita->count() }} }">
    <div class="relative border-b border-slate-200 p-3"><label for="search-title" class="sr-only">Cari judul</label><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-6 top-1/2 -translate-y-1/2 text-ink-soft" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg><input id="search-title" x-model="q" x-on:input="matches = [...$refs.rows.children].filter(row => row.dataset.searchTitle.includes($event.target.value.toLocaleLowerCase('id'))).length" class="w-full rounded-lg border border-slate-200 py-2 pl-9 pr-3 text-sm focus:border-brand-deep" type="search" placeholder="Cari judul…"></div>
    @if($berita->isEmpty())<p class="p-8 text-center text-sm text-ink-soft">Belum ada data.</p>@else
    <div class="overflow-x-auto" x-show="matches > 0"><table class="w-full text-left text-sm"><thead class="bg-surface text-xs text-ink-soft"><tr><th class="px-4 py-3 font-semibold">Judul</th><th class="px-4 py-3 font-semibold">Kategori</th><th class="px-4 py-3 font-semibold">Tanggal</th><th class="px-4 py-3 text-right font-semibold">Aksi</th></tr></thead><tbody x-ref="rows" class="divide-y divide-slate-100">
        @foreach($berita as $item)<tr data-search-title="{{ mb_strtolower($item->title) }}" x-show="!q || $el.dataset.searchTitle.includes(q.toLocaleLowerCase('id'))" class="hover:bg-surface/60">
            <td class="max-w-xs px-4 py-3 font-semibold"><span class="line-clamp-2"><a href="{{ route('berita.show', $item->slug) }}" target="_blank" class="hover:text-brand-deep">{{ $item->title }}</a></span></td>
            <td class="px-4 py-3"><span class="rounded-full bg-brand-tint px-2.5 py-1 text-xs font-semibold text-brand-deep">{{ $item->category_name }}</span></td>
            <td class="whitespace-nowrap px-4 py-3 text-ink-soft">{{ $item->published_at?->format('j F Y') ?? '-' }}</td>
            <td class="px-4 py-2"><div class="flex items-center justify-end gap-1">
                <a href="{{ route('berita.show', $item->slug) }}" target="_blank" aria-label="Lihat di situs" title="Lihat di situs" class="grid h-9 w-9 place-items-center rounded-lg text-ink-soft hover:bg-brand-tint hover:text-brand-deep"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 3h7v7m0-7L10 14"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg></a>
                <a href="{{ route('admin.dashboard.berita.edit', $item) }}" aria-label="Edit" title="Edit" class="grid h-9 w-9 place-items-center rounded-lg text-ink-soft hover:bg-brand-tint hover:text-brand-deep"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4M4 20l4-.8L19 8a2.8 2.8 0 0 0-4-4L4 15z"/></svg></a>
                <form method="POST" action="{{ route('admin.dashboard.berita.destroy', $item) }}" onsubmit="return confirm('Hapus item ini? Tindakan tidak bisa dibatalkan.')">@csrf @method('DELETE')<button aria-label="Hapus" title="Hapus" class="grid h-9 w-9 place-items-center rounded-lg text-ink-soft hover:bg-red-50 hover:text-red-700"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-.8 14H5.8L5 6m4 4v6m6-6v6"/></svg></button></form>
            </div></td>
        </tr>@endforeach
    </tbody></table></div><p x-cloak x-show="matches === 0" class="p-8 text-center text-sm text-ink-soft">Tidak ada hasil untuk “<span x-text="q"></span>”.</p>
    @endif
</div>
@endsection
