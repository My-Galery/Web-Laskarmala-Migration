# Migration Inventory — Ambalan Laskarmala

**Project:** Website Ambalan Laskarmala — SMKN 49 Jakarta  
**Status dokumen:** Audit statis repository; bukan bukti runtime atau UAT  
**Acuan persyaratan:** PRD Migrasi, versi 1.1, 9 Desember 2026  
**Acuan repository migrasi:** `My-Galery/Web-Laskarmala-Migration`, branch `main`, commit `19484f7f93ab62173a4e087a4696657f1704b5dc`  
**Snapshot source website:** `Web-Pramuka-SMKN-49/` di repository migrasi. Source upstream yang sebelumnya diberikan: `My-Galery/Web-Pramuka-SMKN-49`, commit `02c5cdaa85511f2a3dc150c9b5afcc5c7594a23d`.  
**Target Laravel:** `laskarmala-laravel/` pada commit repository migrasi yang sama.

## Status dan batas pemeriksaan

- **VERIFIED** — terlihat langsung pada source atau konfigurasi repository yang disebutkan.
- **PARTIALLY VERIFIED** — ada bukti kode/PRD, tetapi perilaku runtime, data produksi, konfigurasi lokal, atau sebagian sumber tidak tersedia.
- **UNVERIFIED** — belum ada bukti repository yang cukup untuk menyatakan hasilnya.
- **PENDING DATA-SAFE VALIDATION** — ringkasan count ekspor sudah dilaporkan, tetapi row-level reconciliation, field validation, dan file check belum dilakukan.

Status `VERIFIED` dalam dokumen ini berarti verifikasi kode statis saja. Tidak berarti halaman telah dijalankan, diuji visual, atau diuji pada XAMPP.

## Pemisahan source dan target

| Area | Lokasi | Status | Fungsi dalam migrasi |
|---|---|---|---|
| Website lama | `Web-Pramuka-SMKN-49/` | VERIFIED | Referensi perilaku, konten statis, route aktual, design token, media, dan business logic Next.js. Tidak boleh diubah. |
| Schema Supabase | `Web-Pramuka-SMKN-49/supabase/schema.sql` dan `schema-v2.sql` | VERIFIED sebagai source lokal | DDL lima tabel aplikasi; `schema-v2.sql` menambah `site_settings`. Bucket Storage dideklarasikan melalui managed schema; jangan mengimpor tabel internal Supabase ke MySQL. |
| Aplikasi target | `laskarmala-laravel/` | VERIFIED sebagai scaffold Laravel | Fondasi Laravel 13 dan Breeze Blade. Belum berisi implementasi fitur website Laskarmala. |
| PRD | `C:\Users\hp\Downloads\PRD_Migrasi_Ambalan_Laskarmala_Laravel13_MySQL.md`, versi 1.1 | VERIFIED tersedia lokal; tidak ditemukan dalam repository utama | Sumber keputusan dan acceptance criteria. Tidak dibuat salinan baru. |

Kode source website lama dan DDL schema tersedia di subtree `Web-Pramuka-SMKN-49/`. `schema.sql` dan `schema-v2.sql` menjadi bukti bentuk tabel source; jumlah record di bawah mengacu pada ringkasan audit ekspor Project Leader dan bukan inspeksi row langsung dalam audit dokumentasi ini.

## Ringkasan count Supabase yang dilaporkan

| Relasi/layanan | Count laporan terbaru | Status verifikasi |
|---|---:|---|
| `admins` | 1 | Dilaporkan Project Leader; nilai pribadi tidak diperiksa. |
| `otp_challenges` | 1 | Dilaporkan; state challenge tidak diperiksa dan challenge aktif tidak dipindahkan sesuai PRD. |
| `berita` | 0 | Dilaporkan; tidak ada record konten untuk diimpor pada ekspor ini. |
| `galeri` | 0 | Dilaporkan; tidak ada record item media untuk diimpor pada ekspor ini. |
| `hacks` | 0 | Dilaporkan; tidak ada record konten untuk diimpor pada ekspor ini. |
| `site_settings` | 0 | Dilaporkan; didefinisikan `schema-v2.sql`, tidak ditemukan dipakai source runtime. |
| `storage.buckets` | 1 | Dilaporkan; bucket bukan tabel domain untuk target MySQL. |
| `storage.objects` | 0 | Dilaporkan; tidak ada object media dari ekspor untuk diunduh. |

