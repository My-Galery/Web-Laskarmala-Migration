# Audit Sumber Konten Supabase dan Source Next.js

**Objek audit:** `Web-Pramuka-SMKN-49/` (source Next.js lama)  
**Jenis pemeriksaan:** read-only; source Next.js tidak diubah  
**Tanggal:** 13 Desember 2026  
**Status:** temuan kode terverifikasi; jumlah record mengacu pada ringkasan audit `data.sql` yang disampaikan Project Leader, bukan pemeriksaan ulang row dari dump.

## Ringkasan eksekutif

- Berita dan Hacks disiapkan untuk dibaca dari tabel Supabase `berita` dan `hacks`. Fallback statis tersedia sebagai array `BERITA` dan `HACKS`, tetapi kedua array itu kosong pada source yang diaudit.
- Galeri publik membaca tabel Supabase `galeri`. File foto yang diunggah disimpan di Supabase Storage bucket `galeri`; URL publiknya disimpan pada record galeri. Video menggunakan URL record dan diarahkan ke URL eksternal.
- Menurut ringkasan ekspor yang diberikan Project Leader, tabel konten berita, galeri, dan Hacks masing-masing kosong; bucket storage ada tetapi tidak memiliki object. Karena itu tidak ada record konten dinamis atau media storage lama yang dapat direkonstruksi dari dump tersebut. Empty state yang ditampilkan kode dapat direkonstruksi.
- Teks halaman, kategori, agenda, konfigurasi situs, struktur Dewan, dan beberapa aset permanen berada di source TypeScript/TSX atau `public/`, bukan file dataset JSON konten. Satu file foto anggota tersedia; `hero-latar.jpg` dirujuk tetapi tidak ada di folder aset source yang diperiksa.
- Jalur autentikasi admin memakai tabel aplikasi `admins` dan `otp_challenges` dengan mekanisme password + OTP yang diimplementasikan aplikasi. Dalam source yang diaudit tidak ditemukan pemanggilan Supabase Auth. Ringkasan dump menyebut satu record admin dan satu challenge, tetapi nilainya tidak dibaca atau ditampilkan dalam audit ini.
- `schema-v2.sql` menambahkan tabel `site_settings` (key/value), tetapi tidak ditemukan query source aplikasi yang membacanya atau menulisnya. Ringkasan ekspor menyatakan count 0.
- Count `storage.buckets`/`storage.objects` merujuk layanan internal Supabase; bukan instruksi atau rancangan untuk menyalin schema internal `storage.*` atau `auth.*` menjadi tabel Laravel/MySQL.
- Keputusan mapping Project Leader telah ditetapkan: `users.name` disalin dari `admins.username`; `berita.date` menjadi `published_at DATETIME` pukul `00:00:00` tanpa timezone shift; seluruh challenge OTP lama di-skip dan admin login ulang untuk menerima OTP baru.

### Ringkasan count yang dilaporkan Project Leader

| Relasi/layanan | Count | Status bukti |
|---|---:|---|
| `admins` | 1 | Dilaporkan; nilai akun tidak diperiksa atau ditampilkan. |
| `otp_challenges` | 1 | Dilaporkan; status, expiry, dan jumlah percobaan row tidak diperiksa. |
| `berita` | 0 | Dilaporkan; tidak ada row berita pada ekspor yang diringkas. |
| `galeri` | 0 | Dilaporkan; tidak ada row metadata media pada ekspor yang diringkas. |
| `hacks` | 0 | Dilaporkan; tidak ada row Hacks pada ekspor yang diringkas. |
| `site_settings` | 0 | Dilaporkan; definisi ada di `Web-Pramuka-SMKN-49/supabase/schema-v2.sql`; tidak ditemukan pemakaian runtime source. |
| `storage.buckets` | 1 | Dilaporkan; bucket terdaftar bukan record aplikasi yang diimpor ke MySQL. |
| `storage.objects` | 0 | Dilaporkan; tidak ada object Storage yang tersedia dari ringkasan ekspor ini. |

Angka di atas berasal dari informasi Project Leader. Isi SQL/row tidak dibuka; hash, OTP, token, alamat email admin dan credential tidak dibaca atau ditampilkan. Count juga tidak membuktikan schema live sama persis dengan DDL source.

Tidak ditemukan file `data.sql` pada repository migrasi atau folder Downloads yang diperiksa; count tersedia sebagai ringkasan dalam instruksi Project Leader. Variabel akses Supabase/PostgreSQL tidak tersedia pada environment audit (hanya keberadaan boolean diperiksa), sehingga pemeriksaan live belum dilakukan.

