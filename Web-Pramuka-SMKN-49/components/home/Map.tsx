// Ilustrasi peta: garis kontur, sungai, jalur, dan pos belajar. Digambar lewat kode (tanpa foto).
type P = [number, number];

export function blob(cx: number, cy: number, r: number, phase: number, sx = 1, sy = 0.82) {
  const N = 72;
  const pts: string[] = [];
  for (let i = 0; i < N; i++) {
    const t = (i / N) * Math.PI * 2;
    const k = 1 + 0.1 * Math.sin(3 * t + phase) + 0.06 * Math.sin(5 * t + phase * 1.7) + 0.03 * Math.sin(8 * t + phase * 0.6);
    pts.push(`${(cx + Math.cos(t) * r * k * sx).toFixed(1)} ${(cy + Math.sin(t) * r * k * sy).toFixed(1)}`);
  }
  return `M${pts.join("L")}Z`;
}

export function smooth(p: P[]) {
  let d = `M${p[0][0]} ${p[0][1]}`;
  for (let i = 0; i < p.length - 1; i++) {
    const p0 = p[i - 1] ?? p[i], p1 = p[i], p2 = p[i + 1], p3 = p[i + 2] ?? p2;
    const c1 = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6];
    const c2 = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6];
    d += ` C${c1[0].toFixed(1)} ${c1[1].toFixed(1)} ${c2[0].toFixed(1)} ${c2[1].toFixed(1)} ${p2[0]} ${p2[1]}`;
  }
  return d;
}

const INK = "#1F6F96", WARM = "#A44A24";

function rings(cx: number, cy: number, from: number, to: number, step: number, phase: number, stroke: string) {
  const out: React.ReactNode[] = [];
  let i = 0;
  for (let r = from; r <= to; r += step, i++) {
    out.push(<path key={`${cx}-${r}`} d={blob(cx, cy, r, phase + r * 0.004)} fill="none" stroke={stroke}
      strokeWidth={i % 4 === 0 ? 1.6 : 0.9} opacity={i % 4 === 0 ? 0.55 : 0.32} strokeLinejoin="round" />);
  }
  return out;
}

/** Kontur saja, dipakai sebagai pengganti foto pada kartu warta. */
export function Contours({ tone = "blue", className = "" }: { tone?: "blue" | "warm"; className?: string }) {
  const c = tone === "blue" ? INK : WARM;
  return (
    <svg viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice" className={className} aria-hidden>
      {rings(290, 120, 16, 200, 18, 1.1, c)}
      {rings(60, 220, 14, 110, 18, 2.4, c)}
    </svg>
  );
}

const WAYPOINTS: { n: number; at: P; label: string; href: string; side: "r" | "l" }[] = [
  { n: 1, at: [95, 385], label: "Sandi & Isyarat", href: "/hacks#morse-pasangan-kebalikan", side: "r" },
  { n: 2, at: [200, 300], label: "Tali Temali", href: "/hacks#pionering-segitiga-3-4-5", side: "r" },
  { n: 3, at: [305, 215], label: "Navigasi Darat", href: "/hacks#azimuth-dan-back-azimuth", side: "r" },
  { n: 4, at: [415, 120], label: "P3K & Survival", href: "/hacks#p3k-drsabc", side: "l" },
];

export function TrailMap() {
  const trail: P[] = [[30, 430], [95, 385], [150, 350], [200, 300], [255, 270], [305, 215], [360, 185], [415, 120], [480, 95], [530, 40]];
  const river: P[] = [[0, 110], [80, 140], [150, 120], [230, 175], [330, 330], [430, 385], [560, 350]];
  return (
    <svg viewBox="0 0 560 460" className="h-auto w-full" role="group" aria-label="Peta belajar dengan empat pos materi">
      {rings(380, 170, 22, 190, 20, 0.6, INK)}
      {rings(110, 335, 18, 100, 20, 2.0, INK)}
      <path d={smooth(river)} fill="none" stroke="#6ABCE2" strokeWidth="9" strokeLinecap="round" opacity="0.9" />
      <path d={smooth(river)} fill="none" stroke="#EAF5FA" strokeWidth="2" strokeLinecap="round" opacity="0.8" />
      <path d={smooth(trail)} fill="none" stroke={WARM} strokeWidth="3" strokeLinecap="round" strokeDasharray="1 8" />

      {/* Mata angin */}
      <g transform="translate(62 62)" stroke={INK} fill="none">
        <circle r="34" strokeWidth="1" opacity="0.6" />
        <line x1="-34" y1="0" x2="34" y2="0" strokeWidth="0.8" opacity="0.6" />
        <path d="M0 -38 L8 0 L0 -8 L-8 0Z" fill={INK} stroke="none" />
        <path d="M0 38 L8 0 L0 8 L-8 0Z" strokeWidth="1" />
        <text y="-46" textAnchor="middle" fontSize="12" fill={INK} stroke="none" fontWeight="700">U</text>
      </g>

      {/* Skala */}
      <g stroke={INK} strokeWidth="1.2" fill={INK} fontSize="11">
        <path d="M420 432 H520 M420 427 V437 M470 429 V435 M520 427 V437" fill="none" />
        <text x="420" y="452" stroke="none">0</text>
        <text x="496" y="452" stroke="none">100 m</text>
      </g>

      {WAYPOINTS.map(({ n, at: [x, y], label, href, side }) => {
        const w = label.length * 7.4 + 18;
        const rx = side === "r" ? x + 24 : x - 24 - w;
        return (
          <a key={n} href={href} aria-label={`Pos ${n}: ${label}`} className="cursor-pointer outline-none [&:focus-visible_circle]:stroke-[#1F6F96] [&:hover_rect]:fill-white">
            <rect x={rx} y={y - 13} width={w} height="26" rx="3" fill="#F8F1E2" stroke={INK} strokeOpacity="0.35" />
            <text x={rx + 9} y={y + 5} fontSize="13" fontWeight="600" fill="#1E293B">{label}</text>
            <circle cx={x} cy={y} r="15" fill={WARM} stroke="#F8F1E2" strokeWidth="3" />
            <text x={x} y={y + 5} textAnchor="middle" fontSize="15" fontWeight="700" fill="#fff">{n}</text>
          </a>
        );
      })}
    </svg>
  );
}