Count ini belum direkonsiliasi terhadap schema live atau record target; nilai hash, OTP, token, email admin dan credential tidak dibuka.

## Keputusan mapping Project Leader

- `admins.username` dipertahankan sebagai `users.username` dan menjadi nilai `users.name` persis.
- `berita.date DATE` dikonversi ke `published_at DATETIME` pada `00:00:00`; tanggal kalender tidak melewati konversi zona waktu.
- Tidak ada row `otp_challenges` legacy yang diimpor. Tabel OTP target tetap disiapkan sesuai PRD; semua admin login ulang dan meminta OTP baru setelah cutover.

## Route website lama

Route di bawah diverifikasi dari struktur App Router dan tautan yang dibuat oleh kode. Query/hash pada tautan bukan route server tersendiri.

| Route aktual | Perilaku yang ditemukan | Status | Bukti utama |
|---|---|---|---|
| `/` | Beranda: hero, pintasan Hacks, catatan Hacks harian bila data tersedia, warta terbaru bila ada, kalender kegiatan. | VERIFIED | `Web-Pramuka-SMKN-49/app/page.tsx`, `lib/home-data.ts` |
| `/tentang` | Sejarah, visi-misi, makna logo, tautan ke struktur Dewan, identitas pangkalan. | VERIFIED | `app/tentang/page.tsx`, `components/MaknaLogo.tsx`, `lib/logo-data.ts`, `lib/site.ts` |
| `/dewan` | Bagan organisasi interaktif dengan node jabatan dan relasi. | VERIFIED | `app/dewan/page.tsx`, `components/DewanAmbalan.tsx`, `lib/dewan-data.ts`, `app/dewan.css` |
| `/hacks` | Daftar materi dengan pencarian/filter client-side, copy dan print. | VERIFIED | `app/hacks/page.tsx`, `app/hacks/HacksClient.tsx`, `lib/hacks-data.ts` |
| `/galeri` | Halaman gabungan berita/warta dan grid foto/video; anchor `#berita` dan `#galeri`. | VERIFIED | `app/galeri/page.tsx`, `app/galeri/BeritaClient.tsx` |
| `/galeri/{slug}` | Detail berita; slug berasal dari berita. Bukan detail album pada source yang diperiksa. | VERIFIED | `app/galeri/[slug]/page.tsx`, `components/WartaCard.tsx` |
| `/kontak` | Alamat, email, sosial media, dan peta. Kode yang diperiksa tidak menampilkan form pesan. | VERIFIED | `app/kontak/page.tsx`, `lib/site.ts` |
| `/sitemap.xml` | Halaman publik serta URL berita `/galeri/{slug}`. | VERIFIED | `app/sitemap.ts` |
| `/robots.txt` | Mengizinkan crawl publik, melarang `/admin`, menunjuk sitemap. | VERIFIED | `app/robots.ts` |
| `/gabung` | Tidak ditemukan route atau page pada source yang diperiksa. | VERIFIED: tidak ditemukan di snapshot; kebutuhan target tetap berlaku menurut PRD | Pencarian route di `Web-Pramuka-SMKN-49/app/` |
| `/berita` dan `/berita/{slug}` | Bukan page App Router aktif; `next.config.mjs` membuat permanent redirect `/berita` → `/galeri#berita` dan `/berita/:slug` → `/galeri/:slug`. | VERIFIED | `next.config.mjs`, `app/galeri/page.tsx`, `app/galeri/[slug]/page.tsx` |
| `/hacks/{slug}` | Tidak ditemukan route detail; materi disajikan pada satu halaman dengan anchor per item. | VERIFIED | `app/hacks/HacksClient.tsx` |
| `/galeri/{album}` | Tidak ditemukan detail album. Dynamic route yang ada melayani detail warta. | VERIFIED | `app/galeri/[slug]/page.tsx` |