## Status dan batas bukti

| Pernyataan | Status | Dasar |
|---|---|---|
| Fungsi publik membaca berita/Hacks/galeri dari tabel Supabase | **VERIFIED** | Pemanggilan tabel pada `lib/content.ts`. |
| Fallback berita dan Hacks di source kosong | **VERIFIED** | `BERITA: Warta[] = []` dan `HACKS: Hack[] = []`. |
| Ringkasan jumlah record pada `data.sql` | **DILAPORKAN PROJECT LEADER; tidak diverifikasi ulang** | Jumlah tabel disalin dari konteks permintaan. File dump tidak dibuka agar hash/OTP/credential tidak terekspos. |
| Tidak ada pemanggilan Supabase Auth dalam source yang dicari | **VERIFIED untuk snapshot source ini** | Pencarian source `.ts`/`.tsx`; ditemukan query `admins` dan `otp_challenges`, tidak ditemukan API sign-in/get-user Supabase Auth. |
| Source menggunakan Supabase Storage API untuk galeri | **VERIFIED** | `app/admin/dashboard/actions.ts`, fungsi `uploadImage()`, `saveGaleri()`, `deleteItem()` memakai bucket `galeri`; layanan ini harus diganti local disk pada target, bukan alasan impor tabel internal `storage.*`. |
| Target scaffold memiliki dependency Supabase pada app/config/routes/database | **VERIFIED: tidak ditemukan pada area yang diperiksa** | Pencarian source Laravel di area tersebut tidak menemukan referensi Supabase; fitur galeri/media target belum diimplementasikan sehingga penggantian lokal belum dapat dinilai end-to-end. |
| Bcryptjs source interoperable dengan Laravel BcryptHasher | **PARTIALLY VERIFIED** | Probe sintetis dibuat dengan `bcryptjs`, diverifikasi Laravel `BcryptHasher` menghasilkan PASS; hash admin lama tidak dibaca/diuji dan login target belum memakai username/OTP/lockout PRD. |
| Timezone scaffold memenuhi PRD | **NEEDS REVISION** | `laskarmala-laravel/config/app.php` menetapkan `UTC`, sedangkan PRD §5.1 meminta `Asia/Jakarta`; konversi `timestamptz`→MySQL belum aman diverifikasi. |
| DDL lokal cocok dengan schema Supabase live | **UNVERIFIED** | DDL lokal dapat dibandingkan dengan PRD, tetapi tidak ada akses read-only live atau metadata schema/database di workspace. |
| Tidak ada record/table hidup di luar ekspor atau konfigurasi runtime | **UNVERIFIED** | Audit ini tidak mengakses project Supabase live dan tidak menjalankan aplikasi dengan environment produksi. |
| Konten publik yang ada pada snapshot source dapat direkonstruksi | **PARTIALLY VERIFIED** | Konten statis dan empty states ada di kode; dynamic records dan object storage menurut ringkasan ekspor kosong. Aset `hero-latar.jpg` yang dirujuk tidak tersedia di source snapshot. |

## 1. Sumber konten berita

### Sumber dan alur pembacaan

| Sumber | Jenis | Bukti kode |
|---|---|---|
| Tabel Supabase `berita` | Data dinamis utama | `lib/content.ts`, fungsi `getBerita()` melakukan `.from("berita").select("*")`, memetakan record ke `Warta`, dan mengurutkan tanggal terbaru. |
| Array `BERITA` | Fallback statis | `lib/berita-data.ts`, konstanta `BERITA` kosong; fungsi `getWarta()` dan `sortedBerita()` hanya bekerja atas array ini, bukan mengambil Supabase. |
| Tipe/kategori berita | Metadata statis, bukan konten berita | `lib/berita-data.ts`: `Warta`, `Block`, `WartaCategory`, `WARTA_CATEGORIES`; kategori mencakup Giat Latihan, Prestasi, Bakti Masyarakat, Ekspedisi Alam. |
| Halaman gabungan galeri dan berita | Renderer publik | `app/galeri/page.tsx`, fungsi `GaleriPage()` memanggil `getBerita()` dan `getGaleri()`; `app/galeri/BeritaClient.tsx`, komponen `BeritaClient()` merender daftar/filter/empty state. |
| Beranda | Renderer publik | `app/page.tsx`, fungsi `Home()` mengambil `getBerita()` dan menampilkan bagian Warta terbaru untuk data yang tersedia. |
| Detail berita | Renderer publik | `app/galeri/[slug]/page.tsx`, `generateStaticParams()`, `generateMetadata()`, dan `WartaDetail()` menggunakan `getWartaBySlug()`; slug yang tidak ditemukan berakhir di `notFound()`. |
| Kartu berita | Komponen publik | `components/WartaCard.tsx`, komponen `WartaCard()` menerima `Warta` dan membangun tautan ke `/galeri/{slug}`. |
| Pengelolaan berita | Admin, bukan fallback publik | `app/admin/dashboard/actions.ts`, action `saveBerita()`; `components/admin/Forms.tsx`, `BeritaForm()`; daftar/edit: `app/admin/dashboard/berita/page.tsx`, `app/admin/dashboard/berita/baru/page.tsx`, `app/admin/dashboard/berita/[id]/page.tsx`. |
| Validasi/konversi konten | Logic pendukung, bukan konten | `lib/content-check.ts` fungsi pemeriksa konten; `lib/admin-utils.ts` parser blok/teks dan slug. |

