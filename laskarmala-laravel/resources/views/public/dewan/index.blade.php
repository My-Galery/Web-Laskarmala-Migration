@extends('layouts.public-pramuka49')
@section('document_title', 'Dewan Ambalan · PRAMUKA SMKN 49 JAKARTA')
@section('seo_title', 'Dewan Ambalan | PRAMUKA SMKN 49 JAKARTA')
@section('description', 'Susunan pengurus Dewan Ambalan Pramuka SMKN 49 Jakarta: Pemangku Adat, Pradana, Wakil Pradana, Kerani, HPD, Juru Uang, dan Ketua Komisi.')
@section('keywords', 'dewan ambalan, pengurus ambalan, struktur organisasi pramuka, pradana, pemangku adat')
@section('content')
<section class="page-head"><div class="container-public py-14 md:py-20"><h1 class="font-display max-w-3xl text-4xl font-medium leading-tight tracking-tight md:text-6xl">Pengurus ambalan</h1><p class="mt-4 max-w-2xl text-lg leading-8 text-ink-soft">Susunan Dewan Ambalan beserta garis perintah dan koordinasi antarjabatan.</p></div></section>

<div class="container-public mt-12 pb-6">
    <section aria-labelledby="dewan" class="min-w-0" x-data="dewanChart(@js($nodes), @js($lines), @js($levelLabels))" x-init="init()" @keydown.window.escape="selected = null">
        <h2 id="dewan" class="text-2xl font-bold">Dewan Ambalan</h2>
        <p class="mt-2 font-semibold">Sultan Iskandar. M - Laksamana Malahayati</p>
        <p class="text-ink-soft">Gugus Depan 04.417 - 04.418</p>
        <p class="mt-3 text-sm text-ink-soft"><span class="dw-petunjuk-sentuh">Geser ke samping untuk melihat seluruh bagan. Ketuk sebuah kotak untuk melihat hubungannya.</span></p>

        <div x-ref="scroller" class="dw-gulir">
            <div class="dw-kanvas dw-peta" :data-ada="selected ? '' : null" role="group" aria-label="Bagan struktur organisasi" @click="if ($event.target === $el || $event.target.tagName === 'svg') selected = null">
                <svg class="dw-garis-lapis" viewBox="0 0 1410 1790" preserveAspectRatio="none" aria-hidden="true">
                    @foreach($lines as $line)
                        <g class="dw-garis {{ $line['type'] }} {{ ($line['dashed'] ?? false) ? 'putus' : '' }} {{ ($line['small'] ?? false) ? 'kecil' : '' }}" :class="{aktif: activeLineIds.includes('{{ $line['id'] }}'), redup: selected && !activeLineIds.includes('{{ $line['id'] }}')}">
                            <path d="{{ $line['d'] }}" stroke-width="{{ $line['type'] === 'batas' ? 2.4 : (($line['small'] ?? false) ? 2.6 : 4.2) }}" @if($line['dashed'] ?? false) stroke-dasharray="9 8" @endif stroke-linejoin="miter" />
                            @foreach($line['dots'] ?? [] as [$x, $y])<circle cx="{{ $x }}" cy="{{ $y }}" r="{{ ($line['small'] ?? false) ? 5 : 7.5 }}" class="isi" />@endforeach
                            @foreach($line['arrows'] ?? [] as [$x, $y])
                                @php($head = ($line['small'] ?? false) ? 4.5 : 7)
                                @php($length = ($line['small'] ?? false) ? 9 : 14)
                                <path class="isi" d="M{{ $x - $head }} {{ $y - $length }}L{{ $x + $head }} {{ $y - $length }}L{{ $x }} {{ $y }}Z" />
                            @endforeach
                        </g>
                    @endforeach
                </svg>

                @foreach($nodes as $node)
                    <button type="button" data-id="{{ $node['id'] }}" class="dw-kartu tk-{{ $node['level'] }}" :class="{terpilih:selected === '{{ $node['id'] }}', terbuka:selected === '{{ $node['id'] }}', terkait:isRelated('{{ $node['id'] }}')}"
                        style="left:{{ $node['x'] / 1410 * 100 }}%;top:{{ $node['y'] / 1790 * 100 }}%;width:{{ $node['w'] / 1410 * 100 }}%;height:{{ $node['h'] / 1790 * 100 }}%;--fs:{{ $node['fs'] }}"
                        :aria-pressed="selected === '{{ $node['id'] }}'" aria-label="{{ implode(' ', $node['rows']) }}" @click.stop="selectNode('{{ $node['id'] }}')">
                        <span class="dw-dalam" aria-hidden="true"><span class="dw-muka dw-depan">@foreach($node['rows'] as $row)<span>{{ $row }}</span>@endforeach</span></span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="dw-legenda">
            <ul class="dw-legenda-warna"><template x-for="level in ['gudep','ambalan','hormat']" :key="level"><li><i :class="'tk-' + level"></i><span x-text="levelLabels[level]"></span></li></template></ul>
            <ul class="dw-legenda-garis">
                <li><svg viewBox="0 0 110 20" class="dw-contoh" aria-hidden="true"><circle cx="4" cy="10" r="4" fill="#0b0b0b"/><line x1="4" y1="10" x2="110" y2="10" stroke="#0b0b0b" stroke-width="2"/></svg><span>Garis Perintah</span><svg viewBox="0 0 110 20" class="dw-contoh" aria-hidden="true"><line x1="0" y1="10" x2="100" y2="10" stroke="#0b0b0b" stroke-width="2"/><path d="M110 10L98 5V15Z" fill="#0b0b0b"/></svg></li>
                <li><svg viewBox="0 0 110 20" class="dw-contoh" aria-hidden="true"><circle cx="4" cy="10" r="4" fill="#0b0b0b"/><line x1="4" y1="10" x2="110" y2="10" stroke="#0b0b0b" stroke-width="2"/></svg><span>Garis Koordinasi</span><svg viewBox="0 0 110 20" class="dw-contoh" aria-hidden="true"><line x1="0" y1="10" x2="106" y2="10" stroke="#0b0b0b" stroke-width="2"/><circle cx="106" cy="10" r="4" fill="#0b0b0b"/></svg></li>
                <li><svg viewBox="0 0 110 20" class="dw-contoh" aria-hidden="true"><line x1="0" y1="10" x2="110" y2="10" stroke="#0b0b0b" stroke-width="2" stroke-dasharray="5 4"/></svg><span>Anggota Bagian</span><svg viewBox="0 0 110 20" class="dw-contoh" aria-hidden="true"><line x1="0" y1="10" x2="110" y2="10" stroke="#0b0b0b" stroke-width="2" stroke-dasharray="5 4"/></svg></li>
            </ul>
        </div>

        <aside class="dw-sheet" :class="selected ? 'buka' : ''" role="dialog" aria-label="Keterangan jabatan" :aria-hidden="!selected" :inert="!selected">
            <template x-if="node">
                <div>
                    <span class="dw-sheet-pegangan" aria-hidden="true"></span>
                    <button type="button" class="dw-sheet-tutup" aria-label="Tutup keterangan" @click="selected = null">×</button>
                    <p class="dw-sheet-tingkat"><i :class="'tk-' + node.level"></i><span x-text="levelLabels[node.level]"></span></p>
                    <h3 x-text="node.rows.join(' ')"></h3>
                    <template x-for="group in relationGroups" :key="group.label">
                        <div class="dw-sheet-blok" x-show="group.items.length"><h4 x-text="group.label"></h4><div class="dw-sheet-chip"><template x-for="item in compact(group.items)" :key="item.id"><button type="button" @click="selectNode(item.id)" x-text="item.label"></button></template></div></div>
                    </template>
                    <p class="dw-sheet-kosong" x-show="relationGroups.every(group => !group.items.length)">Tidak ada garis yang menempel pada kotak ini.</p>
                </div>
            </template>
        </aside>
    </section>
</div>
@endsection
