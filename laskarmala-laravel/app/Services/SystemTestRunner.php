<?php

namespace App\Services;

use App\Models\Berita;
use App\Models\Galeri;
use App\Models\Hack;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SystemTestRunner
{
    /** @return list<array{group:string,name:string,status:string,detail?:string,fix?:string}> */
    public function run(User $user): array
    {
        if ($user->role !== 'owner') {
            return [['group' => 'Akses', 'name' => 'Hak akses', 'status' => 'gagal', 'detail' => 'Hanya admin utama yang boleh menjalankan uji sistem.']];
        }

        $results = [];
        $step = function (string $group, string $name, callable $check, ?string $fix = null) use (&$results): void {
            try {
                $detail = $check();
                $result = ['group' => $group, 'name' => $name, 'status' => 'ok'];
                if (is_string($detail) && $detail !== '') $result['detail'] = $detail;
            } catch (SystemTestSkip $exception) {
                $result = ['group' => $group, 'name' => $name, 'status' => 'lewati', 'detail' => $exception->getMessage()];
            } catch (SystemTestWarning $exception) {
                $result = ['group' => $group, 'name' => $name, 'status' => 'peringatan', 'detail' => $exception->getMessage()];
                if ($fix) $result['fix'] = $fix;
            } catch (Throwable $exception) {
                $result = ['group' => $group, 'name' => $name, 'status' => 'gagal', 'detail' => $exception->getMessage()];
                if ($fix) $result['fix'] = $fix;
            }
            $results[] = $result;
        };

        $measurementId = config('services.google_analytics.measurement_id');
        $G1 = '1. Konfigurasi';
        $step($G1, 'APP_URL', function (): string {
            $url = (string) config('app.url');
            if ($url === '' || str_contains($url, 'localhost') || str_contains($url, '127.0.0.1')) {
                throw new SystemTestWarning('Masih memakai alamat lokal; metadata/sitemap perlu domain publik sebelum rilis.');
            }
            return $url;
        }, 'Atur APP_URL melalui konfigurasi deployment sebelum situs dipublikasikan.');
        $step($G1, 'APP_KEY', function (): string {
            $key = (string) config('app.key');
            $decoded = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
            if (! is_string($decoded) || strlen($decoded) < 32) throw new \RuntimeException('Belum tersedia atau panjang kunci kurang dari 32 byte.');
            return strlen($decoded).' byte';
        }, 'Pastikan APP_KEY deployment telah dibuat dengan panjang yang didukung Laravel.');
        $step($G1, 'Pengirim token Email (SMTP)', function (): string {
            $mailer = (string) config('mail.default');
            $settings = config("mail.mailers.{$mailer}", []);
            if (($settings['transport'] ?? null) !== 'smtp' || blank($settings['host'] ?? null) || blank($settings['username'] ?? null) || blank($settings['password'] ?? null)) {
                throw new SystemTestWarning('SMTP belum terkonfigurasi lengkap; uji otomatis tidak mengirim email.');
            }
            return 'Konfigurasi SMTP terisi; pengiriman email tidak diuji.';
        }, 'Lengkapi konfigurasi mail SMTP pada deployment.');
        $step($G1, 'Google Analytics (GA_MEASUREMENT_ID)', function () use ($measurementId): string {
            if (! is_string($measurementId) || $measurementId === '') throw new SystemTestWarning('Kosong: kunjungan belum dilacak.');
            if (! preg_match('/^G-[A-Z0-9]{6,}$/', $measurementId)) throw new \RuntimeException('Format Measurement ID tidak valid.');
            return 'Measurement ID berformat valid; nilai disembunyikan.';
        }, 'Jika GA4 sudah disetujui untuk deployment, gunakan Measurement ID berformat G-XXXXXXXXXX.');

        $G2 = '2. Database dan penyimpanan';
        $step($G2, 'Koneksi database', function (): string {
            DB::select('select 1');
            return 'Query sederhana berhasil.';
        }, 'Periksa koneksi database yang dikonfigurasi untuk deployment.');
        $step($G2, 'Tabel aplikasi tersedia', function (): string {
            $tables = ['users', 'otp_challenges', 'categories', 'berita', 'hacks', 'gallery_albums', 'galeri'];
            $missing = array_values(array_filter($tables, fn (string $table): bool => ! Schema::hasTable($table)));
            if ($missing !== []) throw new \RuntimeException('Tabel tidak tersedia: '.implode(', ', $missing));
            return implode(', ', $tables);
        }, 'Pastikan instalasi schema aplikasi sudah sesuai dengan dokumentasi deployment.');
        $step($G2, 'Penyimpanan publik lokal', function (): string {
            $disk = Storage::disk('public');
            $root = $disk->path('');
            if (! is_dir($root) || ! is_writable($root)) throw new \RuntimeException('Direktori disk publik belum tersedia atau tidak dapat ditulis.');
            return 'Direktori tersedia dan writable; tidak ada berkas yang dibuat.';
        }, 'Periksa public disk dan izin tulis direktori storage/app/public.');
        $step($G2, 'Email admin yang sedang login', function () use ($user): string {
            if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('Email akun admin tidak valid.');
            [$local, $domain] = explode('@', $user->email, 2);
            return (mb_substr($local, 0, 2) ?: '*').'••••@'.$domain;
        }, 'Perbarui alamat email admin melalui alur pengelolaan akun yang disetujui.');

        $G3 = '3. Sesi dan token';
        $step($G3, 'Enkripsi sesi Laravel', function (): string {
            $plain = 'uji-sesi-'.bin2hex(random_bytes(8));
            if (decrypt(encrypt($plain)) !== $plain) throw new \RuntimeException('Nilai uji tidak dapat dibaca kembali.');
            return 'Nilai sementara berhasil dienkripsi dan diverifikasi; tidak disimpan.';
        }, 'Pastikan APP_KEY valid.');
        $step($G3, 'Hash token OTP', function (): string {
            $nonce = bin2hex(random_bytes(16));
            $key = (string) config('auth.otp_hash_key');
            if (strlen($key) < 32) throw new \RuntimeException('Kunci hash OTP kurang dari 32 byte.');
            $hash = hash_hmac('sha256', $nonce.':123456', $key);
            if (! app(AdminOtpService::class)->matches('123456', $nonce, $hash)) throw new \RuntimeException('Hash token OTP tidak konsisten.');
            if (app(AdminOtpService::class)->matches('123457', $nonce, $hash)) throw new \RuntimeException('Kode OTP yang berbeda diterima.');
            return 'Kode valid cocok dan kode berbeda ditolak.';
        }, 'Periksa kunci hash OTP konfigurasi aplikasi.');

        $G4 = '4. Pemeriksa konten';
        $checker = app(ContentQualityChecker::class);
        $good = str_replace('\\n', "\n", 'Latihan rutin ambalan berlangsung setiap Sabtu sore di halaman sekolah. Seluruh anggota berkumpul pukul empat belas, lalu mengikuti apel pembukaan yang dipimpin oleh pembina. Setelah itu, peserta dibagi menjadi empat regu dan berpindah dari satu pos ke pos berikutnya setiap dua puluh menit.\n\n## Materi pada setiap pos\n\nPos pertama membahas sandi Morse dan cara menghafalnya dengan pasangan huruf. Pos kedua melatih simpul dasar serta konstruksi sederhana dari tongkat dan tali. Pos ketiga mengajarkan membaca azimuth memakai kompas, sedangkan pos keempat berisi simulasi pertolongan pertama. Pembina menilai ketepatan, kerja sama, dan ketenangan setiap regu selama kegiatan berlangsung.\n\nSeusai latihan, seluruh regu berkumpul untuk membahas hasil penilaian. Setiap regu menyampaikan bagian yang sudah dikuasai dan bagian yang masih perlu diperbaiki. Kegiatan ditutup dengan apel penutup dan doa bersama di lapangan sekolah.');
        $other = str_replace('\\n', "\n", 'Ekspedisi akhir pekan diikuti dua puluh peserta dari kelas sepuluh dan sebelas. Rombongan berangkat pagi hari menuju hutan pinus dengan membawa peta, kompas, dan perlengkapan bivak. Silahkan peserta yang belum membawa jas hujan segera melapor kepada pembina sebelum berangkat.\n\nDi tengah perjalanan, setiap regu menentukan arah menggunakan azimuth dan mencatat hasilnya pada buku saku. Peserta yang merasa lelah boleh beristirahat sejenak, tetapi tidak boleh meninggalkan regu tanpa izin. Beberapa peserta gak membawa cukup air minum, sehingga pembina membagikan persediaan tambahan.\n\nMenjelang sore, seluruh regu membangun bivak dengan atap miring supaya air hujan mengalir keluar. Pembina memeriksa kekuatan ikatan tali dan menilai kerapian setiap bivak sebelum peserta beristirahat.');
        $excerpt = 'Berita percobaan yang dibuat otomatis oleh uji sistem dan akan dihapus segera setelah pengujian selesai.';
        $check = fn (string $title, string $body, array $others = []) => $checker->check($title, $excerpt, $body, ['uji'], $others, 'berita');
        $step($G4, 'Teks baku lolos tanpa temuan', function () use ($check, $good): string {
            $report = $check('Uji sistem bersih', $good);
            if ($report['blockers'] !== [] || $report['warnings'] !== []) throw new \RuntimeException('Pemeriksa menemukan temuan pada teks baku.');
            return 'Tidak ada penghambat atau peringatan.';
        }, 'Periksa ContentQualityChecker dan kamus bahasa.');
        $step($G4, 'Kata tidak baku menjadi peringatan', function () use ($check, $other): string {
            $report = $check('Uji sistem bahasa', $other);
            $messages = implode(' ', array_column($report['warnings'], 'pesan'));
            if (! str_contains(mb_strtolower($messages), 'silahkan') || ! str_contains(mb_strtolower($messages), 'gak') || $report['blockers'] !== []) throw new \RuntimeException('Kata “silahkan” dan “gak” tidak menjadi peringatan sesuai harapan.');
            return count($report['warnings']).' peringatan.';
        });
        $step($G4, 'Spam diblokir', function () use ($check, $good): void {
            if ($check('Uji sistem spam', 'Kunjungi situs slot gacor kami untuk mendapatkan hadiah menarik setiap hari. '.$good)['blockers'] === []) throw new \RuntimeException('Konten spam lolos.');
        }, 'Periksa daftar istilah spam pada ContentQualityChecker.');
        $step($G4, 'Judul menjebak diblokir', function () use ($check, $good): void {
            if ($check('WAJIB BACA!!! HEBOH KEGIATAN PRAMUKA', $good)['blockers'] === []) throw new \RuntimeException('Judul clickbait lolos.');
        });
        $step($G4, 'Isi terlalu pendek diblokir', function () use ($check): void {
            if ($check('Uji sistem pendek', 'Kegiatan hari ini berjalan lancar.')['blockers'] === []) throw new \RuntimeException('Konten pendek lolos.');
        });
        $step($G4, 'Konten duplikat diblokir', function () use ($check, $good): void {
            $report = $check('Uji sistem duplikat', $good, [['id' => 'uji', 'title' => 'Berita lain', 'text' => $good]]);
            if (! collect($report['blockers'])->contains(fn (array $item): bool => str_contains(mb_strtolower($item['pesan']), 'mirip'))) throw new \RuntimeException('Konten duplikat lolos.');
        });

        $G5 = '5. Route publik';
        foreach ([
            'Detail berita publik' => ['berita.show', ['slug' => 'uji-sistem-dummy']],
            'Daftar berita publik' => ['berita.index', []],
            'Beranda' => ['home', []],
            'Sitemap XML' => ['sitemap', []],
            'Halaman Hacks' => ['hacks.index', []],
            'Galeri publik' => ['berita.index', []],
        ] as $name => [$route, $parameters]) {
            $step($G5, $name, function () use ($route, $parameters): string {
                if (! Route::has($route)) throw new \RuntimeException("Route bernama {$route} tidak terdaftar.");
                return route($route, $parameters);
            }, 'Pastikan route publik terdaftar dan handler-nya dapat diakses.');
        }

        return [...$results, ...$this->runContentLifecycle()];
    }

    /**
     * Exercises the existing public renderers and model lifecycle in a transaction.
     * No temporary content row is committed or visible to concurrent visitors.
     *
     * @return list<array{group:string,name:string,status:string,detail?:string,fix?:string}>
     */
    private function runContentLifecycle(): array
    {
        $results = [];
        $group = '6. Alur konten (transaksi sementara)';
        $runId = bin2hex(random_bytes(8));
        $imagePath = null;
        $createdIds = ['berita' => null, 'hacks' => null, 'galeri' => null];
        $started = false;
        $step = function (string $name, callable $check, ?string $fix = null) use (&$results, $group): void {
            try {
                $detail = $check();
                $row = ['group' => $group, 'name' => $name, 'status' => 'ok'];
                if (is_string($detail) && $detail !== '') $row['detail'] = $detail;
            } catch (Throwable $exception) {
                $row = ['group' => $group, 'name' => $name, 'status' => 'gagal', 'detail' => $exception->getMessage()];
                if ($fix) $row['fix'] = $fix;
            }
            $results[] = $row;
        };

        try {
            DB::beginTransaction();
            $started = true;

            $step('Tombol “Periksa dulu” tidak menyimpan', function (): string {
                $report = app(ContentQualityChecker::class)->check(
                    'Uji sistem periksa', 'Ringkasan uji untuk pemeriksaan konten sementara.', 'Latihan anggota berlangsung tertib dan pembina memeriksa hasil kegiatan secara berkala.', ['uji'], [], 'berita',
                );
                if (! isset($report['blockers'], $report['warnings'])) throw new \RuntimeException('Laporan pemeriksaan konten tidak tersedia.');
                return 'Pemeriksa menghasilkan laporan tanpa menyimpan konten.';
            });

            $newsTitle = 'Uji sistem berita '.$runId;
            $newsSlug = 'uji-sistem-berita-'.$runId;
            $step('Terbit berita percobaan', function () use ($newsTitle, $newsSlug, &$createdIds): string {
                $item = Berita::query()->create([
                    'slug' => $newsSlug, 'title' => $newsTitle,
                    'excerpt' => 'Berita percobaan untuk uji sistem. Data ini hanya hidup dalam transaksi yang dibatalkan.',
                    'category_label' => 'Giat Latihan', 'published_at' => now(), 'author_name' => 'Uji Sistem',
                    'tags' => ['uji', 'sistem'], 'content' => [['type' => 'p', 'text' => 'Konten percobaan uji sistem.']], 'status' => 'published',
                ]);
                $createdIds['berita'] = $item->getKey();
                if (! Berita::query()->published()->whereKey($item->getKey())->exists()) throw new \RuntimeException('Berita terbit tidak ditemukan kembali di database.');
                return 'Berita tersimpan di transaksi sementara.';
            }, 'Periksa tabel berita dan koneksi database.');
            $step('Halaman detail dan daftar berita tampil', function () use ($newsSlug, $newsTitle): string {
                $detail = app(\App\Http\Controllers\Public\BeritaController::class)->show($newsSlug)->render();
                $index = app(\App\Http\Controllers\Public\BeritaController::class)->index()->render();
                if (! str_contains($detail, $newsTitle) || ! str_contains($index, $newsTitle)) throw new \RuntimeException('Judul percobaan tidak ditemukan pada halaman publik berita.');
                return 'Renderer detail dan daftar memuat berita percobaan.';
            }, 'Periksa renderer publik berita.');
            $step('Berita muncul di beranda dan sitemap', function () use ($newsSlug, $newsTitle): string {
                $home = app(\App\Http\Controllers\Public\HomeController::class)->index()->render();
                $sitemap = app(\App\Http\Controllers\Public\SitemapController::class)();
                if (! str_contains($home, $newsTitle) || ! str_contains($sitemap->getContent(), $newsSlug)) throw new \RuntimeException('Berita percobaan tidak ditemukan di beranda atau sitemap.');
                return 'Beranda dan sitemap memuat tautan berita percobaan.';
            }, 'Periksa query beranda dan generator sitemap.');
            $step('Mengedit berita (URL tetap)', function () use ($newsSlug, $newsTitle, &$createdIds): string {
                $item = Berita::query()->findOrFail($createdIds['berita']);
                $item->update(['title' => $newsTitle.' diubah']);
                $html = app(\App\Http\Controllers\Public\BeritaController::class)->show($newsSlug)->render();
                if ($item->fresh()->slug !== $newsSlug || ! str_contains($html, $newsTitle.' diubah')) throw new \RuntimeException('Perubahan judul atau URL berita tidak sesuai.');
                return 'Judul baru tampil dengan slug yang sama.';
            });
            $step('Menghapus berita, halaman detail menjadi 404', function () use ($newsSlug, &$createdIds): string {
                Berita::query()->whereKey($createdIds['berita'])->delete();
                try { app(\App\Http\Controllers\Public\BeritaController::class)->show($newsSlug); }
                catch (ModelNotFoundException) { return 'Data terhapus dan renderer detail menghasilkan not found.'; }
                throw new \RuntimeException('Halaman detail masih menemukan berita yang dihapus.');
            });

            $hackTitle = 'Uji sistem hack '.$runId;
            $hackSlug = 'uji-sistem-hack-'.$runId;
            $step('Terbit, tampil, edit, dan hapus Hacks', function () use ($hackTitle, $hackSlug, &$createdIds): string {
                $hack = Hack::query()->create([
                    'slug' => $hackSlug, 'title' => $hackTitle, 'category_label' => 'Sandi & isyarat',
                    'summary' => 'Materi percobaan sementara untuk pemeriksaan uji sistem.', 'keywords' => ['uji', 'sistem'],
                    'steps' => ['Siapkan buku catatan untuk latihan.', 'Pelajari sandi bersama regu.'],
                    'quick' => 'Berlatih bersama regu.', 'status' => 'published',
                ]);
                $createdIds['hacks'] = $hack->getKey();
                $html = app(\App\Http\Controllers\Public\HackController::class)->index()->render();
                if (! str_contains($html, $hackTitle)) throw new \RuntimeException('Hack percobaan tidak muncul di halaman publik.');
                $hack->update(['title' => $hackTitle.' diubah']);
                if (! str_contains(app(\App\Http\Controllers\Public\HackController::class)->index()->render(), $hackTitle.' diubah')) throw new \RuntimeException('Perubahan Hack tidak tampil di halaman publik.');
                $hack->delete();
                if (Hack::query()->whereKey($createdIds['hacks'])->exists()) throw new \RuntimeException('Hack percobaan belum terhapus.');
                return 'Hack tampil, berubah, lalu terhapus di transaksi sementara.';
            }, 'Periksa model dan renderer publik Hacks.');

            $step('Unggah dan tampilkan foto dokumentasi', function () use ($runId, &$createdIds, &$imagePath): string {
                $imagePath = 'galeri/'.now()->year.'/uji-sistem-'.$runId.'.png';
                $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
                if (! is_string($png) || ! Storage::disk('public')->put($imagePath, $png)) throw new \RuntimeException('Berkas PNG uji tidak dapat disimpan pada public disk.');
                $item = Galeri::query()->create(['title' => 'Uji sistem foto '.$runId, 'type' => 'foto', 'file_path' => $imagePath, 'alt_text' => 'Foto uji sistem', 'sort_order' => 0]);
                $createdIds['galeri'] = $item->getKey();
                $html = app(\App\Http\Controllers\Public\BeritaController::class)->index()->render();
                if (! Storage::disk('public')->exists($imagePath) || ! str_contains($html, $item->title)) throw new \RuntimeException('Foto atau dokumentasi percobaan tidak ditemukan kembali.');
                return 'Berkas tersimpan dan item muncul di renderer galeri.';
            }, 'Periksa public disk dan model galeri.');
            $step('Menghapus foto dan item dokumentasi', function () use (&$createdIds, &$imagePath): string {
                Galeri::query()->whereKey($createdIds['galeri'])->delete();
                $deleted = Storage::disk('public')->delete($imagePath);
                if (! $deleted || Storage::disk('public')->exists($imagePath) || Galeri::query()->whereKey($createdIds['galeri'])->exists()) throw new \RuntimeException('Berkas atau item dokumentasi masih ada.');
                $imagePath = null;
                return 'Item dan berkas percobaan terhapus.';
            });
        } catch (Throwable $exception) {
            $results[] = ['group' => $group, 'name' => 'Alur konten terhenti', 'status' => 'gagal', 'detail' => $exception->getMessage()];
        } finally {
            $fileClean = $imagePath === null || Storage::disk('public')->delete($imagePath);
            if ($started && DB::transactionLevel() > 0) DB::rollBack();
            $rowsAbsent = ! $createdIds['berita'] || ! Berita::query()->whereKey($createdIds['berita'])->exists();
            $rowsAbsent = $rowsAbsent && (! $createdIds['hacks'] || ! Hack::query()->whereKey($createdIds['hacks'])->exists());
            $rowsAbsent = $rowsAbsent && (! $createdIds['galeri'] || ! Galeri::query()->whereKey($createdIds['galeri'])->exists());
            $results[] = [
                'group' => '7. Pembersihan',
                'name' => 'Hapus data dan berkas uji sementara',
                'status' => $fileClean && $rowsAbsent ? 'ok' : 'gagal',
                'detail' => $fileClean && $rowsAbsent ? 'Transaksi dibatalkan; baris data dan berkas uji tidak tersisa.' : 'Pembersihan tidak lengkap; periksa status database dan public disk.',
            ];
        }

        return $results;
    }
}

class SystemTestSkip extends \RuntimeException {}
class SystemTestWarning extends \RuntimeException {}