### Fallback berita saat Supabase kosong/tidak berhasil

`getBerita()` di `lib/content.ts` mengembalikan `BERITA` ketika database tidak dikonfigurasi, query error, atau query berhasil tetapi tidak menghasilkan record sementara fallback berisi data. Pada snapshot saat ini `BERITA` kosong, sehingga seluruh kondisi tersebut menghasilkan daftar kosong. `app/galeri/BeritaClient.tsx` menampilkan pesan bahwa berita/pengumuman akan tersedia setelah ditulis admin. Di beranda, daftar berita kosong berarti tidak ada item utama maupun berita samping yang dapat dirender; judul/struktur section tetap berasal dari JSX `app/page.tsx`.

### Bentuk record yang digunakan

Source membentuk `Warta` dengan `slug`, `title`, `excerpt`, `category`, `date`, `author`, `tags`, dan `content`. `content` terdiri dari block heading (`h2`), paragraf (`p`), atau daftar (`ul`). Ini adalah bentuk yang dipakai source; kesesuaian skema Supabase live tidak diuji ulang pada audit ini.

## 2. Sumber konten Hacks

| Sumber | Jenis | Bukti kode |
|---|---|---|
| Tabel Supabase `hacks` | Data dinamis utama | `lib/content.ts`, fungsi `getHacks()` membaca `.from("hacks").select("*")`, urut terbaru, lalu memetakan kategori, ringkasan, kata kunci, langkah, dan teks cepat. |
| Array `HACKS` | Fallback statis | `lib/hacks-data.ts`, konstanta `HACKS` kosong. Tidak ada daftar entri Hacks statis pada array ini. |
| Kategori Hacks | Metadata statis, bukan isi artikel | `lib/hacks-data.ts`, `HACK_CATEGORIES`: sandi/isyarat, tali-temali, navigasi darat, P3K/survival. |
| Halaman publik | Renderer dan interaksi | `app/hacks/page.tsx`, fungsi `HacksPage()` memanggil `getHacks()`; `app/hacks/HacksClient.tsx`, komponen `HacksClient()` menangani filter/pencarian, copy, print dan empty state. |
| Beranda | Ringkasan dinamis dan metadata statis | `app/page.tsx`, fungsi `Home()` memilih catatan harian dari array hasil `getHacks()`. Jika array kosong, `catatan` menjadi `null`; bagian “Catatan hari ini” bersyarat sehingga isi trik tidak dirender. `ISI` di file yang sama berisi empat tautan/topik statis buku saku, bukan entri tabel Hacks. |
| Pengelolaan Hacks | Admin, bukan data publik fallback | `app/admin/dashboard/actions.ts`, action `saveHack()`; `components/admin/Forms.tsx`, `HackForm()`; daftar/edit: `app/admin/dashboard/hacks/page.tsx`, `app/admin/dashboard/hacks/baru/page.tsx`, `app/admin/dashboard/hacks/[id]/page.tsx`. |

Jika database tidak dikonfigurasi atau query gagal, `getHacks()` mengembalikan `HACKS`; jika query sukses kosong dan fallback tidak berisi item, hasil tetap kosong. `HacksClient()` menampilkan empty state. Tidak ditemukan array, JSON konten Hacks berisi entri dalam source snapshot yang ditelusuri.

## 3. Data galeri dan URL/media

### Data galeri publik

