"use client";
import { useEffect, useLayoutEffect, useMemo, useRef, useState, type CSSProperties } from "react";
import { Poppins } from "next/font/google";
import { DEWAN_INFO, GARIS, KANVAS, NAMA, SIMPUL, TAMPILKAN_NAMA, TINGKAT_LABEL, hubungan, ringkas, type Garis, type Simpul } from "@/lib/dewan-data";
import "@/app/dewan.css";

/* =====================================================================
   BAGAN STRUKTUR ORGANISASI (sama dengan gambar ALL.png)
   - Kotak = HTML, garis = SVG pada kanvas 1410 x 1790 yang ikut membesar/mengecil.
   - Desktop (varian dengan nama): kotak terbalik saat kursor di atasnya.
   - Ponsel: ketuk kotak -> garis hubungannya menyala, sisanya meredup, dan kartu keterangan
     naik dari bawah. Dari kartu itu, ketuk jabatan lain untuk berpindah.
   ===================================================================== */
// Gambar asli memakai Poppins (semi-tebal), jadi font yang sama dipakai di sini.
const poppins = Poppins({ subsets: ["latin"], weight: ["600"], display: "swap" });
const PETA = new Map<string, Simpul>(SIMPUL.map((s) => [s.id, s]));
const lain = (k: string) => k;
const pct = (n: number, total: number) => `${(n / total) * 100}%`;

function Garis3D({ g, aktif, redup }: { g: Garis; aktif: boolean; redup: boolean }) {
  const tebal = g.kecil ? 2.6 : 4.2, rDot = g.kecil ? 5 : 7.5, kepala = g.kecil ? 4.5 : 7, panjang = g.kecil ? 9 : 14;
  return (
    <g className={`dw-garis ${g.jenis} ${aktif ? "aktif" : ""} ${redup ? "redup" : ""}`}>
      <path d={g.d} fill="none" strokeWidth={g.jenis === "batas" ? 2.4 : tebal} strokeDasharray={g.putus ? "9 8" : undefined} strokeLinejoin="miter" />
      {g.titik?.map(([x, y], i) => <circle key={i} cx={x} cy={y} r={rDot} className="isi" />)}
      {g.panah?.map(([x, y], i) => <path key={i} className="isi" d={`M${x - kepala} ${y - panjang}L${x + kepala} ${y - panjang}L${x} ${y}Z`} />)}
    </g>
  );
}

function Contoh({ jenis, sisi }: { jenis: "perintah" | "koordinasi" | "bagian"; sisi: "kiri" | "kanan" }) {
  const dot = (x: number) => <circle cx={x} cy="10" r="4" fill="#0b0b0b" />;
  const garis = (x1: number, x2: number) => <line x1={x1} y1="10" x2={x2} y2="10" stroke="#0b0b0b" strokeWidth="2" strokeDasharray={jenis === "bagian" ? "5 4" : undefined} />;
  return (
    <svg viewBox="0 0 110 20" width="110" height="20" aria-hidden className="dw-contoh">
      {sisi === "kiri" ? <>{jenis !== "bagian" && dot(4)}{garis(jenis !== "bagian" ? 4 : 0, 110)}</> :
        <>{garis(0, jenis === "perintah" ? 100 : jenis === "koordinasi" ? 106 : 110)}
          {jenis === "perintah" && <path d="M110 10L98 5V15Z" fill="#0b0b0b" />}{jenis === "koordinasi" && dot(106)}</>}
    </svg>
  );
}

