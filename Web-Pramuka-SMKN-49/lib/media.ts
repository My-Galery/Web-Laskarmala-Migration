/**
 * Konfigurasi terpusat untuk semua media bawaan (permanen) di folder `public/master/`.
 *
 * Perbedaan sumber media:
 * - `master`: Aset bawaan/permanen di `public/master/`. Tidak dapat diganti atau dihapus melalui panel admin.
 * - `admin`:  Media dokumentasi yang diunggah melalui panel admin (disimpan di Supabase Storage bucket `galeri`).
 *             Dapat diganti atau dihapus kapan saja oleh admin.
 */

export type MediaSource = "master" | "admin";

export const MASTER_MEDIA = {
  logo: "/master/logo.png",
  ogShare: "/master/og-share.jpg?v=1",
  favicon: "/master/icons/favicon.ico",
  icon: "/master/icons/icon.png",
  appleIcon: "/master/icons/apple-icon.png",
  heroLatar: "/master/foto/hero-latar.jpg",
  anggota: "/master/foto/anggota.jpeg",
} as const;

export type MasterAssetItem = {
  id: string;
  label: string;
  path: string;
  category: "logo" | "ikon" | "foto";
  source: "master";
  note: string;
};

export const MASTER_ASSETS: readonly MasterAssetItem[] = [
  { id: "logo", label: "Logo Utama Ambalan", path: MASTER_MEDIA.logo, category: "logo", source: "master", note: "Navbar & halaman Tentang Kami" },
  { id: "og-share", label: "Gambar Share (OpenGraph)", path: "/master/og-share.jpg", category: "foto", source: "master", note: "Pratinjau tautan WhatsApp/sosmed (1200×630)" },
  { id: "favicon", label: "Favicon Situs", path: MASTER_MEDIA.favicon, category: "ikon", source: "master", note: "Ikon tab browser" },
  { id: "icon", label: "Ikon Aplikasi", path: MASTER_MEDIA.icon, category: "ikon", source: "master", note: "Ikon standar situs" },
  { id: "apple-icon", label: "Ikon Apple Touch", path: MASTER_MEDIA.appleIcon, category: "ikon", source: "master", note: "Ikon layar utama iOS/iPadOS" },
  { id: "hero-latar", label: "Foto Latar Beranda", path: MASTER_MEDIA.heroLatar, category: "foto", source: "master", note: "Latar hero beranda (opsional)" },
  { id: "anggota", label: "Foto Anggota Beranda", path: MASTER_MEDIA.anggota, category: "foto", source: "master", note: "Foto bersama anggota di beranda (opsional)" },
] as const;

export function isMasterMediaUrl(url: string): boolean {
  return url.startsWith("/master/");
}
