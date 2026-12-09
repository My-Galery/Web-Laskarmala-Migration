import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Clock, ChevronLeft } from "lucide-react";
import JsonLd from "@/components/JsonLd";
import TrackEvent from "@/components/TrackEvent";
import { serif } from "@/lib/fonts";
import WartaCard from "@/components/WartaCard";
import { plainText } from "@/lib/berita-data";
import { getBerita, getWartaBySlug } from "@/lib/content";
import { buildMetadata } from "@/lib/seo";
import { formatDate, readingTime } from "@/lib/utils";
import { SITE } from "@/lib/site";

type Props = { params: Promise<{ slug: string }> };

export async function generateStaticParams() {
  return (await getBerita()).map((w) => ({ slug: w.slug }));
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const w = await getWartaBySlug(slug);
  if (!w) return { title: "Warta tidak ditemukan" };
  return buildMetadata({
    title: w.title, description: w.excerpt, path: `/galeri/${w.slug}`,
    keywords: [...w.tags, w.category.toLowerCase(), "warta pramuka"], type: "article", publishedTime: w.date,
  });
}

export default async function WartaDetail({ params }: Props) {
  const { slug } = await params;
  const w = await getWartaBySlug(slug);
  if (!w) notFound();
  const menit = readingTime(plainText(w));
  const terkait = (await getBerita()).filter((x) => x.slug !== w.slug && x.category === w.category).slice(0, 2);

  return (
    <>
      <JsonLd data={{
        "@context": "https://schema.org", "@type": "Article", headline: w.title, description: w.excerpt,
        datePublished: w.date, dateModified: w.date, inLanguage: "id-ID", keywords: w.tags.join(", "),
        author: { "@type": "Person", name: w.author },
        publisher: { "@type": "Organization", name: SITE.fullName },
        mainEntityOfPage: `${SITE.url}/galeri/${w.slug}`,
      }} />
      <JsonLd data={{
        "@context": "https://schema.org", "@type": "BreadcrumbList",
        itemListElement: [
          { "@type": "ListItem", position: 1, name: "Beranda", item: SITE.url },
          { "@type": "ListItem", position: 2, name: "Galeri", item: `${SITE.url}/galeri` },
          { "@type": "ListItem", position: 3, name: w.title, item: `${SITE.url}/galeri/${w.slug}` },
        ],
      }} />

      <article className="container-page py-12">
        <TrackEvent name="baca_berita" params={{ berita_slug: w.slug, berita_judul: w.title, kategori: w.category }} />
        <nav aria-label="Breadcrumb" className="mb-6">
          <Link href="/galeri#berita" className="inline-flex items-center gap-1 text-sm font-semibold text-brand-deep hover:underline">
            <ChevronLeft size={16} aria-hidden />Semua warta
          </Link>
        </nav>
        <header className="max-w-3xl">
          <p className="text-sm font-semibold text-brand-deep">{w.category}</p>
          <h1 className={`${serif.className} mt-2 text-4xl font-medium leading-tight tracking-tight md:text-5xl`}>{w.title}</h1>
          <p className="mt-4 text-lg leading-8 text-ink-soft">{w.excerpt}</p>
          <p className="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-soft">
            <span>Oleh {w.author}</span>
            <time dateTime={w.date}>{formatDate(w.date)}</time>
            <span className="flex items-center gap-1"><Clock size={14} aria-hidden />{menit} menit baca</span>
          </p>
        </header>
        <div className="my-8 border-t border-ink/15" />

        <div className="prose-warta">
          {w.content.map((b, i) =>
            b.type === "h2" ? <h2 key={i}>{b.text}</h2>
            : b.type === "p" ? <p key={i}>{b.text}</p>
            : <ul key={i}>{b.items.map((it) => <li key={it}>{it}</li>)}</ul>
          )}
        </div>

        <ul className="mt-8 flex flex-wrap gap-2" aria-label="Tag">
          {w.tags.map((t) => <li key={t} className="rounded-full bg-brand-tint px-3 py-1 text-sm text-brand-deep">#{t}</li>)}
        </ul>
      </article>

      {terkait.length > 0 && (
        <section className="container-page" aria-labelledby="terkait">
          <h2 id="terkait" className="text-xl font-bold">Warta terkait</h2>
          <div className="mt-5 grid gap-5 md:grid-cols-2">{terkait.map((x) => <WartaCard key={x.slug} w={x} />)}</div>
        </section>
      )}
    </>
  );
}
