"use server";
import bcrypt from "bcryptjs";
import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { randomUUID } from "crypto";
import { requireAdmin } from "@/lib/auth";
import { db } from "@/lib/supabase";
import { blocksToText, normalizeEmail, normalizePhone, parseBody, parseCsv, parseLines, slugify } from "@/lib/admin-utils";
import { checkContent, type Other, type Report } from "@/lib/content-check";
import { WARTA_CATEGORIES } from "@/lib/berita-data";
import { HACK_CATEGORIES } from "@/lib/hacks-data";
import { isMasterMediaUrl } from "@/lib/media";

export type FormState = { error?: string; values?: Record<string, string>; report?: Report; needConfirm?: boolean; checked?: boolean };

const str = (fd: FormData, k: string) => String(fd.get(k) ?? "").trim();
const collect = (fd: FormData, keys: string[]) => Object.fromEntries(keys.map((k) => [k, str(fd, k)]));
const refresh = () => revalidatePath("/", "layout"); // segarkan halaman publik dan dashboard
const fail = (error: string, values?: Record<string, string>): FormState => ({ error, values });
const GENERIC = "Gagal menyimpan. Coba lagi.";
const UUID = /^[0-9a-f-]{36}$/i;

/** Bahan pembanding untuk deteksi konten ganda (tidak termasuk item yang sedang diedit). */
async function othersFor(table: "berita" | "hacks", selfId: string): Promise<Other[]> {
  if (table === "berita") {
    const { data } = await db().from("berita").select("id,title,content").limit(300);
    return (data ?? []).filter((r) => r.id !== selfId).map((r) => ({ id: r.id, title: r.title, text: blocksToText(r.content) }));
  }
  const { data } = await db().from("hacks").select("id,title,steps,quick").limit(300);
  return (data ?? []).filter((r) => r.id !== selfId).map((r) => ({ id: r.id, title: r.title, text: `${(r.steps ?? []).join("\n")}\n${r.quick}` }));
}

/** Gerbang penerbitan: dijalankan di server pada setiap simpan, jadi tidak bisa dilewati. */
function gate(report: Report, fd: FormData, values: Record<string, string>): FormState | null {
  if (str(fd, "intent") === "check") return { values, report, checked: true };
  if (report.blockers.length > 0) return { values, report, error: "Ada masalah yang harus diperbaiki sebelum bisa diterbitkan." };
  if (report.warnings.length > 0 && str(fd, "confirm") !== "1") return { values, report, needConfirm: true };
  return null;
}

async function insertWithSlug(table: string, base: string, row: Record<string, unknown>) {
  const root = base || "item";
  for (let i = 0; i < 5; i++) {
    const slug = i === 0 ? root : `${root}-${i + 1}`;
    const { error } = await db().from(table).insert({ ...row, slug });
    if (!error) return true;
    if (error.code !== "23505") { console.error(table, error.message); return false; }
  }
  return false;
}

/** Simpan = tambah (tanpa id) atau ubah (dengan id). Slug/URL tidak berubah saat judul diedit agar tautan lama tetap hidup. */
async function persist(table: string, id: string, row: Record<string, unknown>, titleForSlug: string) {
  if (id) {
    if (!UUID.test(id)) return false;
    const { error } = await db().from(table).update(row).eq("id", id);
    if (error) console.error(table, error.message);
    return !error;
  }
  return insertWithSlug(table, slugify(titleForSlug), row);
}

