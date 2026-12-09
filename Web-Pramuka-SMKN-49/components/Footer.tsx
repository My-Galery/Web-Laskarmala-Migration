import Link from "next/link";
import { Instagram, Youtube, Facebook, Mail } from "lucide-react";
import { NAV, SITE } from "@/lib/site";

export default function Footer() {
  return (
    <footer className="no-print mt-24 border-t border-slate-200 bg-surface">
      <div className="container-page grid gap-10 py-12 md:grid-cols-3">
        <div>
          <p className="text-lg font-extrabold">{SITE.fullName}</p>
          <p className="mt-2 max-w-xs text-sm leading-6 text-ink-soft">{SITE.tagline}.</p>
        </div>
        <nav aria-label="Navigasi footer">
          <p className="mb-3 font-bold">Jelajahi</p>
          <ul className="grid grid-cols-2 gap-2 text-sm text-ink-soft">
            {NAV.map((n) => <li key={n.href}><Link href={n.href} className="hover:text-brand-deep">{n.label}</Link></li>)}
          </ul>
        </nav>
        <div>
          <p className="mb-3 font-bold">Hubungi kami</p>
          <a href={`mailto:${SITE.email}`} className="flex items-center gap-2 text-sm text-ink-soft hover:text-brand-deep"><Mail size={16} />{SITE.email}</a>
          <div className="mt-4 flex gap-2">
            {[
              { h: SITE.social.instagram, i: Instagram, l: "Instagram" },
              { h: SITE.social.youtube, i: Youtube, l: "YouTube" },
              { h: SITE.social.facebook, i: Facebook, l: "Facebook" },
            ].map(({ h, i: Icon, l }) => (
              <a key={l} href={h} target="_blank" rel="noopener noreferrer" aria-label={l}
                className="grid h-10 w-10 place-items-center rounded-lg bg-white text-ink-soft ring-1 ring-slate-200 hover:text-brand-deep"><Icon size={18} /></a>
            ))}
          </div>
        </div>
      </div>
      <div className="border-t border-slate-200 py-5 text-center text-xs text-ink-soft">
        © {new Date().getFullYear()} {SITE.fullName}. Satyaku kudarmakan, darmaku kubaktikan.
      </div>
    </footer>
  );
}
