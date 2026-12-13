# UI Baseline — Website Lama Ambalan Laskarmala

**Acuan persyaratan:** PRD v1.1, khususnya prinsip migrasi tanpa redesign dan standar visual/frontend parity.  
**Acuan UI aktual:** source Next.js di `Web-Pramuka-SMKN-49/`, branch/commit repository migrasi yang dicatat di `MIGRATION_INVENTORY.md`.  
**Status:** inspeksi kode statis; tidak ada screenshot regression atau pemeriksaan browser pada tugas ini.

## Status bukti

- **VERIFIED** — detail visual/interaksi didefinisikan secara eksplisit di kode/config yang dirujuk.
- **PARTIALLY VERIFIED** — sebagian detail tampak di kode, tetapi ukuran akhir, aset runtime, atau hasil browser belum diperiksa.
- **UNVERIFIED** — membutuhkan screenshot, inspeksi live, atau persetujuan pemilik.
- **PENDING SUPABASE EXPORT** — konten/media database mempengaruhi tampilan dan belum diekspor.

`VERIFIED` di bawah tidak berarti screenshot pixel-by-pixel sudah dibandingkan. Pengukuran visual aktual dan persetujuan parity tetap **UNVERIFIED** sampai ada baseline screenshot dan review browser.

## Prinsip baseline

Jadikan halaman Next.js lama sebagai acuan visual dan perilaku. Pertahankan warna, font, skala tipografi, spacing, komposisi, breakpoint, urutan section, border/radius/shadow, ikon, animasi, interaksi keyboard/touch, dan perilaku responsive yang tercatat di source. Jangan mengganti dengan tampilan default Breeze atau membuat interpretasi desain baru. **Status: VERIFIED sebagai requirement (PRD); kesetaraan target belum dinilai.**

## Design tokens dan tipografi

| Elemen | Nilai/perilaku source | Status | Bukti |
|---|---|---|---|
| Framework styling | Tailwind CSS 3.x; konfigurasi memperluas warna dan font serta tidak mengubah default breakpoints Tailwind. | VERIFIED | `Web-Pramuka-SMKN-49/tailwind.config.ts`, `package.json` |
| Brand | `brand #6ABCE2`, `brand-deep #1F6F96`, `brand-tint #E6F4FB`, `brand-soft #BFE2F2`. | VERIFIED | `tailwind.config.ts` |
| Tinta/teks | `ink #1E293B`, `ink-soft #475569`. | VERIFIED | `tailwind.config.ts` |
| Surface | `surface #F8FAFC`, `surface-alt #F0F4F6`. | VERIFIED | `tailwind.config.ts` |
| Sans utama | Plus Jakarta Sans, fallback Inter/system sans. | VERIFIED | `app/layout.tsx`, `tailwind.config.ts` |
| Serif editorial | Newsreader dipakai pada hero, heading dan kartu/halaman warta. | VERIFIED | `lib/fonts.ts`, `app/page.tsx`, `app/galeri/`, `components/WartaCard.tsx` |
| Bagan Dewan | Poppins weight 600. | VERIFIED | `components/DewanAmbalan.tsx` |
| Breakpoint yang dipakai | Kelas responsive `sm`, `md`, `lg`; konfigurasi tidak override nilai default Tailwind. Ukuran hasil nyata belum screenshot-tested. | PARTIALLY VERIFIED | `tailwind.config.ts`, classes `app/`, `components/` |
| Container | `container-page`: max-width Tailwind `max-w-6xl`, horizontal padding `px-5 sm:px-8`, terpusat. | VERIFIED | `app/globals.css` |
| Tombol umum | `.btn`, `.btn-primary`, `.btn-soft`, chips dan state hover/transisi didefinisikan global. | VERIFIED | `app/globals.css` |
| Fokus/reduced motion | Focus-visible outline biru; smooth scroll dinonaktifkan saat `prefers-reduced-motion`. | VERIFIED | `app/globals.css` |

## Layout bersama dan gerakan

