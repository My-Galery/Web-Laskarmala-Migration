import type { Metadata } from "next";
import { Play } from "lucide-react";
import PageHeader from "@/components/PageHeader";
import JsonLd from "@/components/JsonLd";
import BeritaClient from "./BeritaClient";
import { getBerita, getGaleri } from "@/lib/content";
import { buildMetadata } from "@/lib/seo";
import { serif } from "@/lib/fonts";
import { SITE } from "@/lib/site";

const DESC = "Berita dan warta kegiatan ambalan (giat latihan, prestasi, bakti masyarakat, ekspedisi alam) serta foto dan video dokumentasi perkemahan dan kegiatan lapangan.";

export async function generateMetadata(): Promise<Metadata> {
  const [berita, galeri] = await Promise.all([getBerita(), getGaleri()]);
  const empty = berita.length === 0 && galeri.length === 0;
  const meta = buildMetadata({
    title: "Galeri dan Berita Kegiatan", path: "/galeri", description: DESC,
    keywords: ["galeri pramuka", "berita pramuka", "warta kepramukaan", "dokumentasi perkemahan", "foto kegiatan pramuka", "ekspedisi alam", "bakti masyarakat"],
  });
  return empty ? { ...meta, robots: { index: false, follow: true } } : meta;
}

const SPANS = ["md:col-span-2 md:row-span-2", "", "", "", "md:col-span-2", ""];
const JUDUL_BAGIAN = `${serif.className} text-3xl font-medium tracking-tight sm:text-4xl`;
const CHIP = "rounded-full bg-brand-tint px-4 py-2 text-sm font-semibold text-brand-deep transition-colors hover:bg-brand-soft";

export default async function GaleriPage() {
  const [berita, items] = await Promise.all([getBerita(), getGaleri()]);
  return (
    <>
      <JsonLd data={{
        "@context": "https://schema.org", "@type": "CollectionPage", name: "Galeri dan Berita Kegiatan", description: DESC,
        url: `${SITE.url}/galeri`, inLanguage: "id-ID",
        hasPart: berita.map((w) => ({ "@type": "Article", headline: w.title, datePublished: w.date, url: `${SITE.url}/galeri/${w.slug}` })),
      }} />
      <PageHeader title="Galeri dan berita" lead="Kabar terbaru dari lapangan, foto, dan video dokumentasi kegiatan dari tahun ke tahun." />

      <div className="container-page mt-8">
        <nav aria-label="Bagian halaman" className="flex flex-wrap gap-2">
          <a href="#berita" className={CHIP}>Berita dan warta</a>
          <a href="#galeri" className={CHIP}>Foto dan video</a>
        </nav>
      </div>

      {/* ---------- Berita (dulu halaman /berita) ---------- */}
      <section id="berita" aria-labelledby="h-berita" className="scroll-mt-32">
        <div className="container-page mt-12">
          <h2 id="h-berita" className={JUDUL_BAGIAN}>Berita dan warta</h2>
        </div>
        <BeritaClient items={berita} />
      </section>

      {/* ---------- Foto dan video ---------- */}
      <section id="galeri" aria-labelledby="h-galeri" className="scroll-mt-32 pb-6">
        <div className="container-page mt-16">
          <h2 id="h-galeri" className={JUDUL_BAGIAN}>Foto dan video</h2>
        </div>
        {items.length === 0 ? (
          <div className="container-page mt-10">
            <div className="rounded-2xl border border-dashed border-slate-300 bg-surface p-12 text-center">
              <p className="text-lg font-bold">Belum ada dokumentasi.</p>
              <p className="mx-auto mt-2 max-w-md text-ink-soft">Foto dan video kegiatan akan tampil di sini setelah ditambahkan oleh admin ambalan.</p>
            </div>
          </div>
        ) : (
          <div className="container-page mt-10 grid auto-rows-[200px] gap-4 md:grid-cols-4">
            {items.map((it, i) => {
              const body = (
                <>
                  {it.type === "foto" && (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src={it.url} alt={it.title} loading="lazy" className="absolute inset-0 h-full w-full object-cover" />
                  )}
                  {it.type === "video" && (
                    <span className="absolute left-1/2 top-1/2 grid h-14 w-14 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-white/90 text-ink">
                      <Play size={22} aria-hidden />
                    </span>
                  )}
                  <figcaption className="absolute inset-x-0 bottom-0 bg-white/85 px-4 py-3 text-sm font-semibold">{it.title}</figcaption>
                </>
              );
              return (
                <figure key={it.id} className={`relative overflow-hidden rounded-2xl bg-brand-tint ${SPANS[i % SPANS.length]}`}>
                  {it.type === "video"
                    ? <a href={it.url} target="_blank" rel="noopener noreferrer" aria-label={`Tonton: ${it.title}`} className="block h-full">{body}</a>
                    : body}
                </figure>
              );
            })}
          </div>
        )}
      </section>
    </>
  );
}
