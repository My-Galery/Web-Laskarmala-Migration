@extends('layouts.berita-admin')
@section('title', 'Ringkasan')
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-extrabold tracking-tight">Halo, {{ $user->username }}</h1>
    <p class="mt-1 text-sm text-ink-soft">Ringkasan konten situs ambalan.</p>
</div>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <a href="{{ route('admin.dashboard.berita.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition-colors hover:border-brand">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-brand-deep" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8M15 18h-5M10 6h8v4h-8V6Z"/></svg>
        <p class="mt-3 text-3xl font-extrabold">{{ $newsCount }}</p><p class="text-sm text-ink-soft">Berita</p>
    </a>
    <a href="{{ route('admin.dashboard.hacks.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition-colors hover:border-brand">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-brand-deep" aria-hidden="true"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6M10 22h4"/></svg>
        <p class="mt-3 text-3xl font-extrabold">{{ $hackCount }}</p><p class="text-sm text-ink-soft">Hacks</p>
    </a>
    <a href="{{ route('admin.dashboard.galeri.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition-colors hover:border-brand">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-brand-deep" aria-hidden="true"><path d="M18 22H4a2 2 0 0 1-2-2V6"/><path d="m22 13-1.296-1.296a2.41 2.41 0 0 0-3.408 0L11 18"/><circle cx="12" cy="8" r="2"/><rect width="16" height="16" x="6" y="2" rx="2"/></svg>
        <p class="mt-3 text-3xl font-extrabold">{{ $galleryCount }}</p><p class="text-sm text-ink-soft">Dokumentasi</p>
    </a>
    @if($adminCount !== null)
        <a href="{{ route('admin.dashboard.pengguna.index') }}" class="rounded-2xl border border-slate-200 bg-white p-5 transition-colors hover:border-brand">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-brand-deep" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <p class="mt-3 text-3xl font-extrabold">{{ $adminCount }}</p><p class="text-sm text-ink-soft">Admin</p>
        </a>
    @endif
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-[2fr_1fr]">
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold">Berita terbaru</h2>
        @if($recentNews->isEmpty())
            <p class="mt-3 text-sm text-ink-soft">Belum ada berita. Mulai dengan menulis berita pertama.</p>
        @else
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach($recentNews as $item)
                    <li><a href="{{ route('admin.dashboard.berita.edit', $item) }}" class="flex justify-between gap-4 py-2.5 text-sm hover:text-brand-deep"><span class="truncate font-semibold">{{ $item->title }}</span><span class="shrink-0 text-ink-soft">{{ $item->published_at?->locale('id')->translatedFormat('j F Y') ?? '-' }}</span></a></li>
                @endforeach
            </ul>
        @endif
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold">Pintasan</h2>
        <div class="mt-3 flex flex-col gap-2">
            <a href="{{ route('admin.dashboard.berita.create') }}" class="btn btn-soft justify-start">Tulis berita</a>
            <a href="{{ route('admin.dashboard.hacks.create') }}" class="btn btn-soft justify-start">Tambah hack</a>
            <a href="{{ route('admin.dashboard.galeri.create') }}" class="btn btn-soft justify-start">Unggah dokumentasi</a>
            <a href="{{ route('admin.dashboard.analitik.index') }}" class="btn btn-soft justify-start"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v16a2 2 0 0 0 2 2h16M18 17V9M13 17V5M8 17v-3"/></svg>Lihat analitik</a>
        </div>
    </section>
</div>
@endsection
