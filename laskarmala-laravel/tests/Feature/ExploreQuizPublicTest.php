<?php

namespace Tests\Feature;

use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExploreQuizPublicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://pramuka49.example']);
    }

    public function test_guest_can_open_quiz_list_and_begin_a_published_quiz(): void
    {
        config(['app.url' => 'https://pramuka49.example']);
        $quiz = $this->publishedQuiz('Kuis Tri Satya', [[
            'prompt' => 'Apa nama janji Pramuka?',
            'explanation' => 'Tri Satya adalah janji Pramuka.',
            'options' => [['label' => 'Tri Satya', 'correct' => true], ['label' => 'Dasa Darma', 'correct' => false]],
        ]]);

        $this->get(route('explore.quiz.index'))
            ->assertOk()
            ->assertSee('Kuis Pramuka')
            ->assertSee('Kuis Tri Satya')
            ->assertSee('1 soal')
            ->assertSee('v1.0')
            ->assertSee('<title>Kuis Pramuka | Explore Pramuka49</title>', false)
            ->assertSee('<link rel="canonical" href="https://pramuka49.example/jelajahi/kuis">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee(route('explore.quiz.start', $quiz['release_id']));

        $this->get(route('explore.quiz.start', $quiz['release_id']))
            ->assertOk()
            ->assertSee('Apa nama janji Pramuka?')
            ->assertSee('Tri Satya')
            ->assertSee('_token', false)
            ->assertSee('name="robots" content="noindex,follow"', false)
            ->assertSee('<link rel="canonical" href="https://pramuka49.example'.route('explore.quiz.start', $quiz['release_id'], false).'">', false)
            ->assertSee(route('explore.quiz.submit', $quiz['release_id']));
    }

    public function test_list_shows_published_release_and_never_exposes_draft_or_inactive_module(): void
    {
        $quiz = $this->createModule();
        $published = $this->addRelease($quiz, 'published', 1, 0, 'Kuis Terbit', [[
            'prompt' => 'Soal publik?', 'explanation' => null,
            'options' => [['label' => 'Ya', 'correct' => true], ['label' => 'Tidak', 'correct' => false]],
        ]]);
        $this->addRelease($quiz, 'draft', null, null, 'Judul Rahasia Draft', [[
            'prompt' => 'Draft prompt internal', 'explanation' => null,
            'options' => [['label' => 'A', 'correct' => true], ['label' => 'B', 'correct' => false]],
        ]]);

        $this->get(route('explore.quiz.index'))
            ->assertOk()
            ->assertSee('Kuis Terbit')
            ->assertDontSee('Judul Rahasia Draft')
            ->assertDontSee('Draft prompt internal');

        $this->get(route('explore.quiz.start', $published['release_id']))->assertOk();
    }

    public function test_inactive_module_is_not_listed_or_playable(): void
    {
        $module = $this->createModule(active: false);
        $quiz = $this->addRelease($module, 'published', 1, 0, 'Kuis Nonaktif', [[
            'prompt' => 'Soal modul nonaktif?', 'explanation' => null,
            'options' => [['label' => 'A', 'correct' => true], ['label' => 'B', 'correct' => false]],
        ]]);

        $this->get(route('explore.quiz.index'))
            ->assertOk()
            ->assertSee('Belum ada kuis yang diterbitkan')
            ->assertDontSee('Kuis Nonaktif');
        $this->get(route('explore.quiz.start', $quiz['release_id']))->assertNotFound();
    }

    public function test_empty_state_appears_when_no_published_quiz_is_available(): void
    {
        $module = $this->createModule();
        $this->addRelease($module, 'draft', null, null, 'Kuis Belum Terbit', []);

        $this->get(route('explore.quiz.index'))
            ->assertOk()
            ->assertSee('Belum ada kuis yang diterbitkan')
            ->assertDontSee('Kuis Belum Terbit');
    }

    public function test_correct_answers_and_explanations_are_hidden_until_server_submission(): void
    {
        $quiz = $this->publishedQuiz('Kuis Pembahasan', [[
            'prompt' => 'Soal pembahasan?',
            'explanation' => 'Pembahasan yang hanya boleh tampil setelah submit.',
            'options' => [['label' => 'Pilihan benar', 'correct' => true], ['label' => 'Pilihan lain', 'correct' => false]],
        ]]);

        $this->get(route('explore.quiz.start', $quiz['release_id']))
            ->assertOk()
            ->assertDontSee('is_correct')
            ->assertDontSee('Pembahasan yang hanya boleh tampil setelah submit.')
            ->assertDontSee('Jawaban benar:');

        $this->post(route('explore.quiz.submit', $quiz['release_id']), [
            'answers' => [$quiz['questions'][0]['id'] => $quiz['questions'][0]['correct_id']],
        ])->assertOk()
            ->assertSeeText('100/100')
            ->assertSeeText('1/1')
            ->assertSee('name="robots" content="noindex,nofollow"', false)
            ->assertSee('<link rel="canonical" href="https://pramuka49.example'.route('explore.quiz.start', $quiz['release_id'], false).'">', false)
            ->assertSee('Pilihan benar')
            ->assertSee('Pembahasan yang hanya boleh tampil setelah submit.');
    }

    public function test_server_calculates_score_and_ignores_client_supplied_results(): void
    {
        $quiz = $this->publishedQuiz('Kuis Nilai Server', [[
            'prompt' => 'Pilih jawaban yang salah.', 'explanation' => null,
            'options' => [['label' => 'Jawaban benar', 'correct' => true], ['label' => 'Jawaban salah', 'correct' => false]],
        ]]);

        $this->post(route('explore.quiz.submit', $quiz['release_id']), [
            'answers' => [$quiz['questions'][0]['id'] => $quiz['questions'][0]['wrong_id']],
            'score' => 100,
            'correct_count' => 1,
            'is_correct' => true,
        ])->assertOk()
            ->assertSeeText('0/100')
            ->assertSeeText('0/1')
            ->assertSee('Jawaban salah');
    }

    public function test_answer_option_from_another_question_is_rejected(): void
    {
        $quiz = $this->publishedQuiz('Dua soal', [
            ['prompt' => 'Pertanyaan pertama?', 'explanation' => null, 'options' => [['label' => 'A1', 'correct' => true], ['label' => 'A2', 'correct' => false]]],
            ['prompt' => 'Pertanyaan kedua?', 'explanation' => null, 'options' => [['label' => 'B1', 'correct' => true], ['label' => 'B2', 'correct' => false]]],
        ]);

        $this->postJson(route('explore.quiz.submit', $quiz['release_id']), [
            'answers' => [$quiz['questions'][0]['id'] => $quiz['questions'][1]['correct_id']],
        ])->assertUnprocessable()->assertJsonValidationErrors('answers.'.$quiz['questions'][0]['id']);
    }

    public function test_question_from_another_release_is_rejected(): void
    {
        $module = $this->createModule();
        $first = $this->addRelease($module, 'published', 1, 0, 'Rilis pertama', [[
            'prompt' => 'Soal rilis pertama?', 'explanation' => null,
            'options' => [['label' => 'A', 'correct' => true], ['label' => 'B', 'correct' => false]],
        ]]);
        $second = $this->addRelease($module, 'published', 1, 1, 'Rilis kedua', [[
            'prompt' => 'Soal rilis kedua?', 'explanation' => null,
            'options' => [['label' => 'C', 'correct' => true], ['label' => 'D', 'correct' => false]],
        ]]);

        $this->postJson(route('explore.quiz.submit', $first['release_id']), [
            'answers' => [$second['questions'][0]['id'] => $second['questions'][0]['correct_id']],
        ])->assertUnprocessable()->assertJsonValidationErrors('answers');
    }

    public function test_draft_inactive_and_nonexistent_releases_cannot_be_played_or_submitted(): void
    {
        $active = $this->createModule();
        $draft = $this->addRelease($active, 'draft', null, null, 'Draft', [[
            'prompt' => 'Draft question', 'explanation' => null,
            'options' => [['label' => 'A', 'correct' => true], ['label' => 'B', 'correct' => false]],
        ]]);
        $published = $this->addRelease($active, 'published', 1, 0, 'Nonaktif', [[
            'prompt' => 'Soal nonaktif', 'explanation' => null,
            'options' => [['label' => 'A', 'correct' => true], ['label' => 'B', 'correct' => false]],
        ]]);
        $this->get(route('explore.quiz.start', $draft['release_id']))->assertNotFound();
        $this->post(route('explore.quiz.submit', $draft['release_id']), [])->assertNotFound();
        $active->update(['is_active' => false]);

        $this->get(route('explore.quiz.start', $published['release_id']))->assertNotFound();
        $this->post(route('explore.quiz.submit', $published['release_id']), [])->assertNotFound();
        $this->get('/jelajahi/kuis/999999/kerjakan')->assertNotFound();
        $this->post('/jelajahi/kuis/999999/submit', [])->assertNotFound();
    }

    public function test_unanswered_questions_count_as_incorrect_and_confirm_is_present_for_browser_submit(): void
    {
        $quiz = $this->publishedQuiz('Kuis Jawaban Parsial', [
            ['prompt' => 'Soal terjawab?', 'explanation' => null, 'options' => [['label' => 'Ya', 'correct' => true], ['label' => 'Tidak', 'correct' => false]]],
            ['prompt' => 'Soal kosong?', 'explanation' => null, 'options' => [['label' => 'C', 'correct' => true], ['label' => 'D', 'correct' => false]]],
        ]);

        $this->get(route('explore.quiz.start', $quiz['release_id']))
            ->assertSee('Masih ada ${unanswered} soal yang belum dijawab', false);

        $this->post(route('explore.quiz.submit', $quiz['release_id']), [
            'answers' => [$quiz['questions'][0]['id'] => $quiz['questions'][0]['correct_id']],
        ])->assertOk()
            ->assertSeeText('50/100')
            ->assertSee('1 soal tidak dijawab');
    }

    public function test_attempt_stays_bound_to_the_release_that_was_started(): void
    {
        $module = $this->createModule();
        $started = $this->addRelease($module, 'published', 1, 0, 'Kuis versi awal', [[
            'prompt' => 'Pertanyaan dari versi awal?', 'explanation' => 'Pembahasan versi awal.',
            'options' => [['label' => 'Jawaban awal', 'correct' => true], ['label' => 'Pilihan lain', 'correct' => false]],
        ]]);

        $this->get(route('explore.quiz.start', $started['release_id']))
            ->assertOk()->assertSee('Pertanyaan dari versi awal?');

        $this->addRelease($module, 'published', 1, 1, 'Kuis versi baru', [[
            'prompt' => 'Pertanyaan versi baru?', 'explanation' => 'Pembahasan versi baru.',
            'options' => [['label' => 'Jawaban baru', 'correct' => true], ['label' => 'Pilihan lama', 'correct' => false]],
        ]]);

        $this->post(route('explore.quiz.submit', $started['release_id']), [
            'answers' => [$started['questions'][0]['id'] => $started['questions'][0]['correct_id']],
        ])->assertOk()
            ->assertSee('Kuis versi awal')
            ->assertSee('Pertanyaan dari versi awal?')
            ->assertSeeText('100/100')
            ->assertDontSee('Pertanyaan versi baru?');
    }

    public function test_submission_is_rate_limited(): void
    {
        $quiz = $this->publishedQuiz('Kuis dibatasi', [[
            'prompt' => 'Pertanyaan rate limit?', 'explanation' => null,
            'options' => [['label' => 'A', 'correct' => true], ['label' => 'B', 'correct' => false]],
        ]]);
        $payload = ['answers' => [$quiz['questions'][0]['id'] => $quiz['questions'][0]['correct_id']]];

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('explore.quiz.submit', $quiz['release_id']), $payload)->assertOk();
        }
        $this->post(route('explore.quiz.submit', $quiz['release_id']), $payload)->assertTooManyRequests();
    }

    public function test_temporary_quiz_routes_have_no_sitemap_entries(): void
    {
        config(['app.url' => 'https://pramuka49.example']);
        $response = $this->get(route('sitemap'))->assertOk();

        $this->assertStringContainsString('https://pramuka49.example/jelajahi/kuis', $response->getContent());
        $this->assertStringNotContainsString('/jelajahi/kuis/', $response->getContent());
    }

    private function createModule(bool $active = true): ExploreModule
    {
        return ExploreModule::query()->create([
            'slug' => 'kuis-pramuka',
            'name' => 'Kuis Pramuka',
            'type' => 'quiz',
            'is_active' => $active,
            'sort_order' => 1,
        ]);
    }

    /** @param list<array{prompt:string, explanation:?string, options:list<array{label:string,correct:bool}>}> $questions */
    private function publishedQuiz(string $title, array $questions): array
    {
        return $this->addRelease($this->createModule(), 'published', 1, 0, $title, $questions);
    }

    /** @param list<array{prompt:string, explanation:?string, options:list<array{label:string,correct:bool}>}> $questions
     *  @return array{release_id:int, questions:list<array{id:int,correct_id:int,wrong_id:int}>}
     */
    private function addRelease(ExploreModule $module, string $status, ?int $major, ?int $minor, string $title, array $questions): array
    {
        $now = now();
        $releaseId = DB::table('explore_releases')->insertGetId([
            'explore_module_id' => $module->id,
            'version_major' => $major,
            'version_minor' => $minor,
            'title' => $title,
            'release_notes' => 'Catatan internal yang tidak ditampilkan.',
            'status' => $status,
            'released_at' => $status === 'published' ? $now : null,
            'created_by_username' => 'admin',
            'published_by_username' => $status === 'published' ? 'admin' : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $questionData = [];
        foreach ($questions as $index => $question) {
            $questionId = DB::table('explore_quiz_questions')->insertGetId([
                'explore_release_id' => $releaseId,
                'content_key' => 'soal-'.($index + 1),
                'prompt' => $question['prompt'],
                'explanation' => $question['explanation'],
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $optionIds = [];
            foreach ($question['options'] as $optionIndex => $option) {
                $optionId = DB::table('explore_quiz_options')->insertGetId([
                    'explore_quiz_question_id' => $questionId,
                    'option_key' => 'opsi-'.($optionIndex + 1),
                    'label' => $option['label'],
                    'is_correct' => $option['correct'],
                    'sort_order' => $optionIndex + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $optionIds[] = $optionId;
            }

            $questionData[] = ['id' => $questionId, 'correct_id' => $optionIds[0], 'wrong_id' => $optionIds[1]];
        }

        return ['release_id' => $releaseId, 'questions' => $questionData];
    }
}
