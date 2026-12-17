@extends('layouts.public-pramuka49')

@section('document_title', 'Pencapaian Belajar | Explore Pramuka49')
@section('seo_title', 'Pencapaian Belajar | Explore Pramuka49')
@section('description', 'Lihat catatan pencapaian aktivitas belajar Pramuka yang tersimpan di browser ini.')
@section('canonical_url', \App\Support\PublicSiteUrl::base().route('explore.achievements.index', [], false))
@section('og_type', 'website')
@section('meta')
    @php($crumb = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Beranda','item'=>\App\Support\PublicSiteUrl::base().'/'],['@type'=>'ListItem','position'=>2,'name'=>'Explore','item'=>\App\Support\PublicSiteUrl::base().route('explore.index', [], false)],['@type'=>'ListItem','position'=>3,'name'=>'Pencapaian','item'=>\App\Support\PublicSiteUrl::base().route('explore.achievements.index', [], false)]]])
    <script type="application/ld+json">{!! Illuminate\Support\Js::encode($crumb) !!}</script>
@endsection

@section('content')
<section class="border-b border-brand-deep/15 bg-surface"><div class="container-public py-12 md:py-16"><a href="{{ route('explore.index') }}" class="text-sm font-semibold text-brand-deep underline underline-offset-4">← Kembali ke Explore</a><p class="mt-7 text-xs font-bold uppercase tracking-[0.22em] text-brand-deep">Catatan belajarmu</p><h1 class="font-display mt-3 text-4xl font-medium tracking-tight md:text-5xl">Pencapaian</h1><p class="mt-4 max-w-3xl text-lg leading-8 text-ink-soft">Badge pribadi mencatat aktivitas di browser ini. Badge bukan sertifikat, tanda kecakapan, atau bukti penguasaan; data LocalStorage dapat diubah dan tidak disinkronkan antarperangkat.</p></div></section>
<main class="container-public py-10 md:py-14" data-explore-achievements>
    <p class="rounded-xl bg-surface p-4 text-sm leading-6 text-ink-soft" data-achievement-storage role="status" aria-live="polite">Catatan disimpan di browser ini saja.</p>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-achievement-list></div>
    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6"><h2 class="font-display text-xl font-medium">Hapus progres pencapaian</h2><p class="mt-2 text-sm leading-6 text-ink-soft">Tindakan ini akan menghapus progres dan pencapaian yang tersimpan di browser/perangkat ini. Pencapaian yang tersedia di website tidak akan dihapus.</p><button type="button" data-explore-progress-reset class="mt-4 rounded-xl bg-red-700 px-5 py-3 font-semibold text-white shadow-sm transition-colors hover:bg-red-800 focus:outline-none focus:ring-2 focus:ring-red-700 focus:ring-offset-2">Hapus Progres Pencapaian</button></section>
</main>
@endsection
