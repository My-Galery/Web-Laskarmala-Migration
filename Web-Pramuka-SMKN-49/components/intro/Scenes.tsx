import type { CSSProperties } from "react";
import { blob, smooth } from "@/components/home/Map";
import { serif } from "@/lib/fonts";
import { SITE } from "@/lib/site";

/* =====================================================================
   DAFTAR ADEGAN. Urutan, nama, dan durasi (detik) diatur di bagian bawah file ini (SCENES).
   Gerakan tiap adegan ada di app/intro.css.
   ===================================================================== */

// Dibulatkan: hasil sin() bisa berbeda di digit ke-11 antara server dan browser, yang memicu galat hydration.
const rnd = (n: number) => { const x = Math.sin(n * 127.1 + 311.7) * 43758.5453; return Math.round((x - Math.floor(x)) * 10000) / 10000; };
const v = (o: Record<string, string | number>) => o as CSSProperties;
const INK = "#1e293b", API = "#c0562b", AKSEN = "#6abce2";

function Cap({ judul, sub }: { judul: string; sub: string }) {
  return <div className="cap"><h2 className={serif.className}>{judul}</h2><p>{sub}</p></div>;
}

function Bintang({ n = 70 }: { n?: number }) {
  return (
    <div className="bintang-lap" aria-hidden>
      {Array.from({ length: n }, (_, i) => (
        <span key={i} className="bintang" style={v({ left: `${(rnd(i) * 100).toFixed(2)}%`, top: `${(rnd(i + 99) * 78).toFixed(2)}%`, "--w": `${(rnd(i + 7) * 4).toFixed(2)}s`, "--s": `${(1 + rnd(i + 3) * 2).toFixed(2)}px` })} />
      ))}
    </div>
  );
}

/* ---------- 1. Api unggun ---------- */
function Api() {
  return (
    <>
      <Bintang />
      <div className="art">
        <svg viewBox="0 0 400 300" aria-hidden>
          <defs><radialGradient id="g-api"><stop offset="0" stopColor="#ff9d4d" stopOpacity=".75" /><stop offset="1" stopColor="#ff9d4d" stopOpacity="0" /></radialGradient></defs>
          <ellipse className="api-cahaya" cx="200" cy="215" rx="190" ry="130" fill="url(#g-api)" />
          <ellipse cx="200" cy="262" rx="135" ry="15" fill="#000" opacity=".35" />
          <g className="api-tumbuh">
            <g transform="translate(200 244)">
              <g><path className="api-nyala n1" d="M-38 0C-52-40-30-75-8-118C-4-85 12-78 18-100C42-62 46-30 38 0Z" fill="#ff7a2f" /></g>
              <g transform="scale(.72)"><path className="api-nyala n2" d="M-38 0C-52-40-30-75-8-118C-4-85 12-78 18-100C42-62 46-30 38 0Z" fill="#ffb347" /></g>
              <g transform="scale(.4)"><path className="api-nyala n3" d="M-38 0C-52-40-30-75-8-118C-4-85 12-78 18-100C42-62 46-30 38 0Z" fill="#ffe9a3" /></g>
            </g>
          </g>
          <rect x="140" y="244" width="120" height="18" rx="9" transform="rotate(14 200 253)" fill="#5b3a1e" />
          <rect x="140" y="244" width="120" height="18" rx="9" transform="rotate(-14 200 253)" fill="#6d4624" />
          {Array.from({ length: 16 }, (_, i) => (
            <circle key={i} className="percik" cx={(200 + (rnd(i + 5) - 0.5) * 44).toFixed(1)} cy="215" r={(1.6 + rnd(i) * 1.8).toFixed(2)} fill="#ffd27a"
              style={v({ "--x": `${((rnd(i) - 0.5) * 130).toFixed(1)}px`, "--d": `${(2.2 + rnd(i + 9) * 2).toFixed(2)}s`, "--w": `${(rnd(i + 3) * 2.4).toFixed(2)}s` })} />
          ))}
        </svg>
      </div>
      <Cap judul="Setiap perjalanan dimulai dari satu api unggun." sub="Di sinilah cerita kita dimulai." />
    </>
  );
}

