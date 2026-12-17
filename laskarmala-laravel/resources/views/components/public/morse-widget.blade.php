<div x-data="morseWidget" x-on:keydown.escape.window="if (expanded) closePanel()" class="mw-root no-print">
    <div x-cloak x-show="notification && !open" class="mw-notif" x-bind:class="notificationLeaving ? 'keluar' : ''" role="status">
        <button type="button" class="mw-notif-isi" x-on:click="openPanel()">
            <b>Baru: Penerjemah Sandi Morse</b>
            <span>Tulis namamu, dengarkan kodenya dan lihat kedipnya.</span>
        </button>
        <button type="button" class="mw-notif-x" aria-label="Tutup pemberitahuan" x-on:click="dismissNotification()">&times;</button>
    </div>

    <section x-cloak x-show="open" id="mw-panel" class="mw-panel" x-bind:class="closing ? 'keluar' : 'masuk'" role="dialog" aria-label="Penerjemah sandi Morse" aria-modal="false" style="--mw-buka:700ms;--mw-tutup:550ms">
        <header class="mw-kepala">
            <div><h2>Sandi Morse</h2><p>Tulis, dengar, dan lihat kedipnya.</p></div>
            <button type="button" class="mw-tutup" x-on:click="closePanel()" aria-label="Tutup">&times;</button>
        </header>

        <div class="mw-tab" role="tablist" aria-label="Mode konversi">
            <button type="button" role="tab" x-bind:aria-selected="mode === 'text'" x-on:click="changeMode('text')">Teks → Morse</button>
            <button type="button" role="tab" x-bind:aria-selected="mode === 'morse'" x-on:click="changeMode('morse')">Morse → Teks</button>
        </div>

        <div x-show="mode === 'text'">
            <label for="mw-teks" class="sr-only">Teks yang akan diterjemahkan</label>
            <textarea id="mw-teks" x-model="input" class="mw-input" rows="3" maxlength="120" placeholder="Ketik di sini, misalnya nama Anda"></textarea>
            <div class="mw-chips">
                <span>Coba:</span>
                <button type="button" x-on:click="setExample('PRAMUKA')">PRAMUKA</button>
                <button type="button" x-on:click="setExample('SIAGA')">SIAGA</button>
                <button type="button" x-on:click="setExample('PRAMUKA SMKN 49 JAKARTA')">PRAMUKA SMKN 49 JAKARTA</button>
            </div>

            <div class="mw-hasil" aria-live="polite">
                <span x-show="result" class="mw-sudah" x-text="result.slice(0, cursor)"></span><span x-show="result" x-text="result.slice(cursor)"></span>
                <span x-show="!result" class="mw-kosong">Hasil sandi muncul di sini.</span>
            </div>
            <p x-cloak x-show="notices.length" class="mw-catatan">Dilewati karena tidak punya sandi: <span class="font-mono" x-text="notices.join(' ')"></span></p>

            <div class="mw-kontrol">
                <span class="mw-lampu" x-bind:class="lamp ? 'nyala' : ''" aria-hidden="true"></span>
                <button type="button" class="mw-btn utama" x-show="!playing" x-on:click="play()" x-bind:disabled="!result">▶ Putar</button>
                <button type="button" class="mw-btn" x-cloak x-show="playing" x-on:click="stop()">Berhenti</button>
                <button type="button" class="mw-btn" x-on:click="copy()" x-bind:disabled="!result" x-text="copied ? 'Tersalin' : 'Salin'"></button>
                <button type="button" class="mw-btn" x-on:click="clear()" x-bind:disabled="!input">Hapus</button>
            </div>
            <label class="mw-kecepatan"><span>Kecepatan: <span x-text="speed"></span> kata/menit</span><input type="range" min="5" max="20" x-model.number="speed" x-on:input="stop()"></label>
        </div>

        <div x-show="mode === 'morse'">
            <label for="mw-morse" class="sr-only">Kode Morse yang akan diterjemahkan</label>
            <textarea id="mw-morse" x-model="input" class="mw-input mw-mono" rows="3" placeholder=".--. .-. .- -- ..- -.- .-"></textarea>
            <div class="mw-chips">
                <span>Tombol:</span>
                <button type="button" x-on:click="appendMorse('.')">titik .</button>
                <button type="button" x-on:click="appendMorse('-')">garis -</button>
                <button type="button" x-on:click="appendMorse(' ')">spasi huruf</button>
                <button type="button" x-on:click="appendMorse(' / ')">spasi kata</button>
            </div>
            <div class="mw-hasil mw-besar" aria-live="polite"><span x-show="result" x-text="result"></span><span x-show="!result" class="mw-kosong">Terjemahan muncul di sini.</span></div>
            <p x-cloak x-show="notices.length" class="mw-catatan">Kode tidak dikenali: <span class="font-mono" x-text="notices.join('  ')"></span></p>
            <p class="mw-catatan">Pisahkan huruf dengan spasi dan kata dengan “ / ”.</p>
            <div class="mw-kontrol">
                <button type="button" class="mw-btn" x-on:click="copy()" x-bind:disabled="!result" x-text="copied ? 'Tersalin' : 'Salin'"></button>
                <button type="button" class="mw-btn" x-on:click="clear()" x-bind:disabled="!input">Hapus</button>
            </div>
        </div>
        <p x-cloak x-show="playbackError" role="status" class="mw-catatan">Audio Morse tidak dapat diputar pada perangkat ini.</p>
        <p class="mw-catatan mw-kaki">Bunyi diputar lewat perangkat Anda, naikkan volume bila perlu.</p>
    </section>

    <button type="button" class="mw-fab" x-bind:aria-expanded="expanded" aria-controls="mw-panel" aria-label="Buka penerjemah sandi Morse" x-bind:aria-label="expanded ? 'Tutup penerjemah sandi Morse' : 'Buka penerjemah sandi Morse'" x-on:click="expanded ? closePanel() : openPanel()">
        <span class="ik ik-morse" aria-hidden="true"><svg viewBox="0 0 32 32" width="26" height="26"><circle cx="6" cy="16" r="3" fill="#6abce2"/><rect x="12" y="13" width="8" height="6" rx="3" fill="#fff"/><circle cx="26" cy="16" r="3" fill="#6abce2"/></svg></span>
        <span class="ik ik-x" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#1e293b" stroke-width="3" stroke-linecap="round"><path d="M5 5l14 14M19 5L5 19"/></svg></span>
    </button>
</div>
