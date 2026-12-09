"use server";
import { existsSync } from "fs";
import path from "path";
import { revalidatePath } from "next/cache";
import { headers } from "next/headers";
import { hashOtp, requireAdmin, sign, verify } from "@/lib/auth";
import { db } from "@/lib/supabase";
import { checkContent } from "@/lib/content-check";
import { BODY_BAIK, BODY_LAIN, BODY_SPAM, EXCERPT_BERITA, EXCERPT_HACK, PNG_1X1_BASE64, PREFIX, QUICK_HACK, STEPS_HACK } from "@/lib/system-test-data";
import { deleteItem, saveBerita, saveGaleri, saveHack, type FormState } from "../actions";

export type TestStatus = "ok" | "gagal" | "peringatan" | "lewati";
export type TestResult = { group: string; name: string; status: TestStatus; detail?: string; fix?: string };

class Skip extends Error {}
class Warn extends Error {}

const need = <T,>(v: T | undefined | null | false): T => {
  if (!v) throw new Skip("Dilewati karena langkah sebelumnya gagal.");
  return v;
};
const form = (o: Record<string, string>) => { const f = new FormData(); for (const [k, v] of Object.entries(o)) f.set(k, v); return f; };

/** Menjalankan server action asli; redirect (tanda sukses simpan) ditangkap sebagai hasil. */
async function call(fn: () => Promise<FormState>): Promise<{ state?: FormState; redirected?: string }> {
  try { return { state: await fn() }; } catch (e) {
    const d = (e as { digest?: unknown }).digest;
    if (typeof d === "string" && d.startsWith("NEXT_REDIRECT")) return { redirected: d.split(";")[2] };
    throw e;
  }
}