PRD meminta kompatibilitas URL lama dan menetapkan beberapa URL konseptual/target. Keputusan route target harus mencakup alias/redirect bila diperlukan; inventory ini tidak mengubah keputusan PRD.

## Route dan modul admin lama

| Route | Fitur/perilaku statis yang ditemukan | Status | Bukti utama |
|---|---|---|---|
| `/admin` | Form username/password, OTP enam angka, timer dan kirim ulang. | VERIFIED | `app/admin/page.tsx`, `app/admin/LoginClient.tsx`, `app/admin/actions.ts` |
| `/admin/dashboard` | Ringkasan dan statistik dashboard. | VERIFIED | `app/admin/dashboard/page.tsx`, `app/admin/dashboard/DashboardClient.tsx` |
| `/admin/dashboard/berita` | List, pencarian judul, tambah, edit, hapus; link preview ke `/galeri/{slug}`. | VERIFIED | `app/admin/dashboard/berita/`, `components/admin/Lists.tsx`, `components/admin/Forms.tsx` |
| `/admin/dashboard/berita/baru`, `/admin/dashboard/berita/{id}` | Form buat dan edit berita. | VERIFIED | `app/admin/dashboard/berita/baru/page.tsx`, `app/admin/dashboard/berita/[id]/page.tsx` |
| `/admin/dashboard/hacks` | List, pencarian judul, tambah, edit, hapus; link menuju anchor materi `/hacks#{slug}`. | VERIFIED | `app/admin/dashboard/hacks/`, `components/admin/Lists.tsx` |
| `/admin/dashboard/hacks/baru`, `/admin/dashboard/hacks/{id}` | Form buat dan edit Hacks. | VERIFIED | `app/admin/dashboard/hacks/baru/page.tsx`, `app/admin/dashboard/hacks/[id]/page.tsx` |
| `/admin/dashboard/galeri` | List dokumentasi, tambah/edit/hapus item foto atau video. | VERIFIED | `app/admin/dashboard/galeri/`, `components/admin/Forms.tsx` |
| `/admin/dashboard/galeri/baru`, `/admin/dashboard/galeri/{id}` | Form tambah/edit item galeri. | VERIFIED | `app/admin/dashboard/galeri/baru/page.tsx`, `app/admin/dashboard/galeri/[id]/page.tsx` |
| `/admin/dashboard/analitik` | Panduan event/report GA4, bukan dashboard data GA buatan sendiri. | VERIFIED | `app/admin/dashboard/analitik/page.tsx` |
| `/admin/dashboard/pengguna` | Owner dapat menambah/menghapus admin; email ditampilkan tersamarkan. | VERIFIED | `app/admin/dashboard/pengguna/page.tsx`, `app/admin/dashboard/actions.ts`, `components/admin/Lists.tsx` |
| `/admin/dashboard/uji` | Tool uji integrasi end-to-end terhadap Supabase; hanya owner; dapat membuat dan menghapus data uji. | VERIFIED | `app/admin/dashboard/uji/page.tsx`, `app/admin/dashboard/uji/actions.ts`, `lib/system-test-data.ts` |
| `/admin/dashboard/loading` | Komponen loading khusus dashboard, bukan halaman navigasi konten. | VERIFIED | `app/admin/dashboard/loading.tsx` |
| Modul pendaftar/pesan/export | Tidak ditemukan pada source lama. | VERIFIED: tidak ditemukan di snapshot; PRD tetap mewajibkan fitur target | Daftar route/actions admin dan tabel source |

## Inventaris fitur dan business logic source

