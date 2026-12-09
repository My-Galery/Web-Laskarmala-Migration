import { MASTER_MEDIA } from "./media";

// Data beranda yang sering Anda ubah. Edit di sini, bukan di app/page.tsx.

// Agenda di bagian "Kalender kegiatan". Bentuk: { when: "teks tanggal bebas", what: "keterangan" }.
export const TIMELINE = [
  { when: "Setiap Selasa", what: "Latihan rutin di halaman sekolah, pukul 15.10." },
  { when: "Perjusa dan Pelantikan Bantara - Laksana", what: "Coming Soon" },
  { when: "Pengembaraan", what: "Coming Soon" },
  { when: "Penerimaan Tamu Ambalan", what: "Coming Soon" },
];

// Foto beranda (berkas permanen di folder public/master/foto/). Jika berkas belum ada, area foto menampilkan ilustrasi sementara.
export const FOTO_LATAR = MASTER_MEDIA.heroLatar;   // foto kegiatan lebar (landscape), di belakang garis-garis
export const FOTO_ANGGOTA = MASTER_MEDIA.anggota;    // foto bersama seluruh anggota (rasio 4:3 atau 3:2)
export const FOTO_ANGGOTA_ALT = "Foto bersama anggota ambalan";
export const FOTO_ANGGOTA_KETERANGAN = "Hari Guru Tahun 2026. Ambalan Sultan Iskandar Muda - Laksamana Malahayati SMK Negeri 49 Jakarta, tahun 2026.";
