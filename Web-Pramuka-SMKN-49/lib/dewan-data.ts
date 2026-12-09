// STRUKTUR ORGANISASI (Gudep, Dewan Ambalan, Dewan Kehormatan). Disalin dari gambar "ALL.png".
// Koordinat memakai kanvas 1410 x 1790 (sama dengan gambar). Ubah label/nama di sini; gambar menyesuaikan.

export type Tingkat = "gudep" | "ambalan" | "hormat";
export type Simpul = { id: string; baris: string[]; tingkat: Tingkat; x: number; y: number; w: number; h: number; fs: number; grup?: string; nomor?: number };
export type Garis = {
  id: string;
  d: string;                              // jalur garis (SVG)
  jenis: "perintah" | "koordinasi" | "bagian" | "hubung" | "batas";
  kecil?: boolean;                        // garis tipis (bagian bawah bagan)
  putus?: boolean;                        // garis putus-putus
  titik?: [number, number][];             // bulatan di ujung
  panah?: [number, number][];             // kepala panah (menghadap ke bawah)
  dari: string[]; ke: string[];           // untuk keterangan hubungan
};

export const KANVAS = { w: 1410, h: 1790 };

/** true = kotak bisa dibalik untuk melihat nama (varian "dengan nama"). false = hanya jabatan (varian "tanpa nama"). */
export const TAMPILKAN_NAMA: boolean = false;

/** Nama pemangku jabatan, kunci = id simpul. Kosongkan/hapus baris untuk menyembunyikan nama. */
export const NAMA: Record<string, string> = {};

export const DEWAN_INFO = { judul: "Dewan Ambalan", ambalan: "Sultan Iskandar. M - Laksamana Malahayati", gugus: "Gugus Depan 04.417 - 04.418" };

export const TINGKAT_LABEL: Record<Tingkat, string> = {
  gudep: "Struktur Organisasi Gudep",
  ambalan: "Struktur Organisasi Dewan Ambalan",
  hormat: "Struktur Organisasi Dewan Kehormatan",
};

const s = (id: string, baris: string | string[], tingkat: Tingkat, x: number, y: number, w: number, h: number, fs: number, ekstra: Partial<Simpul> = {}): Simpul =>
  ({ id, baris: Array.isArray(baris) ? baris : [baris], tingkat, x, y, w, h, fs, ...ekstra });

export const SIMPUL: Simpul[] = [
  s("mabigus", "MABIGUS", "gudep", 583, 55, 255, 62, 36),
  s("gudep", "Pembina Gudep", "gudep", 535, 210, 351, 62, 38),
  s("psPutra", ["Pembina Satuan", "Putra"], "gudep", 230, 327, 351, 111, 38),
  s("psPutri", ["Pembina Satuan", "Putri"], "gudep", 840, 327, 351, 111, 38),
  s("dewanAmbalan", "Dewan Ambalan", "ambalan", 230, 545, 351, 62, 40),
  s("dewanKehormatan", "Dewan Kehormatan", "hormat", 815, 545, 413, 62, 40),
  s("paPutra", ["Pemangku Adat", "Putra"], "ambalan", 294, 667, 302, 86, 31),
  s("paPutri", ["Pemangku Adat", "Putri"], "ambalan", 818, 667, 302, 86, 31),
  s("prPutra", "Pradana Putra", "ambalan", 294, 821, 302, 53, 32),
  s("prPutri", "Pradana Putri", "ambalan", 818, 821, 302, 53, 32),
  s("wpPutra", ["Wakil Pradana", "Putra"], "ambalan", 294, 942, 302, 86, 32),
  s("wpPutri", ["Wakil Pradana", "Putri"], "ambalan", 818, 942, 302, 86, 32),
  s("kerani1", "Kerani 1", "ambalan", 216, 1159, 301, 53, 32, { grup: "Kerani", nomor: 1 }),
  s("kerani2", "Kerani 2", "ambalan", 216, 1237, 301, 53, 32, { grup: "Kerani", nomor: 2 }),
  s("kerani3", "Kerani 3", "ambalan", 216, 1315, 301, 53, 32, { grup: "Kerani", nomor: 3 }),
  s("kerani4", "Kerani 4", "ambalan", 216, 1393, 301, 53, 32, { grup: "Kerani", nomor: 4 }),
  s("hpd1", "HPD 1", "ambalan", 556, 1159, 302, 53, 32, { grup: "HPD", nomor: 1 }),
  s("hpd2", "HPD 2", "ambalan", 556, 1237, 302, 53, 32, { grup: "HPD", nomor: 2 }),
  s("hpd3", "HPD 3", "ambalan", 556, 1316, 302, 53, 32, { grup: "HPD", nomor: 3 }),
  s("juru1", "Juru Uang 1", "ambalan", 897, 1159, 301, 53, 32, { grup: "Juru Uang", nomor: 1 }),
  s("juru2", "Juru Uang 2", "ambalan", 897, 1237, 301, 53, 32, { grup: "Juru Uang", nomor: 2 }),
  s("kkA", "Ketua Komisi A", "ambalan", 216, 1539, 301, 53, 31),
  s("kkB", "Ketua Komisi B", "ambalan", 556, 1539, 302, 53, 31),
  s("kkC", "Ketua Komisi C", "ambalan", 897, 1539, 301, 53, 31),
  s("anggota", "ANGGOTA", "ambalan", 556, 1687, 302, 53, 30),
];

