"use client";
import { useCallback, useEffect, useRef, useState } from "react";
import { bangunJadwal, morseKeTeks } from "@/lib/morse";
import { SITE } from "@/lib/site";

/* =====================================================================
   PENERJEMAH SANDI MORSE (tombol melayang di pojok kanan bawah)
   Teks → Morse: dengan bunyi dan lampu berkedip. Morse → Teks: ketik titik dan garis.
   Mengatur: batas panjang, nada, dan kecepatan awal di konstanta berikut.
   ===================================================================== */
const MAKS_HURUF = 120;   // batas panjang teks agar jadwal bunyi tidak terlalu panjang
const NADA_HZ = 620;      // tinggi nada bunyi
const WPM_AWAL = 10;      // kecepatan awal (kata per menit)
const DURASI_BUKA = 700;  // ms, lama panel membuka (makin besar makin lambat)
const DURASI_TUTUP = 550; // ms, lama panel menutup
const NOTIF_MODE: "sesi" | "selamanya" = "sesi"; // "sesi": tampil sekali per sesi tab (seperti intro). "selamanya": sekali saja per browser.
const NOTIF_TUNDA = 1300; // ms setelah intro selesai
const NOTIF_TAMPIL = 9000; // ms sebelum hilang sendiri
const NOTIF_KUNCI = "morse-notif";

