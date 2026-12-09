"use client";
import { useEffect, useMemo, useRef, useState } from "react";
import { Search, Copy, Check, Printer, FileDown } from "lucide-react";
import { track } from "@/lib/analytics";
import { HACK_CATEGORIES, type Hack, type HackCategory } from "@/lib/hacks-data";

export default function HacksClient({ hacks }: { hacks: Hack[] }) {
  const [query, setQuery] = useState("");
  const [cat, setCat] = useState<HackCategory | "semua">("semua");
  const [copied, setCopied] = useState<string | null>(null);

  const results = useMemo(() => {
    const q = query.trim().toLowerCase();
    return hacks.filter((h) => {
      if (cat !== "semua" && h.category !== cat) return false;
      if (!q) return true;
      return [h.title, h.summary, ...h.keywords, ...h.steps].join(" ").toLowerCase().includes(q);
    });
  }, [hacks, query, cat]);

  const seen = useRef<Set<string>>(new Set());
  useEffect(() => {
    const io = new IntersectionObserver((entries) => {
      for (const e of entries) {
        if (!e.isIntersecting) continue;
        const el = e.target as HTMLElement;
        const slug = el.dataset.hack ?? "";
        if (!slug || seen.current.has(slug)) continue;
        seen.current.add(slug);
        track("lihat_hack", { hack_slug: slug, hack_judul: el.dataset.title ?? "", kategori: el.dataset.cat ?? "" });
        io.unobserve(el);
      }
    }, { threshold: 0.6 });
    document.querySelectorAll<HTMLElement>("[data-hack]").forEach((el) => io.observe(el));
    return () => io.disconnect();
  }, [results]);

  async function copy(h: Hack) {
    try {
      await navigator.clipboard.writeText(h.quick);
      track("salin_hack", { hack_slug: h.slug, hack_judul: h.title, kategori: h.category });
      setCopied(h.slug);
      setTimeout(() => setCopied(null), 1800);
    } catch {
      window.prompt("Salin teks ini:", h.quick);
    }
  }

  if (hacks.length === 0) {
    return (
      <div className="container-page mt-10">
        <div className="rounded-2xl border border-dashed border-slate-300 bg-surface p-12 text-center">
          <p className="text-lg font-bold">Belum ada hack yang diterbitkan.</p>
          <p className="mx-auto mt-2 max-w-md text-ink-soft">Materi akan tampil di sini setelah ditambahkan oleh admin ambalan.</p>
        </div>
      </div>
    );
  }

  return (
    <div className="container-page mt-10">
      <div className="no-print space-y-5">
        <div className="relative">
          <label htmlFor="cari" className="sr-only">Cari hacks</label>
          <Search className="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-soft" size={20} aria-hidden />
          <input id="cari" type="search" value={query} onChange={(e) => setQuery(e.target.value)}
            placeholder="Cari: Morse, Semaphore, Bivak, P3K…"
            className="w-full rounded-2xl border border-slate-300 bg-white py-4 pl-12 pr-4 text-base shadow-sm placeholder:text-slate-500 focus:border-brand-deep" />
        </div>

        <div className="flex flex-wrap items-center justify-between gap-4">
          <div className="flex flex-wrap gap-2" role="group" aria-label="Filter kategori">
            {HACK_CATEGORIES.map((c) => (
              <button key={c.id} type="button" onClick={() => setCat(c.id)} aria-pressed={cat === c.id}
                className={`chip ${cat === c.id ? "chip-active" : ""}`}>{c.label}</button>
            ))}
          </div>
          <div className="flex gap-2">
            <button type="button" onClick={() => window.print()} className="btn btn-soft"><Printer size={16} />Cetak</button>
            <button type="button" onClick={() => window.print()} className="btn btn-primary"
              title="Pada dialog cetak, pilih Simpan sebagai PDF"><FileDown size={16} />Unduh PDF</button>
          </div>
        </div>
        <p className="text-sm text-ink-soft" aria-live="polite">{results.length} hack ditemukan</p>
      </div>

      {results.length === 0 ? (
        <div className="mt-10 rounded-2xl bg-surface p-10 text-center">
          <p className="font-bold">Tidak ada hasil untuk “{query}”.</p>
          <p className="mt-1 text-ink-soft">Coba kata kunci lain seperti morse, simpul, azimuth, atau p3k.</p>
        </div>
      ) : (
        <div className="mt-8 grid gap-5 md:grid-cols-2">
          {results.map((h) => (
            <article key={h.slug} id={h.slug} data-hack={h.slug} data-title={h.title} data-cat={h.category} className="print-card scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-6">
              <p className="text-sm font-semibold text-brand-deep">{HACK_CATEGORIES.find((c) => c.id === h.category)?.label}</p>
              <h2 className="mt-1 text-xl font-bold leading-snug">{h.title}</h2>
              <p className="mt-2 text-ink-soft">{h.summary}</p>
              <ol className="mt-4 list-decimal space-y-2 pl-5 leading-7">
                {h.steps.map((s, i) => <li key={i}>{s}</li>)}
              </ol>
              <div className="mt-5 rounded-xl bg-brand-tint p-4 text-sm leading-6">
                <p className="font-semibold text-brand-deep">Ringkasan untuk dicatat</p>
                <p className="mt-1">{h.quick}</p>
                <button type="button" onClick={() => copy(h)} className="no-print btn btn-primary mt-3 !px-4 !py-2">
                  {copied === h.slug ? <><Check size={16} />Tersalin</> : <><Copy size={16} />Salin</>}
                </button>
              </div>
            </article>
          ))}
        </div>
      )}
      <p className="mt-8 text-sm text-ink-soft">Cocokkan selalu dengan buku panduan resmi dan arahan pembina sebelum dipakai di ujian atau kegiatan lapangan.</p>
    </div>
  );
}
