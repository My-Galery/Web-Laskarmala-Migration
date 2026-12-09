// Sandi Morse internasional (ITU): huruf, angka, dan tanda baca umum.
export const MORSE: Record<string, string> = {
  A: ".-", B: "-...", C: "-.-.", D: "-..", E: ".", F: "..-.", G: "--.", H: "....", I: "..", J: ".---", K: "-.-", L: ".-..", M: "--",
  N: "-.", O: "---", P: ".--.", Q: "--.-", R: ".-.", S: "...", T: "-", U: "..-", V: "...-", W: ".--", X: "-..-", Y: "-.--", Z: "--..",
  "0": "-----", "1": ".----", "2": "..---", "3": "...--", "4": "....-", "5": ".....", "6": "-....", "7": "--...", "8": "---..", "9": "----.",
  ".": ".-.-.-", ",": "--..--", "?": "..--..", "'": ".----.", "!": "-.-.--", "/": "-..-.", "(": "-.--.", ")": "-.--.-", "&": ".-...",
  ":": "---...", ";": "-.-.-.", "=": "-...-", "+": ".-.-.", "-": "-....-", "_": "..--.-", '"': ".-..-.", "$": "...-..-", "@": ".--.-.",
};
const BALIK: Record<string, string> = Object.fromEntries(Object.entries(MORSE).map(([k, v]) => [v, k]));

export type Segmen = { on: boolean; start: number; end: number; pos: number };

/**
 * Menyusun jadwal bunyi/lampu dari teks. Aturan waktu standar (satuan u):
 * titik = 1u, garis = 3u, jeda antar tanda = 1u, jeda antar huruf = 3u, jeda antar kata = 7u.
 * `pos` = panjang string kode yang sudah "diucapkan" setelah tanda itu (untuk penyorotan).
 */
export function bangunJadwal(teks: string, u: number) {
  const segs: Segmen[] = [];
  const asing = new Set<string>();
  let t = 0, kode = "", pertama = true;
  for (const kata of teks.toUpperCase().trim().split(/\s+/).filter(Boolean)) {
    const huruf = [...kata].filter((c) => (MORSE[c] ? true : (asing.add(c), false)));
    if (!huruf.length) continue;
    if (!pertama) { t += 7 * u; kode += " / "; }
    pertama = false;
    huruf.forEach((c, li) => {
      if (li > 0) { t += 3 * u; kode += " "; }
      [...MORSE[c]].forEach((s, si) => {
        if (si > 0) t += u;
        const dur = (s === "." ? 1 : 3) * u;
        kode += s;
        segs.push({ on: true, start: t, end: t + dur, pos: kode.length });
        t += dur;
      });
    });
  }
  return { segs, total: t, kode, asing: [...asing] };
}

export const teksKeMorse = (teks: string) => { const r = bangunJadwal(teks, 1); return { kode: r.kode, asing: r.asing }; };

/** Morse → teks. Huruf dipisah spasi; kata dipisah " / " atau tiga spasi atau lebih. */
export function morseKeTeks(m: string) {
  const norm = m.replace(/[·•]/g, ".").replace(/[–—−]/g, "-").trim();
  const salah: string[] = [];
  const teks = norm.split(/\s*\/\s*|\s{3,}/)
    .map((kata) => kata.trim().split(/\s+/).filter(Boolean).map((k) => BALIK[k] ?? (salah.push(k), "?")).join(""))
    .filter(Boolean).join(" ");
  return { teks, salah };
}
