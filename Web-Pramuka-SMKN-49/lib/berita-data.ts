export type WartaCategory = "Giat Latihan" | "Prestasi" | "Bakti Masyarakat" | "Ekspedisi Alam";
export const WARTA_CATEGORIES: ("Semua" | WartaCategory)[] = ["Semua", "Giat Latihan", "Prestasi", "Bakti Masyarakat", "Ekspedisi Alam"];

export type Block = { type: "h2"; text: string } | { type: "p"; text: string } | { type: "ul"; items: string[] };
export type Warta = {
  slug: string; title: string; excerpt: string; category: WartaCategory; date: string;
  author: string; tags: string[]; content: Block[];
};

// Kosong: berita diisi lewat dashboard admin.
export const BERITA: Warta[] = [];

export const getWarta = (slug: string) => BERITA.find((w) => w.slug === slug);
export const sortedBerita = () => [...BERITA].sort((a, b) => b.date.localeCompare(a.date));
export const plainText = (w: Warta) =>
  w.content.map((b) => (b.type === "ul" ? b.items.join(" ") : b.text)).join(" ");
