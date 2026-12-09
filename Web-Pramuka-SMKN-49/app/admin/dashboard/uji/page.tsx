import { redirect } from "next/navigation";
import { requireAdmin } from "@/lib/auth";
import TestRunner from "@/components/admin/TestRunner";
import { Card, PageHead } from "@/components/admin/ui";

export const dynamic = "force-dynamic";
export const maxDuration = 60; // uji memakan waktu; berlaku di hosting yang membatasi durasi

const MANUAL = [
  "Masuk lewat /admin dengan username dan password, lalu pastikan token 6 angka benar-benar tiba di email admin (uji otomatis tidak mengirim pesan).",
  "Masukkan token yang salah sampai 5 kali, pastikan ditolak. Tunggu 5 menit, token lama harus kedaluwarsa.",
  "Buka situs di ponsel dan periksa tampilan beranda, Hacks, Berita, dan menu.",
  "Buka Google Analytics > Laporan > Real-time lalu buka halaman Hacks di tab lain. Pastikan kunjungan muncul, dan salin satu hack untuk melihat peristiwa salin_hack.",
  "Setelah situs dipublikasikan, kirim alamat berita baru ke Google Search Console (Pemeriksaan URL) dan cek hasilnya.",
];

export default async function Uji() {
  const me = await requireAdmin();
  if (me.role !== "owner") redirect("/admin/dashboard");
  return (
    <>
      <PageHead title="Uji sistem" desc="Menjalankan alur dari konten baru sampai terbit dan memeriksa tiap bagian berfungsi atau tidak." />
      <Card className="mb-6 bg-brand-tint">
        <p className="text-sm leading-7">
          Uji ini membuat berita, hack, dan foto <strong>percobaan</strong> dengan judul berawalan “Uji sistem”, menerbitkannya lewat fungsi yang sama dengan form admin, memeriksa halaman publiknya, lalu menghapusnya kembali.
          Konten percobaan bisa terlihat publik selama beberapa detik. Jangan jalankan saat ada banyak pengunjung.
        </p>
      </Card>
      <TestRunner />

      <h2 className="mb-3 mt-12 font-bold">Yang perlu diuji manual</h2>
      <Card>
        <ol className="list-decimal space-y-2 pl-5 text-sm leading-7">{MANUAL.map((m) => <li key={m}>{m}</li>)}</ol>
      </Card>
    </>
  );
}
