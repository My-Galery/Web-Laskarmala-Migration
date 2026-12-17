@extends('layouts.berita-admin')

@section('title', 'Uji sistem')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-extrabold tracking-tight">Uji sistem</h1>
    <p class="mt-1 text-sm text-ink-soft">Menjalankan alur dari konten baru sampai terbit dan memeriksa tiap bagian berfungsi atau tidak.</p>
</div>

<div class="mb-6 rounded-2xl border border-slate-200 bg-brand-tint p-5 text-sm leading-7">
    <p>Uji otomatis memeriksa konfigurasi, koneksi, sesi/OTP, pemeriksa konten, route, dan renderer publik memakai hasil aktual. Uji tidak mengirim email.</p>
    <p class="mt-2">Pemeriksaan alur membuat baris uji sementara di dalam transaksi database dan menghapus berkas gambar uji setelahnya. Transaksi dibatalkan agar konten uji tidak dipublikasikan atau tersimpan permanen. Jalankan saat server tidak sedang dibebani.</p>
    <p class="mt-2">Uji form admin dan validasi HTTP untuk CRUD dijalankan dalam suite PHPUnit.</p>
</div>

<div class="flex flex-wrap items-center gap-3">
    <button id="run-system-test" type="button" class="btn btn-primary inline-flex items-center gap-2" data-url="{{ route('admin.dashboard.uji.run') }}" data-token="{{ csrf_token() }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86a1 1 0 0 0-1.5.86Z"/></svg>
        <span>Jalankan uji sistem</span>
    </button>
    <button id="copy-system-test" type="button" class="btn btn-soft hidden items-center gap-2">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></svg>
        <span>Salin laporan</span>
    </button>
</div>
<p id="system-test-pending" class="mt-3 hidden text-sm text-ink-soft" role="status">Sedang menguji. Jangan tutup halaman ini.</p>
<p id="system-test-error" class="mt-4 hidden rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700" role="alert"></p>
<div id="system-test-results" class="mt-6 hidden" aria-live="polite"></div>

<h2 class="mb-3 mt-12 font-bold">Yang perlu diuji manual</h2>
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <ol class="list-decimal space-y-2 pl-5 text-sm leading-7">
        @foreach($manualChecks as $manualCheck)<li>{{ $manualCheck }}</li>@endforeach
    </ol>
</section>

<script>
(() => {
    const runButton = document.getElementById('run-system-test');
    const copyButton = document.getElementById('copy-system-test');
    const pending = document.getElementById('system-test-pending');
    const error = document.getElementById('system-test-error');
    const output = document.getElementById('system-test-results');
    let results = [];
    const styles = {
        ok: { label: 'Berhasil', color: 'text-emerald-700', icon: '<circle cx="12" cy="12" r="10"/><path d="m8 12 2.5 2.5L16 9"/>' },
        gagal: { label: 'Gagal', color: 'text-red-700', icon: '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6m0-6 6 6"/>' },
        peringatan: { label: 'Peringatan', color: 'text-amber-700', icon: '<path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/>' },
        lewati: { label: 'Dilewati', color: 'text-ink-soft', icon: '<circle cx="12" cy="12" r="10"/><path d="M8 12h8"/>' },
    };
    const el = (tag, cls, text) => { const node = document.createElement(tag); if (cls) node.className = cls; if (text !== undefined) node.textContent = text; return node; };

    function render(items) {
        results = items;
        output.replaceChildren();
        const counts = { ok: 0, gagal: 0, peringatan: 0, lewati: 0 };
        items.forEach(item => counts[item.status] = (counts[item.status] || 0) + 1);
        const pills = el('div', 'flex flex-wrap gap-2 text-sm font-semibold');
        const pillClasses = {ok:'rounded-full bg-emerald-50 px-3 py-1 text-emerald-800',gagal:'rounded-full bg-red-50 px-3 py-1 text-red-800',peringatan:'rounded-full bg-amber-50 px-3 py-1 text-amber-900',lewati:'rounded-full bg-slate-100 px-3 py-1'};
        [['ok','berhasil'],['gagal','gagal'],['peringatan','peringatan'],['lewati','dilewati']].forEach(([key,label]) => pills.append(el('span', pillClasses[key], `${counts[key]} ${label}`)));
        output.append(pills);
        [...new Set(items.map(item => item.group))].forEach(group => {
            const card = el('section', 'mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white');
            card.append(el('h3', 'border-b border-slate-100 bg-surface px-5 py-3 font-bold', group));
            const list = el('ul', 'divide-y divide-slate-100');
            items.filter(item => item.group === group).forEach(item => {
                const style = styles[item.status] || styles.gagal;
                const row = el('li', 'flex gap-3 px-5 py-3 text-sm');
                const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                icon.setAttribute('width','18'); icon.setAttribute('height','18'); icon.setAttribute('viewBox','0 0 24 24'); icon.setAttribute('fill','none'); icon.setAttribute('stroke','currentColor'); icon.setAttribute('stroke-width','2'); icon.setAttribute('stroke-linecap','round'); icon.setAttribute('stroke-linejoin','round'); icon.setAttribute('aria-label',style.label); icon.classList.add('mt-0.5','shrink-0',...style.color.split(' '));
                const template = document.createElement('template'); template.innerHTML = style.icon; icon.append(template.content.cloneNode(true));
                const detail = el('div','min-w-0'); detail.append(el('p','font-semibold',item.name));
                if (item.detail) detail.append(el('p','mt-0.5 break-words text-ink-soft',item.detail));
                if (item.fix && item.status !== 'ok') { const fix=el('p','mt-1'); const strong=el('span','font-semibold','Perbaikan: '); fix.append(strong,document.createTextNode(item.fix)); detail.append(fix); }
                row.append(icon,detail); list.append(row);
            });
            card.append(list); output.append(card);
        });
        output.classList.remove('hidden'); copyButton.classList.remove('hidden'); copyButton.classList.add('inline-flex');
    }

    runButton.addEventListener('click', async () => {
        runButton.disabled = true; runButton.classList.add('opacity-60');
        runButton.querySelector('span').textContent = 'Menjalankan uji…';
        pending.classList.remove('hidden'); error.classList.add('hidden'); output.classList.add('hidden'); copyButton.classList.add('hidden');
        try {
            const response = await fetch(runButton.dataset.url, { method: 'POST', headers: { 'Accept':'application/json', 'X-CSRF-TOKEN':runButton.dataset.token, 'X-Requested-With':'XMLHttpRequest' }, credentials:'same-origin' });
            const payload = await response.json();
            if (!response.ok && !payload.results) throw new Error(payload.message || 'Uji terhenti sebelum selesai.');
            render(payload.results || []);
        } catch (exception) { error.textContent = exception instanceof Error ? exception.message : 'Uji terhenti sebelum selesai.'; error.classList.remove('hidden'); }
        finally { pending.classList.add('hidden'); runButton.disabled = false; runButton.classList.remove('opacity-60'); runButton.querySelector('span').textContent = 'Jalankan uji sistem'; }
    });
    copyButton.addEventListener('click', async () => {
        const text = results.map(item => `[${styles[item.status]?.label || 'Gagal'}] ${item.group} > ${item.name}${item.detail ? `: ${item.detail}` : ''}${item.fix && item.status !== 'ok' ? ` (Perbaikan: ${item.fix})` : ''}`).join('\n');
        try { await navigator.clipboard.writeText(text); copyButton.querySelector('span').textContent = 'Tersalin'; setTimeout(() => copyButton.querySelector('span').textContent = 'Salin laporan', 2000); }
        catch { window.prompt('Salin laporan:', text); }
    });
})();
</script>
@endsection