| Area | Temuan yang diverifikasi | Status | Bukti utama |
|---|---|---|---|
| Data berita | `Warta`: slug, title, excerpt, category, date, author, tags, content. Daftar source code fallback kosong; pembacaan utama dari Supabase. | VERIFIED untuk shape; count 0 dilaporkan | `lib/berita-data.ts`, `lib/content.ts` |
| Format block berita | `h2` berisi `text`, `p` berisi `text`, `ul` berisi `items[]`. Renderer detail membedakan ketiga tipe. | VERIFIED | `lib/berita-data.ts`, `app/galeri/[slug]/page.tsx`, `lib/admin-utils.ts` |
| Berita publik | Urut tanggal terbaru; filter kategori client-side (`Semua`, `Giat Latihan`, `Prestasi`, `Bakti Masyarakat`, `Ekspedisi Alam`); tidak ditemukan pagination atau search daftar berita. | VERIFIED | `lib/berita-data.ts`, `lib/content.ts`, `app/galeri/BeritaClient.tsx` |
| Data Hacks | `slug`, `title`, `category`, `summary`, `keywords[]`, `steps[]`, `quick`; fallback statis kosong; Supabase menjadi sumber utama. | VERIFIED untuk shape; count 0 dilaporkan | `lib/hacks-data.ts`, `lib/content.ts` |
| Kategori Hacks | `sandi`, `tali`, `navigasi`, `p3k`; filter tampilan “Semua” juga tersedia. | VERIFIED | `lib/hacks-data.ts`, `app/hacks/HacksClient.tsx` |
| Interaksi Hacks | Query mencocokkan title, summary, keywords, dan steps; IntersectionObserver mengirim `lihat_hack` saat 60% kartu terlihat; copy `quick` ke clipboard dan event `salin_hack`; tombol cetak memakai `window.print()`. | VERIFIED | `app/hacks/HacksClient.tsx`, `app/globals.css` |
| Dewan | Data statis 25 node pada kanvas 1410×1790 dan daftar garis/relasi; sentuh memilih node, sorot hubungan, tampilkan sheet keterangan; desktop menggunakan hover; kanvas horizontal dapat digulir. | VERIFIED | `lib/dewan-data.ts`, `components/DewanAmbalan.tsx`, `app/dewan.css` |
| Widget Morse | Widget floating dengan tab teks→Morse (bunyi/lampu berkedip) dan Morse→teks (input titik/garis), playback/stop, kontrol kecepatan, copy hasil, batas input 120 karakter. | VERIFIED | `components/interaktif/MorseWidget.tsx`, `lib/morse.ts`, `app/interaktif.css` |
| Galeri | Item `{id,title,type,url}` ditampilkan urut terbaru. `foto` memakai URL gambar; `video` membuka URL eksternal. Tidak ada album pada source. | VERIFIED untuk perilaku/shape; count galeri 0 dan storage.objects 0 dilaporkan | `lib/content.ts`, `app/galeri/page.tsx`, `app/admin/dashboard/actions.ts` |
| Unggah media legacy | Foto dibatasi 4 MB, validasi signature JPEG/PNG/WebP; path tahun/UUID di Supabase Storage bucket `galeri`; edit dapat mengganti file dan hapus membersihkan object terkait. Jenis item saat edit tidak berubah. | VERIFIED sebagai perilaku source; target wajib mengganti dengan Laravel local public disk | `app/admin/dashboard/actions.ts`, `components/admin/Forms.tsx`, `lib/media.ts`; PRD §8.5 |
| Content Quality Checker | Blocker/warning mencakup minimum 100 kata berita/40 kata Hacks, stuffing ≥7 dan >7%, maks 3 tautan, tag duplikat/>12 dan warning >8 tag, warning judul >65 karakter, kapital dominan/clickbait/tanda baca berulang, spam/HTML, duplikasi Jaccard trigram ≥0.70, kamus bahasa, repetisi kata, tanda baca/capitalization, kalimat >35 kata, paragraf >150 kata, dan warning subjudul berita >300 kata. Blocker mencegah publish; warning meminta konfirmasi. | VERIFIED | `lib/content-check.ts`, `lib/kata-tidak-baku.ts`, `app/admin/dashboard/actions.ts`, `components/admin/Forms.tsx` |
| Autentikasi | Username/password bcrypt, respons dummy untuk username tak dikenal, lock setelah 5 kegagalan selama 15 menit, OTP 6 digit selama 5 menit/5 percobaan, hash HMAC, cookie HttpOnly/SameSite Strict, sesi 8 jam. | VERIFIED | `app/admin/actions.ts`, `lib/auth.ts`, `middleware.ts`, `lib/email.ts` |
| Penyimpanan akun admin | Source menggunakan tabel aplikasi `admins` dan `otp_challenges`; pencarian source tidak menemukan pemanggilan Supabase Auth. Count terbaru dilaporkan: 1 admin, 1 challenge; nilai row tidak diperiksa. | VERIFIED untuk alur source; count dilaporkan Project Leader | `supabase/schema.sql`, `app/admin/actions.ts`, `lib/auth.ts` |
| Hash verification target | Laravel framework menyediakan `BcryptHasher`; probe sintetis `bcryptjs`→Laravel lulus. Scaffold belum memiliki flow username/OTP/lockout sesuai PRD dan login Breeze saat ini menerima email. Hash admin aktual tidak dibuka atau diuji. | PARTIALLY VERIFIED; belum ada end-to-end target | `vendor/laravel/framework/src/Illuminate/Hashing/AbstractHasher.php`, `BcryptHasher.php`, `HashManager.php`, `app/Http/Requests/Auth/LoginRequest.php`; source `app/admin/actions.ts` |
| Otorisasi | `requireAdmin()` memeriksa token dan keberadaan admin di DB pada layout serta actions. Menu akun dan uji sistem dibatasi owner; halaman pengguna memeriksa role owner. | VERIFIED | `lib/auth.ts`, `app/admin/dashboard/layout.tsx`, `app/admin/dashboard/actions.ts`, `app/admin/dashboard/pengguna/page.tsx`, `app/admin/dashboard/uji/page.tsx` |
| Kontak/Gabung | Tidak ditemukan form publik atau alur simpan data pada source lama. PRD menambah kebutuhan ini untuk target. | VERIFIED untuk temuan source; UNVERIFIED untuk bentuk form target yang disetujui | `app/kontak/page.tsx`; tidak ada `app/gabung/` |
| SEO | Metadata title/description, canonical, OG/Twitter, JSON-LD organisasi/artikel/how-to/collection, Google verification, robots, sitemap. Admin `noindex`. | VERIFIED | `app/layout.tsx`, `lib/seo.ts`, page metadata, `app/robots.ts`, `app/sitemap.ts`, `app/admin/layout.tsx` |
| Analytics | GA4 ID dari env; `page_view`, `baca_berita`, `lihat_hack`, `salin_hack` terlihat di source. | VERIFIED untuk nama/pemanggilan kode; UNVERIFIED untuk pengiriman ke properti GA aktual | `components/Analytics.tsx`, `lib/analytics.ts`, `components/TrackEvent.tsx`, `app/hacks/HacksClient.tsx`, `app/galeri/[slug]/page.tsx` |
| Form publik | Tidak ada form Gabung maupun form pesan pada halaman publik dalam snapshot. | VERIFIED untuk temuan source | `app/` route tree |
| Selisih kebutuhan PRD | PRD mensyaratkan album dan lightbox/modal galeri; source yang diperiksa menyimpan item individual dan membuka video eksternal, tanpa route album atau lightbox/modal. | VERIFIED untuk source; kebutuhan target tetap mengikuti PRD | `app/galeri/page.tsx`, `lib/content.ts`; PRD §1.3 dan §9.6 |

