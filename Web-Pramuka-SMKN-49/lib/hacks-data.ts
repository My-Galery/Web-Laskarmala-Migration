export type HackCategory = "sandi" | "tali" | "navigasi" | "p3k";

export const HACK_CATEGORIES: { id: HackCategory | "semua"; label: string }[] = [
  { id: "semua", label: "Semua" },
  { id: "sandi", label: "Sandi & Isyarat" },
  { id: "tali", label: "Tali Temali" },
  { id: "navigasi", label: "Navigasi Darat" },
  { id: "p3k", label: "P3K & Survival" },
];

export type Hack = {
  slug: string; title: string; category: HackCategory; summary: string;
  keywords: string[]; steps: string[]; quick: string; // teks yang disalin saat tombol Salin ditekan
};

// Kosong: hacks diisi lewat dashboard admin.
export const HACKS: Hack[] = [];
