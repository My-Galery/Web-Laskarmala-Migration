<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Kelola Berita') · pramuka49</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,500;6..72,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface font-sans text-ink" x-data="{open:false}">
<div class="min-h-screen bg-surface lg:flex">
    <aside class="hidden w-64 shrink-0 flex-col justify-between bg-ink p-4 text-white lg:sticky lg:top-0 lg:flex lg:h-screen">
        <div><p class="mb-6 flex items-center gap-2.5 px-3 py-2 font-extrabold"><span class="grid h-8 w-8 place-items-center rounded-lg bg-brand text-ink"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 21 9-18 9 18M6 15h12M8 11h8"/></svg></span>Panel Admin</p>
            @include('layouts.partials.admin-navigation', ['mobile' => false])
        </div>
        <div class="border-t border-white/10 pt-4"><p class="px-3 text-sm font-semibold">{{ Auth::user()->username }}</p><p class="px-3 text-xs text-white/60">{{ Auth::user()->role === 'owner' ? 'Admin utama' : 'Admin' }}</p><a href="{{ url('/') }}" target="_blank" class="mt-3 block rounded-xl px-3 py-2 text-sm text-white/75 hover:bg-white/10 hover:text-white">Lihat situs</a><form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm text-white/75 hover:bg-white/10 hover:text-white" type="submit"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>Keluar</button></form></div>
    </aside>
    <div class="min-w-0 flex-1">
        <header class="sticky top-0 z-30 flex items-center justify-between bg-ink px-4 py-3 text-white lg:hidden"><span class="font-extrabold">Panel Admin</span><button type="button" aria-label="Buka menu" x-bind:aria-label="open ? 'Tutup menu' : 'Buka menu'" aria-expanded="false" x-bind:aria-expanded="open" x-on:click="open=!open" class="grid h-9 w-9 place-items-center rounded-lg bg-white/10"><svg x-show="!open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg><svg x-cloak x-show="open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg></button></header>
        <div x-cloak x-show="open" class="space-y-4 bg-ink px-4 pb-4 text-white lg:hidden">@include('layouts.partials.admin-navigation', ['mobile' => true])<div class="border-t border-white/10 pt-4"><p class="px-3 text-sm font-semibold">{{ Auth::user()->username }}</p><p class="px-3 text-xs text-white/60">{{ Auth::user()->role === 'owner' ? 'Admin utama' : 'Admin' }}</p><div class="mt-3 flex flex-col gap-1"><a href="{{ url('/') }}" target="_blank" class="rounded-xl px-3 py-2 text-sm text-white/75">Lihat situs</a><form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="px-3 py-2 text-sm text-white/75" type="submit">Keluar</button></form></div></div></div>
        <main class="mx-auto max-w-5xl p-5 sm:p-8">
            @if(session('status'))<p role="status" class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>@endif
            @yield('content')
        </main>
    </div>
</div>
</body></html>
