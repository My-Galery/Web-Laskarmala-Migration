import type { MetadataRoute } from "next";
import { SITE } from "@/lib/site";
import { getBerita } from "@/lib/content";

// Selalu segar agar berita baru langsung masuk sitemap.
export const dynamic = "force-dynamic";

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const pages = ["", "/tentang", "/hacks", "/galeri", "/dewan", "/kontak"].map((p) => ({
    url: `${SITE.url}${p}`, changeFrequency: "weekly" as const, priority: p === "/hacks" || p === "/galeri" ? 0.9 : 0.6,
  }));
  const posts = (await getBerita()).map((w) => ({ url: `${SITE.url}/galeri/${w.slug}`, lastModified: w.date, priority: 0.8 }));
  return [...pages, ...posts];
}
