import { KATA_TIDAK_BAKU } from "./kata-tidak-baku";

export type Issue = { level: "blokir" | "saran"; kategori: "Bahasa" | "Kualitas"; pesan: string; kutipan?: string; saran?: string };
export type Report = { blockers: Issue[]; warnings: Issue[] };
export type CheckInput = { kind: "berita" | "hack"; title: string; excerpt: string; body: string; tags?: string[] };
export type Other = { id: string; title: string; text: string };

// Ambang batas, ubah sesuai kebutuhan.
const MIN_KATA_BERITA = 100;
const MIN_KATA_HACK = 40;
const MAKS_TAUTAN = 3;
const MAKS_JUDUL = 65;
const STUFF_MIN_JUMLAH = 7, STUFF_MIN_KEPADATAN = 0.07;
const MIRIP = 0.7;

const STOP = new Set("yang dan di ke dari untuk dengan pada adalah itu ini atau akan juga dalam tidak ada sebagai oleh karena saya kita kami dapat bisa lebih sudah telah para secara serta antara hingga setiap agar saat jika maka dalam bagi sehingga mereka kamu anda mereka dapat satu dua tiga sebuah seperti tetapi namun masih hanya sangat banyak semua bahwa lalu setelah sebelum ketika sambil".split(" "));
const ABBR = new Set(["dll", "dsb", "dst", "dkk", "mis", "no", "hlm", "sdr", "tgl", "dr", "yth", "ybs"]);
const SPAM = ["slot gacor", "slot online", "judi online", "situs judi", "togel", "kasino", "casino", "pinjol", "pinjaman online", "viagra", "obat kuat", "bokep"];
const CLICKBAIT = /(wajib baca|heboh|gempar|bikin (kaget|geger|syok)|shocking|tidak akan percaya|nomor \d+ bikin|ternyata ini|viral)/i;

const esc = (s: string) => s.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
const KAMUS = KATA_TIDAK_BAKU.map(([salah, benar]) => ({ salah, benar, re: new RegExp(`(?<![\\p{L}])${esc(salah)}(?![\\p{L}])`, "giu") }));

