<!doctype html>
<html lang="id">
<head>
    @php
        $seoBaseUrl = \App\Support\PublicSiteUrl::base();
        $seoCanonicalUrl = trim($__env->yieldContent('canonical_url', $seoBaseUrl.(request()->getPathInfo() ?: '/')));
        $seoTitle = trim($__env->yieldContent('seo_title', trim($__env->yieldContent('title', 'Galeri dan berita')).' | PRAMUKA SMKN 49 JAKARTA'));
        $seoDescription = trim($__env->yieldContent('description', 'Kabar terbaru dari lapangan, foto, dan video dokumentasi kegiatan dari tahun ke tahun.'));
        $seoKeywords = trim($__env->yieldContent('keywords', 'pramuka, ambalan, kepramukaan'));
        $seoImage = $seoBaseUrl.'/master/og-share.jpg';
        $organizationSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $seoBaseUrl.'/#organization',
            'name' => 'Pramuka SMKN 49 Jakarta',
            'url' => $seoBaseUrl,
            'email' => 'pramukainti49@gmail.com',
            'address' => 'Jl. Sarang Bango No.1, RT.6/RW.4, Marunda, Kec. Cilincing, Jkt Utara, Daerah Khusus Ibukota Jakarta 14150',
            'sameAs' => ['https://www.instagram.com/pramuka_49/', 'https://www.youtube.com/@Laskarmala49', 'https://facebook.com/ambalan.contoh'],
        ];
    @endphp
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#6ABCE2">
    @if (View::hasSection('document_title'))
        <title>@yield('document_title')</title>
    @else
        <title>@yield('title', 'Galeri dan berita') · PRAMUKA SMKN 49 JAKARTA</title>
    @endif
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="keywords" content="{{ $seoKeywords }}">
    <meta name="robots" content="@yield('robots', 'index,follow')">
    <link rel="canonical" href="{{ $seoCanonicalUrl }}">
    <meta property="og:title" content="{{ $__env->yieldContent('og_title', $seoTitle) }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoCanonicalUrl }}">
    <meta property="og:site_name" content="PRAMUKA SMKN 49 JAKARTA">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $__env->yieldContent('og_title', $seoTitle) }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $__env->yieldContent('og_title', $seoTitle) }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @hasSection('og_published_time')<meta property="article:published_time" content="@yield('og_published_time')">@endif
    <link rel="icon" href="{{ asset('master/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('master/icon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('master/apple-icon.png') }}">
    <script>
        (() => {
            try {
                const force = /[?&]intro(=|&|$)/.test(location.search);
                if (!force && (sessionStorage.getItem('intro') || location.pathname.startsWith('/admin'))) {
                    document.documentElement.dataset.intro = 'skip';
                } else {
                    sessionStorage.setItem('intro', '1');
                }
            } catch {}
            try {
                const startedAt = Number(sessionStorage.getItem('p49-nav-started'));
                if (startedAt > 0) {
                    window.__p49NavStartedAt = startedAt;
                    sessionStorage.removeItem('p49-nav-started');
                }
            } catch {}
        })();
    </script>
    <noscript><style>.cine{display:none!important}</style></noscript>
    @yield('meta')
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($organizationSchema) !!}</script>
    @if(config('services.google_analytics.measurement_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode(config('services.google_analytics.measurement_id')) }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',@json(config('services.google_analytics.measurement_id')));</script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-ink antialiased">
<div id="cine-intro" class="cine" data-fase="main" role="dialog" aria-modal="true" aria-label="Pengantar situs">
    <p class="sr-only">Animasi pembuka situs.</p>
    <div class="cine-cahaya" aria-hidden="true"></div>
    <div class="cine-isi" aria-hidden="true">
        <p class="cine-nama">
            @php($introIndex = 0)
            @foreach(['PRAMUKA', 'SMKN', '49', 'JAKARTA'] as $introWord)
                <span class="kata">@foreach(preg_split('//u', $introWord, -1, PREG_SPLIT_NO_EMPTY) as $letter)<span class="h" style="--i:{{ $introIndex++ }}">{{ $letter }}</span>@endforeach</span>
            @endforeach
        </p>
    </div>
</div>
<div id="nav-loader" class="nav-loader no-print" data-busy="false" aria-hidden="true">
    <div class="loader-wrap" role="status" aria-live="polite">
        <div class="sinyal" aria-hidden="true"><i></i><b></b><i></i><b></b><i></i></div>
        <div class="sinyal-garis" aria-hidden="true"></div>
        <p class="loader-text">Memuat halaman…</p>
    </div>
</div>
<div id="scroll-progress" class="scroll-progres no-print" aria-hidden="true"></div>
<div id="cursor-glow" class="cursor-glow no-print" aria-hidden="true"></div>
<a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>
<header class="no-print sticky top-0 z-40 border-b border-slate-200/70 bg-white/90 backdrop-blur" x-data="{open:false}">
    <div class="bg-brand-deep text-white" x-data="{tanggal:'',jam:'',init(){const update=()=>{const now=new Date();const zone='Asia/Jakarta';this.tanggal=new Intl.DateTimeFormat('id-ID',{weekday:'long',day:'2-digit',month:'long',year:'numeric',timeZone:zone}).format(now);this.jam=new Intl.DateTimeFormat('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23',timeZone:zone}).format(now).replace(/:/g,'.')};update();setInterval(update,1000)}}">
        <div class="container-public flex h-6 items-center justify-between gap-4 text-xs font-medium">
            <p class="-ml-2 truncate sm:-ml-6">Pramuka SMK Negeri 49 Jakarta</p>
            <p class="flex shrink-0 items-center gap-3"><span class="hidden md:inline" x-text="tanggal"></span><span class="font-mono font-bold tabular-nums"><span x-text="jam">--.--.--</span> WIB</span></p>
        </div>
    </div>
    <div class="container-public flex h-16 items-center justify-between">
        <a href="{{ url('/') }}" class="flex items-center gap-2.5 font-extrabold tracking-tight"><img src="{{ asset('master/logo.png') }}" alt="Logo PRAMUKA SMKN 49 JAKARTA" width="36" height="36" class="h-9 w-9 object-contain">PRAMUKA SMKN 49 JAKARTA</a>
        <div class="hidden items-center gap-3 lg:flex">
            <nav id="nav-primary" aria-label="Navigasi utama" class="relative flex items-stretch gap-1">
                <span class="nav-pill" aria-hidden="true"></span>
                @foreach([['/', 'Beranda'], ['/tentang', 'Tentang'], ['/hacks', 'Hacks'], ['/galeri', 'Galeri'], ['/dewan', 'Dewan Ambalan'], ['/kontak', 'Kontak']] as [$href, $label])
                    @php($menuPath = ltrim($href, '/'))
                    @php($isActive = $href === '/' ? request()->path() === '/' : (request()->path() === $menuPath || str_starts_with(request()->path(), $menuPath.'/')))
                    <a href="{{ url($href) }}" data-nav-href="{{ $href }}" @class(['relative z-10 rounded-lg px-3 py-2 text-sm font-semibold transition-colors duration-300', 'bg-brand-tint text-brand-deep' => $isActive, 'text-ink-soft hover:text-ink' => ! $isActive]) @if($isActive) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <a href="{{ route('explore.index') }}" @class(['rounded-lg bg-brand-deep px-4 py-2 text-sm font-bold text-white shadow-sm transition-colors hover:bg-brand', 'ring-2 ring-brand ring-offset-2' => request()->routeIs('explore.*')]) @if(request()->routeIs('explore.*')) aria-current="page" @endif>Explore</a>
        </div>
        <button class="grid h-10 w-10 place-items-center rounded-lg border border-slate-200 lg:hidden" type="button" aria-expanded="false" aria-controls="menu-mobile" aria-label="Buka menu" x-on:click="open=!open" x-bind:aria-expanded="open" x-bind:aria-label="open ? 'Tutup menu' : 'Buka menu'">
            <svg x-show="!open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <svg x-cloak x-show="open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>
        </button>
    </div>
    <nav id="menu-mobile" x-cloak x-show="open" x-transition class="menu-turun border-t border-slate-200 bg-white lg:hidden" aria-label="Navigasi seluler">
        <div class="container-public flex flex-col py-3">
            @foreach([['/', 'Beranda'], ['/tentang', 'Tentang'], ['/hacks', 'Hacks'], ['/galeri', 'Galeri'], ['/dewan', 'Dewan Ambalan'], ['/kontak', 'Kontak'], ['/jelajahi', 'Explore']] as [$href, $label])
                @php($menuPath = ltrim($href, '/'))
                @php($isActive = $href === '/' ? request()->path() === '/' : (request()->path() === $menuPath || str_starts_with(request()->path(), $menuPath.'/')))
                <a href="{{ url($href) }}" x-on:click="open=false" @class(['rounded-lg px-3 py-3 text-base font-semibold', 'bg-brand-tint text-brand-deep' => $isActive])>{{ $label }}</a>
            @endforeach
        </div>
    </nav>
</header>
<main id="konten"><div class="page-in">@yield('content')</div></main>
<footer class="no-print mt-24 border-t border-slate-200 bg-surface">
    <div class="container-public grid gap-10 py-12 md:grid-cols-3">
        <div><p class="text-lg font-extrabold">Pramuka SMKN 49 Jakarta</p><p class="mt-2 max-w-xs text-sm leading-6 text-ink-soft">Setia pada Tri Satya, mengabdi pada bangsa dan negara.</p></div>
        <nav aria-label="Navigasi footer"><p class="mb-3 font-bold">Jelajahi</p><ul class="grid grid-cols-2 gap-2 text-sm text-ink-soft">
            @foreach([['/', 'Beranda'], ['/tentang', 'Tentang'], ['/hacks', 'Hacks'], ['/galeri', 'Galeri'], ['/dewan', 'Dewan Ambalan'], ['/kontak', 'Kontak']] as [$href, $label])<li><a href="{{ url($href) }}" class="hover:text-brand-deep">{{ $label }}</a></li>@endforeach
        </ul></nav>
        <div><p class="mb-3 font-bold">Hubungi kami</p><a href="mailto:pramukainti49@gmail.com" class="flex items-center gap-2 text-sm text-ink-soft hover:text-brand-deep"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>pramukainti49@gmail.com</a>
            <div class="mt-4 flex gap-2">
                <a href="https://www.instagram.com/pramuka_49/" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="grid h-10 w-10 place-items-center rounded-lg bg-white text-ink-soft ring-1 ring-slate-200 hover:text-brand-deep"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/></svg></a>
                <a href="https://www.youtube.com/@Laskarmala49" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="grid h-10 w-10 place-items-center rounded-lg bg-white text-ink-soft ring-1 ring-slate-200 hover:text-brand-deep"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.6 3.6 12 3.6 12 3.6s-7.6 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.8.5 9.4.5 9.4.5s7.6 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg></a>
                <a href="https://facebook.com/ambalan.contoh" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="grid h-10 w-10 place-items-center rounded-lg bg-white text-ink-soft ring-1 ring-slate-200 hover:text-brand-deep"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-8h2.7l.4-3.1h-3.1v-2c0-.9.3-1.5 1.6-1.5h1.7V3.6c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.1H7.3V13h2.8v8h3.4Z"/></svg></a>
            </div>
        </div>
    </div>
    <div class="border-t border-slate-200 py-5 text-center text-xs text-ink-soft">© {{ now()->year }} Pramuka SMKN 49 Jakarta. Satyaku kudarmakan, darmaku kubaktikan.</div>
</footer>
@include('components.public.morse-widget')
</body></html>
