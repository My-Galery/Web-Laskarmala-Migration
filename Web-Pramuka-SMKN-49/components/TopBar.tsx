"use client";
import { useEffect, useState } from "react";
import { SITE } from "@/lib/site";

/* Bar informasi di atas navbar: nama lengkap ambalan di kiri, tanggal dan jam (WIB) di kanan.
   Dipasang di dalam <header> di Navbar.tsx, sehingga ikut menempel di atas layar saat halaman digulir.
   - Ganti warna bar: ubah "bg-brand-deep" di bawah (contoh hijau: "bg-emerald-900").
   - Ganti teks kiri: ubah {SITE.fullName} (misalnya jadi {SITE.tagline} atau teks sendiri).
   - Tinggi bar: "h-7" (28 px). Lebih tipis "h-6", lebih tinggi "h-8". Ukuran huruf: "text-xs" (12 px).
   - Posisi teks kiri: "-ml-2 sm:-ml-4" menggesernya ke kiri (HP / layar lebih lebar). Makin besar angkanya, makin ke kiri.
     Hapus kedua kelas itu untuk kembali sejajar dengan logo.
   - Jam selalu menampilkan WIB, apa pun zona waktu perangkat pengunjung. */
const ZONA = "Asia/Jakarta";

export default function TopBar() {
  // null sampai terpasang di browser, supaya tidak beda dengan hasil render server (hydration)
  const [sekarang, setSekarang] = useState<Date | null>(null);

  useEffect(() => {
    const init = setTimeout(() => setSekarang(new Date()), 0);
    const t = setInterval(() => setSekarang(new Date()), 1000);
    return () => {
      clearTimeout(init);
      clearInterval(t);
    };
  }, []);

  const tanggal = sekarang?.toLocaleDateString("id-ID", { weekday: "long", day: "2-digit", month: "long", year: "numeric", timeZone: ZONA });
  const jam = sekarang?.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit", second: "2-digit", hourCycle: "h23", timeZone: ZONA });

  return (
    <div className="bg-brand-deep text-white">
      <div className="container-page flex h-6 items-center justify-between gap-4 text-xs font-medium">
        <p className="-ml-2 truncate sm:-ml-6">Pramuka SMK Negeri 49 Jakarta</p>
        <p className="flex shrink-0 items-center gap-3">
          <span className="hidden md:inline">{tanggal ?? "\u00A0"}</span>
          <span aria-hidden className="font-mono font-bold tabular-nums">{jam ?? "--.--.--"} WIB</span>
        </p>
      </div>
    </div>
  );
}
