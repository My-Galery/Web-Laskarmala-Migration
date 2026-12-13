# Data Mapping — Supabase/PostgreSQL ke Laravel/MySQL

**Acuan target:** PRD v1.1, Bagian 5 dan 12.  
**Acuan source:** source Next.js dan `Web-Pramuka-SMKN-49/supabase/schema.sql`, ditambah `schema-v2.sql` untuk definisi `site_settings`.

**Acuan persyaratan lokal:** PRD v1.1 tersedia di `C:\Users\hp\Downloads\PRD_Migrasi_Ambalan_Laskarmala_Laravel13_MySQL.md`; PRD tidak berada di repository utama.
**Status data:** ringkasan audit ekspor terbaru telah disampaikan Project Leader. Nilai row tidak dibuka/ditampilkan dalam audit dokumentasi ini; count di bawah diberi label sebagai laporan, bukan pemeriksaan independen terhadap isi SQL.

## Status bukti

- **VERIFIED** — schema/field/transformasi tampak langsung pada DDL atau kode yang dirujuk.
- **PARTIALLY VERIFIED** — bentuk data terlihat, tetapi nilai/database live atau aturan bisnis aktual belum dapat dipastikan.
- **UNVERIFIED** — belum ada bukti sumber yang cukup.
- **PENDING DATA-SAFE VALIDATION** — ekspor/count telah dilaporkan, tetapi row-level validation, perbandingan field, UUID, file media, dan rekonsiliasi sumber-target belum dilakukan.

Status count yang dilaporkan tidak membuktikan seluruh field atau kesamaan schema live. Data yang tidak diperlukan untuk ditampilkan (password/hash, email admin, OTP, token, credential) tetap tidak dibuka untuk audit ini.

## Ringkasan tabel sumber

`supabase/schema.sql` mendefinisikan lima tabel aplikasi: `admins`, `otp_challenges`, `berita`, `hacks`, `galeri`. Semuanya memakai UUID pada primary key; `otp_challenges.admin_id` adalah UUID FK ke `admins.id` dengan cascade delete. `schema-v2.sql` menambahkan `site_settings` dengan key/value teks, tanpa UUID. Source mengaktifkan RLS pada tabel aplikasi. DDL juga mendaftarkan bucket Storage `galeri` sebagai public-read; objek Storage adalah layanan internal Supabase, bukan tabel aplikasi yang dipetakan ke MySQL. **VERIFIED** — file schema source lokal dan kode pada `lib/supabase.ts`, `lib/content.ts`, `app/admin/dashboard/actions.ts`.

### Ringkasan count ekspor yang dilaporkan

| Sumber | Count dilaporkan | Batas verifikasi |
|---|---:|---|
| `admins` | 1 | Count dari ringkasan Project Leader; nilai field akun tidak ditinjau. |
| `otp_challenges` | 1 | Count dari ringkasan; status used/expiry/attempts tidak diperiksa dan challenge lama tidak boleh dipakai untuk sesi target. |
| `berita` | 0 | Tidak ada row konten untuk diimpor menurut ringkasan. |
| `hacks` | 0 | Tidak ada row konten untuk diimpor menurut ringkasan. |
| `galeri` | 0 | Tidak ada row media/URL untuk diimpor menurut ringkasan. |
| `site_settings` | 0 | Tabel didefinisikan pada `schema-v2.sql`; tidak ditemukan dipakai oleh source aplikasi. |
| `storage.buckets` | 1 | Keberadaan bucket tidak membuat tabel target Laravel. |
| `storage.objects` | 0 | Tidak ada object lama yang dapat disimpulkan dari count; aset statis repository dinilai terpisah. |

Count di atas belum direkonsiliasi dengan target MySQL dan bukan bukti bahwa row field sensitif telah diperiksa.

| Tabel source | Peran | Status |
|---|---|---|
| `admins` | Akun owner/admin, password bcrypt, email/telepon dan lockout. | VERIFIED struktur; count 1 dilaporkan; nilai field pribadi tidak dibuka |
| `otp_challenges` | Challenge OTP login yang terikat ke admin. | VERIFIED struktur; count 1 dilaporkan; field state tidak dibuka; seluruh challenge lama di-skip sesuai keputusan cutover final |
| `berita` | Berita, tag, tanggal, author dan block content JSONB. | VERIFIED struktur/shape; count 0 dilaporkan |
| `hacks` | Materi Hacks dengan keywords/steps array dan `quick`. | VERIFIED struktur/shape; count 0 dilaporkan |
| `galeri` | Item foto/video dengan URL/path storage. | VERIFIED struktur/pemakaian; count 0 dilaporkan; object Storage 0 dilaporkan |
| `site_settings` | Key/value tambahan pada `schema-v2.sql`; tidak ditemukan akses runtime source. | VERIFIED struktur; count 0 dilaporkan; bukan data migrasi tanpa kebutuhan PRD |