| Sumber | Jenis | Bukti kode |
|---|---|---|
| Tabel Supabase `galeri` | Data dinamis utama | `lib/content.ts`, tipe `GaleriItem` dan fungsi `getGaleri()` membaca `id,title,type,url` dari tabel dan mengurutkannya dengan `created_at`. |
| URL record | Referensi media yang dirender | `app/galeri/page.tsx`, `GaleriPage()` merender foto melalui `<img src={it.url}>`; record bertipe video dirender sebagai tautan eksternal dengan target tab baru. URL konkret per media berada di record, bukan di source code. |
| Empty state | Fallback tampilan, bukan media | `app/galeri/page.tsx`: ketika `items.length === 0`, menampilkan “Belum ada dokumentasi” dan keterangan bahwa foto/video muncul setelah ditambahkan admin. `getGaleri()` mengembalikan `[]` bila DB tidak dikonfigurasi atau data query null/error. |
| Upload foto admin | Supabase Storage | `app/admin/dashboard/actions.ts`, fungsi `uploadImage()` mengunggah ke bucket `galeri` dan membentuk public URL; `saveGaleri()` menyimpan URL dan storage path ke record. Fungsi `deleteItem()` menghapus object terkait saat menghapus item galeri. |
| Form dan pengelolaan | Admin | `components/admin/Forms.tsx`, `GaleriForm()`; `app/admin/dashboard/galeri/page.tsx`, `GaleriAdmin()`; halaman baru/edit: `app/admin/dashboard/galeri/baru/page.tsx`, `app/admin/dashboard/galeri/[id]/page.tsx`. |
| Media master permanen | File statis lokal | `lib/media.ts`, konstanta `MASTER_MEDIA`, daftar `MASTER_ASSETS`, helper `isMasterMediaUrl()`; aset berada dalam `public/master/`. Admin UI menampilkan daftar master asset yang terpisah dari unggahan galeri. |

### Aset lokal yang ditemukan

- `public/master/logo.png`
- `public/master/og-share.jpg`
- `public/master/icons/apple-icon.png`
- `public/master/icons/favicon.ico`
- `public/master/icons/icon.png`
- `public/master/foto/anggota.jpeg`
- `public/master/foto/.gitkeep` (placeholder direktori; bukan gambar)

`lib/media.ts` juga merujuk `/master/foto/hero-latar.jpg`, tetapi file tersebut tidak ada pada daftar file aset source yang diperiksa. Ini adalah file referensi yang hilang dari snapshot, bukan bukti bahwa file tidak pernah ada di environment lain. Konten foto galeri admin tidak ditemukan sebagai file media dalam repository.

### Bukti ekspor yang disampaikan Project Leader

Ringkasan ekspor yang diberikan menyatakan `galeri: 0`, `storage.buckets: 1`, dan `storage.objects: 0`. Saya tidak membuka atau mencetak isi dump SQL. Berdasarkan ringkasan tersebut, bucket terdaftar tetapi tidak ada object Storage yang dapat diambil kembali dari ekspor; source lokal yang ditemukan juga tidak memuat file foto/video galeri unggahan. URL eksternal/konkret galeri tidak dapat direkonstruksi karena tidak ada record `galeri`.

## 4. Hardcoded, file data, JSON, dan sumber lain

- **Hardcoded di TypeScript/TSX:** kategori berita/Hacks, agenda beranda `TIMELINE`, label/intro/empty state, beberapa metadata dan teks halaman. Contoh: `lib/berita-data.ts`, `lib/hacks-data.ts`, `lib/home-data.ts`, `app/page.tsx`, `app/galeri/page.tsx`, `app/hacks/page.tsx`, `app/tentang/page.tsx`, `app/kontak/page.tsx`, `app/dewan/page.tsx`, `lib/site.ts`, `lib/dewan-data.ts`, dan `lib/logo-data.ts`.
- **Supabase PostgreSQL:** konten berita, Hacks, dan metadata galeri dibaca dari tabel masing-masing melalui `lib/content.ts`; operasi admin untuk membuat/mengubah konten berada pada `app/admin/dashboard/actions.ts`.
- **Supabase Storage:** foto upload memakai bucket `galeri`; public URL dibuat saat upload dan dimasukkan ke record galeri. Video menggunakan URL yang dimasukkan/tersimpan pada item.
- **JSON/CSV sebagai dataset konten:** tidak ditemukan file JSON/CSV konten berita, Hacks, atau galeri pada daftar file source. File JSON konfigurasi seperti `package.json`/`tsconfig.json` bukan sumber konten publik.
- **`site_settings`:** tidak ditemukan pembacaan atau penulisan tabel `site_settings` pada source `.ts`/`.tsx` yang ditelusuri. Ini tidak membuktikan tabel tersebut tidak digunakan oleh runtime lain di luar repository.
- **Fixture uji:** `lib/system-test-data.ts` menyediakan teks uji berita, sedangkan `app/admin/dashboard/uji/actions.ts` menguji siklus CRUD. Fixture tersebut adalah data sementara untuk uji admin, bukan fallback konten publik.