/* ---------- 2. Sandi Morse ---------- */
const MORSE: Record<string, string> = { P: ".--.", R: ".-.", A: ".-", M: "--", U: "..-", K: "-.-" };
const U = 0.085, MULAI = 0.9; // satuan waktu Morse (detik) dan waktu mulai kedipan pertama
function jadwalMorse() {
  let t = MULAI;
  return "PRAMUKA".split("").map((ch) => {
    const sims = MORSE[ch].split("").map((s) => { const dur = (s === "." ? 1 : 3) * U; const o = { s, t, dur }; t += dur + U; return o; });
    const tl = t; t += 2 * U;
    return { ch, sims, tl };
  });
}
function Morse() {
  const huruf = jadwalMorse();
  return (
    <>
      <Bintang n={45} />
      <div className="art morse-art">
        <div className="lampu" aria-hidden>
          {huruf.flatMap((h) => h.sims).map((s, i) => <span key={i} className="lampu-nyala" style={v({ "--t": `${s.t}s`, "--dur": `${s.dur}s` })} />)}
        </div>
        <div className="m-baris" aria-hidden>
          {huruf.map((h, i) => (
            <div key={i} className="m-slot">
              <div className="m-kode">{h.sims.map((s, j) => <i key={j} className={s.s === "." ? "titik" : "garis"} style={v({ "--t": `${s.t}s` })} />)}</div>
              <b className="m-huruf" style={v({ "--t": `${h.tl}s` })}>{h.ch}</b>
            </div>
          ))}
        </div>
      </div>
      <Cap judul="Cahaya menjadi bahasa." sub="Sandi Morse: titik dan garis yang menyusun kata." />
    </>
  );
}

/* ---------- 3. Semafor ---------- */
function Lengan({ cls }: { cls: string }) {
  return (
    <g className={`lengan ${cls}`}>
      <line x1="0" y1="0" x2="0" y2="64" stroke={INK} strokeWidth="7" strokeLinecap="round" />
      <polygon points="0,40 26,40 0,66" fill="#d6262b" /><polygon points="26,40 26,66 0,66" fill="#f5c518" />
    </g>
  );
}
function Semafor() {
  return (
    <>
      <div className="matahari" aria-hidden />
      <div className="awan a1" aria-hidden /><div className="awan a2" aria-hidden />
      <div className="art">
        <svg viewBox="0 0 400 300" aria-hidden>
          <defs><linearGradient id="g-bukit" gradientUnits="userSpaceOnUse" x1="0" y1="244" x2="0" y2="332"><stop offset="0" stopColor="#3d6b4a" /><stop offset="1" stopColor="#3d6b4a" stopOpacity="0" /></linearGradient></defs>
          <path d="M-900 262 Q-300 238 100 256 T400 250 T1300 258 V420 H-900Z" fill="url(#g-bukit)" />
          <g className="sosok" stroke={INK} strokeWidth="9" strokeLinecap="round" fill="none">
            <line x1="200" y1="92" x2="200" y2="190" /><line x1="170" y1="122" x2="230" y2="122" />
            <line x1="200" y1="190" x2="182" y2="258" /><line x1="200" y1="190" x2="218" y2="258" />
          </g>
          <circle cx="200" cy="72" r="19" fill={INK} />
          <g className="lengan-pos l"><Lengan cls="kiri" /></g>
          <g className="lengan-pos r"><Lengan cls="kanan" /></g>
        </svg>
      </div>
      <Cap judul="Bendera ikut berbicara." sub="Semafor: pesan yang dikirim dari jarak jauh. (Ilustrasi gerakan)" />
    </>
  );
}

/* ---------- 4. Simpul ---------- */
const SIMPUL = "M" + Array.from({ length: 181 }, (_, i) => {
  const t = (i / 180) * Math.PI * 2;
  return `${(200 + (Math.sin(t) + 2 * Math.sin(2 * t)) * 40).toFixed(1)} ${(150 + (Math.cos(t) - 2 * Math.cos(2 * t)) * 40).toFixed(1)}`;
}).join("L") + "Z";
function Simpul() {
  return (
    <>
      <div className="art">
        <svg viewBox="0 0 400 300" aria-hidden>
          <g className="tali-grup">
            <path d={SIMPUL} className="tali bayang" pathLength="1" transform="translate(4 6)" />
            <path d={SIMPUL} className="tali utama" pathLength="1" />
            <path d={SIMPUL} className="tali kilap" pathLength="1" />
          </g>
        </svg>
      </div>
      <Cap judul="Tali mengikat kebersamaan." sub="Simpul yang kuat lahir dari langkah yang tertib." />
    </>
  );
}

