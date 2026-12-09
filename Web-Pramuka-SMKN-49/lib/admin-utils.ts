import type { Block } from "./berita-data";

export function slugify(s: string): string {
  return s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "")
    .replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "").slice(0, 80);
}

/** Teks bebas → blok artikel. Paragraf dipisah baris kosong, "## Judul" = subjudul, baris "- " = daftar. */
export function parseBody(text: string): Block[] {
  const blocks: Block[] = [];
  for (const chunk of text.replace(/\r/g, "").split(/\n{2,}/)) {
    const t = chunk.trim();
    if (!t) continue;
    if (t.startsWith("## ")) blocks.push({ type: "h2", text: t.slice(3).trim() });
    else if (t.split("\n").every((l) => l.trim().startsWith("- ")))
      blocks.push({ type: "ul", items: t.split("\n").map((l) => l.trim().slice(2).trim()).filter(Boolean) });
    else blocks.push({ type: "p", text: t.replace(/\n/g, " ") });
  }
  return blocks;
}

export const parseLines = (t: string) => t.split("\n").map((l) => l.trim()).filter(Boolean);
export const parseCsv = (t: string) => t.split(",").map((l) => l.trim().toLowerCase()).filter(Boolean).slice(0, 12);

export function normalizeEmail(input: string): string | null {
  const email = input.trim().toLowerCase();
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailRegex.test(email) ? email : null;
}

export function maskEmail(email: string): string {
  if (!email || !email.includes("@")) return email;
  const [user, domain] = email.split("@");
  if (user.length <= 2) return `${user.charAt(0)}*@${domain}`;
  return `${user.slice(0, 2)}${"*".repeat(Math.min(user.length - 2, 5))}@${domain}`;
}

export function normalizePhone(input: string): string | null {
  let d = input.replace(/\D/g, "");
  if (d.startsWith("0")) d = "62" + d.slice(1);
  else if (d.startsWith("8")) d = "62" + d;
  return /^628\d{8,12}$/.test(d) ? d : null;
}

export const maskPhone = (p: string) => p.slice(0, 4) + "••••" + p.slice(-3);

/** Kebalikan parseBody: blok artikel → teks untuk form edit. */
export function blocksToText(blocks: Block[]): string {
  return blocks.map((b) => (b.type === "h2" ? `## ${b.text}` : b.type === "ul" ? b.items.map((i) => `- ${i}`).join("\n") : b.text)).join("\n\n");
}