## 5. Rekonstruksi konten publik

**Kesimpulan: PARTIALLY VERIFIED — shell dan fallback publik dapat direkonstruksi dari source; konten dinamis aktual tidak tersedia sebagai record/media dalam ekspor yang diringkas.**

1. Teks statis, kategori, layout-backed content, agenda, label dan perilaku empty state tersedia di source, sehingga dapat dipetakan/dibangun ulang dari repository.
2. Array fallback berita/Hacks kosong dan ekspor dilaporkan mempunyai nol record untuk berita, Hacks, dan galeri. Maka tidak ada konten dinamis yang hilang dari kumpulan record itu menurut ringkasan ekspor; halaman kembali menampilkan fallback/empty state.
3. Detail berita dan Hacks tidak dapat direkonstruksi sebagai item karena tidak ada record atau entri fallback. Ini konsisten dengan jumlah nol pada ekspor, bukan bukti bahwa konten tersebut pernah ada lalu hilang.
4. Foto/video unggahan galeri dan URL-nya tidak dapat direkonstruksi dari source saja; ekspor dilaporkan tidak memiliki record galeri atau Storage object. Aset master lokal tetap dapat direkonstruksi kecuali referensi `hero-latar.jpg` yang file-nya tidak ada.
5. Kesimpulan tentang kesesuaian ekspor dengan project Supabase live tetap **UNVERIFIED** tanpa pemeriksaan live/manifest ekspor lengkap.

## 6. Autentikasi administrator

**Fakta terverifikasi dari source:**

- `lib/supabase.ts`, fungsi `db()` membuat server-side Supabase client untuk akses database. Source autentikasi mengkueri tabel aplikasi `admins`; tidak ditemukan pemanggilan Supabase Auth untuk login admin pada file TypeScript/TSX yang ditelusuri.
- `app/admin/actions.ts`: `loginAction()` memeriksa username dan password terhadap record `admins`, menerapkan lockout setelah percobaan gagal, membuat challenge OTP pada tabel `otp_challenges`, dan mengirim OTP melalui `sendOtpEmail()`; `resendOtpAction()` mengganti challenge; `verifyOtpAction()` memvalidasi challenge dan membentuk sesi; `logoutAction()` menghapus cookie sesi.
- `lib/auth.ts`: `sign()`/`verify()` menangani token sesi bertanda tangan, `setCookie()` mengatur cookie `httpOnly` dan `sameSite: "strict"`, `requireAdmin()` memvalidasi sesi lalu memuat ulang role dari `admins` pada setiap halaman/action terlindungi.
- Route dashboard dan seluruh server action admin menggunakan `requireAdmin()`/pemeriksaan role sebagai gate, antara lain pada `app/admin/dashboard/layout.tsx` dan `app/admin/dashboard/actions.ts`.
- `scripts/create-admin.ts` serta action `addAdmin()` di `app/admin/dashboard/actions.ts` membuat entri ke tabel `admins` melalui database, bukan Supabase Auth.
- Source galeri legacy memakai Supabase Storage SDK untuk upload/delete foto dan membuat URL publik. Migrasi target harus mengganti layanan ini dengan file storage lokal Laravel sebagaimana PRD §8.5; target final tidak boleh membutuhkan Supabase Storage.

**Keputusan cutover Project Leader:** seluruh row `otp_challenges` legacy tidak diimpor, apa pun status row-nya. Tabel target tetap dibuat untuk challenge baru; semua admin autentikasi ulang dan meminta OTP baru setelah cutover.

**Ringkasan data dari Project Leader:** ekspor berisi 1 record `admins` dan 1 record `otp_challenges`. Ini adalah jumlah yang dilaporkan, bukan hasil inspeksi nilai row. Tidak ada nilai hash, kode OTP, token, email, password, atau credential yang dicantumkan di laporan ini.

## 7. Risiko dan pekerjaan lanjutan

