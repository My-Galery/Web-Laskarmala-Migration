import Link from "next/link";
import type { Metadata } from "next";
import { Newsreader } from "next/font/google";
import { ArrowRight, CalendarDays, Compass, Footprints, Handshake, HeartPulse, Link2, Radio, Tent } from "lucide-react";
import DaftarIkon from "@/components/home/DaftarIkon";
import { Contours } from "@/components/home/Map";
import { getBerita, getHacks } from "@/lib/content";
import { HACK_CATEGORIES } from "@/lib/hacks-data";
import { FOTO_ANGGOTA, FOTO_ANGGOTA_ALT, FOTO_ANGGOTA_KETERANGAN, FOTO_LATAR, TIMELINE } from "@/lib/home-data";
import { buildMetadata } from "@/lib/seo";
import { formatDate } from "@/lib/utils";
import { SITE } from "@/lib/site";
import s from "./home.module.css";

const serif = Newsreader({ subsets: ["latin"], variable: "--font-serif", display: "swap", style: ["normal", "italic"] });
const SERIF = "font-[family-name:var(--font-serif)]";
const LINK = "underline decoration-brand decoration-2 underline-offset-4 hover:text-brand-deep";
const BULAN = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];

export const revalidate = 3600; // "Catatan hari ini" berganti tiap hari

export async function generateMetadata(): Promise<Metadata> {
  return buildMetadata({
    title: `${SITE.name} | ${SITE.tagline}`, description: SITE.description, path: "/",
    keywords: ["ambalan pramuka", "hacks kepramukaan", "warta pramuka", "sandi morse"],
  });
}

// Ikon tiap bab buku saku. Ganti nama ikon di sini dan di baris import lucide-react di atas (daftar: https://lucide.dev/icons).
const ISI = [
  { icon: Radio, title: "Sandi & Isyarat", note: "Morse, semaphore, dan trik menghafalnya.", href: "/hacks" },
  { icon: Link2, title: "Tali Temali", note: "Simpul dan rumus dasar pionering.", href: "/hacks" },
  { icon: Compass, title: "Navigasi Darat", note: "Azimuth, kompas, dan mengukur dengan bayangan.", href: "/hacks" },
  { icon: HeartPulse, title: "P3K & Survival", note: "Urutan DRSABC dan simulasi tersesat.", href: "/hacks" },
];

// Ikon kalender kegiatan, dipasang urut sesuai baris TIMELINE di lib/home-data.ts (baris ke-5 dan seterusnya mengulang dari awal).
const IKON_AGENDA = [CalendarDays, Tent, Footprints, Handshake];

function getDayIndex() {
  return Math.floor(Date.now() / 86_400_000);
}