const plain = (t: string) => t.replace(/^##\s+/gm, "").replace(/^-\s+/gm, "");
const words = (t: string) => plain(t).toLowerCase().match(/\p{L}[\p{L}'-]*/gu) ?? [];
const snip = (t: string, i: number, len = 50) => (i > 0 ? "…" : "") + t.slice(Math.max(0, i - 15), i + len).replace(/\s+/g, " ") + "…";

function bahasa(label: string, raw: string): Issue[] {
  const text = plain(raw);
  const out: Issue[] = [];
  const add = (pesan: string, kutipan?: string, saran?: string) => out.push({ level: "saran", kategori: "Bahasa", pesan: `${pesan} (${label})`, kutipan, saran });

  for (const { salah, benar, re } of KAMUS) {
    const m = text.match(re);
    if (!m) continue;
    const idx = text.search(re);
    add(`Kata “${m[0]}” belum baku${m.length > 1 ? `, muncul ${m.length}×` : ""}.`, snip(text, idx),
      benar ? `Gunakan “${benar}”.` : "Hapus pada tulisan formal.");
  }
  for (const m of text.matchAll(/(?<![\p{L}])(\p{L}{2,})[ \t]+\1(?![\p{L}])/giu))
    add(`Kata “${m[1]}” terulang berurutan.`, snip(text, m.index ?? 0), "Hapus salah satunya, atau tulis kata ulang dengan tanda hubung (contoh: anak-anak).");
  if (/([!?])\1+|\.{4,}/.test(text)) add("Tanda baca berulang.", snip(text, text.search(/([!?])\1+|\.{4,}/)), "Cukup satu tanda baca.");
  if (/\s[,;:!?]|\s\.(?!\d)/.test(text)) add("Ada spasi sebelum tanda baca.", snip(text, text.search(/\s[,;:!?]|\s\.(?!\d)/)), "Rapatkan tanda baca dengan kata di depannya.");
  const NYA = /(?<=\p{L})\s+nya(?![\p{L}])/iu;
  if (NYA.test(text)) add("Akhiran “-nya” ditulis terpisah.", snip(text, text.search(NYA)), "Gabungkan dengan kata di depannya (contoh: lokasinya).");
  if (/\p{L},\p{L}/u.test(text)) add("Koma tidak diikuti spasi.", snip(text, text.search(/\p{L},\p{L}/u)), "Beri spasi setelah koma.");

  const lower = [...text.matchAll(/(\p{L}+)([.!?])\s+(\p{Ll})/gu)].filter((m) => !ABBR.has(m[1].toLowerCase()));
  const lineLower = [...text.matchAll(/^\p{Ll}/gmu)];
  if (lower.length + lineLower.length > 0) {
    const i = lower[0]?.index ?? lineLower[0].index ?? 0;
    add(`Ada ${lower.length + lineLower.length} kalimat atau baris yang diawali huruf kecil.`, snip(text, i), "Awali kalimat dengan huruf kapital.");
  }
  const panjang = text.split(/(?<=[.!?])\s+/).filter((k) => k.split(/\s+/).length > 35);
  for (const k of panjang.slice(0, 2)) add(`Kalimat terlalu panjang (${k.split(/\s+/).length} kata).`, k.split(/\s+/).slice(0, 10).join(" ") + "…", "Pecah menjadi dua kalimat agar mudah dibaca.");
  return out;
}

function shingles(t: string) {
  const w = words(t), s = new Set<string>();
  for (let i = 0; i + 2 < w.length; i++) s.add(w.slice(i, i + 3).join(" "));
  return s;
}
function jaccard(a: Set<string>, b: Set<string>) {
  if (!a.size || !b.size) return 0;
  let n = 0;
  for (const x of a) if (b.has(x)) n++;
  return n / (a.size + b.size - n);
}
const norm = (t: string) => words(t).join(" ");

export function checkContent(input: CheckInput, others: Other[] = []): Report {
  const { kind, title, excerpt, body, tags = [] } = input;
  const blockers: Issue[] = [];
  const saran: Issue[] = [];
  const block = (pesan: string, kutipan?: string, s?: string) => blockers.push({ level: "blokir", kategori: "Kualitas", pesan, kutipan, saran: s });
  const tip = (pesan: string, s?: string) => saran.push({ level: "saran", kategori: "Kualitas", pesan, saran: s });

  const w = words(body);
  const jumlah = kind === "hack" ? words(`${excerpt} ${body}`).length : w.length;
  const min = kind === "berita" ? MIN_KATA_BERITA : MIN_KATA_HACK;
  if (jumlah < min) block(`Isi terlalu pendek (${jumlah} kata, minimal ${min}).`, undefined, "Tambahkan penjelasan agar bermanfaat bagi pembaca. Google menilai konten yang terlalu tipis sebagai berkualitas rendah.");

  // Kata kunci dijejali
  const hitung = new Map<string, number>();
  for (const k of w) if (k.length >= 4 && !STOP.has(k)) hitung.set(k, (hitung.get(k) ?? 0) + 1);
  const [kataTop, jmlTop] = [...hitung.entries()].sort((a, b) => b[1] - a[1])[0] ?? ["", 0];
  if (w.length && jmlTop >= STUFF_MIN_JUMLAH && jmlTop / w.length > STUFF_MIN_KEPADATAN)
    block(`Kata “${kataTop}” diulang ${jmlTop}× (${Math.round((jmlTop / w.length) * 100)}% isi), terkesan menjejali kata kunci.`, undefined, "Variasikan kata atau gunakan sinonim.");
  const tagUnik = new Set(tags);
  if (tags.length > 12 || tagUnik.size < tags.length) block("Kata kunci/tag terlalu banyak atau ada yang kembar.", undefined, "Gunakan maksimal beberapa kata kunci yang relevan.");
  else if (tags.length > 8) tip("Kata kunci/tag sebaiknya tidak lebih dari 8.");

  // Judul menjebak
  const hurufJudul = title.replace(/[^\p{L}]/gu, "");
  const kapital = hurufJudul.replace(/[^\p{Lu}]/gu, "").length;
  if (hurufJudul.length >= 8 && kapital / hurufJudul.length > 0.7) block("Judul ditulis dengan huruf kapital semua.", title, "Gunakan huruf kapital hanya di awal kata penting.");
  if (CLICKBAIT.test(title)) block("Judul bernada menjebak (clickbait).", title, "Tulis judul yang menggambarkan isi secara jujur.");
  if (/[!?]{2,}/.test(title) || (title.match(/!/g)?.length ?? 0) > 1) block("Judul memuat tanda seru atau tanya berulang.", title);
  if (title.length > MAKS_JUDUL) tip(`Judul ${title.length} karakter; Google biasanya memotong setelah sekitar ${MAKS_JUDUL}.`, "Persingkat judul.");
  if (excerpt.length < 70 || excerpt.length > 160) tip(`Ringkasan ${excerpt.length} karakter. Panjang ideal untuk deskripsi di Google sekitar 70–160.`);

  // Spam dan kode
  const semua = `${title} ${excerpt} ${body}`.toLowerCase();
  for (const s of SPAM) if (semua.includes(s)) block(`Memuat istilah yang lazim dipakai spam: “${s}”.`, undefined, "Hapus kata tersebut.");
  const tautan = semua.match(/https?:\/\/\S+|www\.\S+/g)?.length ?? 0;
  if (tautan > MAKS_TAUTAN) block(`Terlalu banyak tautan (${tautan}, maksimal ${MAKS_TAUTAN}).`, undefined, "Tautan berlebih dinilai sebagai spam.");
  if (/<\s*(script|iframe|a\s|img|style)|javascript:|onerror\s*=/i.test(`${title} ${excerpt} ${body}`)) block("Memuat kode HTML atau skrip.", undefined, "Tulis teks biasa saja.");

  // Duplikat
  const nt = norm(title), nb = norm(body), sb = shingles(body);
  for (const o of others) {
    if (norm(o.title) === nt) { block(`Judul sama persis dengan “${o.title}”.`, undefined, "Gunakan judul yang berbeda."); break; }
    if (norm(o.text) === nb || jaccard(sb, shingles(o.text)) >= MIRIP) { block(`Isi sangat mirip dengan “${o.title}”.`, undefined, "Konten ganda merugikan peringkat. Ubah atau gabungkan dengan yang sudah ada."); break; }
  }

  // Struktur
  if (kind === "berita" && w.length > 300 && !/^##\s/m.test(body)) tip("Tulisan panjang tanpa subjudul.", "Tambahkan subjudul dengan awalan “## ” agar mudah dipindai.");
  if (plain(body).split(/\n{2,}/).some((p) => words(p).length > 150)) tip("Ada paragraf lebih dari 150 kata.", "Pecah menjadi paragraf lebih pendek.");

  const bhs = [...bahasa("judul", title), ...bahasa("ringkasan", excerpt), ...bahasa("isi", body)];
  return { blockers, warnings: [...bhs, ...saran] };
}