| Area | Baseline source | Status | Bukti |
|---|---|---|---|
| Root layout | Bahasa dokumen Indonesia; viewport theme biru; metadata situs, icons, JSON-LD organisasi; main content memiliki anchor `#konten`. | VERIFIED | `app/layout.tsx` |
| Top bar + navbar | Bar informasi menempel di header; nama sekolah, tanggal dan jam WIB; logo/nama brand; navigasi desktop serta menu toggle mobile; navbar sticky translucent. | VERIFIED | `components/Navbar.tsx`, `components/TopBar.tsx`, `components/NavLinks.tsx`, `lib/site.ts` |
| Navigasi aktif | Link aktif berdasarkan path; menu mobile ditutup setelah navigasi. | VERIFIED | `components/Navbar.tsx`, `components/NavLinks.tsx` |
| Footer | Identitas/tagline, navigasi, email, sosial, copyright dan slogan. | VERIFIED | `components/Footer.tsx`, `lib/site.ts` |
| Intro sinematik | Overlay intro sekali per tab/session, bisa dipaksa lewat `?intro`; di-skip pada `/admin`; mengunci scroll dan inert konten selama tampil; durasi menyesuaikan reduced-motion. | VERIFIED | `app/layout.tsx`, `components/IntroSinematik.tsx`, `components/intro/Scenes.tsx`, `app/intro.css` |
| Loader navigasi | Loader untuk navigasi internal publik; minimal 550 ms, safety timeout 8 detik; tidak dipakai saat salah satu path admin. | VERIFIED | `components/NavigationLoader.tsx`, `components/Loader.tsx`, `app/animasi.css` |
| Efek global publik | Scroll progress, reveal elemen, cursor glow, Morse widget; tidak dipasang pada `/admin`. | VERIFIED | `components/Interaktif.tsx`, `components/interaktif/`, `app/interaktif.css` |
| Durasi dan animasi pixel akhir | Didefinisikan lewat CSS/JS, tetapi hasil frame browser belum direkam. | PARTIALLY VERIFIED | `app/intro.css`, `app/animasi.css`, `app/interaktif.css` |

## Baseline per halaman publik

### Beranda `/`

- Hero terdiri atas bidang foto latar/overlay/kontur dan dua kolom besar pada layar `lg`: nama/tagline, deskripsi/CTA di satu sisi serta foto anggota dengan caption di sisi lain. **VERIFIED** — `app/page.tsx`, `app/home.module.css`, `lib/home-data.ts`.
- Isi buku saku memaparkan empat kategori Hacks dengan ikon dan link. **VERIFIED** — `app/page.tsx`, `components/home/DaftarIkon.tsx`.
- “Catatan hari ini” memilih satu materi dari Hacks berdasarkan hari kalender; section hanya muncul bila data Hacks tersedia. **VERIFIED** — `app/page.tsx`, `lib/home-data.ts`.
- Warta terbaru menampilkan berita utama dan daftar samping; area hanya muncul bila berita tersedia; link ke `/galeri/{slug}` dan `/galeri#berita`. **VERIFIED** — `app/page.tsx`.
- Kalender kegiatan memakai data statis. **VERIFIED** — `lib/home-data.ts`, `app/page.tsx`.
- File `hero-latar.jpg` dirujuk oleh konfigurasi tetapi tidak ada pada snapshot; file foto anggota ada. Perenderan kontur/fallback aktual perlu screenshot lokal. **PARTIALLY VERIFIED** — `lib/media.ts`, `app/page.tsx`, `public/master/foto/`.
- Data berita/Hacks aktual yang menentukan isi section berstatus **PENDING SUPABASE EXPORT**.

### Tentang `/tentang`

Urutan yang terlihat di JSX: PageHeader; sejarah; visi dan misi; makna logo; ringkasan/link ke Dewan; kartu identitas pangkalan. Pertahankan teks asli, layout grid yang bertumpuk pada layar kecil, serta aset/diagram logo. **VERIFIED** — `app/tentang/page.tsx`, `components/PageHeader.tsx`, `components/MaknaLogo.tsx`, `lib/logo-data.ts`.

### Dewan `/dewan`

