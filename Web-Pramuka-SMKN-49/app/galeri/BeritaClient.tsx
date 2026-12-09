"use client";
import Link from "next/link";
import { useState } from "react";
import { ArrowRight } from "lucide-react";
import WartaCard from "@/components/WartaCard";
import { serif } from "@/lib/fonts";
import { WARTA_CATEGORIES, plainText, type Warta } from "@/lib/berita-data";
import { formatDate, readingTime } from "@/lib/utils";

const BULAN = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];

export default function BeritaClient({ items }: { items: Warta[] }) {
  const [cat, setCat] = useState<(typeof WARTA_CATEGORIES)[number]>("Semua");

  if (items.length === 0) {
    return (
      <div className="container-page mt-10">
        <div className="rounded-2xl border border-dashed border-slate-300 bg-surface p-12 text-center">
          <p className="text-lg font-bold">Belum ada warta yang diterbitkan.</p>
          <p className="mx-auto mt-2 max-w-md text-ink-soft">Berita dan pengumuman akan tampil di sini setelah ditulis oleh admin ambalan.</p>
        </div>
      </div>
    );
  }

  const list = cat === "Semua" ? items : items.filter((w) => w.category === cat);
  const [lead, ...rest] = list;
  const side = rest.slice(0, 3);
  const more = rest.slice(3);

  return (
    <div className="container-page mt-10 pb-6">
      <div className="flex flex-wrap gap-x-7 gap-y-2 border-b border-ink/15" role="group" aria-label="Filter kategori warta">
        {WARTA_CATEGORIES.map((c) => (
          <button key={c} type="button" onClick={() => setCat(c)} aria-pressed={cat === c}
            className={`-mb-px border-b-2 pb-3 text-sm font-semibold transition-colors ${cat === c ? "border-ink text-ink" : "border-transparent text-ink-soft hover:text-ink"}`}>
            {c}
          </button>
        ))}
      </div>

      {!lead ? (
        <p className="mt-10 rounded-2xl bg-surface p-10 text-center text-ink-soft">Belum ada warta di kategori ini.</p>
      ) : (
        <>
          <div className="mt-10 grid gap-12 lg:grid-cols-[1.5fr_1fr]">
            <article className="group relative">
              <p className="text-sm font-semibold text-brand-deep">{lead.category}</p>
              <h2 className={`${serif.className} mt-3 text-4xl font-medium leading-[1.12] tracking-tight sm:text-5xl`}>
                <Link href={`/galeri/${lead.slug}`} className="after:absolute after:inset-0 group-hover:text-brand-deep">{lead.title}</Link>
              </h2>
              <p className="mt-5 max-w-2xl text-lg leading-8 text-ink-soft">{lead.excerpt}</p>
              <p className="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
                <time dateTime={lead.date}>{formatDate(lead.date)}</time>
                <span>{readingTime(plainText(lead))} menit baca</span>
                <span>Oleh {lead.author}</span>
              </p>
              <span className="mt-6 inline-flex items-center gap-1.5 font-semibold underline decoration-brand decoration-2 underline-offset-4">
                Baca selengkapnya <ArrowRight size={16} aria-hidden />
              </span>
            </article>

            {side.length > 0 && (
              <ul className="self-start border-b border-ink/20">
                {side.map((w) => (
                  <li key={w.slug}>
                    <Link href={`/galeri/${w.slug}`} className="grid grid-cols-[3.6rem_1fr] gap-4 border-t border-ink/20 py-5 transition-colors hover:bg-brand-tint/70">
                      <span className="text-center leading-none">
                        <span className={`${serif.className} block text-4xl`}>{Number(w.date.slice(8, 10))}</span>
                        <span className="mt-1 block text-xs text-ink-soft">{BULAN[Number(w.date.slice(5, 7)) - 1]}</span>
                      </span>
                      <span>
                        <span className="block text-sm font-semibold text-brand-deep">{w.category}</span>
                        <span className={`${serif.className} mt-0.5 block text-xl leading-snug`}>{w.title}</span>
                      </span>
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </div>

          {more.length > 0 && (
            <div className="mt-16">
              <h2 className={`${serif.className} text-2xl font-medium`}>Warta sebelumnya</h2>
              <div className="mt-6 grid gap-x-8 gap-y-10 md:grid-cols-2 lg:grid-cols-3">
                {more.map((w) => <WartaCard key={w.slug} w={w} />)}
              </div>
            </div>
          )}
        </>
      )}
    </div>
  );
}