const KERANI = ["kerani1", "kerani2", "kerani3", "kerani4"], HPD = ["hpd1", "hpd2", "hpd3"], JURU = ["juru1", "juru2"];
const KOMISI = ["kkA", "kkB", "kkC"];

export const GARIS: Garis[] = [
  { id: "g1", jenis: "perintah", d: "M710 126V196", titik: [[710, 126]], panah: [[710, 209]], dari: ["mabigus"], ke: ["gudep"] },
  { id: "g2", jenis: "koordinasi", d: "M526 242H400V318", titik: [[526, 242], [400, 318]], dari: ["gudep"], ke: ["psPutra"] },
  { id: "g3", jenis: "koordinasi", d: "M895 242H1020V318", titik: [[895, 242], [1020, 318]], dari: ["gudep"], ke: ["psPutri"] },
  { id: "g4", jenis: "koordinasi", d: "M590 384H831", titik: [[590, 384], [831, 384]], dari: ["psPutra"], ke: ["psPutri"] },
  { id: "g5", jenis: "perintah", d: "M400 447V531", titik: [[400, 447]], panah: [[400, 544]], dari: ["psPutra"], ke: ["dewanAmbalan"] },
  { id: "g6", jenis: "perintah", d: "M1020 447V497H447V531", titik: [[1020, 447]], panah: [[447, 544]], dari: ["psPutri"], ke: ["dewanAmbalan"] },
  { id: "g7", jenis: "bagian", putus: true, kecil: true, d: "M585 577H815", dari: ["dewanAmbalan"], ke: ["dewanKehormatan"] },
  { id: "g8", jenis: "hubung", kecil: true, d: "M400 607V667", dari: ["dewanAmbalan"], ke: ["paPutra"] },
  { id: "g9", jenis: "koordinasi", kecil: true, d: "M598 709H813", titik: [[598, 709], [813, 709]], dari: ["paPutra"], ke: ["paPutri"] },
  { id: "g10", jenis: "perintah", kecil: true, d: "M446 753V811", panah: [[446, 820]], dari: ["paPutra"], ke: ["prPutra"] },
  { id: "g11", jenis: "perintah", kecil: true, d: "M970 753V811", panah: [[970, 820]], dari: ["paPutri"], ke: ["prPutri"] },
  { id: "g12", jenis: "koordinasi", kecil: true, d: "M598 847H813", titik: [[598, 847], [813, 847]], dari: ["prPutra"], ke: ["prPutri"] },
  { id: "g13", jenis: "perintah", kecil: true, d: "M445 874V931", panah: [[445, 940]], dari: ["prPutra"], ke: ["wpPutra"] },
  { id: "g14", jenis: "perintah", kecil: true, d: "M970 874V931", panah: [[970, 940]], dari: ["prPutri"], ke: ["wpPutri"] },
  { id: "g15", jenis: "batas", kecil: true, d: "M294 847H185V1493H1229V847H1119", dari: ["prPutra", "prPutri"], ke: ["wpPutra", "wpPutri", ...KERANI, ...HPD, ...JURU] },
  { id: "g16", jenis: "perintah", kecil: true, d: "M443 1028V1092H969V1028M366 1092H1048M366 1092V1145M707 1092V1145M1048 1092V1145", panah: [[366, 1157], [707, 1157], [1048, 1157]], dari: ["wpPutra", "wpPutri"], ke: [...KERANI, ...HPD, ...JURU] },
  { id: "g17", jenis: "perintah", kecil: true, d: "M366 1493V1528M707 1493V1528M1048 1493V1528", panah: [[366, 1539], [707, 1539], [1048, 1539]], dari: ["prPutra", "prPutri"], ke: KOMISI },
  { id: "g18", jenis: "bagian", putus: true, kecil: true, d: "M366 1599V1640H1048V1599M707 1599V1682", titik: [[366, 1599], [707, 1599], [1048, 1599], [707, 1682]], dari: KOMISI, ke: ["anggota"] },
];

