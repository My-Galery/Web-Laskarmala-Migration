import "server-only";
import type { Block, Warta, WartaCategory } from "./berita-data";
import { BERITA } from "./berita-data";
import type { Hack, HackCategory } from "./hacks-data";
import { HACKS } from "./hacks-data";
import { db, isDbConfigured } from "./supabase";

export async function getBerita(): Promise<Warta[]> {
  if (!isDbConfigured()) return BERITA;
  const { data, error } = await db().from("berita").select("*");
  if (error) {
    return BERITA;
  }
  const items = (data ?? []).map((r) => ({
    slug: r.slug, title: r.title, excerpt: r.excerpt, category: r.category as WartaCategory,
    date: r.date, author: r.author, tags: r.tags ?? [], content: r.content as Block[],
  }));
  if (items.length === 0 && BERITA.length > 0) return BERITA;
  return items.sort((a, b) => b.date.localeCompare(a.date));
}

export async function getWartaBySlug(slug: string) {
  return (await getBerita()).find((w) => w.slug === slug);
}

export async function getHacks(): Promise<Hack[]> {
  if (!isDbConfigured()) return HACKS;
  const { data, error } = await db().from("hacks").select("*").order("created_at", { ascending: false });
  if (error) {
    return HACKS;
  }
  const items = (data ?? []).map((r) => ({
    slug: r.slug, title: r.title, category: r.category as HackCategory, summary: r.summary,
    keywords: r.keywords ?? [], steps: r.steps ?? [], quick: r.quick,
  }));
  if (items.length === 0 && HACKS.length > 0) return HACKS;
  return items;
}

export type GaleriItem = { id: string; title: string; type: "foto" | "video"; url: string };

export async function getGaleri(): Promise<GaleriItem[]> {
  if (!isDbConfigured()) return [];
  const { data, error } = await db().from("galeri").select("id,title,type,url").order("created_at", { ascending: false });
  if (error) console.error("getGaleri:", error.message);
  return (data ?? []) as GaleriItem[];
}