## Pemetaan tabel

### `admins` → target `users`

| Field source | Field target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid` CHAR(36); target `id` BIGINT UNSIGNED AUTO_INCREMENT | Simpan UUID sumber pada `legacy_uuid` unik; relasi aplikasi target memakai PK integer baru. Struktur target VERIFIED dari PRD §5.1–5.2; UUID akun tidak ditinjau. |
| `username TEXT` | `username VARCHAR(60)` dan `name VARCHAR(120)` | Pertahankan username persis; isi target `users.name` dengan nilai `admins.username` sesuai keputusan Project Leader. Jangan membentuk nama dari email atau sumber lain. Validasi batas tanpa truncate; nilai tidak dibuka. |
| `password_hash TEXT` | `password VARCHAR(255)` | Source memverifikasi bcrypt; salin hash bcrypt apa adanya, jangan plaintext atau reset tanpa keputusan. Interoperabilitas algoritme bcryptjs→Laravel BcryptHasher diuji memakai probe sintetis dan lulus; nilai hash admin lama tidak dibuka atau diuji. |
| `email TEXT` | `email VARCHAR(191)` | Pertahankan; unique di source dan target. Nilai tidak dibuka. |
| `phone TEXT NULL` | `phone VARCHAR(30) NULL` | Pertahankan null/isi; validasi panjang tanpa truncate. Nilai tidak dibuka. |
| `role TEXT` | `role VARCHAR(20)` | Pertahankan nilai source (`owner`/`admin` sesuai source contract); nilai row aktual tidak dibuka. Uji otorisasi role setelah migrasi. |
| `failed_attempts INT` | `failed_attempts SMALLINT UNSIGNED` | Pertahankan nilai; validasi rentang non-negatif sebelum insert, jangan cast/truncate diam-diam. Source code membatasi percobaan dan mereset counter saat lock; row aktual tidak diperiksa. |
| `locked_until` `timestamptz` | `DATETIME NULL` | Konversikan instant sumber ke wall time `Asia/Jakarta` untuk disimpan di DATETIME; Laravel app timezone harus `Asia/Jakarta` agar momen expiry tidak bergeser. **Konflik terverifikasi:** scaffold `config/app.php` masih `UTC`, jadi konversi belum boleh dijalankan sampai config target diselaraskan dengan PRD §5.1. Nilai row tidak dibuka. |
| `created_at` `timestamptz` | target `TIMESTAMP NULL` | Perlakukan sebagai instant; konversi melalui timezone koneksi MySQL yang konsisten (mis. UTC) dan tampilkan sesuai app timezone PRD `Asia/Jakarta`. Konfigurasi target saat ini belum sesuai, sehingga runtime conversion belum tervalidasi. Timestamp row tidak dibuka. |
| — tidak ada kolom source — | `is_active`, `last_login_at`, `email_verified_at`, `remember_token`, `updated_at` | `is_active` mengikuti default PRD; `last_login_at`, `email_verified_at`, `remember_token`, `updated_at` tidak punya padanan langsung. Jangan mengisi nilai audit/aktivasi yang tidak ada di source selain default yang ditentukan PRD. |

**Bukti:** `Web-Pramuka-SMKN-49/supabase/schema.sql`; `lib/auth.ts`; `app/admin/actions.ts`; `app/admin/dashboard/actions.ts`; `scripts/create-admin.ts`; PRD §5.2. Target scaffold `laskarmala-laravel/database/migrations/0001_01_01_000000_create_users_table.php` belum memiliki kolom domain PRD.

### `otp_challenges` → target `otp_challenges`

| Field source | Field target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid CHAR(36)`; target PK BIGINT UNSIGNED | Bentuk UUID sumber cocok dengan CHAR(36) target untuk rekonsiliasi; PK MySQL tetap integer. Mapping struktur VERIFIED; nilai UUID tidak dibuka. Row legacy tidak diimpor. |
| `admin_id` UUID | `user_id BIGINT UNSIGNED` FK `users.id` | Jika tabel diisi dengan challenge baru, FK mengacu ke PK integer admin yang dibuat dari mapping `admins.id` UUID → `users.id`; aturan PRD `ON DELETE CASCADE`. Challenge lama tidak diimpor. |
| `code_hash TEXT` | `code_hash VARCHAR(255)` | Struktur target tetap disiapkan untuk hash OTP baru. Nilai challenge legacy tidak dipindahkan; target memakai mekanisme key/verification baru sesuai PRD. |
| `expires_at timestamptz NOT NULL` | `expires_at DATETIME NOT NULL` | Untuk challenge baru, simpan expiry sesuai timezone aplikasi; tidak ada konversi row legacy karena challenge lama tidak diimpor. |
| `attempts INT NOT NULL` | `attempts TINYINT UNSIGNED NOT NULL` | Field target tetap untuk penghitung percobaan challenge baru; tidak ada row legacy yang dicast. |
| `used boolean NOT NULL` | `used_at DATETIME NULL` | Skema target PRD merekam waktu pemakaian untuk challenge baru. Source hanya menyimpan boolean sehingga waktu historis tidak dapat dipetakan; tidak relevan untuk impor karena seluruh challenge lama di-skip. |
| `created_at timestamptz NOT NULL` | `created_at TIMESTAMP NULL` | Waktu challenge baru dikelola Laravel; row legacy tidak dipindahkan. |
| — tidak ada — | `purpose`, `updated_at` | Kolom target PRD tanpa padanan source; `purpose=admin_login` mengikuti default PRD untuk challenge baru. |