- Bagan SVG + node HTML proporsional pada kanvas 1410×1790; tiga tingkat: Gudep, Ambalan, Dewan Kehormatan. **VERIFIED** — `lib/dewan-data.ts`, `components/DewanAmbalan.tsx`.
- Garis berjenis perintah, koordinasi, bagian, hubung dan batas; legend menjelaskan relasi utama. **VERIFIED** — `lib/dewan-data.ts`, `components/DewanAmbalan.tsx`, `app/dewan.css`.
- Perangkat sentuh menggeser kanvas secara horizontal, memilih node, meredupkan yang tak terkait, menampilkan sheet relasi dan memungkinkan pindah ke node terkait; Escape menutup pilihan. Desktop menggunakan hover bila nama diaktifkan. **VERIFIED** — `components/DewanAmbalan.tsx`, `app/dewan.css`.
- Source menunjukkan horizontal scrolling dan node selection, tetapi tidak ditemukan handler khusus drag/pointer untuk menggeser bagan. PRD menyebut scroll/pan/drag. Perlakuan parity untuk drag perlu direview terhadap website live sebelum menyatakan perilaku final. **PARTIALLY VERIFIED** — `components/DewanAmbalan.tsx`, `app/dewan.css`; PRD §2.3.
- Pada snapshot, `TAMPILKAN_NAMA=false` dan map `NAMA` kosong. Jangan mengisi nama dari dugaan. **VERIFIED** — `lib/dewan-data.ts`.
- Bentuk gerak/ukuran akhir di perangkat fisik belum diambil sebagai screenshot. **UNVERIFIED**.

### Hacks `/hacks`

- PageHeader diikuti kontrol search dan filter empat kategori, kartu materi ber-anchor, ringkasan/steps, action copy, print, serta empty state bila list kosong. **VERIFIED** — `app/hacks/page.tsx`, `app/hacks/HacksClient.tsx`, `lib/hacks-data.ts`.
- Search menguji judul, ringkasan, keywords, langkah. Copy menyalin field `quick`; feedback sukses sementara dan fallback prompt bila clipboard gagal. **VERIFIED** — `app/hacks/HacksClient.tsx`.
- IntersectionObserver mengukur kartu saat setidaknya 60% terlihat untuk event `lihat_hack`; print memakai CSS print yang menyembunyikan `.no-print`. **VERIFIED** — `app/hacks/HacksClient.tsx`, `app/globals.css`.
- Daftar aktual masih **PENDING SUPABASE EXPORT**. Screenshot hasil dengan data produksi **UNVERIFIED**.

### Galeri dan berita `/galeri`

- Satu halaman menggabungkan dua bagian dengan pill/anchor “Berita dan warta” dan “Foto dan video”. **VERIFIED** — `app/galeri/page.tsx`.
- Bagian warta: filter kategori berupa tab/button, lead story, daftar sisi, dan grid warta sebelumnya; empty state bila kosong. Tidak ada pagination yang terlihat pada client source. **VERIFIED** — `app/galeri/BeritaClient.tsx`, `components/WartaCard.tsx`.
- Detail warta: breadcrumb/link kembali, metadata kategori/judul/excerpt/penulis/tanggal/waktu baca, block konten, tag dan warta terkait. **VERIFIED** — `app/galeri/[slug]/page.tsx`.
- Bagian galeri: grid auto-row 200px dan pola span berulang; foto menggunakan `object-cover`, video membuka tautan eksternal dengan ikon play/caption; empty state tersedia. Tidak ditemukan lightbox/modal. **VERIFIED** — `app/galeri/page.tsx`.
- PRD meminta grouping album dan lightbox/modal, sedangkan source yang diperiksa tidak memiliki entitas album, route detail album, atau modal foto. Kebutuhan PRD tetap menjadi acuan target; jangan menyimpulkan fitur tersebut sudah ada pada legacy UI. **VERIFIED** untuk kode source; **PARTIALLY VERIFIED** untuk parity terhadap website live — `app/galeri/page.tsx`, `lib/content.ts`, PRD §1.3/§9.6.
- Warta/dokumentasi aktual dan URL media **PENDING SUPABASE EXPORT**.

### Kontak `/kontak`

PageHeader lalu layout dua kolom: alamat, email, tiga kanal sosial (Instagram/YouTube/Facebook), dan iframe peta. Tidak ada form submit pada source. **VERIFIED** — `app/kontak/page.tsx`, `lib/site.ts`. Form kontak yang diminta PRD adalah kebutuhan tambahan target; desain/field-nya tidak boleh direkayasa tanpa mengikuti PRD dan keputusan pemilik.

