function siteUrl(raw?: string): string {
  const FALLBACK = "https://web-laskarmala.vercel.app";
  let u = (raw ?? "").trim().replace(/^["']|["']$/g, "");
  if (!u) return FALLBACK;
  if (!/^https?:\/\//i.test(u)) u = (/^(localhost|127\.|\[::1\])/i.test(u) ? "http://" : "https://") + u;
  try { return new URL(u).origin; } catch { return FALLBACK; }
}
// Ganti seluruh nilai di bawah dengan data resmi ambalan Anda.
export const SITE = {
  name: "PRAMUKA SMKN 49 JAKARTA",
  fullName: "Pramuka SMKN 49 Jakarta",
  tagline: "Setia pada Tri Satya, mengabdi pada bangsa dan negara",
  description:
    "Website resmi Ambalan Sultan Iskandar Muda - Laksamana Malahayati. Pangkalan SMK Negeri 49 Jakarta. Dalam web ini berisi informasi kegiatan, catatan Prestasi, dan kumpulan hacks kepramukaan seperti sandi Morse, semaphore, tali temali, navigasi darat, dan P3K.",
  url: siteUrl(process.env.NEXT_PUBLIC_SITE_URL),
  email: "pramukainti49@gmail.com",
  address: "Jl. Sarang Bango No.1, RT.6/RW.4, Marunda, Kec. Cilincing, Jkt Utara, Daerah Khusus Ibukota Jakarta 14150",
  mapEmbed: "https://maps.app.goo.gl/ZPsDt8xAGUUrqyYdA", // ganti dengan embed lokasi sanggar
  social: {
    instagram: "https://www.instagram.com/pramuka_49/",
    youtube: "https://www.youtube.com/@Laskarmala49",
    facebook: "https://facebook.com/ambalan.contoh",
  },
};

export const NAV = [
  { href: "/", label: "Beranda" },
  { href: "/tentang", label: "Tentang" },
  { href: "/hacks", label: "Hacks" },
  { href: "/galeri", label: "Galeri" },
  { href: "/dewan", label: "Dewan Ambalan" },
  { href: "/kontak", label: "Kontak" },
];