// ---------- Keterangan hubungan (dihitung dari GARIS) ----------
export type Relasi = { menerima: string[]; memberi: string[]; membawahi: string[]; dibawahi: string[]; koordinasi: string[]; bagian: string[]; hubung: string[] };

export function hubungan(id: string): Relasi {
  const r: Record<keyof Relasi, Set<string>> = { menerima: new Set(), memberi: new Set(), membawahi: new Set(), dibawahi: new Set(), koordinasi: new Set(), bagian: new Set(), hubung: new Set() };
  for (const g of GARIS) {
    const dari = g.dari.includes(id), ke = g.ke.includes(id);
    if (!dari && !ke) continue;
    if (g.jenis === "perintah") { if (dari) g.ke.forEach((x) => r.memberi.add(x)); if (ke) g.dari.forEach((x) => r.menerima.add(x)); }
    else if (g.jenis === "batas") { if (dari) g.ke.forEach((x) => r.membawahi.add(x)); if (ke) g.dari.forEach((x) => r.dibawahi.add(x)); }
    else { const t = g.jenis === "koordinasi" ? r.koordinasi : g.jenis === "bagian" ? r.bagian : r.hubung; if (dari) g.ke.forEach((x) => t.add(x)); if (ke) g.dari.forEach((x) => t.add(x)); }
  }
  const keluar = (v: Set<string>) => [...v].filter((x) => x !== id);
  return { menerima: keluar(r.menerima), memberi: keluar(r.memberi), membawahi: keluar(r.membawahi), dibawahi: keluar(r.dibawahi), koordinasi: keluar(r.koordinasi), bagian: keluar(r.bagian), hubung: keluar(r.hubung) };
}

/** Ringkas daftar simpul: "Kerani 1, Kerani 2, Kerani 3, Kerani 4" → "Kerani 1–4". Mengembalikan teks dan id wakil untuk diketuk. */
export function ringkas(ids: string[]): { teks: string; id: string }[] {
  const peta = new Map(SIMPUL.map((x) => [x.id, x]));
  const hasil: { teks: string; id: string }[] = [], sudah = new Set<string>();
  for (const id of ids) {
    const n = peta.get(id); if (!n || sudah.has(id)) continue;
    if (n.grup) {
      const kawan = ids.map((i) => peta.get(i)).filter((m) => m?.grup === n.grup) as Simpul[];
      kawan.forEach((m) => sudah.add(m.id));
      const nomor = kawan.map((m) => m.nomor as number).sort((a, b) => a - b);
      hasil.push({ teks: nomor.length > 1 ? `${n.grup} ${nomor[0]}–${nomor[nomor.length - 1]}` : n.baris.join(" "), id: kawan.sort((a, b) => (a.nomor as number) - (b.nomor as number))[0].id });
    } else { sudah.add(id); hasil.push({ teks: n.baris.join(" "), id }); }
  }
  return hasil;
}
