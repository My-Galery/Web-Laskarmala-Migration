import Link from "next/link";
import type { ReactNode } from "react";
import { ArrowRight, type LucideIcon } from "lucide-react";

/* Bagian beranda bergaya "judul di kiri, daftar berikon di kanan".
   Dipakai untuk "Isi buku saku" dan "Kalender kegiatan" di app/page.tsx.
   Ikon di tiap baris dipilih dari lucide-react (daftar lengkap: https://lucide.dev/icons). */
const SERIF = "font-[family-name:var(--font-serif)]";
const AKSEN = "#A44A24"; // warna garis dan teks kecil di atas judul

export type ItemDaftar = { icon: LucideIcon; title: string; note?: string; href?: string };

type Props = {
  id: string;           // dipakai untuk aria-labelledby
  eyebrow: string;      // teks kecil huruf besar di atas judul
  title: string;
  subtitle?: string;    // teks abu-abu di bawah judul (kolom kiri)
  intro?: string;       // paragraf di atas daftar (kolom kanan)
  items: ItemDaftar[];
  footer?: ReactNode;   // baris tautan atau catatan di bawah daftar
  className?: string;   // latar belakang atau garis atas bagian
};

export default function DaftarIkon({ id, eyebrow, title, subtitle, intro, items, footer, className = "" }: Props) {
  return (
    <section aria-labelledby={id} className={className}>
      <div className="container-page grid items-start gap-10 py-16 lg:grid-cols-2 lg:gap-20 lg:py-20">
        <div>
          <p className="flex items-center gap-4 text-xs font-bold uppercase tracking-[0.25em]" style={{ color: AKSEN }}>
            <span aria-hidden className="h-px w-12" style={{ background: AKSEN }} />{eyebrow}
          </p>
          <h2 id={id} className={`${SERIF} mt-5 text-4xl font-medium leading-[1.1] tracking-tight sm:text-5xl`}>{title}</h2>
          {subtitle && <p className="mt-4 max-w-md text-lg leading-8 text-ink-soft">{subtitle}</p>}
        </div>

        <div>
          {intro && <p className="max-w-xl text-lg leading-8">{intro}</p>}
          <ul className={`${intro ? "mt-8" : ""} divide-y divide-ink/10 border-y border-ink/10`}>
            {items.map((it, i) => {
              const isi = (
                <>
                  <span className="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-brand-tint text-brand-deep sm:h-16 sm:w-16">
                    <it.icon size={26} aria-hidden />
                  </span>
                  <span className="min-w-0">
                    <span className="block text-xl font-semibold leading-snug">{it.title}</span>
                    {it.note && <span className="mt-0.5 block text-sm leading-6 text-ink-soft">{it.note}</span>}
                  </span>
                  {it.href && <ArrowRight size={18} aria-hidden className="ml-auto shrink-0 transition-transform group-hover:translate-x-1" />}
                </>
              );
              const kelas = "group flex items-center gap-5 py-4";
              return (
                <li key={`${i}-${it.title}`}>
                  {it.href
                    ? <Link href={it.href} className={`${kelas} transition-colors hover:text-brand-deep`}>{isi}</Link>
                    : <div className={kelas}>{isi}</div>}
                </li>
              );
            })}
          </ul>
          {footer && <div className="mt-6">{footer}</div>}
        </div>
      </div>
    </section>
  );
}