## Komponen UI source

| Kelompok | Komponen | Peran | Status |
|---|---|---|---|
| Navigasi/layout | `Navbar`, `NavLinks`, `TopBar`, `Footer`, `PageHeader`, `HideOnAdmin` | Header sticky dan menu desktop/mobile, jam WIB, footer, judul halaman, sembunyikan navigasi publik di admin. | VERIFIED |
| Intro/loading | `IntroSinematik`, `IntroSplash`, `Scenes`, `NavigationLoader`, `Loader` | Intro animasi per sesi dan transisi loading navigasi publik. | VERIFIED |
| Interaksi lintas halaman | `Interaktif`, `ScrollProgress`, `ScrollReveal`, `CursorGlow`, `MorseWidget`, `MorseStrip` | Efek scroll/kursor, penerjemah Morse, elemen dekoratif Morse. | VERIFIED |
| Konten/home | `DaftarIkon`, `Map` (`Contours`, `TrailMap`), `WartaCard`, `MaknaLogo` | Kartu bagian, SVG peta/kontur, kartu warta, makna logo. | VERIFIED |
| Dewan | `DewanAmbalan` | Bagan node+SVG relasi, legend, panel penjelasan sentuh. | VERIFIED |
| SEO/analytics | `JsonLd`, `Analytics`, `TrackEvent` | Structured data dan event GA4. | VERIFIED |
| Admin UI | `Shell`, `ui`, `Forms`, `Lists`, `TestRunner`, `DashboardClient` | Layout dashboard, komponen form/list, konfirmasi hapus, test runner dan dashboard. | VERIFIED |