| Prioritas | Temuan/risiko | Tindakan yang disarankan |
|---|---|---|
| **High** | Folder Storage memiliki bucket tetapi ekspor dilaporkan berisi nol object; source tidak menyimpan galeri unggahan. Jika ada media yang diharapkan dari website live, belum ada bukti file tersebut termasuk dalam ekspor. | Cocokkan daftar object bucket dan URL/storage path dari backup yang sah sebelum migrasi media. Tidak ada file yang dapat dipulihkan dari repository untuk menggantikan object tersebut. |
| **High** | `hero-latar.jpg` dirujuk oleh konfigurasi beranda tetapi tidak ada dalam source snapshot yang diperiksa. | Minta aset asli dari pemilik/backup sebelum menetapkan perilaku atau penggantinya; jangan mengganti dengan visual baru tanpa persetujuan. |
| **Medium** | Data berita dan Hacks tidak memiliki entri fallback di source; bila DB target belum diisi, UI akan berada pada empty state. | Pertahankan fallback/empty behavior yang terlihat dan siapkan import hanya dari data terverifikasi. Jangan mengarang artikel atau Hacks. |
| **Medium** | URL video galeri disimpan sebagai URL record dan dibuka secara eksternal; nilai URL tidak dapat diketahui tanpa row data. | Pastikan mapping kolom URL dan tipe media sesuai skema ekspor/database target setelah file skema lengkap diverifikasi. |
| **High** | Autentikasi legacy dibangun di atas tabel aplikasi admin + OTP, bukan Supabase Auth; migrasi dapat kehilangan mekanisme lockout/OTP/sesi bila hanya menyalin identitas admin. | Perlakukan alur ini sebagai persyaratan migrasi tersendiri; jangan sederhanakan autentikasi. Audit keamanan target harus membandingkan setiap kontrol di atas sebelum persetujuan. |
| **High** | Laravel scaffold saat ini login dengan email dan belum mengimplementasikan username + OTP + lockout atau seluruh kolom domain user. | Jangan mulai penerimaan hash/admin cutover sebelum custom login flow target memenuhi PRD dan diuji end-to-end. |
| **High** | Live schema Supabase dan hash admin aktual belum dapat dibandingkan/dicoba dari bukti yang tersedia. | Minta metadata schema ekspor yang aman atau akses read-only terkontrol; uji autentikasi aktual oleh pemilik tanpa merekam atau menampilkan hash/password/email. |
| **High** | Konfigurasi timezone Laravel scaffold (`UTC`) tidak sesuai PRD (`Asia/Jakarta`), yang dapat menggeser makna waktu lockout/timestamp jika konversi dilakukan sekarang. | Selaraskan konfigurasi target dan zona waktu koneksi MySQL sesuai PRD sebelum impor; periksa konversi dengan fixture sintetis. |
| **Low** | Tabel `site_settings` dilaporkan kosong dan tidak ditemukan dipakai oleh source. | Jangan menganggap table tersebut sumber konten; validasi tujuan tabel dari schema/migrasi jika tetap akan dipetakan. |

## Daftar file sumber utama

Semua path berikut relatif terhadap `Web-Pramuka-SMKN-49/`.

```text
lib/content.ts
lib/berita-data.ts
lib/hacks-data.ts
lib/media.ts
lib/home-data.ts
lib/site.ts
lib/dewan-data.ts
lib/logo-data.ts
lib/supabase.ts
lib/auth.ts
lib/admin-utils.ts
lib/system-test-data.ts
lib/content-check.ts
app/page.tsx
app/galeri/page.tsx
app/galeri/BeritaClient.tsx
app/galeri/[slug]/page.tsx
app/hacks/page.tsx
app/hacks/HacksClient.tsx
components/WartaCard.tsx
app/admin/actions.ts
app/admin/dashboard/actions.ts
app/admin/dashboard/berita/page.tsx
app/admin/dashboard/berita/baru/page.tsx
app/admin/dashboard/berita/[id]/page.tsx
app/admin/dashboard/hacks/page.tsx
app/admin/dashboard/hacks/baru/page.tsx
app/admin/dashboard/hacks/[id]/page.tsx
app/admin/dashboard/galeri/page.tsx
app/admin/dashboard/galeri/baru/page.tsx
app/admin/dashboard/galeri/[id]/page.tsx
components/admin/Forms.tsx
scripts/create-admin.ts
public/master/...
```

**Tidak diinspeksi:** nilai rahasia pada dump SQL, environment files, credential SMTP, nilai hash/password/OTP/token, serta project Supabase live. Source hanya dibaca untuk pemeriksaan ini.