**Keputusan cutover Project Leader:** jangan mengimpor satu pun row `otp_challenges` lama, tanpa memeriksa state row. Setelah cutover setiap admin melakukan login ulang dan meminta OTP baru. Struktur tabel target `otp_challenges` tetap dibuat sesuai PRD §5.4 (PK integer, UUID legacy nullable untuk jejak historis bila dibutuhkan, FK `user_id`, digest OTP, expiry, attempts, used timestamp, purpose, timestamps). Challenge baru dibuat Laravel dan `legacy_uuid` dibiarkan null. **Keputusan: FINAL.**

### `berita` → target `berita` + `categories`

| Field source | Field/relasi target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid CHAR(36)`; target `id BIGINT UNSIGNED` | Simpan UUID sumber sebagai unique legacy key; target PK tetap integer. Count `berita: 0` dilaporkan sehingga tidak ada UUID berita untuk diimpor saat ini. |
| `slug` TEXT | `slug VARCHAR(220)` | Pertahankan persis dan unique; validasi panjang source sebelum insert tanpa truncate. Source detail memakai `/galeri/{slug}`. Tidak ada row berita menurut count laporan. |
| `title` TEXT | `title VARCHAR(220)` | Pertahankan persis; validasi batas target 220 tanpa truncate. Tidak ada row untuk cek panjang. |
| `excerpt` TEXT | `excerpt VARCHAR(500)` | Pertahankan persis; validasi batas target 500 tanpa truncate. Tidak ada row untuk cek panjang. |
| `category` TEXT | `categories(type=berita).name`, relasi `category_id`, dan `category_label VARCHAR(100)` | Bentuk kategori dari nilai unik dan simpan label asli; tanpa row saat ini, tidak ada category value source yang harus di-seed. Jangan normalkan label. |
| `date DATE` | `published_at DATETIME NULL` | Tambahkan waktu `00:00:00` pada tanggal kalender source. Jangan mengonversi melalui UTC atau melakukan timezone shift; tanggal kalender harus identik. **Keputusan Project Leader: FINAL.** Konversi ini mempertahankan komponen tanggal secara langsung; konfigurasi timezone target tetap harus diselaraskan ke `Asia/Jakarta` sesuai PRD untuk perilaku waktu aplikasi secara umum. |
| `author` TEXT | `author_name VARCHAR(120)` | Salin string apa adanya; validasi batas target dan jangan truncate. |
| `tags TEXT[]` | `tags JSON` array string | Konversi array PostgreSQL ke JSON MySQL dengan urutan/isi dipertahankan. Count berita 0 dilaporkan; tidak ada array row untuk validasi. |
| `content JSONB` | `content JSON` | Pertahankan block (`h2{text}`, `p{text}`, `ul{items[]}`); jangan flatten ke HTML/teks. Shape diverifikasi pada source type/renderer; tak ada record untuk menguji varian data. |
| `created_at timestamptz` | `created_at TIMESTAMP NULL` | Konversi timezone eksplisit bila ada row. |
| — tidak ada — | `status`, `cover_image_path`, `cover_image_alt`, `seo_title`, `meta_description`, `updated_at` | Field target tambahan tanpa padanan. Ikuti default/aturan PRD atau keputusan terpisah; jangan mengarang cover/SEO. `status` tidak ada pada schema source. |

**Bukti:** `Web-Pramuka-SMKN-49/supabase/schema.sql`; `lib/berita-data.ts`; `lib/content.ts`; `app/admin/dashboard/actions.ts`; `app/galeri/BeritaClient.tsx`; `app/galeri/[slug]/page.tsx`.

### `hacks` → target `hacks` + `categories`

| Field source | Field/relasi target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid CHAR(36)`; target `id BIGINT UNSIGNED` | UUID disimpan sebagai legacy key, PK target integer; count Hacks 0 dilaporkan. |
| `slug` TEXT | `slug VARCHAR(220)` | Pertahankan untuk anchor `/hacks#{slug}`; validasi panjang tanpa truncate. Tidak ada row untuk dicek. |
| `title` TEXT | `title VARCHAR(220)` | Pertahankan persis dengan validasi batas target; tidak ada row untuk dicek. |
| `category TEXT` | `categories(type=hacks).name`, `category_id`, `category_label VARCHAR(100)` | Pertahankan label sumber. Source code mengenal kategori sandi/tali/navigasi/p3k, tetapi count 0 berarti tidak ada value record yang harus di-seed saat ini. |
| `summary TEXT` | `summary VARCHAR(600)` | Validasi panjang target tanpa truncate; tidak ada row untuk cek. |
| `keywords TEXT[]` | `keywords JSON` array string | Konversi PostgreSQL array ke JSON menjaga item/urutan. Count 0 dilaporkan. |
| `steps TEXT[]` | `steps JSON` array string | Konversi PostgreSQL array ke JSON menjaga item/urutan. Count 0 dilaporkan. |
| `quick TEXT` | `quick TEXT` | Pertahankan isi karena digunakan untuk copy-to-clipboard. Count 0 dilaporkan. |
| `created_at timestamptz` | `created_at TIMESTAMP NULL` | Konversi timezone eksplisit bila ada row. |
| — tidak ada — | `status`, `sort_order`, `cover_image_path`, `updated_at` | Field target tanpa padanan; ikuti aturan PRD/default yang disetujui. Jangan mengarang status/order/asset. |