## Baseline admin

| Tampilan | Acuan | Status |
|---|---|---|
| Login | Form username/password di kartu; error message; OTP modal dengan input 6 angka, countdown 5 menit, kirim ulang/keluar dari dialog. | VERIFIED — `app/admin/LoginClient.tsx`, `app/admin/page.tsx` |
| Layout | Sidebar gelap fixed/sticky pada desktop; header/menu drawer pada mobile; item Ringkasan, Berita, Hacks, Dokumentasi, Analitik; item Admin dan Uji Sistem hanya owner. | VERIFIED — `components/admin/Shell.tsx` |
| Dashboard | Summary cards/data ringkasan. Screenshot aktual belum direkam. | PARTIALLY VERIFIED — `app/admin/dashboard/page.tsx`, `DashboardClient.tsx` |
| Daftar | Tabel judul/kategori/tanggal/action preview/edit/delete; pencarian judul client-side; empty state. | VERIFIED — `components/admin/Lists.tsx` |
| Form berita/Hacks | Field, validasi, pemeriksaan dulu, daftar blocker/warning dan persetujuan lanjut untuk warning. | VERIFIED — `components/admin/Forms.tsx`, `app/admin/dashboard/actions.ts` |
| Form galeri | Jenis foto/video; preview foto existing; ganti foto atau tautan video; batas file source 4 MB. | VERIFIED — `components/admin/Forms.tsx`, `app/admin/dashboard/actions.ts` |
| Uji sistem | Peringatan data percobaan dapat terlihat publik sementara, lalu test membersihkan data; hanya owner. | VERIFIED — `app/admin/dashboard/uji/page.tsx`, `app/admin/dashboard/uji/actions.ts` |
| Admin login dan OTP | Sistem perilaku dirinci dalam `MIGRATION_INVENTORY.md`; desain target tidak boleh memutus alur ini. | VERIFIED sebagai perilaku source; visual parity target UNVERIFIED |

## Aset source yang tercatat

| Asset/path | Kegunaan yang didefinisikan | Status |
|---|---|---|
| `public/master/logo.png` | Logo utama/navbar/tentang | VERIFIED |
| `public/master/og-share.jpg` | Preview share Open Graph (dirujuk 1200×630) | VERIFIED |
| `public/master/icons/favicon.ico`, `icon.png`, `apple-icon.png` | Browser/app icons | VERIFIED |
| `public/master/foto/anggota.jpeg` | Foto anggota beranda | VERIFIED |
| `public/master/foto/hero-latar.jpg` | Dirujuk untuk latar hero namun file tidak ada pada snapshot | PARTIALLY VERIFIED |
| Foto/video dokumentasi Supabase | Tampil di galeri; file foto dikelola panel admin | PENDING SUPABASE EXPORT |

## Bukti visual yang belum tersedia

- **UNVERIFIED:** screenshot baseline source untuk desktop/mobile semua halaman publik dan admin.
- **UNVERIFIED:** ukuran viewport/DPR yang menjadi standar screenshot perbandingan.
- **UNVERIFIED:** pixel parity setelah implementasi target.
- **UNVERIFIED:** tampilan dengan media/berita/Hacks aktual, karena record Supabase belum tersedia.
- **UNVERIFIED:** versi font yang benar-benar termuat dan rendering browser offline; font source memakai `next/font/google`.

Sebelum penerimaan visual, simpan screenshot berlabel route, viewport, dan state interaksi, lalu bandingkan source dan target pada kondisi data/asset yang sama. Ini langkah verifikasi, bukan perubahan desain.

## Rekomendasi rencana screenshot QA visual

Daftar ini adalah rekomendasi pengumpulan bukti; belum ada screenshot yang diambil atau dibuat untuk dokumen ini. Source harus ditangkap lebih dahulu sebagai baseline, kemudian target Laravel pada viewport, browser, konten, dan state yang sama.

### Viewport dan kondisi capture yang disarankan

