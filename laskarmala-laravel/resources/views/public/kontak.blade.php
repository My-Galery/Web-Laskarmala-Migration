@extends('layouts.public-pramuka49')
@section('document_title', 'Kontak · PRAMUKA SMKN 49 JAKARTA')
@section('seo_title', 'Kontak | PRAMUKA SMKN 49 JAKARTA')
@section('description', 'Alamat sekretariat sanggar, peta lokasi, surel resmi, dan media sosial ambalan.')
@section('keywords', 'kontak ambalan, alamat sanggar pramuka')
@section('content')
<section class="page-head">
    <div class="container-public py-14 md:py-20">
        <h1 class="font-display max-w-3xl text-4xl font-medium leading-tight tracking-tight md:text-6xl">Kontak</h1>
        <p class="mt-4 max-w-2xl text-lg leading-8 text-ink-soft">Temui kami di sekretariat sanggar atau hubungi lewat kanal resmi berikut.</p>
    </div>
</section>

<div class="container-public mt-10 grid gap-8 lg:grid-cols-2">
    <div class="space-y-6">
        <div class="flex gap-4">
            <svg class="mt-1 shrink-0 text-brand-deep" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
            <div><p class="font-bold">SMK Negeri 49 Jakarta</p><p class="leading-7 text-ink-soft">{{ $address }}</p></div>
        </div>
        <div class="flex gap-4">
            <svg class="mt-1 shrink-0 text-brand-deep" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            <div><p class="font-bold">Surel resmi</p><a href="mailto:{{ $email }}" class="text-ink-soft underline hover:text-brand-deep">{{ $email }}</a></div>
        </div>
        <div>
            <p class="font-bold">Media sosial</p>
            <ul class="mt-3 space-y-2">
                @foreach($socialLinks as $social)
                    <li>
                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-ink-soft hover:text-brand-deep">
                            @if($social['label'] === 'Instagram')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/></svg>
                            @elseif($social['label'] === 'YouTube')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 8.2a3 3 0 0 1 2.1-2.1C6.5 5.6 9.1 5.4 12 5.4s5.5.2 7.4.7a3 3 0 0 1 2.1 2.1c.3 1.2.5 2.5.5 3.8s-.2 2.6-.5 3.8a3 3 0 0 1-2.1 2.1c-1.9.5-4.5.7-7.4.7s-5.5-.2-7.4-.7a3 3 0 0 1-2.1-2.1C2.2 14.6 2 13.3 2 12s.2-2.6.5-3.8Z"/><path d="m10 9 5 3-5 3z"/></svg>
                            @else
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                            @endif
                            {{ $social['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="overflow-hidden rounded-2xl border border-slate-200">
        <iframe title="Peta lokasi sekretariat sanggar" src="{{ $mapEmbed }}" class="h-80 w-full lg:h-full lg:min-h-96" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
</div>
@endsection