Rincian baseline visual/interaksi berada pada `UI_BASELINE.md`; daftar kolom dan aturan migrasi berada pada `DATA_MAPPING.md` agar tidak mengulang semua isi PRD.

## Gaya, aset, dan file sumber

| Area | Temuan | Status | Bukti |
|---|---|---|---|
| Design token | Tailwind CSS 3; brand `#6ABCE2`, deep `#1F6F96`, tint `#E6F4FB`, soft `#BFE2F2`; ink `#1E293B`/`#475569`; surface `#F8FAFC`/`#F0F4F6`; sans Plus Jakarta Sans. | VERIFIED | `tailwind.config.ts`, `app/globals.css`, `app/layout.tsx` |
| Font display | Newsreader pada judul/editorial; Poppins weight 600 pada bagan Dewan; Plus Jakarta Sans pada sans utama. | VERIFIED | `lib/fonts.ts`, `app/page.tsx`, `components/DewanAmbalan.tsx`, `app/layout.tsx` |
| CSS | Global/Tailwind, CSS Module beranda/header, dan CSS khusus diagram, intro, animasi, interaksi. | VERIFIED | `app/globals.css`, `app/home.module.css`, `components/PageHeader.module.css`, `app/dewan.css`, `app/intro.css`, `app/animasi.css`, `app/interaktif.css` |
| Aset tersimpan | Logo, OG image, favicon, icon, Apple icon, foto anggota. | VERIFIED | `public/master/` |
| Referensi aset yang tidak tersedia | `lib/media.ts` mereferensikan `public/master/foto/hero-latar.jpg`, tetapi file tidak ada dalam snapshot. Home menyertakan kontur sebagai treatment/alternatif. | VERIFIED untuk path tidak ada; hasil visual runtime PARTIALLY VERIFIED | `lib/media.ts`, `app/page.tsx`, daftar `public/master/` |
| Berkas verifikasi | Google verification HTML tersedia. | VERIFIED | `public/googlec1efe5112585daf2.html` |

## Environment variables source yang terdeteksi

Nama berikut ditemukan pada kode. Nilai tidak dibaca atau disalin ke dokumen.

| Variable | Tujuan yang terlihat | Status | Bukti |
|---|---|---|---|
| `SUPABASE_URL` | Endpoint database/storage Supabase. | VERIFIED | `lib/supabase.ts`, `scripts/create-admin.ts` |
| `SUPABASE_SERVICE_ROLE_KEY` | Server-side Supabase client/admin test. | VERIFIED | `lib/supabase.ts`, `scripts/create-admin.ts`, `app/admin/dashboard/uji/actions.ts` |
| `AUTH_SECRET` | Signing JWT, keyed hash OTP, test auth. | VERIFIED | `lib/auth.ts`, `app/admin/dashboard/uji/actions.ts` |
| `GMAIL_USER`, `GMAIL_APP_PASSWORD` | Kredensial transport email OTP (nama saja). | VERIFIED | `lib/email.ts`, `app/admin/dashboard/uji/actions.ts` |
| `NEXT_PUBLIC_SITE_URL` | Basis URL canonical/site. | VERIFIED | `lib/site.ts`, `app/admin/dashboard/uji/actions.ts` |
| `NEXT_PUBLIC_GA_ID` | GA4 property ID. | VERIFIED | `components/Analytics.tsx`, `lib/analytics.ts` |
| Nilai env produksi / state konfigurasi | Tidak dievaluasi dalam audit dan tidak diperlukan pada dokumen ini. | UNVERIFIED | File env tidak diminta/dibaca |