- **RECOMMENDATION:** desktop 1440×900 dan mobile 390×844, device scale factor 1. Jika Project Leader memilih perangkat/ukuran lain, gunakan ukuran yang disetujui dan catat nilainya.
- Catat browser/version, viewport width/height, DPR, zoom, route, waktu capture, serta state yang ditampilkan.
- Pastikan font sudah selesai dimuat dan animasi/transisi sudah stabil sebelum menangkap screenshot.
- Gunakan dataset, slug, kategori, urutan, asset, dan status kosong/terisi yang sama pada source dan target. Data dinamis Supabase yang belum tersedia menjadikan screenshot data produksi **PENDING SUPABASE EXPORT**.
- Beranda memiliki intro sekali-per-session dan “Catatan hari ini” yang berganti harian; tandai capture sebagai state intro/post-intro dan gunakan hari serta materi yang sama untuk source-target.
- Top bar menampilkan waktu WIB. Catat waktu capture, lalu bandingkan pada waktu/state yang sama atau kecualikan area jam dari perbandingan pixel bila jam tidak dapat dibekukan.
- Untuk tiap keadaan, simpan full-page screenshot dan satu screenshot fokus bila kontrol/komponen kecil sulit terbaca. Jangan masukkan password, OTP, email pribadi, atau data pendaftar nyata ke capture.

### Daftar halaman dan state yang perlu ditangkap

| Area | Screenshot yang disarankan |
|---|---|
| Beranda `/` | Desktop dan mobile: intro terbuka (bila ingin mengaudit intro) dan halaman setelah intro; hero, foto, buku saku, catatan harian, warta, kalender. Bila konten tidak tersedia, capture empty state terpisah dan tandai status datanya. |
| Tentang `/tentang` | Desktop dan mobile full page, termasuk sejarah, visi-misi, makna logo, ringkasan Dewan, dan kartu pangkalan. |
| Dewan `/dewan` | Desktop tampilan penuh; mobile posisi awal/tengah kanvas; satu node terpilih dengan garis terkait dan sheet keterangan terbuka; bila relevan, simpan juga kondisi setelah memilih node lain. |
| Hacks `/hacks` | Desktop dan mobile default; hasil pencarian; kategori terpilih; hasil kosong; kartu dengan feedback copy; tampilan print/print preview sebagai bukti terpisah dari viewport biasa. |
| Galeri/berita `/galeri` | Desktop dan mobile pada anchor `#berita` dan `#galeri`; filter kategori aktif; empty state dan data terisi; grid foto/video. Jangan menandai lightbox sebagai baseline source karena tidak ditemukan di source. |
| Detail berita `/galeri/{slug}` | Desktop dan mobile untuk satu slug stabil; bagian header artikel, body dengan tipe block berbeda, tag, breadcrumb, dan warta terkait bila ada. |
| Kontak `/kontak` | Desktop dan mobile full page: alamat/email/sosial dan peta. Form pesan bukan state source; dokumentasikan form tersebut hanya sebagai target setelah disetujui/diimplementasikan sesuai PRD. |
| Login `/admin` | State awal login, error generik, OTP dialog, OTP salah/kedaluwarsa, serta feedback kirim ulang; gunakan akun uji tanpa memperlihatkan kredensial atau kode OTP. |
| Dashboard admin | Desktop sidebar dan mobile menu tertutup/terbuka; ringkasan dalam keadaan data yang sama. |
| CRUD berita/Hacks/galeri | Untuk tiap modul: daftar berisi data, daftar kosong, form baru, form edit; berita/Hacks juga capture hasil checker blocker, warning/konfirmasi. Galeri capture state foto dan video. |
| Owner-only admin | Halaman pengguna dan Uji Sistem dengan akun uji owner; jangan menangkap data pribadi admin. Perbandingan role admin biasa dapat memakai screenshot akses ditolak/redirect tanpa detail sensitif. |
| Analitik `/admin/dashboard/analitik` | Desktop dan mobile full page sebagai panduan event; tidak perlu menampilkan dashboard akun Google Analytics. |

### Penamaan dan status bukti

Gunakan pola nama seperti `source__route-state__viewport__YYYYMMDD.png` dan `target__route-state__viewport__YYYYMMDD.png`. Simpan pasangan source/target dengan metadata kondisi yang sama. Status seluruh screenshot pada saat dokumen ini direvisi tetap **UNVERIFIED**; checklist ini bukan bukti screenshot sudah ada atau parity sudah lulus.