**Bukti:** `Web-Pramuka-SMKN-49/supabase/schema.sql`; `lib/hacks-data.ts`; `lib/content.ts`; `app/hacks/HacksClient.tsx`; `app/admin/dashboard/actions.ts`.

### `galeri` → target `galeri` dan `gallery_albums`

| Field source | Field/relasi target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid CHAR(36)`; target PK BIGINT UNSIGNED | Simpan UUID untuk rekonsiliasi row dan media; count `galeri: 0` dilaporkan. |
| `title TEXT` | `title VARCHAR(220)` | Pertahankan persis dan validasi batas target tanpa truncate. Tidak ada row untuk cek panjang. UI memakai title sebagai alt/caption. |
| `type TEXT` (`foto`/`video`) | `type VARCHAR(10)` | Schema PostgreSQL tidak mendeklarasikan ENUM/CHECK; form source hanya menawarkan dua jenis tersebut. Target perlu validasi dua nilai sesuai PRD; tidak ada row galeri untuk cek. |
| `url TEXT` | Foto: `legacy_url` sementara lalu `file_path`; video: `external_url VARCHAR(1000)` | Untuk foto, download object hanya jika object benar-benar ada; video eksternal tetap URL. Validasi panjang URL target tanpa truncate. Count galeri 0 dilaporkan, sehingga tidak ada URL yang dapat dipetakan sekarang. |
| `storage_path TEXT NULL` | log pemetaan dan `file_path` lokal | Bukan path lokal. Unduh dan cocokkan ke `legacy_uuid` hanya bila ada record/object. Count `storage.objects: 0` dilaporkan; tidak ada object lama yang tersedia untuk langkah ini. |
| `created_at timestamptz` | `created_at TIMESTAMP NULL` | Pertahankan waktu dengan konversi timezone eksplisit bila ada row. |
| — tidak ada — | `album_id` | Source tidak memiliki tabel/field album. Album adalah kebutuhan target baru; hubungan item ke album tidak dapat diturunkan dari schema yang ada. Jangan mengelompokkan berdasarkan dugaan. PARTIALLY VERIFIED; keputusan/pemetaan album UNVERIFIED. |
| — tidak ada — | `alt_text`, `caption`, `sort_order`, `updated_at` | Field target tambahan. Title dipakai alt di source UI, tetapi bukan bukti adanya field alt/caption tersendiri. Isi tambahan perlu aturan PRD/keputusan, tanpa mengarang. VERIFIED sebagai beda schema. |

PRD §5.8 menjelaskan `gallery_albums` sebagai tabel target tambahan untuk grouping, bukan tabel source. **Tidak ada transformasi otomatis album yang dapat dibuktikan dari source. Status: VERIFIED untuk tidak adanya entitas album dalam DDL source; UNVERIFIED untuk assignment album target.**

**Bukti:** `Web-Pramuka-SMKN-49/supabase/schema.sql`; `lib/content.ts`; `app/galeri/page.tsx`; `app/admin/dashboard/actions.ts`; PRD §5.8–5.9 dan §8.5.

## Persyaratan autentikasi yang wajib dipertahankan

Pemetaan database tidak boleh mengurangi alur keamanan legacy. PRD §2.3 dan §7.2 mewajibkan login username + password bcrypt, lockout setelah 5 kegagalan selama 15 menit, OTP 6 digit lewat email (5 menit, maksimal 5 percobaan), hanya menyimpan bentuk hash/HMAC OTP, resend yang membatalkan challenge sebelumnya, pending state terpisah, serta sesi authenticated 8 jam dengan cookie HttpOnly dan SameSite Strict. Role `owner`/`admin`, pengecekan server-side untuk dashboard dan setiap write action juga tetap wajib.

Source `app/admin/actions.ts` mengautentikasi terhadap tabel aplikasi `admins` dan challenge `otp_challenges`; `lib/auth.ts` memakai sesi aplikasi bertanda tangan dan me-resolve kembali admin. Audit source tidak menemukan pemanggilan Supabase Auth. Source galeri memakai Supabase Storage API untuk bucket `galeri`, tetapi tidak ada pemetaan langsung tabel internal `storage.*`; Laravel target wajib menggantinya dengan local public disk sesuai PRD dan tidak boleh bergantung pada Supabase saat runtime. Sesi dan seluruh challenge legacy tidak dipindahkan; semua admin login ulang dan meminta OTP baru setelah cutover. Jangan menampilkan nilai credential/hash.

## Kebutuhan target tanpa tabel/field sumber langsung

| Kebutuhan target PRD | Source yang diperiksa | Pemetaan/status |
|---|---|---|
| `categories` | Source memakai string `category` langsung pada `berita`/`hacks`, bukan tabel kategori. | Buat relasi kategori mengikuti PRD, pertahankan `category_label`; count kedua tabel konten 0 dilaporkan, sehingga tidak ada label record legacy yang tersedia untuk dibuat. |
| `site_settings` | Tabel key/value hanya dideklarasikan oleh `schema-v2.sql`; tidak ditemukan query aplikasi. | Count 0 dilaporkan. Tidak ada mapping target dalam PRD/source use case yang terverifikasi; jangan impor atau membuat target table hanya karena tabel ini ada di schema source. |
| `join_applications` | Tidak ditemukan tabel, route, form, atau action pendaftaran di source lama. | Fitur/data target baru menurut PRD. Field opsional pada PRD perlu diselaraskan dengan field formulir yang disetujui; jangan migrasikan data yang tidak ada. VERIFIED untuk absennya source; UNVERIFIED field final jika belum disetujui. |
| `contact_messages` | Tidak ditemukan tabel atau form/action pesan; `/kontak` hanya menampilkan kanal kontak dan peta. | Fitur/data target baru menurut PRD. Tidak ada row legacy yang bisa dipetakan dari schema yang diperiksa. VERIFIED untuk absennya source; UNVERIFIED field final bila belum diputuskan. |
| CSV export | Tidak ada modul export pendaftar/pesan pada source. | Fitur target PRD; bukan bagian transfer data lama. Netralisasi CSV formula harus diuji sesuai PRD. VERIFIED untuk requirement PRD/source gap. |
| Laravel standard tables | Target scaffold sudah memiliki migration `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` (migrations tersedia). | Tabel runtime target, bukan data transfer legacy. Pilih yang dipakai sesuai config target; jangan menganggap `users` scaffold sudah cocok untuk mapping admin tanpa perubahan schema PRD. VERIFIED — folder migration target. |

## Media statis/master di luar database

`public/master/` memiliki logo, OG, icons, dan `foto/anggota.jpeg`. `lib/media.ts` juga mereferensikan `foto/hero-latar.jpg` yang tidak ada di snapshot. Asset master dipertahankan sebagai file statis source; bukan row `galeri`. **VERIFIED** untuk manifest/disk. Ekspor dilaporkan berisi nol record galeri dan nol storage object; URL/file media lama tidak tersedia pada ringkasan ekspor.

## Skema Supabase internal dan layanan yang tidak dibawa ke runtime target

- Jangan membuat tabel MySQL atau importer untuk `auth.*` atau `storage.*` internal Supabase. Tidak ada rencana pemindahan langsung tabel internal tersebut dalam PRD atau mapping ini.
- `storage.buckets: 1` dan `storage.objects: 0` adalah count layanan Supabase yang dilaporkan, bukan entitas aplikasi untuk disalin ke MySQL. Hanya bila kemudian ditemukan object media yang memang dibutuhkan, pindahkan file ke Laravel public disk dan catat path-nya pada record aplikasi `galeri` sesuai PRD §8.5; jangan menyalin metadata internal Storage sebagai tabel.
- `admins` tetap dipetakan ke `users`, bukan ke `auth.users`. `otp_challenges` tetap tabel domain target dengan FK ke `users.id` sebagaimana PRD §5.4; semua challenge legacy tidak diimpor.

## Aturan impor dan integritas

1. Bangun mapping tabel `legacy_uuid` → PK integer target sebelum impor child record; khusus OTP gunakan `admin_id` UUID untuk resolve `user_id`.
2. Import berita/Hacks JSON/array dengan encoding UTF-8 dan menjaga semua isi serta urutan list. Jangan flatten block berita.
3. Pertahankan slug berita karena URL aktual ialah `/galeri/{slug}`; URL target/alias harus memenuhi aturan kompatibilitas PRD.
4. Pindahkan foto ke local storage sesuai PRD; pertahankan mapping UUID → path dan simpan laporan untuk file gagal. Video eksternal tetap URL.
5. Jadikan importer idempotent dengan `legacy_uuid` unik; ulangi dry-run dan pastikan tidak menggandakan row.
6. Rekonsiliasi jumlah per tabel, field sampel, timestamp, slug, block, array dan file sebelum menerima fase data.
7. Jangan hapus sumber Supabase atau object sampai validasi dan backup/cutover yang ditetapkan PRD selesai.

Langkah ini merangkum aturan PRD §12; bukan bukti bahwa impor telah dilakukan.

## Status validasi mapping dan data

| Data/bukti | Status | Validasi setelah tersedia |
|---|---|---|
| Struktur dan tipe mapping source→target vs DDL lokal/PRD | VERIFIED secara statis | Dibandingkan dengan `supabase/schema.sql`, `schema-v2.sql`, dan PRD §5/§12; batas source `TEXT` ke target `VARCHAR` dicatat. Record kosong tidak memberi sampel nilai. |
| Count table source vs target | PARTIALLY VERIFIED | Count source dari laporan Project Leader; target belum memiliki tabel domain/import sehingga belum ada rekonsiliasi target. |
| `admins.username` → `users.username` dan `users.name` | VERIFIED sebagai keputusan mapping; row-level value tidak diperiksa | `users.name` disalin persis dari `admins.username`; validasi panjang di importer tanpa truncate. |
| UUID `admins.id`/konten → `legacy_uuid`; OTP FK ke `users.id` | VERIFIED secara struktur | UUID sumber tidak disamakan dengan PK integer target. Nilai UUID/relasi aktual belum diuji karena dump row tidak tersedia di workspace. |
| Role, `failed_attempts`, `locked_until` | VERIFIED untuk bentuk mapping; nilai row UNVERIFIED; waktu target berkonflik saat ini | Role dipertahankan. Count `int`→`SMALLINT UNSIGNED` wajib divalidasi non-negatif/rentang. `timestamptz`→`DATETIME` harus dikonversi ke Asia/Jakarta tanpa menggeser instant. Laravel `config/app.php` sekarang UTC, berlawanan dengan PRD §5.1 `Asia/Jakarta`; perbaiki/konfirmasi konfigurasi di fase implementasi sebelum migrasi. Nilai row tidak dibuka. |
| Bcryptjs source → Laravel BcryptHasher | PARTIALLY VERIFIED | Probe sintetis dibuat dengan `bcryptjs` lalu diverifikasi `PASS` oleh Laravel `BcryptHasher`/PHP `password_verify`; tidak memakai atau menampilkan hash lama. Format/validitas hash admin aktual serta keberhasilan login aktual belum diuji. |
| Konfigurasi/login Laravel target | NEEDS IMPLEMENTATION; belum dapat diuji end-to-end | Scaffold saat ini memakai Breeze login berbasis email, belum mengimplementasikan username, lockout DB, OTP, dan auth flow PRD; `User`/migration juga belum mempunyai seluruh kolom domain. Tidak ada perubahan kode pada audit ini. |
| `otp_challenges` legacy | KEPUTUSAN FINAL: tidak diimpor | Count 1 dilaporkan; row state tidak perlu diperiksa karena seluruh challenge legacy di-skip. Admin login ulang dan meminta OTP baru. Tabel target tetap dibuat untuk OTP baru sesuai PRD. |
| Berita, block JSON, tags, slug, tanggal | DILAPORKAN PROJECT LEADER; count 0 | Tidak ada row konten untuk diimpor pada ekspor yang diringkas. Konversi tanggal sudah diputuskan `DATE` → `DATETIME` pada `00:00:00`, tanpa timezone shift. |
| Hacks, kategori, keywords, steps, quick | DILAPORKAN PROJECT LEADER; count 0 | Tidak ada row Hacks untuk diimpor pada ekspor yang diringkas. |
| Galeri, URL, storage_path dan object bucket | DILAPORKAN PROJECT LEADER; `galeri:0`, `storage.objects:0` | Tidak ada record/object untuk dipasangkan/diunduh dari ekspor. `hero-latar.jpg` masih belum ditemukan di source asset. |
| Kesamaan schema Supabase live dan DDL lokal | UNVERIFIED | Tidak tersedia endpoint/credential live di lingkungan audit dan tidak ditemukan file `data.sql` di workspace/Downloads; count ekspor bukan bukti schema live sama dengan dua DDL lokal. Prasyarat: read-only schema metadata export atau akses read-only yang disetujui. |
| Dependensi internal Supabase pada target | VERIFIED untuk scaffold saat ini; fitur media target belum ada | Pencarian di target `app/config/routes/database` tidak menemukan Supabase client/schema reference. Laravel belum mengimplementasikan media manager; penggantinya wajib local public disk agar runtime final tidak bergantung Supabase Storage. |
| Assignment item ke album target | UNVERIFIED, tidak ada data item saat ini | Source tidak punya album dan count galeri 0; jangan menebak assignment jika data/album baru tersedia. |

### Risiko yang masih terbuka

1. Validasi schema Supabase live belum dilakukan karena akses read-only dan metadata schema ekspor tidak tersedia. **High** sebelum migrasi data.
2. Hash bcrypt admin aktual belum diuji; probe sintetis hanya membuktikan interoperabilitas format algoritme. Login end-to-end target belum tersedia. **High** sebelum penerimaan autentikasi/cutover.
3. Nilai row `role`, `failed_attempts`, `locked_until`, UUID, dan panjang kolom admin tidak diperiksa. Perlu pemeriksaan privat terkontrol sebelum impor tanpa menuliskan nilai sensitif ke laporan/log. **High** sebelum impor akun.
4. Konfigurasi timezone Laravel saat ini `UTC`, sedangkan PRD menetapkan `Asia/Jakarta`; konversi lockout/timestamps belum aman diterima sampai konflik ini ditangani dan diverifikasi. **High** sebelum impor timestamp.
5. Source `TEXT` tidak membatasi panjang seperti target `VARCHAR`; importer wajib menolak nilai berlebih tanpa truncate. Count konten saat ini nol sehingga tidak ada nilai yang dapat diukur. **Medium** bila ekspor berubah/ada data tambahan.

Tidak ada credential atau nilai environment yang disalin ke dokumen ini.
