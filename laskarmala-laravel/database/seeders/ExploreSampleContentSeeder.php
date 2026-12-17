<?php

namespace Database\Seeders;

use App\Models\ExploreCategory;
use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Models\User;
use App\Services\ExploreContentReleaseService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExploreSampleContentSeeder extends Seeder
{
    private const MARKER = 'PRAMUKA49-SAMPLE-06.7E';

    public function run(): void
    {
        $connection = config('database.connections.mysql');
        $database = DB::selectOne('SELECT DATABASE() AS database_name')->database_name;
        if (config('app.env') !== 'local'
            || config('database.default') !== 'mysql'
            || ($connection['host'] ?? null) !== '127.0.0.1'
            || ($connection['database'] ?? null) !== 'db_laskarmala'
            || $database !== 'db_laskarmala') {
            throw new RuntimeException('Sample content is restricted to the verified local db_laskarmala database.');
        }

        $actor = User::query()->where('is_active', true)->whereIn('role', ['admin', 'owner'])->orderBy('id')->first();
        if (! $actor) {
            throw new RuntimeException('No active Explore administrator is available to own the sample release.');
        }

        $service = app(ExploreContentReleaseService::class);
        foreach ($this->packages() as $package) {
            $this->publishPackage($service, $actor, $package);
        }
    }

    /** @param array<string, mixed> $package */
    private function publishPackage(ExploreContentReleaseService $service, User $actor, array $package): void
    {
        $module = ExploreModule::query()->where('type', $package['type'])->first();
        if (! $module) {
            $module = $service->createModule($actor, [
                'slug' => $package['slug'],
                'name' => $package['module_name'],
                'type' => $package['type'],
                'is_active' => true,
                'sort_order' => $package['sort_order'],
            ]);
        } elseif (! $module->is_active) {
            throw new RuntimeException('Existing '.$package['type'].' module is inactive; refusing to change it.');
        }

        $marker = self::MARKER.':'.$package['type'].':v1';
        $existing = ExploreRelease::query()
            ->where('explore_module_id', $module->id)
            ->where('release_notes', 'like', '%'.$marker.'%')
            ->get();
        if ($existing->contains(fn (ExploreRelease $release): bool => $release->status === 'draft')) {
            throw new RuntimeException('A sample draft already uses marker '.$marker.'; review it in Admin Explore instead of creating another.');
        }
        $release = $existing
            ->where('status', 'published')
            ->whereNull('withdrawn_at')
            ->sortByDesc(fn (ExploreRelease $candidate): int => ((int) $candidate->version_major * 100000) + (int) $candidate->version_minor)
            ->first();
        if ($release) {
            $this->assertExistingContent($release, $package);
            $this->command?->info('Reused '.$package['type'].' release '.$release->id.' '.$release->version_label.'.');
            return;
        }
        if ($existing->isNotEmpty()) {
            throw new RuntimeException('All sample releases using marker '.$marker.' are withdrawn; review them in Admin Explore instead of creating a duplicate.');
        }

        $category = ExploreCategory::query()
            ->where('explore_module_id', $module->id)
            ->where('slug', $package['category_slug'])
            ->first();
        if (! $category) {
            $category = $service->createCategory($actor, $module, [
                'name' => $package['category_name'],
                'slug' => $package['category_slug'],
                'description' => $package['category_description'],
                'sort_order' => 1,
            ]);
        } elseif ($category->name !== $package['category_name']) {
            throw new RuntimeException('Existing category slug '.$package['category_slug'].' has a different name; refusing to change it.');
        }

        $draft = $service->createDraft($actor, $module, [
            'title' => $package['title'],
            'release_notes' => $marker.' — contoh konten untuk latihan dan verifikasi; bukan sertifikasi resmi.',
        ]);
        $items = array_map(static fn (array $item): array => $item + ['explore_category_id' => $category->id], $package['items']);

        match ($package['type']) {
            'quiz' => $service->syncQuizQuestions($actor, $draft, $items),
            'semaphore' => $service->syncSemaphoreLessons($actor, $draft, $items),
            'checklist' => $service->syncChecklistItems($actor, $draft, $items),
        };
        $service->preview($actor, $draft);
        $release = $service->publish($actor, $draft);
        $this->command?->info('Published '.$package['type'].' release '.$release->id.' '.$release->version_label.'.');
    }

    /** @param array<string, mixed> $package */
    private function assertExistingContent(ExploreRelease $release, array $package): void
    {
        $keys = match ($package['type']) {
            'quiz' => $release->quizQuestions()->pluck('content_key')->all(),
            'semaphore' => $release->semaphoreLessons()->pluck('content_key')->all(),
            'checklist' => $release->checklistItems()->pluck('content_key')->all(),
        };
        sort($keys);
        $expected = array_column($package['items'], 'content_key');
        sort($expected);
        if ($keys !== $expected) {
            throw new RuntimeException('Sample marker content does not match its expected stable keys; refusing to overwrite it.');
        }
    }

    /** @return list<array<string, mixed>> */
    private function packages(): array
    {
        $semaphoreSource = 'Sumber: Panduan Diklat Instruktur Muda Kwarnas, bagian Semaphore. https://pramuka.or.id/files/document/Panduan-Diklat-Instruktur-Muda.pdf';
        $skkSource = 'Sumber: SKK Juru Isyarat Bendera Kwarnas. https://pramuka.or.id/files/document/Kecapakan-Khusus-TKK-SKK-1976-dan-1979.pdf';

        return [
            [
                'type' => 'quiz', 'slug' => 'kuis-pramuka', 'module_name' => 'Kuis Pramuka', 'sort_order' => 1,
                'category_name' => 'Komunikasi dan Isyarat', 'category_slug' => 'komunikasi-isyarat',
                'category_description' => 'Pengenalan dasar Semaphore dan penerimaan isyarat bendera.',
                'title' => 'Isyarat Semaphore: Dasar',
                'items' => [
                    [
                        'content_key' => 'sample-067e-dua-bendera', 'prompt' => 'Peralatan utama yang digunakan untuk mengirim huruf Semaphore adalah?',
                        'explanation' => 'Semaphore menggunakan dua bendera; huruf ditentukan oleh posisi bendera kanan dan kiri. '.$semaphoreSource,
                        'sort_order' => 1,
                        'options' => [
                            ['option_key' => 'dua-bendera', 'label' => 'Dua bendera', 'is_correct' => true, 'sort_order' => 1],
                            ['option_key' => 'satu-bendera', 'label' => 'Satu bendera saja', 'is_correct' => false, 'sort_order' => 2],
                            ['option_key' => 'peluit', 'label' => 'Peluit tanpa bendera', 'is_correct' => false, 'sort_order' => 3],
                        ],
                    ],
                    [
                        'content_key' => 'sample-067e-posisi-huruf', 'prompt' => 'Apa yang menentukan huruf pada isyarat Semaphore?',
                        'explanation' => 'Huruf dibentuk oleh kombinasi posisi dua bendera yang dipegang pada sisi kanan dan kiri. '.$semaphoreSource,
                        'sort_order' => 2,
                        'options' => [
                            ['option_key' => 'kombinasi-posisi', 'label' => 'Kombinasi posisi kedua bendera', 'is_correct' => true, 'sort_order' => 1],
                            ['option_key' => 'warna', 'label' => 'Warna bendera saja', 'is_correct' => false, 'sort_order' => 2],
                            ['option_key' => 'jumlah-pengirim', 'label' => 'Jumlah orang yang mengirim', 'is_correct' => false, 'sort_order' => 3],
                        ],
                    ],
                    [
                        'content_key' => 'sample-067e-penerimaan-isyarat', 'prompt' => 'Kemampuan yang termasuk dalam SKK Juru Isyarat Bendera tingkat Purwa adalah?',
                        'explanation' => 'SKK mencantumkan pemahaman abjad Semaphore dan Morse serta kemampuan menerima isyarat dengan bendera. Ini materi belajar, bukan penilaian sertifikasi. '.$skkSource,
                        'sort_order' => 3,
                        'options' => [
                            ['option_key' => 'pahami-terima', 'label' => 'Memahami abjad Semaphore dan Morse serta menerima isyarat bendera', 'is_correct' => true, 'sort_order' => 1],
                            ['option_key' => 'sertifikat-digital', 'label' => 'Mendapat sertifikat digital setelah satu kuis', 'is_correct' => false, 'sort_order' => 2],
                            ['option_key' => 'radio-operator', 'label' => 'Mengoperasikan radio komunikasi jarak jauh', 'is_correct' => false, 'sort_order' => 3],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'semaphore', 'slug' => 'simulator-semaphore', 'module_name' => 'Simulator Semaphore', 'sort_order' => 2,
                'category_name' => 'Abjad Semaphore', 'category_slug' => 'abjad-semaphore',
                'category_description' => 'Huruf dipelajari lewat pose yang sudah dipetakan simulator.',
                'title' => 'Latihan Huruf A–C',
                'items' => [
                    ['content_key' => 'huruf-a', 'title' => 'Huruf A', 'instruction' => 'Amati ilustrasi pose A pada simulator. Bandingkan posisi bendera kiri dan kanan, lalu pilih A saat latihan. Pose mengikuti peta huruf simulator dan panduan Kwarnas.', 'example_text' => 'A', 'sort_order' => 1],
                    ['content_key' => 'huruf-b', 'title' => 'Huruf B', 'instruction' => 'Amati ilustrasi pose B pada simulator. Perhatikan bahwa perubahan posisi bendera membedakan huruf; jangan menebak hanya dari warna bendera.', 'example_text' => 'B', 'sort_order' => 2],
                    ['content_key' => 'huruf-c', 'title' => 'Huruf C', 'instruction' => 'Amati ilustrasi pose C pada simulator. Cocokkan kedua posisi bendera sebelum memilih huruf pada latihan.', 'example_text' => 'C', 'sort_order' => 3],
                ],
            ],
            [
                'type' => 'checklist', 'slug' => 'checklist-keterampilan', 'module_name' => 'Checklist Keterampilan', 'sort_order' => 3,
                'category_name' => 'Komunikasi dan Isyarat', 'category_slug' => 'komunikasi-isyarat',
                'category_description' => 'Catatan latihan pribadi untuk belajar mengenali dan menerima isyarat.',
                'title' => 'Latihan Komunikasi dan Isyarat',
                'items' => [
                    [
                        'content_key' => 'sample-067e-kenali-a-c', 'title' => 'Mengenali pose Semaphore A–C',
                        'description' => 'Gunakan ilustrasi simulator untuk membandingkan tiga huruf dan sebutkan huruf yang sesuai dengan setiap pose.',
                        'learning_objective' => 'Memahami bahwa setiap huruf ditentukan oleh kombinasi dua posisi bendera.',
                        'instruction' => 'Pelajari huruf A, B, dan C pada simulator. Tutup label huruf sejenak, amati pose, lalu cocokkan kembali.',
                        'mastery_criteria' => 'Saya dapat mencocokkan pose A, B, dan C pada latihan belajar ini. Tanda selesai adalah catatan pribadi, bukan bukti kompetensi resmi.',
                        'sort_order' => 1,
                    ],
                    [
                        'content_key' => 'sample-067e-susun-kata', 'title' => 'Menyusun kata pendek dari isyarat',
                        'description' => 'Latihan bersama teman untuk mengeja kata pendek dengan pose huruf yang telah dipelajari.',
                        'learning_objective' => 'Mengurutkan beberapa huruf Semaphore menjadi pesan singkat.',
                        'instruction' => 'Pilih kata tiga huruf yang disepakati. Pengirim menunjukkan pose satu per satu; penerima mencatat hurufnya lalu bandingkan.',
                        'mastery_criteria' => 'Saya dapat mengikuti urutan tiga pose dan mendiskusikan hasilnya dengan teman. Ini latihan, bukan penilaian resmi.',
                        'sort_order' => 2,
                    ],
                    [
                        'content_key' => 'sample-067e-terima-isyarat', 'title' => 'Menerima dan mencatat isyarat sederhana',
                        'description' => 'Berlatih memperhatikan pose bendera dan menuliskan huruf yang diterima.',
                        'learning_objective' => 'Membaca pesan pendek dengan teliti dan memeriksa kembali urutan huruf.',
                        'instruction' => 'Minta teman memilih huruf yang sudah dipelajari dan menunjukkan pose dari simulator. Catat huruf yang kamu terima, lalu cocokkan bersama.',
                        'mastery_criteria' => 'Saya dapat mencatat rangkaian huruf pendek dan memeriksa hasil bersama pengirim. Checklist ini tidak menerbitkan sertifikat atau bukti penguasaan.',
                        'sort_order' => 3,
                    ],
                ],
            ],
        ];
    }
}