/* ---------- 5. Peta ---------- */
const TRAIL: [number, number][] = [[40, 350], [110, 310], [170, 270], [225, 235], [285, 215], [345, 180], [405, 130], [470, 95], [520, 50]];
const RIVER: [number, number][] = [[0, 100], [90, 130], [170, 110], [250, 160], [340, 290], [450, 340], [560, 310]];
const POS: { n: number; at: [number, number]; label: string; sisi: "r" | "l" }[] = [
  { n: 1, at: [110, 310], label: "Sandi", sisi: "r" }, { n: 2, at: [225, 235], label: "Tali", sisi: "r" },
  { n: 3, at: [345, 180], label: "Navigasi", sisi: "r" }, { n: 4, at: [470, 95], label: "P3K", sisi: "l" },
];
function ringsAnim(cx: number, cy: number, from: number, to: number, step: number, phase: number, k0: number) {
  const out: React.ReactNode[] = [];
  let k = k0;
  for (let r = from; r <= to; r += step, k++)
    out.push(<path key={`${cx}-${r}`} className="kontur" pathLength="1" d={blob(cx, cy, r, phase + r * 0.004)} style={v({ "--w": `${0.2 + k * 0.07}s`, "--o": k % 4 === 0 ? 0.65 : 0.38 })} />);
  return out;
}
function Peta() {
  const trail = smooth(TRAIL);
  return (
    <>
      <div className="art">
        <svg viewBox="0 0 560 380" aria-hidden>
          {ringsAnim(390, 150, 20, 170, 22, 0.6, 0)}
          {ringsAnim(120, 290, 18, 90, 18, 2.0, 2)}
          <path className="sungai" pathLength="1" d={smooth(RIVER)} />
          <defs><mask id="m-jalur"><path className="jalur-topeng" pathLength="1" d={trail} /></mask></defs>
          <path className="jalur" d={trail} mask="url(#m-jalur)" />
          {POS.map(({ n, at: [x, y], label, sisi }, i) => {
            const w = label.length * 8 + 20, rx = sisi === "r" ? x + 22 : x - 22 - w;
            return (
              <g key={n} className="pos" style={v({ "--w": `${1.6 + i * 0.7}s` })}>
                <rect x={rx} y={y - 13} width={w} height="26" rx="4" fill="#f8f1e2" stroke={INK} strokeOpacity=".35" />
                <text x={rx + 10} y={y + 5} fontSize="14" fontWeight="700" fill={INK}>{label}</text>
                <circle cx={x} cy={y} r="15" fill={API} stroke="#f8f1e2" strokeWidth="3" />
                <text x={x} y={y + 5} textAnchor="middle" fontSize="15" fontWeight="700" fill="#fff">{n}</text>
              </g>
            );
          })}
        </svg>
      </div>
      <Cap judul="Peta membaca medan." sub="Empat pos, empat bekal: sandi, tali, navigasi, dan P3K." />
    </>
  );
}

/* ---------- Kompas (dipakai adegan 6 dan 8) ---------- */
function KompasDasar({ children }: { children?: React.ReactNode }) {
  const ticks = Array.from({ length: 24 }, (_, i) => {
    const a = (i * 15 * Math.PI) / 180, r2 = i % 6 === 0 ? 58 : 66;
    const f = (n: number) => Number(n.toFixed(2));
    return { x1: f(100 + Math.sin(a) * 72), y1: f(100 - Math.cos(a) * 72), x2: f(100 + Math.sin(a) * r2), y2: f(100 - Math.cos(a) * r2) };
  });
  return (
    <svg className="kompas" viewBox="0 0 200 200" aria-hidden>
      <circle className="k-ring" cx="100" cy="100" r="86" pathLength="1" />
      <circle className="k-ring2" cx="100" cy="100" r="72" fill="none" />
      <g className="k-ticks">{ticks.map((t, i) => <line key={i} {...t} />)}</g>
      <g className="k-arah" textAnchor="middle" dominantBaseline="central">
        <text x="100" y="-9">U</text><text x="209" y="100">T</text><text x="100" y="209">S</text><text x="-9" y="100">B</text>
      </g>
      {children}
    </svg>
  );
}