export async function saveBerita(_: FormState, fd: FormData): Promise<FormState> {
  await requireAdmin();
  const v = collect(fd, ["id", "title", "excerpt", "category", "date", "author", "tags", "body"]);
  if (v.title.length < 5 || v.title.length > 150) return fail("Judul harus 5–150 karakter.", v);
  if (v.excerpt.length < 10 || v.excerpt.length > 300) return fail("Ringkasan harus 10–300 karakter.", v);
  if (!(WARTA_CATEGORIES as readonly string[]).includes(v.category) || v.category === "Semua") return fail("Pilih kategori.", v);
  if (!/^\d{4}-\d{2}-\d{2}$/.test(v.date)) return fail("Tanggal tidak valid.", v);
  if (!v.author) return fail("Isi nama penulis.", v);
  const content = parseBody(v.body);
  if (v.body.length < 30 || content.length === 0) return fail("Isi berita terlalu pendek.", v);

  const report = checkContent({ kind: "berita", title: v.title, excerpt: v.excerpt, body: v.body, tags: parseCsv(v.tags) }, await othersFor("berita", v.id));
  const stop = gate(report, fd, v);
  if (stop) return stop;

  const ok = await persist("berita", v.id, {
    title: v.title, excerpt: v.excerpt, category: v.category, date: v.date, author: v.author, tags: parseCsv(v.tags), content,
  }, v.title);
  if (!ok) return fail(GENERIC, v);
  refresh();
  redirect("/admin/dashboard/berita?saved=1");
}

export async function saveHack(_: FormState, fd: FormData): Promise<FormState> {
  await requireAdmin();
  const v = collect(fd, ["id", "title", "category", "summary", "keywords", "steps", "quick"]);
  const steps = parseLines(v.steps);
  if (v.title.length < 5 || v.title.length > 150) return fail("Judul harus 5–150 karakter.", v);
  if (!HACK_CATEGORIES.some((c) => c.id === v.category && c.id !== "semua")) return fail("Pilih kategori.", v);
  if (v.summary.length < 10 || v.summary.length > 300) return fail("Ringkasan harus 10–300 karakter.", v);
  if (steps.length < 2) return fail("Isi minimal 2 langkah (satu langkah per baris).", v);
  if (v.quick.length < 5) return fail("Isi ringkasan untuk disalin.", v);

  const report = checkContent({ kind: "hack", title: v.title, excerpt: v.summary, body: `${steps.join("\n")}\n${v.quick}`, tags: parseCsv(v.keywords) }, await othersFor("hacks", v.id));
  const stop = gate(report, fd, v);
  if (stop) return stop;

  const ok = await persist("hacks", v.id, {
    title: v.title, category: v.category, summary: v.summary, keywords: parseCsv(v.keywords), steps, quick: v.quick,
  }, v.title);
  if (!ok) return fail(GENERIC, v);
  refresh();
  redirect("/admin/dashboard/hacks?saved=1");
}

function sniffImage(b: Uint8Array): "jpg" | "png" | "webp" | null {
  if (b[0] === 0xff && b[1] === 0xd8 && b[2] === 0xff) return "jpg";
  if (b[0] === 0x89 && b[1] === 0x50 && b[2] === 0x4e && b[3] === 0x47) return "png";
  if (b[0] === 0x52 && b[1] === 0x49 && b[2] === 0x46 && b[3] === 0x46 && b[8] === 0x57 && b[9] === 0x45) return "webp";
  return null;
}

async function uploadImage(file: File): Promise<{ url: string; path: string } | string> {
  if (file.size > 4 * 1024 * 1024) return "Ukuran foto maksimal 4 MB.";
  const bytes = new Uint8Array(await file.arrayBuffer());
  const ext = sniffImage(bytes);
  if (!ext) return "Format harus JPG, PNG, atau WebP.";
  const path = `${new Date().getFullYear()}/${randomUUID()}.${ext}`;
  const up = await db().storage.from("galeri").upload(path, bytes, { contentType: `image/${ext === "jpg" ? "jpeg" : ext}` });
  if (up.error) { console.error(up.error.message); return "Gagal mengunggah foto."; }
  return { url: db().storage.from("galeri").getPublicUrl(path).data.publicUrl, path };
}