## Catatan aturan source repository

File `.clinerules` mengarahkan penggunaan TypeScript/komponen fungsional/Tailwind, pengerjaan bertahap, larangan memasukkan secret ke client, penjelasan schema/RLS sebelum perubahan, dan menghindari dependency tambahan yang tidak perlu. Ini adalah pedoman repository source, bukan requirement produk tambahan atau izin mengubah scope PRD. **Status: VERIFIED** — `Web-Pramuka-SMKN-49/.clinerules`.

## Kondisi target Laravel pada snapshot

| Area target | Kondisi repository | Status |
|---|---|---|
| Laravel | `composer.json` meminta PHP `^8.3`, Laravel `^13.17`; `laravel/breeze` `^2.4` sebagai dev dependency. | VERIFIED |
| View | View bawaan `welcome`, dashboard, auth, profile, dan komponen Breeze. | VERIFIED |
| Routing | Route `/`, `/dashboard`, `/profile`, serta route auth standar Breeze. Belum ada route publik/admin Laskarmala. | VERIFIED |
| Database migration | Migration scaffold membuat `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` sesuai migration tersedia. Belum ada migration domain Laskarmala pada snapshot. | VERIFIED |
| Authentication | Scaffold memiliki route register, login, password reset, verifikasi email Breeze; belum ada OTP/role mapping source Laskarmala pada route target. | VERIFIED |
| Design system | Tailwind target memiliki Figtree bawaan Breeze, bukan token dan font lama; ini status scaffold, bukan persetujuan redesign. | VERIFIED |
| Hasil build Phase 00 | Laporan Phase 00 menyatakan `npm run build` berhasil. File laporan/log build tidak ditemukan dalam repository utama yang diperiksa, sehingga detail run tidak dapat diverifikasi ulang di sini. Catatan ini adalah hasil yang dilaporkan, bukan hasil build yang dijalankan pada audit dokumentasi ini. | PARTIALLY VERIFIED — klaim build berasal dari laporan Phase 00 yang dirujuk; artefak laporan/log tidak tersedia di repository |
| Audit kompatibilitas styling target | `package.json` dan lockfile mendeklarasikan Tailwind CSS 3.x serta `@tailwindcss/vite` 4.x; `vite.config.js` tidak memasang plugin tersebut dan `postcss.config.js` memakai plugin `tailwindcss`. Ini temuan audit dependency statis yang terpisah dari hasil `npm run build` Phase 00; bukan bukti build gagal dan bukan bukti visual parity. | PARTIALLY VERIFIED — `laskarmala-laravel/package.json`, `package-lock.json`, `vite.config.js`, `postcss.config.js` |
| Status implementasi | Commit disebut `phase 00 - laravel 13 foundation with breeze blade`; inventory ini tidak menyatakan porting fitur telah selesai. | VERIFIED |

## Belum dapat diverifikasi