export default function MorseWidget() {
  const [siap, setSiap] = useState(false);
  const [tampil, setTampil] = useState(false);   // panel ada di layar
  const [menutup, setMenutup] = useState(false);  // sedang animasi menutup
  const [notif, setNotif] = useState(false);
  const [notifKeluar, setNotifKeluar] = useState(false);
  const buka = tampil && !menutup;
  const [mode, setMode] = useState<"teks" | "morse">("teks");
  const [teks, setTeks] = useState("");
  const [morse, setMorse] = useState("");
  const [wpm, setWpm] = useState(WPM_AWAL);
  const [main, setMain] = useState(false);
  const [lampu, setLampu] = useState(false);
  const [kursor, setKursor] = useState(0);
  const [tersalin, setTersalin] = useState(false);
  const ctx = useRef<AudioContext | null>(null);
  const raf = useRef(0);
  const fab = useRef<HTMLButtonElement>(null);
  const area = useRef<HTMLTextAreaElement>(null);

  // Tampil setelah intro selesai
  useEffect(() => {
    const id = setInterval(() => { if (!document.querySelector(".cine")) { setSiap(true); clearInterval(id); } }, 400);
    return () => clearInterval(id);
  }, []);

  // Pemberitahuan fitur: hanya sekali (lihat NOTIF_MODE). Tambahkan ?notif di alamat untuk memaksa tampil.
  const tutupNotif = useCallback(() => { setNotifKeluar(true); setTimeout(() => { setNotif(false); setNotifKeluar(false); }, 450); }, []);
  useEffect(() => {
    if (!siap) return;
    const paksa = /[?&]notif(=|&|$)/.test(window.location.search);
    const gudang = () => (NOTIF_MODE === "sesi" ? window.sessionStorage : window.localStorage);
    let sudah = false;
    try { sudah = !!gudang().getItem(NOTIF_KUNCI); } catch {}
    if (sudah && !paksa) return;
    try { gudang().setItem(NOTIF_KUNCI, "1"); } catch {}
    const t1 = setTimeout(() => setNotif(true), NOTIF_TUNDA);
    const t2 = setTimeout(tutupNotif, NOTIF_TUNDA + NOTIF_TAMPIL);
    return () => { clearTimeout(t1); clearTimeout(t2); };
  }, [siap, tutupNotif]);

  const berhenti = useCallback(() => {
    cancelAnimationFrame(raf.current);
    ctx.current?.close().catch(() => {});
    ctx.current = null;
    setMain(false); setLampu(false); setKursor(0);
  }, []);
  useEffect(() => berhenti, [berhenti]);

  const jadwal = bangunJadwal(teks.slice(0, MAKS_HURUF), 1.2 / wpm);
  const hasilTeks = morseKeTeks(morse);

  const putar = () => {
    berhenti();
    const j = bangunJadwal(teks.slice(0, MAKS_HURUF), 1.2 / wpm);
    if (!j.segs.length) return;
    const AC = window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext;
    const c = new AC();
    ctx.current = c;
    const osc = c.createOscillator(), gain = c.createGain();
    osc.type = "sine"; osc.frequency.value = NADA_HZ; gain.gain.value = 0;
    osc.connect(gain).connect(c.destination);
    const t0 = c.currentTime + 0.08;
    for (const s of j.segs) { // transisi singkat agar tidak ada bunyi "klik"
      gain.gain.setTargetAtTime(0.3, t0 + s.start, 0.004);
      gain.gain.setTargetAtTime(0, t0 + s.end, 0.004);
    }
    osc.start(t0); osc.stop(t0 + j.total + 0.3);
    setMain(true);
    const tick = () => {
      if (!ctx.current) return;
      const t = c.currentTime - t0;
      setLampu(j.segs.some((s) => t >= s.start && t < s.end));
      let pos = 0;
      for (const s of j.segs) if (t >= s.start) pos = s.pos;
      setKursor(pos);
      if (t > j.total + 0.15) { berhenti(); return; }
      raf.current = requestAnimationFrame(tick);
    };
    raf.current = requestAnimationFrame(tick);
  };

  const bukaPanel = useCallback(() => { setNotif(false); setMenutup(false); setTampil(true); }, []);
  const tutup = useCallback(() => {
    berhenti(); setMenutup(true); fab.current?.focus();
    setTimeout(() => { setTampil(false); setMenutup(false); }, DURASI_TUTUP);
  }, [berhenti]);
  useEffect(() => {
    if (!buka) return;
    area.current?.focus({ preventScroll: true });
    const k = (e: KeyboardEvent) => { if (e.key === "Escape") tutup(); };
    window.addEventListener("keydown", k);
    return () => window.removeEventListener("keydown", k);
  }, [buka, tutup]);

  const salin = async () => {
    const isi = mode === "teks" ? jadwal.kode : hasilTeks.teks;
    if (!isi) return;
    try { await navigator.clipboard.writeText(isi); setTersalin(true); setTimeout(() => setTersalin(false), 1800); } catch { window.prompt("Salin hasil:", isi); }
  };
  const contoh = (t: string) => { berhenti(); setMode("teks"); setTeks(t); area.current?.focus(); };
  const namaBersih = SITE.name.replace(/[^A-Za-z0-9 ]/g, "").trim();

  if (!siap) return null;
  return (
    <>
      {notif && !tampil && (
        <div className={`mw-notif no-print ${notifKeluar ? "keluar" : ""}`} role="status">
          <button type="button" className="mw-notif-isi" onClick={bukaPanel}>
            <b>Baru: Penerjemah Sandi Morse</b>
            <span>Tulis namamu, dengarkan kodenya dan lihat kedipnya.</span>
          </button>
          <button type="button" className="mw-notif-x" aria-label="Tutup pemberitahuan" onClick={tutupNotif}>×</button>
        </div>
      )}

      <button ref={fab} type="button" className="mw-fab no-print" aria-expanded={buka} aria-controls="mw-panel"
        aria-label={buka ? "Tutup penerjemah sandi Morse" : "Buka penerjemah sandi Morse"}
        onClick={() => (buka ? tutup() : bukaPanel())}>
        <span className="ik ik-morse" aria-hidden>
          <svg viewBox="0 0 32 32" width="26" height="26"><circle cx="6" cy="16" r="3" fill="#6abce2" /><rect x="12" y="13" width="8" height="6" rx="3" fill="#fff" /><circle cx="26" cy="16" r="3" fill="#6abce2" /></svg>
        </span>
        <span className="ik ik-x" aria-hidden>
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#1e293b" strokeWidth="3" strokeLinecap="round"><path d="M5 5l14 14M19 5L5 19" /></svg>
        </span>
      </button>

      {tampil && (
        <section id="mw-panel" className={`mw-panel no-print ${menutup ? "keluar" : "masuk"}`} role="dialog" aria-label="Penerjemah sandi Morse"
          style={{ "--mw-buka": `${DURASI_BUKA}ms`, "--mw-tutup": `${DURASI_TUTUP}ms` } as React.CSSProperties}>
          <header className="mw-kepala">
            <div><h2>Sandi Morse</h2><p>Tulis, dengar, dan lihat kedipnya.</p></div>
            <button type="button" className="mw-tutup" onClick={tutup} aria-label="Tutup">×</button>
          </header>

          <div className="mw-tab" role="tablist">
            <button role="tab" aria-selected={mode === "teks"} onClick={() => { berhenti(); setMode("teks"); }}>Teks → Morse</button>
            <button role="tab" aria-selected={mode === "morse"} onClick={() => { berhenti(); setMode("morse"); }}>Morse → Teks</button>
          </div>

          {mode === "teks" ? (
            <>
              <label htmlFor="mw-teks" className="sr-only">Teks yang akan diterjemahkan</label>
              <textarea id="mw-teks" ref={area} className="mw-input" rows={3} maxLength={MAKS_HURUF} value={teks} placeholder="Ketik di sini, misalnya nama Anda"
                onChange={(e) => { berhenti(); setTeks(e.target.value); }} />
              <div className="mw-chips">
                <span>Coba:</span>
                <button type="button" onClick={() => contoh("PRAMUKA")}>PRAMUKA</button>
                <button type="button" onClick={() => contoh("SIAGA")}>SIAGA</button>
                {namaBersih && <button type="button" onClick={() => contoh(namaBersih)}>{namaBersih}</button>}
              </div>

              <div className="mw-hasil" aria-live="polite">
                {jadwal.kode ? <><span className="mw-sudah">{jadwal.kode.slice(0, kursor)}</span>{jadwal.kode.slice(kursor)}</> : <span className="mw-kosong">Hasil sandi muncul di sini.</span>}
              </div>
              {jadwal.asing.length > 0 && <p className="mw-catatan">Dilewati karena tidak punya sandi: {jadwal.asing.join(" ")}</p>}

              <div className="mw-kontrol">
                <span className={`mw-lampu ${lampu ? "nyala" : ""}`} aria-hidden />
                {main
                  ? <button type="button" className="mw-btn" onClick={berhenti}>Berhenti</button>
                  : <button type="button" className="mw-btn utama" onClick={putar} disabled={!jadwal.kode}>▶ Putar</button>}
                <button type="button" className="mw-btn" onClick={salin} disabled={!jadwal.kode}>{tersalin ? "Tersalin" : "Salin"}</button>
              </div>
              <label className="mw-kecepatan">
                <span>Kecepatan: {wpm} kata/menit</span>
                <input type="range" min={5} max={20} value={wpm} onChange={(e) => { berhenti(); setWpm(Number(e.target.value)); }} />
              </label>
            </>
          ) : (
            <>
              <label htmlFor="mw-morse" className="sr-only">Kode Morse yang akan diterjemahkan</label>
              <textarea id="mw-morse" ref={area} className="mw-input mw-mono" rows={3} value={morse} placeholder=".--. .-. .- -- ..- -.- .-"
                onChange={(e) => setMorse(e.target.value)} />
              <div className="mw-chips">
                <span>Tombol:</span>
                <button type="button" onClick={() => setMorse((m) => m + ".")}>titik .</button>
                <button type="button" onClick={() => setMorse((m) => m + "-")}>garis -</button>
                <button type="button" onClick={() => setMorse((m) => m + " ")}>spasi huruf</button>
                <button type="button" onClick={() => setMorse((m) => m + " / ")}>spasi kata</button>
              </div>
              <div className="mw-hasil mw-besar" aria-live="polite">{hasilTeks.teks || <span className="mw-kosong">Terjemahan muncul di sini.</span>}</div>
              {hasilTeks.salah.length > 0 && <p className="mw-catatan">Kode tidak dikenali: {hasilTeks.salah.join("  ")}</p>}
              <p className="mw-catatan">Pisahkan huruf dengan spasi dan kata dengan “ / ”.</p>
              <div className="mw-kontrol">
                <button type="button" className="mw-btn" onClick={salin} disabled={!hasilTeks.teks}>{tersalin ? "Tersalin" : "Salin"}</button>
                <button type="button" className="mw-btn" onClick={() => setMorse("")} disabled={!morse}>Hapus</button>
              </div>
            </>
          )}
          <p className="mw-catatan mw-kaki">Bunyi diputar lewat perangkat Anda, naikkan volume bila perlu.</p>
        </section>
      )}
    </>
  );
}