export async function saveGaleri(_: FormState, fd: FormData): Promise<FormState> {
  await requireAdmin();
  const v = collect(fd, ["id", "title", "type", "videoUrl"]);
  if (v.title.length < 3 || v.title.length > 120) return fail("Judul harus 3–120 karakter.", v);
  const file = fd.get("file");
  const hasFile = file instanceof File && file.size > 0;

  let existing: { type: string; storage_path: string | null } | null = null;
  if (v.id) {
    if (!UUID.test(v.id)) return fail(GENERIC, v);
    const { data } = await db().from("galeri").select("type,storage_path").eq("id", v.id).maybeSingle();
    if (!data) return fail("Item tidak ditemukan.", v);
    existing = data;
    v.type = data.type; // jenis tidak bisa diubah saat edit
  }

  const row: Record<string, unknown> = { title: v.title, type: v.type };
  if (v.type === "video") {
    let u: URL;
    try { u = new URL(v.videoUrl); } catch { return fail("Tautan video tidak valid.", v); }
    if (u.protocol !== "https:") return fail("Tautan video harus diawali https://", v);
    if (isMasterMediaUrl(u.pathname)) return fail("Aset master bersifat permanen dan tidak dapat ditautkan sebagai item galeri.", v);
    row.url = u.toString();
  } else if (hasFile) {
    const up = await uploadImage(file as File);
    if (typeof up === "string") return fail(up, v);
    row.url = up.url; row.storage_path = up.path;
  } else if (!v.id) {
    return fail("Pilih foto yang akan diunggah.", v);
  }

  const { error } = v.id ? await db().from("galeri").update(row).eq("id", v.id) : await db().from("galeri").insert(row);
  if (error) { console.error(error.message); return fail(GENERIC, v); }
  if (existing?.storage_path && row.storage_path) await db().storage.from("galeri").remove([existing.storage_path]);
  refresh();
  redirect("/admin/dashboard/galeri?saved=1");
}

export async function addAdmin(_: FormState, fd: FormData): Promise<FormState> {
  const me = await requireAdmin();
  if (me.role !== "owner") return fail("Hanya admin utama yang boleh menambah admin.");
  const v = collect(fd, ["username", "email"]);
  const password = String(fd.get("password") ?? "");
  const username = v.username.toLowerCase();
  const email = normalizeEmail(v.email);
  if (!/^[a-z0-9_.-]{3,30}$/.test(username)) return fail("Username 3–30 karakter: huruf kecil, angka, titik, strip, garis bawah.", v);
  if (password.length < 10) return fail("Password minimal 10 karakter.", v);
  if (!email) return fail("Alamat email tidak valid. Contoh: admin@gmail.com", v);

  const { error } = await db().from("admins").insert({ username, email, password_hash: await bcrypt.hash(password, 12), role: "admin" });
  if (error) return fail(error.code === "23505" ? "Username atau email sudah dipakai." : GENERIC, v);
  revalidatePath("/admin/dashboard/pengguna");
  redirect("/admin/dashboard/pengguna?saved=1");
}

const TABLES = ["berita", "hacks", "galeri"] as const;

export async function deleteItem(fd: FormData): Promise<void> {
  await requireAdmin();
  const table = str(fd, "table"), id = str(fd, "id");
  if (!(TABLES as readonly string[]).includes(table) || !UUID.test(id)) return;
  if (table === "galeri") {
    const { data } = await db().from("galeri").select("storage_path").eq("id", id).maybeSingle();
    if (data?.storage_path) {
      const r = await db().storage.from("galeri").remove([data.storage_path]);
      if (r.error) console.error("Gagal menghapus berkas foto:", r.error.message);
    }
  }
  await db().from(table).delete().eq("id", id);
  refresh();
}

export async function deleteAdmin(fd: FormData): Promise<void> {
  const me = await requireAdmin();
  const id = str(fd, "id");
  if (me.role !== "owner" || id === me.id || !UUID.test(id)) return;
  await db().from("admins").delete().eq("id", id).neq("role", "owner");
  revalidatePath("/admin/dashboard/pengguna");
}