export default async function Home() {
  const [berita, hacks] = await Promise.all([getBerita(), getHacks()]);
  const [utama, ...lain] = berita.slice(0, 4);
  const hari = getDayIndex();
  const catatan = hacks.length ? hacks[hari % hacks.length] : null;

  return (
    <div className={serif.variable}>
      {/* Hero */}
      <section className={`${s.hero} border-b border-[#1F6F96]/15`}>
        <div className={s.heroPhoto} style={{ backgroundImage: `url(${FOTO_LATAR})` }} aria-hidden />
        <div className={s.heroTint} aria-hidden />
        <div className={s.heroGrid} aria-hidden />

        <div className="container-page grid items-center gap-12 py-14 lg:grid-cols-[1.05fr_1fr] lg:py-20">
          <div>
            <h1 className={`${SERIF} text-5xl font-medium leading-[1.05] tracking-tight sm:text-7xl`}>{SITE.name}</h1>
            <p className={`${SERIF} mt-3 text-2xl italic text-ink-soft`}>{SITE.tagline}</p>
            <p className="mt-6 max-w-lg text-lg leading-8 text-ink-soft">
              Galeri dan Catatan kegiatan {SITE.fullName}. Sebuah ambalan dalam SMK yang tidak hanya mengajarkan teori kepramukaan, namun juga solidaritas dan kerja sama.
            </p>
            <div className="mt-8 flex flex-wrap items-center gap-x-7 gap-y-3">
              <Link href="/hacks" className="btn btn-primary">Cek Hacks terbaru</Link>
              <Link href="/tentang" className={`inline-flex items-center gap-1.5 font-semibold ${LINK}`}>
                Tentang Pramuka 49 <ArrowRight size={16} aria-hidden />
              </Link>
            </div>
          </div>

          <figure>
            <div className="relative aspect-[4/3] overflow-hidden rounded-sm border border-ink/20 bg-[#BFE2F2]">
              <Contours tone="blue" className="absolute inset-0 h-full w-full" /> {/* tampil hanya jika foto belum ada */}
              <div role="img" aria-label={FOTO_ANGGOTA_ALT} className="absolute inset-0 bg-cover bg-center" style={{ backgroundImage: `url(${FOTO_ANGGOTA})` }} />
            </div>
            <figcaption className="mt-3 text-sm text-ink-soft">{FOTO_ANGGOTA_KETERANGAN}</figcaption>
          </figure>
        </div>
      </section>

      {/* Isi buku saku */}
      <DaftarIkon
        id="h-isi" eyebrow="Hacks Kepramukaan" title="Isi buku saku"
        intro="Empat bab yang paling sering dipakai saat latihan dan ujian, bisa dicari, disalin, dan dicetak."
        items={ISI}
        footer={<Link href="/hacks" className="inline-flex items-center gap-2 font-bold text-brand-deep hover:underline">Buka buku saku <ArrowRight size={16} aria-hidden /></Link>}
      />

      {/* Catatan hari ini */}
      {catatan && (
        <section className="bg-brand" aria-labelledby="h-catatan">
          <div className="container-page grid items-start gap-10 py-16 lg:grid-cols-[1fr_1.5fr]">
            <div>
              <h2 id="h-catatan" className={`${SERIF} text-3xl font-medium tracking-tight sm:text-4xl`}>Catatan hari ini</h2>
              <p className="mt-3 max-w-xs leading-7 text-ink/80">Satu trik dari buku saku. Berganti setiap hari, jadi tidak ada salahnya menengok lagi besok.</p>
              <Link href={`/hacks#${catatan.slug}`} className="mt-6 inline-flex items-center gap-1.5 font-semibold underline decoration-2 underline-offset-4">
                Buka di halaman Hacks <ArrowRight size={16} aria-hidden />
              </Link>
            </div>
            <article className={`${s.ruled} rounded-sm border border-ink/10 pb-4 pl-8 pr-6 pt-[18px]`}>
              <p className="text-sm font-semibold leading-9 text-brand-deep">{HACK_CATEGORIES.find((c) => c.id === catatan.category)?.label ?? catatan.category}</p>
              <h3 className={`${SERIF} text-2xl font-medium leading-9`}>{catatan.title}</h3>
              <ol className="list-decimal pl-5 leading-9">
                {catatan.steps.map((st, i) => <li key={i}>{st}</li>)}
              </ol>
              <p className="font-semibold leading-9">Ringkas: <span className="font-normal">{catatan.quick}</span></p>
            </article>
          </div>
        </section>
      )}

      {/* Warta */}
      {utama && (
        <section className="container-page py-20" aria-labelledby="h-warta">
          <div className="flex items-end justify-between gap-4">
            <h2 id="h-warta" className={`${SERIF} text-3xl font-medium tracking-tight sm:text-4xl`}>Warta terbaru</h2>
            <Link href="/galeri#berita" className={`inline-flex items-center gap-1.5 text-sm font-semibold ${LINK}`}>Semua warta <ArrowRight size={14} aria-hidden /></Link>
          </div>
          <div className="mt-8 grid gap-10 lg:grid-cols-[1.3fr_1fr]">
            <article className="group relative">
              <div className="relative h-60 overflow-hidden rounded-sm border border-ink/20 bg-[#BFE2F2] sm:h-72">
                <Contours tone="blue" className="absolute inset-0 h-full w-full" />
                <span className="absolute bottom-4 left-4 rounded-sm bg-white/90 px-3 py-1 text-xs font-semibold">{utama.category}</span>
              </div>
              <p className="mt-5 text-sm text-ink-soft">{formatDate(utama.date)}</p>
              <h3 className={`${SERIF} mt-2 text-3xl font-medium leading-tight`}>
                <Link href={`/galeri/${utama.slug}`} className="after:absolute after:inset-0 group-hover:text-brand-deep">{utama.title}</Link>
              </h3>
              <p className="mt-3 max-w-xl leading-7 text-ink-soft">{utama.excerpt}</p>
            </article>
            {lain.length > 0 && (
              <ul className="self-start border-b border-ink/20">
                {lain.map((w) => (
                  <li key={w.slug}>
                    <Link href={`/galeri/${w.slug}`} className="grid grid-cols-[3.6rem_1fr] gap-4 border-t border-ink/20 py-5 transition-colors hover:bg-brand-tint/70">
                      <span className="text-center leading-none">
                        <span className={`${SERIF} block text-4xl`}>{Number(w.date.slice(8, 10))}</span>
                        <span className="mt-1 block text-xs text-ink-soft">{BULAN[Number(w.date.slice(5, 7)) - 1]}</span>
                      </span>
                      <span>
                        <span className="block text-sm font-semibold text-brand-deep">{w.category}</span>
                        <span className={`${SERIF} mt-0.5 block text-xl leading-snug`}>{w.title}</span>
                      </span>
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </section>
      )}

      {/* Kalender kegiatan */}
      <DaftarIkon
        id="h-kalender" className="border-t border-ink/15 bg-surface" eyebrow="Agenda ambalan" title="Kalender kegiatan"
        items={TIMELINE.map((t, i) => ({ icon: IKON_AGENDA[i % IKON_AGENDA.length], title: t.when, note: t.what }))}
        footer={<p className="text-sm text-ink-soft">Ada koreksi materi atau usulan topik? Sampaikan lewat <Link href="/kontak" className={`font-semibold ${LINK}`}>halaman kontak</Link>.</p>}
      />
    </div>
  );
}
