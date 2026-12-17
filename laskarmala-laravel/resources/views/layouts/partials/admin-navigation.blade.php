@php
    $items = [
        ['label' => 'Ringkasan', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Berita', 'route' => 'admin.dashboard.berita.index', 'active' => 'admin.dashboard.berita.*', 'icon' => 'news'],
        ['label' => 'Hacks', 'route' => 'admin.dashboard.hacks.index', 'active' => 'admin.dashboard.hacks.*', 'icon' => 'hacks'],
        ['label' => 'Explore', 'route' => 'admin.dashboard.explore.index', 'active' => 'admin.dashboard.explore.*', 'icon' => 'explore'],
        ['label' => 'Dokumentasi', 'route' => 'admin.dashboard.galeri.index', 'active' => 'admin.dashboard.galeri.*', 'icon' => 'gallery'],
        ['label' => 'Analitik', 'route' => 'admin.dashboard.analitik.index', 'active' => 'admin.dashboard.analitik.*', 'icon' => 'analytics'],
        ['label' => 'Admin', 'route' => 'admin.dashboard.pengguna.index', 'active' => 'admin.dashboard.pengguna.*', 'icon' => 'users', 'ownerOnly' => true],
        ['label' => 'Uji sistem', 'route' => 'admin.dashboard.uji.index', 'active' => 'admin.dashboard.uji.*', 'icon' => 'test', 'ownerOnly' => true],
    ];
    $navClass = $mobile
        ? 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors'
        : 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors';
@endphp
<nav aria-label="Menu admin" class="flex flex-col gap-1">
    @foreach($items as $item)
        @if(!($item['ownerOnly'] ?? false) || Auth::user()->role === 'owner')
            @php
                $available = Route::has($item['route']);
                $active = $available && request()->routeIs($item['active']);
                $itemClass = $navClass.' '.($active ? 'bg-brand text-ink' : 'text-white/75 hover:bg-white/10 hover:text-white');
            @endphp
            @if($available)
                <a href="{{ route($item['route']) }}" @if($active) aria-current="page" @endif @if($mobile) x-on:click="open=false" @endif class="{{ $itemClass }}">
            @else
                <span role="link" aria-disabled="true" title="Menu ini belum tersedia" class="{{ $itemClass }}">
            @endif
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        @switch($item['icon'])
                            @case('dashboard')<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>@break
                            @case('news')<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8M15 18h-5M10 6h8v4h-8V6Z"/>@break
                            @case('hacks')<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6M10 22h4"/>@break
                            @case('explore')<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/>@break
                            @case('gallery')<path d="M18 22H4a2 2 0 0 1-2-2V6"/><path d="m22 13-1.296-1.296a2.41 2.41 0 0 0-3.408 0L11 18"/><circle cx="12" cy="8" r="2"/><rect width="16" height="16" x="6" y="2" rx="2"/>@break
                            @case('analytics')<path d="M3 3v16a2 2 0 0 0 2 2h16M18 17V9M13 17V5M8 17v-3"/>@break
                            @case('users')<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>@break
                            @case('test')<path d="M10 2v7.527a2 2 0 0 1-.211.896L4.72 20.55a1 1 0 0 0 .9 1.45h12.76a1 1 0 0 0 .9-1.45l-5.069-10.127A2 2 0 0 1 14 9.527V2"/><path d="M8.5 2h7M7 16h10"/>@break
                        @endswitch
                    </svg>{{ $item['label'] }}
            @if($available)</a>@else</span>@endif
        @endif
    @endforeach
</nav>
