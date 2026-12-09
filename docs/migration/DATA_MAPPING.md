# Data Mapping — Supabase/PostgreSQL ke Laravel/MySQL

**Acuan target:** PRD v1.1, Bagian 5 dan 12.  
**Acuan source:** source Next.js pada `Web-Pramuka-SMKN-49/` serta DDL Supabase upstream di [supabase/schema.sql pada commit 02c5cdaa](https://github.com/My-Galery/Web-Pramuka-SMKN-49/blob/02c5cdaa85511f2a3dc150c9b5afcc5c7594a23d/supabase/schema.sql).  
**Kondisi repository:** DDL SQL dapat dibaca dari source upstream; file tersebut tidak ada di subtree website lama yang disertakan di repository migrasi terbaru. Source code penting pada subtree dan upstream commit telah dicocokkan melalui hash.  
**Status data:** belum ada ekspor Supabase/database/storage.

## Status bukti

- **VERIFIED** — schema/field/transformasi tampak langsung pada DDL atau kode yang dirujuk.
- **PARTIALLY VERIFIED** — bentuk data terlihat, tetapi nilai/database live atau aturan bisnis aktual belum dapat dipastikan.
- **UNVERIFIED** — belum ada bukti sumber yang cukup.
- **PENDING SUPABASE EXPORT** — jumlah, isi, UUID record, media, atau rekonsiliasi memerlukan ekspor.

`PENDING SUPABASE EXPORT` tidak menghalangi pemetaan struktur, tetapi menghalangi klaim keberhasilan migrasi data.

## Ringkasan tabel sumber

DDL source mendefinisikan lima tabel: `admins`, `otp_challenges`, `berita`, `hacks`, `galeri`. Semua memakai UUID pada primary key; foreign key OTP mengacu `admins`; tabel mengaktifkan Row Level Security tanpa policy publik pada schema source. Bucket storage bernama `galeri` bersifat public-read, sementara tulis dilakukan server-side. **Status: VERIFIED** — `supabase/schema.sql` upstream pada commit di atas; pemakaian server `lib/supabase.ts`, `app/admin/dashboard/actions.ts`.

| Tabel source | Peran | Status |
|---|---|---|
| `admins` | Akun owner/admin, hash password, info email/telepon dan lockout password. | VERIFIED struktur; PENDING SUPABASE EXPORT isi record |
| `otp_challenges` | Challenge OTP login yang terikat ke admin. | VERIFIED struktur; PENDING SUPABASE EXPORT isi record |
| `berita` | Berita, tag, tanggal, author dan block content JSONB. | VERIFIED struktur/shape; PENDING SUPABASE EXPORT isi record |
| `hacks` | Materi Hacks dengan keywords/steps array dan `quick`. | VERIFIED struktur/shape; PENDING SUPABASE EXPORT isi record |
| `galeri` | Item foto/video dengan URL/path storage. | VERIFIED struktur/pemakaian; PENDING SUPABASE EXPORT record dan object |

## Pemetaan tabel

### `admins` → target `users`

| Field source | Field target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid` CHAR(36); target `id` BIGINT AUTO_INCREMENT | Simpan UUID source sebagai kunci rekonsiliasi unik; jangan menyalin UUID ke PK integer. Struktur aturan target VERIFIED dari PRD §5.2; nilai record PENDING SUPABASE EXPORT. |
| `username` | `username` | Pertahankan; uniqueness target. VERIFIED. |
| `password_hash` | `password` | Hash bcrypt source dipertahankan kompatibel; jangan plaintext atau reset massal tanpa kebutuhan. VERIFIED dari `app/admin/actions.ts`, `app/admin/dashboard/actions.ts`, PRD §5.2. Sampel hash/kompatibilitas login PENDING SUPABASE EXPORT. |
| `email` | `email` | Pertahankan; unique. VERIFIED. |
| `phone` nullable | `phone` nullable | Pertahankan null/isi apa adanya. VERIFIED. |
| `role` | `role` | Pertahankan `owner`/`admin`; nilai runtime belum dibandingkan dengan DB. VERIFIED untuk kode/DDL; PENDING SUPABASE EXPORT untuk akun aktual. |
| `failed_attempts` | `failed_attempts` | Pertahankan count bila admin diimpor; prosedur lockout target harus tetap setara. VERIFIED. |
| `locked_until` timestamptz | `locked_until` DATETIME | Konversi waktu sadar zona tanpa mengubah momen lock; format dan timezone sampel perlu validasi. PARTIALLY VERIFIED; nilai aktual PENDING SUPABASE EXPORT. |
| `created_at` timestamptz | `created_at` | Konversi timestamp secara eksplisit; jangan menggeser waktu. PARTIALLY VERIFIED; nilai PENDING SUPABASE EXPORT. |
| — tidak ada kolom source — | `name`, `is_active`, `last_login_at`, `email_verified_at`, `remember_token`, `updated_at` | Kolom tambahan yang didefinisikan target PRD. Tidak punya padanan source langsung; gunakan hanya default/aturan PRD atau keputusan pemilik. Jangan mengarang nama/aktivitas admin. VERIFIED sebagai ketidakcocokan struktur. |

**Bukti:** `supabase/schema.sql` upstream; `lib/auth.ts`; `app/admin/actions.ts`; `app/admin/dashboard/actions.ts`; `scripts/create-admin.ts`; target `laskarmala-laravel/database/migrations/0001_01_01_000000_create_users_table.php` (scaffold saat ini belum memiliki kolom domain PRD).

### `otp_challenges` → target `otp_challenges`

| Field source | Field target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid`; target PK BIGINT | Simpan UUID untuk trace jika record dipindahkan. VERIFIED desain mapping PRD §5.4. |
| `admin_id` UUID | `user_id` FK ke `users.id` | Lookup melalui mapping `admins.id` → `users.id`; jangan menganggap UUID sama dengan target integer. VERIFIED desain mapping. |
| `code_hash` | `code_hash` | Pertahankan hanya hash, bukan OTP. VERIFIED. |
| `expires_at` timestamptz | `expires_at` DATETIME | Konversi waktu dengan zona konsisten. PARTIALLY VERIFIED. |
| `attempts` | `attempts` | Pertahankan nilai jika record aktif dipindahkan. VERIFIED. |
| `used` boolean | `used_at` nullable | `true` → target harus menandai sudah digunakan; timestamp historis tidak tersedia di source, sehingga waktu pemakaian tidak dapat dipulihkan dan aturan pengisian perlu ditetapkan bila row historis dipertahankan. `false` → null. PRD menganjurkan challenge lama tidak dipindahkan dan meminta semua admin login ulang. VERIFIED untuk keterbatasan representasi source/target. |
| `created_at` | `created_at` | Waktu konversi; nilai ekspor belum tersedia. PARTIALLY VERIFIED. |
| — tidak ada — | `purpose`, `updated_at` | Kolom target PRD; tidak punya padanan source. Terapkan default target `admin_login` hanya sesuai PRD. VERIFIED sebagai perbedaan skema. |

**Status row:** PRD menyatakan challenge aktif tidak perlu dipindahkan; semua admin login kembali setelah cutover. Data historis yang akan disimpan/diabaikan perlu dicocokkan dengan prosedur final. **Status: VERIFIED sebagai aturan PRD; PENDING SUPABASE EXPORT untuk daftar challenge.**

### `berita` → target `berita` + `categories`

| Field source | Field/relasi target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid`; target `id` BIGINT | Simpan UUID source untuk importer idempotent. VERIFIED mapping PRD §5.6. |
| `slug` | `slug` | Pertahankan persis untuk URL lama; unique. Source public detail memakai `/galeri/{slug}`. VERIFIED. Nilai slug aktual PENDING SUPABASE EXPORT. |
| `title` | `title` | Pertahankan persis. VERIFIED. |
| `excerpt` | `excerpt` | Pertahankan persis. VERIFIED. |
| `category` text | `categories(type=berita).name`, relasi `category_id`, dan `category_label` | Buat category row dari nilai unik; simpan label asli; jangan normalisasi/mengganti label tanpa persetujuan. VERIFIED sebagai rancangan PRD §5.5–5.6. Daftar nilai aktual PENDING SUPABASE EXPORT. |
| `date` DATE | `published_at` DATETIME/DATE-compatible | Pertahankan tanggal kalender, tanpa pergeseran timezone; detail tipe/meaning mengikuti PRD §5.1 dan validasi data. PARTIALLY VERIFIED. |
| `author` | `author_name` | Pertahankan string source. VERIFIED. |
| `tags` PostgreSQL `text[]` | `tags` JSON array string | Decode array dan encode JSON; urutan serta isi dipertahankan. VERIFIED mapping PRD §5.6; nilai PENDING SUPABASE EXPORT. |
| `content` JSONB | `content` JSON | Pertahankan tiap block (`h2{text}`, `p{text}`, `ul{items[]}`); jangan flatten menjadi HTML/teks bebas. VERIFIED — `lib/berita-data.ts`, `app/galeri/[slug]/page.tsx`, PRD §5.6. Block aktual/varian lain PENDING SUPABASE EXPORT. |
| `created_at` | `created_at` | Konversi timestamp; nilai PENDING SUPABASE EXPORT. |
| — tidak ada — | `status`, `cover_image_path`, `cover_image_alt`, `seo_title`, `meta_description`, `updated_at` | Kolom tambahan target PRD. `status` tidak ada di source; PRD menetapkan default `published`, tetapi row visibility aktual tidak bisa dibedakan oleh schema source. Cover/SEO tambahan tidak terverifikasi sebagai data record source. Jangan mengasumsikan isinya. VERIFIED sebagai perbedaan schema; aturan nilai tambahan mengikuti PRD/keputusan. |

**Bukti:** `supabase/schema.sql` upstream; `lib/berita-data.ts`; `lib/content.ts`; `app/admin/dashboard/actions.ts`; `app/galeri/BeritaClient.tsx`; `app/galeri/[slug]/page.tsx`.

### `hacks` → target `hacks` + `categories`

| Field source | Field/relasi target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid`; target `id` BIGINT | Simpan UUID untuk rekonsiliasi. VERIFIED. |
| `slug` | `slug` | Pertahankan nilai; materi source ditautkan sebagai anchor `/hacks#{slug}`; tidak ada detail route source. VERIFIED. |
| `title` | `title` | Pertahankan persis. VERIFIED. |
| `category` text | `categories(type=hacks).name`, `category_id`, `category_label` | Bentuk kategori unik; pertahankan label asal. Kategori kode yang dikenal: sandi/tali/navigasi/p3k. Nilai row aktual PENDING SUPABASE EXPORT. |
| `summary` | `summary` | Pertahankan persis. VERIFIED. |
| `keywords` PostgreSQL `text[]` | `keywords` JSON array string | Decode → JSON tanpa kehilangan item/urutan. VERIFIED. |
| `steps` PostgreSQL `text[]` | `steps` JSON array string | Decode → JSON tanpa kehilangan item/urutan. VERIFIED. |
| `quick` | `quick` TEXT | Pertahankan nama dan isi; dipakai untuk copy-to-clipboard. VERIFIED. |
| `created_at` | `created_at` | Konversi timestamp; row actual PENDING SUPABASE EXPORT. |
| — tidak ada — | `status`, `sort_order`, `cover_image_path`, `updated_at` | Tambahan target PRD; tidak punya padanan source langsung. Jangan mengarang status/order/asset. VERIFIED sebagai perbedaan schema. |

**Bukti:** `supabase/schema.sql` upstream; `lib/hacks-data.ts`; `lib/content.ts`; `app/hacks/HacksClient.tsx`; `app/admin/dashboard/actions.ts`.

### `galeri` → target `galeri` dan `gallery_albums`

| Field source | Field/relasi target PRD | Transformasi/status |
|---|---|---|
| `id` UUID | `legacy_uuid`; target PK BIGINT | Simpan UUID untuk pemetaan row dan media. VERIFIED desain mapping PRD §5.9. |
| `title` | `title` | Pertahankan persis. Source UI menggunakan judul sebagai alt/caption visual. VERIFIED. |
| `type` text (`foto`/`video`) | `type` | Source form membatasi dua nilai. Pertahankan nilai; verifikasi seluruh row terhadap enum sebelum import. VERIFIED untuk UI/PRD; data aktual PENDING SUPABASE EXPORT. |
| `url` | Foto: `legacy_url` sementara lalu `file_path`; video: `external_url` | Foto perlu diunduh dari bucket bila merupakan URL Supabase. Video eksternal tetap URL HTTPS dan tidak disimpan sebagai gambar. Periksa tiap record; URL/path aktual PENDING SUPABASE EXPORT. |
| `storage_path` nullable | Pemetaan file log + `file_path` lokal | Unduh object berdasarkan path, cocokkan dengan `legacy_uuid`; `storage_path` bukan path lokal target. Struktur VERIFIED; object belum tersedia. PENDING SUPABASE EXPORT. |
| `created_at` | `created_at` | Pertahankan urutan/waktu source dengan konversi timezone yang tervalidasi. Row aktual PENDING SUPABASE EXPORT. |
| — tidak ada — | `album_id` | Source tidak memiliki tabel/field album. Album adalah kebutuhan target baru; hubungan item ke album tidak dapat diturunkan dari schema yang ada. Jangan mengelompokkan berdasarkan dugaan. PARTIALLY VERIFIED; keputusan/pemetaan album UNVERIFIED. |
| — tidak ada — | `alt_text`, `caption`, `sort_order`, `updated_at` | Field target tambahan. Title dipakai alt di source UI, tetapi bukan bukti adanya field alt/caption tersendiri. Isi tambahan perlu aturan PRD/keputusan, tanpa mengarang. VERIFIED sebagai beda schema. |

PRD §5.8 menjelaskan `gallery_albums` sebagai tabel target tambahan untuk grouping, bukan tabel source. **Tidak ada transformasi otomatis album yang dapat dibuktikan dari source. Status: VERIFIED untuk tidak adanya entitas album dalam DDL source; UNVERIFIED untuk assignment album target.**

**Bukti:** `supabase/schema.sql` upstream; `lib/content.ts`; `app/galeri/page.tsx`; `app/admin/dashboard/actions.ts`; PRD §5.8–5.9 dan §8.5.

## Kebutuhan target tanpa tabel/field sumber langsung

| Kebutuhan target PRD | Source yang diperiksa | Pemetaan/status |
|---|---|---|
| `categories` | Source memakai string `category` langsung pada `berita`/`hacks`, bukan tabel kategori. | Buat kategori per nilai unik sesuai PRD §5.5 sambil mempertahankan `category_label`; nilai kategori yang sebenarnya PENDING SUPABASE EXPORT. |
| `join_applications` | Tidak ditemukan tabel, route, form, atau action pendaftaran di source lama. | Fitur/data target baru menurut PRD. Field opsional pada PRD perlu diselaraskan dengan field formulir yang disetujui; jangan migrasikan data yang tidak ada. VERIFIED untuk absennya source; UNVERIFIED field final jika belum disetujui. |
| `contact_messages` | Tidak ditemukan tabel atau form/action pesan; `/kontak` hanya menampilkan kanal kontak dan peta. | Fitur/data target baru menurut PRD. Tidak ada row legacy yang bisa dipetakan dari schema yang diperiksa. VERIFIED untuk absennya source; UNVERIFIED field final bila belum diputuskan. |
| CSV export | Tidak ada modul export pendaftar/pesan pada source. | Fitur target PRD; bukan bagian transfer data lama. Netralisasi CSV formula harus diuji sesuai PRD. VERIFIED untuk requirement PRD/source gap. |
| Laravel standard tables | Target scaffold sudah memiliki migration `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` (migrations tersedia). | Tabel runtime target, bukan data transfer legacy. Pilih yang dipakai sesuai config target; jangan menganggap `users` scaffold sudah cocok untuk mapping admin tanpa perubahan schema PRD. VERIFIED — folder migration target. |

## Media statis/master di luar database

`public/master/` memiliki logo, OG, icons, dan `foto/anggota.jpeg`. `lib/media.ts` juga mereferensikan `foto/hero-latar.jpg` yang tidak ada di snapshot. Asset master harus dipertahankan sebagai file statis source; tidak berasal dari row tabel `galeri`. **Status: VERIFIED** untuk manifest/disk; kecocokan semua media remote dengan database **PENDING SUPABASE EXPORT**.

## Aturan impor dan integritas

1. Bangun mapping tabel `legacy_uuid` → PK integer target sebelum impor child record; khusus OTP gunakan `admin_id` UUID untuk resolve `user_id`.
2. Import berita/Hacks JSON/array dengan encoding UTF-8 dan menjaga semua isi serta urutan list. Jangan flatten block berita.
3. Pertahankan slug berita karena URL aktual ialah `/galeri/{slug}`; URL target/alias harus memenuhi aturan kompatibilitas PRD.
4. Pindahkan foto ke local storage sesuai PRD; pertahankan mapping UUID → path dan simpan laporan untuk file gagal. Video eksternal tetap URL.
5. Jadikan importer idempotent dengan `legacy_uuid` unik; ulangi dry-run dan pastikan tidak menggandakan row.
6. Rekonsiliasi jumlah per tabel, field sampel, timestamp, slug, block, array dan file sebelum menerima fase data.
7. Jangan hapus sumber Supabase atau object sampai validasi dan backup/cutover yang ditetapkan PRD selesai.

Langkah ini merangkum aturan PRD §12; bukan bukti bahwa impor telah dilakukan.

## Data yang menunggu ekspor Supabase

| Data/bukti | Status | Validasi setelah tersedia |
|---|---|---|
| Jumlah record dan semua field tabel source | PENDING SUPABASE EXPORT | Count source-target, unique UUID, null/enum, sampel field, encoding. |
| Daftar admin dan role/lockout aktual | PENDING SUPABASE EXPORT | Cocokkan akun owner/admin, uniqueness, kompatibilitas bcrypt, aturan reset/aktivasi. Jangan menulis credential ke laporan. |
| Berita, block JSON, tags, slug dan tanggal | PENDING SUPABASE EXPORT | Jumlah record, semua tipe block, urutan/tag, URL slug, tanggal dan timezone. |
| Hacks, kategori, keywords, steps, quick | PENDING SUPABASE EXPORT | Jumlah, array/urutan dan kesamaan teks untuk pencarian/copy. |
| Galeri, URL, storage_path dan semua object bucket | PENDING SUPABASE EXPORT | Pair record-file, tipe foto/video, validitas unduhan, ukuran/format, file hilang/duplikat. |
| Kategori unik yang benar-benar digunakan | PENDING SUPABASE EXPORT | Seed target categories dari label unik aktual tanpa normalisasi label. |
| Kesamaan schema live dan DDL upstream | PENDING SUPABASE EXPORT | Bandingkan metadata schema live dengan DDL `supabase/schema.sql` upstream; catat drift sebelum impor. |
| Assignment item ke album target | UNVERIFIED | Tentukan hanya dari metadata/konteks yang benar-benar ada atau keputusan pemilik; jangan menebak. |

Tidak ada credential atau nilai environment yang disalin ke dokumen ini.
