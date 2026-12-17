@extends('layouts.public-pramuka49')
@section('document_title', 'Tentang Kami · PRAMUKA SMKN 49 JAKARTA')
@section('description', 'Sejarah, visi dan misi, makna logo, serta pangkalan Pramuka SMK Negeri 49 Jakarta.')
@section('seo_title', 'Tentang Kami | PRAMUKA SMKN 49 JAKARTA')
@section('keywords', 'sejarah ambalan, visi misi pramuka, makna logo, arti logo ambalan, pangkalan sekolah')
@section('content')
<section class="page-head">
    <div class="container-public py-14 md:py-20">
        <h1 class="font-display max-w-3xl text-4xl font-medium leading-tight tracking-tight md:text-6xl">Tentang kami</h1>
        <p class="mt-4 max-w-2xl text-lg leading-8 text-ink-soft">Ambalan tempat penegak belajar memimpin, mengabdi, dan berpetualang bersama.</p>
    </div>
</section>

<div class="container-public mt-12 grid gap-14">
    <section aria-labelledby="sejarah" class="grid gap-4 md:grid-cols-[1fr_2fr] md:gap-12">
        <h2 id="sejarah" class="text-2xl font-bold">Sejarah ambalan</h2>
        <p class="leading-8 text-ink-soft">Ambalan di Pangkalan SMKN 49 Jakarta dirintis sejak sekolah masih bernama SMEA 31 Jakarta melalui berdirinya Ambalan Tisa Marzuela sebagai pelopor nilai kedisiplinan, kepemimpinan, dan pengabdian. Pada tahun 2023, organisasi berkembang dengan membentuk Ambalan Pattimura (Putra) dan Ambalan Christina Martha Tiahahu (Putri) sebagai simbol keberanian serta keteguhan kaum muda. Seiring perkembangan sekolah, identitas Ambalan kembali disempurnakan dengan menetapkan tokoh maritim dari satu era kejayaan bahari yang sama, yaitu Ambalan Sultan Iskandar Muda (Putra) dan Ambalan Laksamana Malahayati (Putri), guna memperkuat jati diri organisasi tanpa meninggalkan tradisi dan nilai luhur para pendiri.</p>
    </section>

    <section aria-labelledby="visimisi" class="grid gap-4 md:grid-cols-[1fr_2fr] md:gap-12">
        <h2 id="visimisi" class="text-2xl font-bold">Visi dan misi</h2>
        <div class="space-y-5 leading-8">
            <p><strong>Visi.</strong> Menjadi wadah pembinaan Pramuka Penegak berlandaskan Tri Satya dan Dasa Dharma Pramuka untuk mencetak generasi muda yang visioner, tangguh, bermental penjelajah, unggul dalam kompetensi, serta harmonis dalam kolaborasi dengan tetap menjaga tradisi dan jati diri Ambalan.</p>
            <div><p class="font-bold">Misi</p><ul class="mt-2 list-disc space-y-2 pl-6 text-ink-soft">
                <li>Menanamkan karakter kepemimpinan, ketegasan, kedisiplinan, dan pemikiran yang visioner.</li>
                <li>Membangun mental tangguh, percaya diri, mandiri, serta daya lenting (resiliensi) dalam menghadapi tantangan.</li>
                <li>Mengembangkan penguasaan kompetensi keahlian dan inovasi yang adaptif terhadap perkembangan zaman.</li>
                <li>Mewujudkan sinergi, rasa saling menghormati, dan kolaborasi harmonis antara Ambalan Putra dan Putri.</li>
                <li>Melestarikan nilai-nilai luhur, kehormatan diri, pengabdian, serta adat istiadat warisan para pendiri Ambalan.</li>
            </ul></div>
        </div>
    </section>

    <section aria-labelledby="makna-logo" class="grid gap-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16">
        <figure class="self-start lg:sticky lg:top-32">
            <div class="rounded-3xl bg-brand-tint p-6 sm:p-10"><img src="{{ asset('master/logo.png') }}" alt="Logo Ambalan Sultan Iskandar Muda - Laksamana Malahayati, Pangkalan SMK Negeri 49 Jakarta" width="720" height="720" class="mx-auto h-auto w-full max-w-sm"></div>
            <figcaption class="mt-3 text-center text-sm text-ink-soft">Logo resmi ambalan</figcaption>
        </figure>
        <div>
            <h2 id="makna-logo" class="text-2xl font-bold">Makna logo</h2>
            <p class="mt-3 max-w-2xl leading-8 text-ink-soft">Setiap gambar dan warna pada logo ini menjadi pengingat bagi anggota tentang nilai dan semangat yang dijaga bersama.</p>
            <h3 class="mt-10 text-lg font-bold">Makna unsur gambar</h3>
            <ol class="mt-4 divide-y divide-ink/10 border-y border-ink/10">
                @foreach($unsur as $index => $item)
                    <li class="flex gap-4 py-4"><span aria-hidden="true" class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-tint text-sm font-bold text-brand-deep">{{ $index + 1 }}</span><div class="min-w-0"><p class="font-semibold">{{ $item['nama'] }}</p><p class="mt-1 leading-7 text-ink-soft">{{ $item['makna'] }}</p></div></li>
                @endforeach
            </ol>
            <h3 class="mt-10 text-lg font-bold">Makna warna</h3>
            <ul class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach($warna as $item)
                    <li class="flex gap-4 rounded-2xl border border-ink/10 p-4"><span aria-hidden="true" class="h-12 w-12 shrink-0 rounded-full border border-ink/15" style="background: {{ $item['hex'] }}"></span><div class="min-w-0"><p class="font-semibold">{{ $item['nama'] }} <span class="ml-1 font-mono text-xs font-normal text-ink-soft">{{ $item['hex'] }}</span></p><p class="mt-1 text-sm leading-6 text-ink-soft">{{ $item['makna'] }}</p></div></li>
                @endforeach
            </ul>
        </div>
    </section>

    <section aria-labelledby="dewan" class="grid gap-4 md:grid-cols-[1fr_2fr] md:gap-12">
        <h2 id="dewan" class="text-2xl font-bold">Dewan ambalan</h2>
        <div><p class="leading-8 text-ink-soft">Lihat susunan pengurus Dewan Ambalan beserta garis perintah dan koordinasinya.</p><a href="{{ url('/dewan') }}" class="mt-4 inline-flex items-center gap-1.5 font-semibold text-brand-deep underline-offset-4 hover:underline">Lihat struktur pengurus <span aria-hidden="true">→</span></a></div>
    </section>

    <section aria-labelledby="pangkalan" class="rounded-2xl bg-brand-tint p-8">
        <h2 id="pangkalan" class="text-2xl font-bold">Pangkalan SMK Negeri 49 Jakarta</h2>
        <p class="mt-3 max-w-2xl leading-8 text-ink-soft">Pramuka SMKN 49 Jakarta. Nomor gugus depan: 04.417 - 04.418. Kwartir ranting: Cilincing.</p>
    </section>
</div>
@endsection