| Item | Status | Alasan |
|---|---|---|
| Nilai row admin/OTP, role, lockout, dan state challenge | PENDING DATA-SAFE VALIDATION | Count admin 1 dan challenge 1 dilaporkan; row sensitif tidak diperiksa/ditampilkan. |
| Isi berita, Hacks, galeri | DILAPORKAN PROJECT LEADER; count 0 tiap tabel | Tidak ada row pada ekspor yang diringkas; data dinamis kosong pada snapshot ekspor ini. |
| File storage, object path dan URL media aktual | DILAPORKAN PROJECT LEADER; `storage.objects: 0`; konten asset lokal diperiksa terpisah | Tidak ada object Supabase pada ekspor yang diringkas; `hero-latar.jpg` masih dirujuk namun belum ada di snapshot. |
| Kecocokan schema live Supabase dengan `schema.sql` + `schema-v2.sql` | UNVERIFIED | Count data tidak membuktikan schema live identik dengan DDL repository. |
| Hash bcrypt row admin aktual diterima di alur login Laravel target | PARTIALLY VERIFIED untuk interoperabilitas algoritme sintetis; UNVERIFIED untuk row aktual/end-to-end | Nilai hash tidak dibuka; scaffold target belum memakai identifier username dan belum menerapkan OTP/lockout. |
| Konsistensi timezone target dengan PRD | NEEDS REVISION | `laskarmala-laravel/config/app.php` masih `UTC`; PRD §5.1 menetapkan `Asia/Jakarta`. Konversi lockout/timestamps belum boleh dianggap aman. |
| Nilai row role, `failed_attempts`, `locked_until`, UUID dan panjang source vs target | PENDING DATA-SAFE VALIDATION | Nilai row tidak tersedia dalam file ekspor pada workspace dan tidak ditampilkan; verifikasi privat diperlukan sebelum impor akun. |
| Tidak ada dependency Supabase internal di target | VERIFIED untuk scaffold saat ini; parity media belum selesai | Pencarian `laskarmala-laravel/app`, `config`, `routes`, `database` tidak menemukan Supabase references; implementasi local media manager belum ada. |
| Screenshot baseline pada breakpoint yang disepakati | UNVERIFIED | Belum ada rekaman visual/browser yang dimasukkan ke repository. |
| Event GA terkirim dan metadata hasil crawl | UNVERIFIED | Inspeksi source tidak membuktikan konfigurasi eksternal aktif. |
| Versi PHP Apache XAMPP | UNVERIFIED | Baru versi PHP CLI yang dikonfirmasi pemilik; versi Apache diperiksa terpisah. |
| Konten dan struktur field final form Gabung/Kontak | UNVERIFIED | Source lama tidak memuat form; hanya spesifikasi target PRD yang tersedia. |

## Risiko dan tindak lanjut

1. **High:** jangan menganggap scaffold target sebagai parity; route, auth Breeze dan Tailwind masih default dan belum mewakili requirement website. Login Breeze saat ini berbasis email; target wajib memakai username dan mempertahankan OTP/lockout sesuai PRD.
2. **High:** route berita source adalah `/galeri/{slug}`; jaga URL ini saat merancang route Laravel walaupun PRD menetapkan rute konseptual `/berita`.
3. **High:** fitur source auth + OTP dan Content Quality Checker perlu masuk ke cakupan porting; tidak boleh dianggap digantikan Breeze default. Session target harus 8 jam dan challenge legacy tidak diimpor; semua admin login ulang dan meminta OTP baru.
4. **High:** selaraskan dan verifikasi timezone target dengan PRD (`Asia/Jakarta`) sebelum memetakan `locked_until` dan timestamp yang merepresentasikan instant seperti `created_at`; `config/app.php` saat ini masih `UTC`. Pemetaan `berita.date` ke tengah malam mempertahankan tanggal kalender secara langsung tanpa timezone shift.
5. **Medium:** jangan membuat data sample seolah-olah data produksi. Fallback `BERITA` dan `HACKS` di source kosong.
6. **Medium:** form Gabung, form pesan, pengelolaan data formulir, album, dan ekspor adalah kebutuhan target PRD, bukan fitur yang ditemukan pada source lama.
7. **Medium:** gunakan ringkasan count terbaru sebagai baseline, lalu lakukan dry-run dan rekonsiliasi target; validasi nilai sensitif secara terbatas tanpa menuliskannya ke log/laporan.

Dokumen ini tidak mengubah scope PRD dan bukan persetujuan atas implementasi.
