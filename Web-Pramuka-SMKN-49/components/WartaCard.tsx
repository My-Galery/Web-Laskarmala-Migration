import Link from "next/link";
import type { Warta } from "@/lib/berita-data";
import { plainText } from "@/lib/berita-data";
import { serif } from "@/lib/fonts";
import { formatDate, readingTime } from "@/lib/utils";

/** Kartu berita berbasis teks (tanpa blok gambar pengganti). */
export default function WartaCard({ w }: { w: Warta }) {
  return (
    <article className="group relative flex h-full flex-col border-t-2 border-ink pt-5">
      <p className="text-sm font-semibold text-brand-deep">{w.category}</p>
      <h3 className={`${serif.className} mt-2 text-2xl font-medium leading-snug`}>
        <Link href={`/galeri/${w.slug}`} className="after:absolute after:inset-0 group-hover:text-brand-deep">{w.title}</Link>
      </h3>
      <p className="mt-3 line-clamp-3 leading-7 text-ink-soft">{w.excerpt}</p>
      <p className="mt-auto flex flex-wrap gap-x-3 pt-5 text-sm text-ink-soft">
        <time dateTime={w.date}>{formatDate(w.date)}</time>
        <span>{readingTime(plainText(w))} menit baca</span>
      </p>
    </article>
  );
}