export async function runSystemTest(): Promise<TestResult[]> {
  const me = await requireAdmin();
  if (me.role !== "owner") return [{ group: "Akses", name: "Hak akses", status: "gagal", detail: "Hanya admin utama yang boleh menjalankan uji sistem." }];

  const out: TestResult[] = [];
  const step = async (group: string, name: string, fn: () => Promise<string | void>, fix?: string) => {
    try { const d = await fn(); out.push({ group, name, status: "ok", detail: d || undefined }); }
    catch (e) {
      const m = e instanceof Error ? e.message : String(e);
      out.push({ group, name, status: e instanceof Skip ? "lewati" : e instanceof Warn ? "peringatan" : "gagal", detail: m, fix: e instanceof Skip ? undefined : fix });
    }
  };

  const h = await headers();
  const base = `${h.get("x-forwarded-proto") ?? "http"}://${h.get("host")}`;
  const get = async (path: string) => {
    const res = await fetch(base + path, { cache: "no-store", signal: AbortSignal.timeout(60_000) });
    return { status: res.status, text: await res.text(), type: res.headers.get("content-type") ?? "" };
  };
  const NET_FIX = "Pastikan situs berjalan (npm run dev) dan alamat dapat diakses dari server itu sendiri.";

  const ts = Date.now();
  const today = new Date().toISOString().slice(0, 10);

  try {
    // ---------- 1. Konfigurasi ----------
    const G1 = "1. Konfigurasi";
    await step(G1, "SUPABASE_URL", async () => {
      const u = process.env.SUPABASE_URL ?? "";
      if (!/^https:\/\/[a-z0-9-]+\.supabase\.co$/.test(u)) throw new Error(u ? `Format tidak sesuai: ${u}` : "Belum diisi.");
      return u;
    }, "Isi .env.local dengan format https://kode-proyek.supabase.co (akhiran .co, tanpa garis miring), lalu jalankan ulang situs.");
    await step(G1, "SUPABASE_SERVICE_ROLE_KEY", async () => { if ((process.env.SUPABASE_SERVICE_ROLE_KEY ?? "").length < 20) throw new Error("Belum diisi atau terlalu pendek."); }, "Salin kunci service_role / Secret key dari Supabase > Project Settings > API.");
    await step(G1, "AUTH_SECRET", async () => { const n = (process.env.AUTH_SECRET ?? "").length; if (n < 32) throw new Error(`Panjang ${n}, minimal 32.`); return `${n} karakter`; }, "Buat dengan: node -e \"console.log(require('crypto').randomBytes(32).toString('hex'))\"");
    await step(G1, "NEXT_PUBLIC_SITE_URL", async () => {
      const u = process.env.NEXT_PUBLIC_SITE_URL ?? "";
      if (!u || u.includes("ambalan-contoh")) throw new Warn("Masih memakai alamat contoh. Sitemap dan metadata akan menunjuk ke domain yang salah.");
      return u;
    }, "Isi NEXT_PUBLIC_SITE_URL dengan domain asli situs.");
    await step(G1, "Pengirim token Email (Gmail SMTP)", async () => {
      const u = process.env.GMAIL_USER, p = process.env.GMAIL_APP_PASSWORD;
      if (!u || !p) throw new Warn("Kosong: mode simulasi. Token hanya tercetak di terminal dev.");
      return `Terisi (${u})`;
    }, "Isi GMAIL_USER dan GMAIL_APP_PASSWORD di .env.local sebelum situs dipublikasikan.");
    await step(G1, "Google Analytics (NEXT_PUBLIC_GA_ID)", async () => {
      const id = process.env.NEXT_PUBLIC_GA_ID ?? "";
      if (!id) throw new Warn("Kosong: kunjungan belum dilacak.");
      if (!/^G-[A-Z0-9]{6,}$/.test(id)) throw new Error(`Format tidak valid: ${id}`);
      return id;
    }, "Isi dengan Measurement ID berformat G-XXXXXXXXXX dari Google Analytics.");

    // ---------- 2. Database ----------
    const G2 = "2. Database dan penyimpanan";
    await step(G2, "Koneksi ke Supabase", async () => {
      const { error } = await db().from("admins").select("id", { count: "exact", head: true });
      if (error) throw new Error(error.message);
    }, "Periksa SUPABASE_URL dan kunci, koneksi internet, dan apakah proyek Supabase sedang dijeda.");
    await step(G2, "Semua tabel tersedia", async () => {
      const miss: string[] = [];
      for (const t of ["admins", "otp_challenges", "berita", "hacks", "galeri"]) {
        const { error } = await db().from(t).select("id").limit(1);
        if (error) miss.push(t);
      }
      if (miss.length) throw new Error(`Tabel tidak ditemukan atau tidak bisa dibaca: ${miss.join(", ")}`);
      return "admins, otp_challenges, berita, hacks, galeri";
    }, "Jalankan isi supabase/schema.sql di Supabase SQL Editor.");
    await step(G2, "Bucket foto 'galeri'", async () => {
      const { data, error } = await db().storage.getBucket("galeri");
      if (error || !data) throw new Error(error?.message ?? "Bucket tidak ditemukan.");
      if (!data.public) throw new Warn("Bucket tidak publik: foto tidak akan tampil di situs.");
      return "Ada dan publik";
    }, "Jalankan bagian terakhir supabase/schema.sql (insert into storage.buckets) atau buat bucket publik bernama galeri.");
    await step(G2, "Email admin yang sedang login", async () => {
      const { data } = await db().from("admins").select("email").eq("id", me.id).single();
      if (!data?.email) throw new Error("Format email tidak valid.");
      const [usr, dom] = data.email.split("@");
      return `${usr.slice(0, 2)}••••@${dom}`;
    }, "Buat ulang admin dengan email yang benar (npm run admin:create).");

    // ---------- 3. Autentikasi ----------
    const G3 = "3. Sesi dan token";
    await step(G3, "Penandatanganan sesi (JWT)", async () => {
      const tok = await sign({ aid: "uji" }, "1m");
      const v = await verify<{ aid?: string }>(tok);
      if (v?.aid !== "uji") throw new Error("Token sesi tidak terbaca kembali.");
      if (await verify(tok + "x")) throw new Error("Token yang dimanipulasi tetap diterima.");
      return "Token valid diterima, token palsu ditolak";
    }, "Periksa AUTH_SECRET.");
    await step(G3, "Hash token OTP", async () => {
      const a = hashOtp("123456", "x"), b = hashOtp("123456", "x"), c = hashOtp("123456", "y");
      if (a !== b) throw new Error("Hash tidak konsisten.");
      if (a === c) throw new Error("Hash tidak terikat pada sesi login.");
    }, "Periksa AUTH_SECRET.");

    // ---------- 4. Pemeriksa konten ----------
    const G4 = "4. Pemeriksa konten";
    const cek = (kind: "berita" | "hack", title: string, body: string, others: { id: string; title: string; text: string }[] = []) =>
      checkContent({ kind, title, excerpt: EXCERPT_BERITA, body, tags: ["uji"] }, others);
    await step(G4, "Teks baku lolos tanpa temuan", async () => {
      const r = cek("berita", `${PREFIX} bersih`, BODY_BAIK);
      if (r.blockers.length || r.warnings.length) throw new Error([...r.blockers, ...r.warnings].map((i) => i.pesan).join("; "));
    }, "Periksa lib/content-check.ts dan lib/kata-tidak-baku.ts.");
    await step(G4, "Kata tidak baku menjadi peringatan", async () => {
      const r = cek("berita", `${PREFIX} bahasa`, BODY_LAIN);
      if (!r.warnings.some((i) => /silahkan/i.test(i.pesan)) || !r.warnings.some((i) => /gak/i.test(i.pesan))) throw new Error("Kata “silahkan” dan “gak” tidak terdeteksi.");
      if (r.blockers.length) throw new Error("Kesalahan bahasa seharusnya hanya peringatan, bukan blokir.");
      return `${r.warnings.length} peringatan`;
    });
    await step(G4, "Spam diblokir", async () => { if (!cek("berita", `${PREFIX} spam`, BODY_SPAM).blockers.length) throw new Error("Istilah spam lolos."); });
    await step(G4, "Judul menjebak diblokir", async () => { if (!cek("berita", "WAJIB BACA!!! HEBOH KEGIATAN PRAMUKA", BODY_BAIK).blockers.length) throw new Error("Judul clickbait lolos."); });
    await step(G4, "Isi terlalu pendek diblokir", async () => { if (!cek("berita", `${PREFIX} pendek`, "Kegiatan hari ini berjalan lancar.").blockers.length) throw new Error("Konten tipis lolos."); });
    await step(G4, "Konten duplikat diblokir", async () => {
      const r = cek("berita", `${PREFIX} duplikat`, BODY_BAIK, [{ id: "x", title: "Lain", text: BODY_BAIK }]);
      if (!r.blockers.some((i) => /mirip/i.test(i.pesan))) throw new Error("Konten kembar lolos.");
    });

    // ---------- 5. Alur berita ----------
    const G5 = "5. Alur berita: dari dashboard sampai terbit";
    const titleA = `${PREFIX} otomatis ${ts}`;
    const baseB = { category: "Giat Latihan", date: today, author: "Uji Sistem", tags: "uji, sistem", excerpt: EXCERPT_BERITA };
    const findB = async (title: string) => (await db().from("berita").select("id,slug,title").eq("title", title).maybeSingle()).data;
    let idA: string | undefined, slugA: string | undefined;
    await step(G5, "Tidak ada berkas app/loading.tsx (penyebab status 200 palsu)", async () => {
      if (existsSync(path.join(process.cwd(), "app", "loading.tsx")))
        throw new Error("Berkas app/loading.tsx MASIH ADA di proyek Anda. Berkas ini membuat halaman yang sudah dihapus tetap berstatus 200.");
      return "Tidak ada";
    }, "Hapus berkas app/loading.tsx di folder proyek (File Explorer atau VS Code, lalu Delete), hentikan dan jalankan ulang npm run dev, kemudian ulangi uji.");
    await step(G5, "Alamat berita yang tidak ada mengembalikan status 404", async () => {
      const r = await get(`/berita/uji-tidak-ada-${ts}`);
      if (r.status !== 404) throw new Error(`Status ${r.status}, seharusnya 404.`);
      return "404";
    }, "Penyebab umum: berkas app/loading.tsx atau Suspense di sekitar halaman. Hapus berkas loading.tsx di app/ dan app/berita/.");
    await step(G5, "Tombol “Periksa dulu” memberi laporan tanpa menyimpan", async () => {
      const r = await call(() => saveBerita({}, form({ ...baseB, title: titleA, body: BODY_BAIK, intent: "check" })));
      if (!r.state?.checked || !r.state.report) throw new Error("Tidak ada laporan pemeriksaan.");
      if (await findB(titleA)) throw new Error("Konten tersimpan padahal hanya diperiksa.");
    }, "Periksa saveBerita di app/admin/dashboard/actions.ts.");
    await step(G5, "Konten bermasalah ditolak saat diterbitkan", async () => {
      const t = `${PREFIX} spam ${ts}`;
      const r = await call(() => saveBerita({}, form({ ...baseB, title: t, body: BODY_SPAM, intent: "publish" })));
      if (!r.state?.report?.blockers.length) throw new Error("Konten spam tidak diblokir.");
      if (await findB(t)) throw new Error("Konten spam tetap tersimpan.");
    });
    await step(G5, "Peringatan bahasa meminta konfirmasi", async () => {
      const t = `${PREFIX} konfirmasi ${ts}`;
      const r = await call(() => saveBerita({}, form({ ...baseB, title: t, body: BODY_LAIN, intent: "publish" })));
      if (!r.state?.needConfirm) throw new Error("Tidak meminta konfirmasi.");
      if (await findB(t)) throw new Error("Konten tersimpan sebelum dikonfirmasi.");
    });
    await step(G5, "Konten bersih diterbitkan", async () => {
      const r = await call(() => saveBerita({}, form({ ...baseB, title: titleA, body: BODY_BAIK, intent: "publish" })));
      if (!r.redirected) throw new Error(r.state?.error ?? "Tidak tersimpan: " + (r.state?.report?.blockers.map((b) => b.pesan).join("; ") ?? "alasan tidak diketahui"));
      const row = await findB(titleA);
      if (!row) throw new Error("Aksi sukses tetapi data tidak ada di database.");
      idA = row.id; slugA = row.slug;
      return `slug: ${row.slug}`;
    }, "Lihat pesan di terminal npm run dev untuk kesalahan dari Supabase.");
    await step(G5, "Halaman detail /berita/[slug] tampil", async () => {
      const r = await get(`/berita/${need(slugA)}`);
      if (r.status !== 200) throw new Error(`Status ${r.status}`);
      if (!r.text.includes(titleA)) throw new Error("Judul tidak ada di halaman.");
      if (!r.text.includes('"@type":"Article"')) throw new Error("Data terstruktur Article tidak ditemukan.");
      return "200, judul dan JSON-LD Article ada";
    }, NET_FIX);
    await step(G5, "Muncul di daftar /berita", async () => {
      const r = await get("/berita");
      if (!r.text.includes(`/berita/${need(slugA)}`)) throw new Error("Tautan tidak ada di daftar berita.");
    }, "Jika di produksi, pastikan revalidatePath berjalan (lihat actions.ts).");
    await step(G5, "Muncul di beranda", async () => {
      const r = await get("/");
      if (!r.text.includes(`/berita/${need(slugA)}`)) throw new Warn("Tidak tampil di beranda. Wajar jika ada berita lain bertanggal lebih baru (beranda hanya memuat 4 terbaru).");
    });
    await step(G5, "Masuk ke sitemap.xml", async () => {
      const r = await get("/sitemap.xml");
      if (!r.text.includes(`/berita/${need(slugA)}`)) throw new Error("Tidak ada di sitemap.");
    }, "Pastikan app/sitemap.ts memakai export const dynamic = \"force-dynamic\".");
    await step(G5, "Mengedit berita (URL tetap)", async () => {
      const newTitle = `${titleA} diubah`;
      const r = await call(() => saveBerita({}, form({ ...baseB, id: need(idA), title: newTitle, body: BODY_BAIK, intent: "publish" })));
      if (!r.redirected) throw new Error(r.state?.error ?? "Perubahan tidak tersimpan.");
      const page = await get(`/berita/${need(slugA)}`);
      if (page.status !== 200 || !page.text.includes(newTitle)) throw new Error("Judul baru belum tampil di halaman publik.");
    });
    let idC: string | undefined;
    await step(G5, "Terbit setelah konfirmasi peringatan", async () => {
      const t = `${PREFIX} konfirmasi ${ts}`;
      const r = await call(() => saveBerita({}, form({ ...baseB, title: t, body: BODY_LAIN, intent: "publish", confirm: "1" })));
      if (!r.redirected) throw new Error(r.state?.error ?? "Tidak tersimpan setelah dikonfirmasi.");
      idC = (await findB(t))?.id;
      if (!idC) throw new Error("Data tidak ada di database.");
    });
    await step(G5, "Menghapus berita, halaman publik hilang", async () => {
      await deleteItem(form({ table: "berita", id: need(idA) }));
      if (idC) await deleteItem(form({ table: "berita", id: idC }));
      if (await findB(titleA) || await findB(`${titleA} diubah`)) throw new Error("Data masih ada di database.");
      const r = await get(`/berita/${need(slugA)}`);
      if (r.status !== 404)
        throw new Error(r.text.includes(titleA)
          ? `Halaman masih menampilkan berita yang sudah dihapus (status ${r.status}). Kemungkinan cache.`
          : `Isi halaman sudah “tidak ditemukan”, tetapi status HTTP masih ${r.status} (soft 404, biasanya karena berkas loading.tsx).`);
      return "Data terhapus, halaman 404";
    }, "Pastikan TIDAK ada berkas app/loading.tsx (membuat halaman terhapus berstatus 200, bukan 404). Lalu periksa deleteItem dan revalidatePath di actions.ts.");

    // ---------- 6. Alur hacks ----------
    const G6 = "6. Alur hacks: dari dashboard sampai terbit";
    const titleH = `${PREFIX} hack ${ts}`;
    const baseH = { category: "sandi", summary: EXCERPT_HACK, steps: STEPS_HACK, quick: QUICK_HACK, keywords: "uji, sistem" };
    const findH = async (title: string) => (await db().from("hacks").select("id,slug,title").eq("title", title).maybeSingle()).data;
    let idH: string | undefined, slugH: string | undefined;
    await step(G6, "Tombol “Periksa dulu” memberi laporan tanpa menyimpan", async () => {
      const r = await call(() => saveHack({}, form({ ...baseH, title: titleH, intent: "check" })));
      if (!r.state?.checked || !r.state.report) throw new Error("Tidak ada laporan pemeriksaan.");
      if (r.state.report.blockers.length) throw new Error(r.state.report.blockers.map((b) => b.pesan).join("; "));
      if (await findH(titleH)) throw new Error("Konten tersimpan padahal hanya diperiksa.");
    });
    await step(G6, "Konten bersih diterbitkan", async () => {
      const r = await call(() => saveHack({}, form({ ...baseH, title: titleH, intent: "publish" })));
      if (!r.redirected) throw new Error(r.state?.error ?? "Tidak tersimpan.");
      const row = await findH(titleH);
      if (!row) throw new Error("Aksi sukses tetapi data tidak ada di database.");
      idH = row.id; slugH = row.slug;
      return `slug: ${row.slug}`;
    });
    await step(G6, "Tampil di halaman /hacks", async () => {
      const r = await get("/hacks");
      if (r.status !== 200) throw new Error(`Status ${r.status}`);
      if (!r.text.includes(need(slugH))) throw new Error("Hack tidak ada di halaman.");
      if (!r.text.includes('"@type":"HowTo"')) throw new Error("Data terstruktur HowTo tidak ditemukan.");
      return "200, hack dan JSON-LD HowTo ada";
    }, NET_FIX);
    await step(G6, "Mengedit hack", async () => {
      const newTitle = `${titleH} diubah`;
      const r = await call(() => saveHack({}, form({ ...baseH, id: need(idH), title: newTitle, intent: "publish" })));
      if (!r.redirected) throw new Error(r.state?.error ?? "Perubahan tidak tersimpan.");
      if (!(await get("/hacks")).text.includes(newTitle)) throw new Error("Judul baru belum tampil di halaman publik.");
    });
    await step(G6, "Menghapus hack, hilang dari halaman publik", async () => {
      await deleteItem(form({ table: "hacks", id: need(idH) }));
      if (await findH(titleH) || await findH(`${titleH} diubah`)) throw new Error("Data masih ada di database.");
      if ((await get("/hacks")).text.includes(need(slugH))) throw new Error("Masih tampil di halaman publik.");
    });

    // ---------- 7. Alur dokumentasi ----------
    const G7 = "7. Alur dokumentasi (foto)";
    const titleG = `${PREFIX} foto ${ts}`;
    let idG: string | undefined, urlG: string | undefined, pathG: string | undefined;
    await step(G7, "Mengunggah foto", async () => {
      const bytes = Buffer.from(PNG_1X1_BASE64, "base64");
      const f = form({ title: titleG, type: "foto" });
      f.set("file", new File([bytes], "uji.png", { type: "image/png" }));
      const r = await call(() => saveGaleri({}, f));
      if (!r.redirected) throw new Error(r.state?.error ?? "Tidak tersimpan.");
      const { data } = await db().from("galeri").select("id,url,storage_path").eq("title", titleG).maybeSingle();
      if (!data) throw new Error("Data tidak ada di database.");
      idG = data.id; urlG = data.url; pathG = data.storage_path ?? undefined;
    }, "Periksa bucket 'galeri' dan kunci service_role.");
    await step(G7, "Foto dapat dibuka dari alamat publiknya", async () => {
      const res = await fetch(need(urlG), { cache: "no-store", signal: AbortSignal.timeout(30_000) });
      if (!res.ok) throw new Error(`Status ${res.status}`);
      if (!(res.headers.get("content-type") ?? "").startsWith("image/")) throw new Error("Bukan berkas gambar.");
    }, "Bucket harus publik.");
    await step(G7, "Tampil di halaman /galeri", async () => {
      if (!(await get("/galeri")).text.includes(titleG)) throw new Error("Tidak tampil di galeri.");
    });
    await step(G7, "Menghapus foto (database dan penyimpanan)", async () => {
      const id = need(idG), path = need(pathG);
      await deleteItem(form({ table: "galeri", id }));
      const { data: row } = await db().from("galeri").select("id").eq("id", id).maybeSingle();
      if (row) throw new Error("Data masih ada di database.");
      // Periksa langsung ke penyimpanan. Alamat publik bisa masih tersaji dari cache CDN Supabase sesaat setelah dihapus.
      const i = path.lastIndexOf("/");
      const dir = i >= 0 ? path.slice(0, i) : "", nama = path.slice(i + 1);
      const { data: files, error } = await db().storage.from("galeri").list(dir, { search: nama });
      if (error) throw new Error(`Tidak bisa memeriksa penyimpanan: ${error.message}`);
      if (files?.some((f) => f.name === nama)) throw new Error("Berkas foto masih ada di penyimpanan Supabase (penghapusan berkas gagal).");
      const res = await fetch(need(urlG), { cache: "no-store" });
      return res.ok
        ? "Data dan berkas sudah terhapus. Alamat publiknya mungkin masih terbuka hingga sekitar 1 jam karena cache CDN Supabase (normal)."
        : "Data dan berkas terhapus";
    }, "Periksa deleteItem di actions.ts dan izin kunci service_role terhadap bucket galeri.");
  } finally {
    await step("8. Pembersihan", "Hapus data uji yang tersisa", async () => {
      let n = 0;
      for (const t of ["berita", "hacks"]) {
        const { data } = await db().from(t).select("id").like("title", `${PREFIX}%`);
        for (const r of data ?? []) { await db().from(t).delete().eq("id", r.id); n++; }
      }
      const { data: g } = await db().from("galeri").select("id,storage_path").like("title", `${PREFIX}%`);
      for (const r of g ?? []) {
        if (r.storage_path) await db().storage.from("galeri").remove([r.storage_path]);
        await db().from("galeri").delete().eq("id", r.id); n++;
      }
      if (n > 0) revalidatePath("/", "layout");
      return n ? `${n} data uji tersisa dihapus` : "Tidak ada data uji yang tersisa";
    });
  }
  return out;
}