/* ---------- 6. Kompas dan azimuth ---------- */
function Azimuth() {
  return (
    <>
      <div className="art kompas-art">
        <KompasDasar>
          <path className="k-busur" pathLength="1" d="M100 38A62 62 0 0 1 158.3 78.8" />
          <g className="k-jarum-utara">
            <polygon points="100,34 110,100 90,100" fill={API} /><polygon points="100,166 110,100 90,100" fill="#fff" /><circle cx="100" cy="100" r="6" fill={INK} />
          </g>
          <g className="k-tujuan"><line x1="0" y1="0" x2="0" y2="-78" stroke={AKSEN} strokeWidth="4" strokeLinecap="round" /><polygon points="0,-90 -7,-74 7,-74" fill={AKSEN} /></g>
        </KompasDasar>
        <p className="az-baris"><span className="az-label">Azimuth</span><b className="az-angka" /></p>
      </div>
      <Cap judul="Kompas menunjuk arah." sub="Azimuth menjaga langkah tetap pada jalurnya." />
    </>
  );
}

/* ---------- 7. Upacara bendera ---------- */
function Bendera() {
  return (
    <>
      <Bintang n={26} />
      <div className="art">
        <svg viewBox="0 0 400 300" aria-hidden>
          <defs><linearGradient id="g-tanah" gradientUnits="userSpaceOnUse" x1="0" y1="252" x2="0" y2="334"><stop offset="0" stopColor="#1b2347" /><stop offset="1" stopColor="#1b2347" stopOpacity="0" /></linearGradient></defs>
          <path d="M-900 252 H1300 V420 H-900Z" fill="url(#g-tanah)" />
          <polygon points="38,252 88,176 138,252" fill="#12183a" /><polygon points="268,252 316,186 364,252" fill="#12183a" />
          <rect x="196" y="40" width="8" height="214" rx="4" fill="#cbd5e1" /><circle cx="200" cy="36" r="7" fill="#f5c518" />
          <g className="bendera-naik">
            <g className="bendera-kibar">
              <rect x="204" y="48" width="132" height="44" fill="#d7263d" /><rect x="204" y="92" width="132" height="44" fill="#fff" />
              <rect x="204" y="48" width="132" height="88" fill="none" stroke="rgba(0,0,0,.18)" />
            </g>
          </g>
        </svg>
      </div>
      <Cap judul="Merah putih berkibar." sub="Satyaku kudarmakan, darmaku kubaktikan." />
    </>
  );
}

/* ---------- 8. Penutup ---------- */
function Akhir() {
  return (
    <div className="akhir">
      <div className="art kompas-kecil"><KompasDasar><g className="k-jarum-spin"><polygon points="100,36 111,100 89,100" fill={API} /><polygon points="100,164 111,100 89,100" fill="#fff" /><circle cx="100" cy="100" r="6" fill={INK} /></g></KompasDasar></div>
      <p className="akhir-sapa">Selamat datang di</p>
      <p className="akhir-nama">
        {[...SITE.name].map((c, i) => <span key={i} className="huruf"><span style={v({ "--i": i })}>{c === " " ? "\u00A0" : c}</span></span>)}
      </p>
      <p className="akhir-tag">{SITE.tagline}</p>
    </div>
  );
}

export type Adegan = { id: string; dur: number; nama: string; Isi: () => React.JSX.Element };
export const SCENES: Adegan[] = [
  { id: "api", dur: 5, nama: "Api unggun", Isi: Api },
  { id: "morse", dur: 8, nama: "Sandi Morse", Isi: Morse },
  { id: "semafor", dur: 5, nama: "Semafor", Isi: Semafor },
  { id: "simpul", dur: 5, nama: "Simpul", Isi: Simpul },
  { id: "peta", dur: 6, nama: "Peta", Isi: Peta },
  { id: "kompas", dur: 5, nama: "Kompas", Isi: Azimuth },
  { id: "bendera", dur: 4, nama: "Upacara", Isi: Bendera },
  { id: "akhir", dur: 4, nama: "Selamat datang", Isi: Akhir },
];