export default function DewanAmbalan() {
  const [terpilih, setTerpilih] = useState<string | null>(null);
  const gulir = useRef<HTMLDivElement>(null);

  // Pengepas: jika tulisan lebih lebar dari kotaknya (font cadangan, nama panjang), kecilkan otomatis
  useLayoutEffect(() => {
    const kepas = () => document.querySelectorAll<HTMLElement>(".dw-kanvas .dw-muka").forEach((muka) => {
      muka.style.setProperty("--ajar", "1");
      const css = getComputedStyle(muka);
      const tersedia = muka.clientWidth - parseFloat(css.paddingLeft) - parseFloat(css.paddingRight);
      const lebar = Math.max(...Array.from(muka.children).map((c) => (c as HTMLElement).offsetWidth));
      if (lebar > tersedia && tersedia > 0) muka.style.setProperty("--ajar", String(Math.max(0.55, (tersedia / lebar) * 0.98)));
    });
    kepas();
    document.fonts?.ready.then(kepas);
    const t = setTimeout(kepas, 500);
    return () => clearTimeout(t);
  }, []);

  // Ponsel: mulai dari tengah bagan
  useEffect(() => {
    const el = gulir.current;
    if (el && el.scrollWidth > el.clientWidth) el.scrollLeft = (el.scrollWidth - el.clientWidth) / 2;
  }, []);

  // Fokus: simpul terkait dan garis yang menempel pada simpul terpilih
  const { terkait, garisAktif, rel } = useMemo(() => {
    if (!terpilih) return { terkait: new Set<string>(), garisAktif: new Set<string>(), rel: null };
    const aktif = new Set<string>(), kait = new Set<string>([terpilih]);
    for (const g of GARIS) if (g.dari.includes(terpilih) || g.ke.includes(terpilih)) { aktif.add(g.id); g.dari.concat(g.ke).forEach((x) => kait.add(x)); }
    return { terkait: kait, garisAktif: aktif, rel: hubungan(terpilih) };
  }, [terpilih]);

  // Hanya perangkat sentuh yang memakai pemilihan; perangkat dengan mouse memakai hover (CSS)
  const pilih = (id: string) => { if (window.matchMedia("(hover: none)").matches) setTerpilih((p) => (p === id ? null : id)); };

  useEffect(() => { // geser agar kotak terpilih terlihat di atas kartu keterangan
    if (!terpilih) return;
    document.querySelector(`.dw-kartu[data-id="${terpilih}"]`)?.scrollIntoView({ behavior: "smooth", block: "nearest", inline: "center" });
  }, [terpilih]);
  useEffect(() => {
    if (!terpilih) return;
    const k = (e: KeyboardEvent) => { if (e.key === "Escape") setTerpilih(null); };
    window.addEventListener("keydown", k);
    return () => window.removeEventListener("keydown", k);
  }, [terpilih]);

  const node = terpilih ? PETA.get(terpilih) : null;
  const bagian: [string, string[]][] = rel ? [
    ["Menerima perintah dari", rel.menerima], ["Memberi perintah kepada", rel.memberi], ["Membawahi", rel.membawahi],
    ["Berada di bawah", rel.dibawahi], ["Berkoordinasi dengan", rel.koordinasi], ["Anggota bagian dengan", rel.bagian], ["Terhubung langsung dengan", rel.hubung],
  ] : [];

  return (
    <section aria-labelledby="dewan" className="min-w-0">
      <h2 id="dewan" className="text-2xl font-bold">{DEWAN_INFO.judul}</h2>
      <p className="mt-2 font-semibold">{DEWAN_INFO.ambalan}</p>
      <p className="text-ink-soft">{DEWAN_INFO.gugus}</p>
      <p className="mt-3 text-sm text-ink-soft">
        {TAMPILKAN_NAMA && <span className="dw-petunjuk-desktop">Arahkan kursor ke sebuah kotak untuk melihat nama.</span>}
        <span className="dw-petunjuk-sentuh">Geser ke samping untuk melihat seluruh bagan. Ketuk sebuah kotak untuk melihat hubungannya{TAMPILKAN_NAMA ? " dan namanya" : ""}.</span>
      </p>

      <div ref={gulir} className="dw-gulir">
        <div className={`dw-kanvas dw-peta ${poppins.className}`} data-ada={terpilih ? "" : undefined} role="group" aria-label="Bagan struktur organisasi"
          onClick={(e) => { if (e.target === e.currentTarget || (e.target as Element).tagName === "svg") setTerpilih(null); }}>
          <svg className="dw-garis-lapis" viewBox={`0 0 ${KANVAS.w} ${KANVAS.h}`} preserveAspectRatio="none" aria-hidden>
            {GARIS.map((g) => <Garis3D key={g.id} g={g} aktif={garisAktif.has(g.id)} redup={!!terpilih && !garisAktif.has(g.id)} />)}
          </svg>
          {SIMPUL.map((s) => {
            const nama = TAMPILKAN_NAMA ? NAMA[s.id] : undefined;
            const label = s.baris.join(" ");
            return (
              <button key={s.id} type="button" data-id={s.id}
                className={["dw-kartu", `tk-${s.tingkat}`, nama ? "punya-nama" : "", terpilih === s.id ? "terpilih" : "", terpilih === s.id && nama ? "terbuka" : "", terkait.has(s.id) ? "terkait" : ""].join(" ")}
                style={{ left: pct(s.x, KANVAS.w), top: pct(s.y, KANVAS.h), width: pct(s.w, KANVAS.w), height: pct(s.h, KANVAS.h), "--fs": s.fs } as CSSProperties}
                onClick={() => pilih(s.id)} aria-pressed={terpilih === s.id} aria-label={nama ? `${label}: ${nama}` : label}>
                <span className="dw-dalam" aria-hidden>
                  <span className="dw-muka dw-depan">{s.baris.map((b, i) => <span key={i}>{b}</span>)}</span>
                  {nama && <span className="dw-muka dw-belakang"><span>{nama}</span></span>}
                </span>
              </button>
            );
          })}
        </div>
      </div>

      <div className="dw-legenda">
        <ul className="dw-legenda-warna">
          {(["gudep", "ambalan", "hormat"] as const).map((t) => <li key={t}><i className={`tk-${t}`} />{TINGKAT_LABEL[t]}</li>)}
        </ul>
        <ul className="dw-legenda-garis">
          {([["perintah", "Garis Perintah"], ["koordinasi", "Garis Koordinasi"], ["bagian", "Anggota Bagian"]] as const).map(([j, t]) => (
            <li key={j}><Contoh jenis={j} sisi="kiri" /><span>{lain(t)}</span><Contoh jenis={j} sisi="kanan" /></li>
          ))}
        </ul>
      </div>

      {/* Kartu keterangan: hanya untuk layar sentuh */}
      <aside className={`dw-sheet ${node ? "buka" : ""}`} role="dialog" aria-label="Keterangan jabatan" aria-hidden={!node}>
        {node && (
          <>
            <span className="dw-sheet-pegangan" aria-hidden />
            <button type="button" className="dw-sheet-tutup" onClick={() => setTerpilih(null)} aria-label="Tutup keterangan">×</button>
            <p className="dw-sheet-tingkat"><i className={`tk-${node.tingkat}`} />{TINGKAT_LABEL[node.tingkat]}</p>
            <h3>{node.baris.join(" ")}</h3>
            {TAMPILKAN_NAMA && NAMA[node.id] && <p className="dw-sheet-nama">{NAMA[node.id]}</p>}
            {bagian.filter(([, l]) => l.length).map(([judul, ids]) => (
              <div key={judul} className="dw-sheet-blok">
                <h4>{judul}</h4>
                <div className="dw-sheet-chip">
                  {ringkas(ids).map((r) => <button key={r.id} type="button" onClick={() => setTerpilih(r.id)}>{r.teks}</button>)}
                </div>
              </div>
            ))}
            {bagian.every(([, l]) => !l.length) && <p className="dw-sheet-kosong">Tidak ada garis yang menempel pada kotak ini.</p>}
          </>
        )}
      </aside>
    </section>
  );
}
