import { SITE } from "@/lib/site";

/** Layar pembuka: kompas menggambar diri, jarum berputar lalu menetap ke Utara, nama muncul huruf demi huruf. */
export default function IntroSplash() {
  const ticks = Array.from({ length: 24 }, (_, i) => {
    const a = (i * 15 * Math.PI) / 180;
    const r2 = i % 6 === 0 ? 58 : 66;
    return { x1: 100 + Math.sin(a) * 72, y1: 100 - Math.cos(a) * 72, x2: 100 + Math.sin(a) * r2, y2: 100 - Math.cos(a) * r2 };
  });
  return (
    <div className="intro" aria-hidden>
      <div className="intro-inner">
        <svg className="intro-kompas" viewBox="0 0 200 200">
          <circle className="ring" cx="100" cy="100" r="86" pathLength="1" />
          <circle className="ring2" cx="100" cy="100" r="72" fill="none" />
          <g className="ticks">{ticks.map((t, i) => <line key={i} {...t} />)}</g>
          <g className="arah" textAnchor="middle" dominantBaseline="central">
            <text x="100" y="40">U</text><text x="160" y="100">T</text><text x="100" y="160">S</text><text x="40" y="100">B</text>
          </g>
          <g className="jarum">
            <polygon className="utara" points="100,36 111,100 89,100" />
            <polygon className="selatan" points="100,164 111,100 89,100" />
            <circle className="pin" cx="100" cy="100" r="6" />
          </g>
        </svg>
        <p className="intro-nama">
          {[...SITE.name].map((c, i) => (
            <span key={i} className="huruf"><span style={{ "--i": i } as React.CSSProperties}>{c === " " ? "\u00A0" : c}</span></span>
          ))}
        </p>
        <p className="intro-tag">{SITE.tagline}</p>
      </div>
    </div>
  );
}
