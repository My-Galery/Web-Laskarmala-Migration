import { ExternalLink } from "lucide-react";
import { Card, PageHead } from "@/components/admin/ui";

const EVENTS = [
  { name: "page_view", desc: "Setiap halaman dibuka, termasuk tiap berita. Lihat di Laporan > Keterlibatan > Halaman dan layar." },
  { name: "baca_berita", desc: "Berita dibuka. Parameter: berita_judul, berita_slug, kategori." },
  { name: "lihat_hack", desc: "Kartu hack tampil minimal 60% di layar pengunjung (dihitung sekali per kunjungan). Parameter: hack_judul, hack_slug, kategori." },
  { name: "salin_hack", desc: "Tombol Salin pada sebuah hack ditekan. Parameter sama dengan lihat_hack." },
];

export default function Analitik() {
  const id = process.env.NEXT_PUBLIC_GA_ID;
  const aktif = !!id && /^G-[A-Z0-9]{6,}$/.test(id);
  return (
    <>
      <PageHead title="Analitik" desc="Data kunjungan dikumpulkan oleh Google Analytics 4 dan dilihat di situs Google." />

      <Card className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <p className="font-bold">Status pelacakan: {aktif ? <span className="text-emerald-700">aktif</span> : <span className="text-red-700">belum aktif</span>}</p>
          <p className="mt-1 text-sm text-ink-soft">{aktif ? `Measurement ID ${id} terpasang di situs publik. Halaman admin tidak dilacak.` : "Isi NEXT_PUBLIC_GA_ID di .env.local (contoh G-ABC123XYZ9), lalu jalankan ulang situs."}</p>
        </div>
        <a href="https://analytics.google.com/" target="_blank" rel="noopener noreferrer" className="btn btn-primary">Buka Google Analytics <ExternalLink size={16} aria-hidden /></a>
      </Card>

      <h2 className="mb-3 mt-8 font-bold">Yang dicatat</h2>
      <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <ul className="divide-y divide-slate-100">
          {EVENTS.map((e) => (
            <li key={e.name} className="grid gap-1 px-5 py-4 sm:grid-cols-[10rem_1fr]">
              <code className="text-sm font-bold text-brand-deep">{e.name}</code>
              <p className="text-sm text-ink-soft">{e.desc}</p>
            </li>
          ))}
        </ul>
      </div>

      <h2 className="mb-3 mt-8 font-bold">Agar judul berita dan hack muncul di laporan (sekali saja)</h2>
      <Card>
        <ol className="list-decimal space-y-2 pl-5 text-sm leading-7">
          <li>Di Google Analytics buka <strong>Admin &gt; Tampilan data &gt; Definisi khusus</strong> (Custom definitions).</li>
          <li>Klik <strong>Buat dimensi khusus</strong>, pilih cakupan <strong>Peristiwa</strong> (Event).</li>
          <li>Buat dua dimensi: nama <em>Judul hack</em> dengan parameter <code>hack_judul</code>, dan <em>Judul berita</em> dengan parameter <code>berita_judul</code>.</li>
          <li>Data baru muncul mulai setelah dimensi dibuat, dan biasanya butuh 24 jam untuk tampil di laporan.</li>
        </ol>
      </Card>

      <h2 className="mb-3 mt-8 font-bold">Cara melihat yang paling sering dikunjungi</h2>
      <Card>
        <ul className="list-disc space-y-2 pl-5 text-sm leading-7">
          <li><strong>Berita terpopuler:</strong> Laporan &gt; Keterlibatan &gt; <em>Halaman dan layar</em>. Cari alamat yang diawali <code>/galeri/</code>. Tidak perlu dimensi khusus.</li>
          <li><strong>Hack terpopuler:</strong> Jelajahi (Explore) &gt; <em>Formulir bebas</em>. Baris: <em>Judul hack</em>. Nilai: <em>Jumlah peristiwa</em>. Filter peristiwa: <code>lihat_hack</code> atau <code>salin_hack</code>.</li>
          <li><strong>Pengunjung real-time:</strong> Laporan &gt; Real-time, berguna untuk memastikan pelacakan sudah berjalan.</li>
        </ul>
      </Card>
      <p className="mt-6 text-sm text-ink-soft">Catatan: Google Analytics memakai cookie. Pertimbangkan menambahkan pemberitahuan privasi di situs.</p>
    </>
  );
}
