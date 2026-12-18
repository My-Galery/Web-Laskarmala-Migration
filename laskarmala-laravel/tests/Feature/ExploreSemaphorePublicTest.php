<?php

namespace Tests\Feature;

use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Models\User;
use App\Services\ExploreContentReleaseService;
use App\Support\SemaphoreAlphabet;
use App\Support\SemaphorePracticeBank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class ExploreSemaphorePublicTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private ExploreModule $module;
    private ExploreContentReleaseService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role'=>'admin','is_active'=>true]);
        $this->service = app(ExploreContentReleaseService::class);
        $this->module = $this->service->createModule($this->admin, ['slug'=>'semaphore','name'=>'Simulator Semaphore','type'=>'semaphore','is_active'=>true]);
    }

    public function test_semaphore_positions_match_the_verified_international_alphabet(): void
    {
        $expected = [
            'A'=>['down','low'],'B'=>['down','out'],'C'=>['down','high'],'D'=>['down','up'],'E'=>['high','down'],'F'=>['out','down'],'G'=>['low','down'],
            'H'=>['across_low','out'],'I'=>['across_low','up'],'J'=>['out','up'],'K'=>['up','low'],'L'=>['high','low'],'M'=>['out','low'],'N'=>['low','low'],
            'O'=>['across_high','out'],'P'=>['up','out'],'Q'=>['high','out'],'R'=>['out','out'],'S'=>['low','out'],'T'=>['up','high'],'U'=>['high','high'],
            'V'=>['low','up'],'W'=>['out','across_high'],'X'=>['low','across_high'],'Y'=>['out','high'],'Z'=>['out','across_low'],
        ];
        $this->assertSame(array_keys($expected), SemaphoreAlphabet::letters());
        foreach ($expected as $letter=>$pair) {
            $this->assertSame(['left'=>$pair[0],'right'=>$pair[1]], SemaphoreAlphabet::POSITIONS[$letter]);
            $this->assertNotNull(SemaphoreAlphabet::pose($letter));
        }
        $this->assertSame(str_split('0123456789'), SemaphoreAlphabet::digits());
        $this->assertSame(['0'=>'K','1'=>'A','2'=>'B','3'=>'C','4'=>'D','5'=>'E','6'=>'F','7'=>'G','8'=>'H','9'=>'I'], SemaphoreAlphabet::DIGIT_LETTERS);
        $this->assertSame(SemaphoreAlphabet::pose('K'), SemaphoreAlphabet::pose('0'));
        $this->assertSame(SemaphoreAlphabet::pose('A'), SemaphoreAlphabet::pose('1'));
        $this->assertSame(SemaphoreAlphabet::pose('I'), SemaphoreAlphabet::pose('9'));
        $this->assertSame(['left'=>'high','right'=>'up'], SemaphoreAlphabet::SIGNAL_POSITIONS['NUM']);
        $this->assertSame(SemaphoreAlphabet::pose('J'), SemaphoreAlphabet::pose('ALPHA'));
        $this->assertNotNull(SemaphoreAlphabet::catalogEntry('ANNUL'));
        $this->assertNull(SemaphoreAlphabet::pose('?'));
        $this->assertNull(SemaphoreAlphabet::catalogEntry('?'));
        $this->assertNull(SemaphoreAlphabet::letterFromContentKey('angka-1'));
        $this->assertSame('A', SemaphoreAlphabet::letterFromContentKey('huruf-a'));
    }

    public function test_complete_letter_and_digit_catalog_is_available_without_published_lessons(): void
    {
        $lettersResponse = $this->get('/jelajahi/semaphore');
        $lettersResponse->assertOk()->assertSee('data-semaphore-study', false)->assertSee('Belajar');
        foreach (SemaphoreAlphabet::letters() as $letter) {
            $lettersResponse->assertSee('data-semaphore-choice="'.$letter.'" data-group="alfabet"', false);
        }

        $digitsResponse = $this->get('/jelajahi/semaphore?bagian=angka&karakter=0');
        $digitsResponse->assertOk()
            ->assertSee('Angka 0')
            ->assertSee('Tanda angka mengawali rangkaian digit');
        foreach (SemaphoreAlphabet::digits() as $digit) {
            $digitsResponse->assertSee('data-semaphore-choice="'.$digit.'" data-group="angka"', false);
        }
        $digitsResponse->assertSee('#2563eb')->assertSee('#dc2626')
            ->assertSee('stroke="#111827"', false)
            ->assertSee('r="4.5"', false)
            ->assertSee('M0 0H22L22 22Z', false)
            ->assertSee('M0 0V22H22Z', false)
            ->assertSee('M0 0H22V22H0Z', false)
            ->assertSee('M0 0L22 22', false)
            ->assertSee('stroke-linecap="butt"', false)
            ->assertSee('rotate(', false);
        $digitsResponse->assertSee('Tanda Khusus Semaphore')
            ->assertSee('Tanda angka')
            ->assertSee('Tanda kembali ke huruf')
            ->assertSee('Tanda annul')
            ->assertSee('A–I mewakili 1–9 dan K mewakili 0');
    }

    public function test_catalog_navigation_switches_between_letters_and_numbers(): void
    {
        $this->get('/jelajahi/semaphore?mode=belajar&bagian=alfabet&karakter=Z')
            ->assertOk()->assertSee('data-selected="Z"', false)->assertSee('Berikutnya');
        $this->get('/jelajahi/semaphore?mode=belajar&bagian=angka&karakter=9')
            ->assertOk()->assertSee('data-selected="9"', false)->assertSee('Sebelumnya');
        $this->get('/jelajahi/semaphore?mode=belajar&bagian=angka&karakter=tidak-valid')
            ->assertOk()->assertSee('Angka 0');
    }

    public function test_practice_bank_covers_every_letter_digit_and_mode_without_duplicate_pose_data(): void
    {
        $letters = SemaphoreAlphabet::letters();
        $digits = SemaphoreAlphabet::digits();
        $this->assertSame($letters, SemaphorePracticeBank::symbols('alfabet'));
        $this->assertSame($digits, SemaphorePracticeBank::symbols('angka'));
        $this->assertSame([...$letters, ...$digits], SemaphorePracticeBank::symbols('campuran'));

        foreach ([...$letters, ...$digits] as $symbol) {
            $mode = ctype_digit($symbol) ? 'angka' : 'alfabet';
            $this->assertNotNull(SemaphoreAlphabet::pose($symbol));
            $options = SemaphorePracticeBank::options($symbol, $mode);
            $this->assertCount(4, $options);
            $this->assertCount(4, array_unique($options));
            $this->assertContains($symbol, $options);
        }
    }

    public function test_practice_page_shows_only_the_selected_training_mode_and_server_question(): void
    {
        $this->published(['A', 'B']);
        $response = $this->get('/jelajahi/semaphore?mode=latihan&jenis=angka');
        $response->assertOk()->assertSee('Mode latihan')->assertSee('Angka 0–9')
            ->assertSee('name="guess"', false)->assertDontSee('data-semaphore-study', false)
            ->assertDontSee('Cara membaca posisi')->assertDontSee('data-semaphore-card', false);
        $this->assertContains($response->viewData('practiceSymbol'), SemaphoreAlphabet::digits());
        $this->assertCount(4, $response->viewData('practiceOptions'));
        $this->assertNotNull(SemaphoreAlphabet::pose($response->viewData('practiceSymbol')));
    }

    public function test_public_page_only_uses_published_release_and_has_canonical_metadata(): void
    {
        $draft = $this->draft('Materi draft');
        $this->service->syncSemaphoreLessons($this->admin, $draft, $this->lessonRows(['A','B']));
        $this->get('/jelajahi/semaphore')->assertOk()->assertSee('data-semaphore-study', false)->assertDontSee('Materi draft');
        $published = $this->published(['A','B']);
        $this->get('/jelajahi/semaphore')
            ->assertOk()->assertSee('Materi v1.0')->assertSee('Huruf A')->assertSee('data-semaphore-choice="B" data-group="alfabet"', false)
            ->assertSee('rel="canonical" href="'.\App\Support\PublicSiteUrl::base().'/jelajahi/semaphore"', false)
            ->assertDontSee($draft->title);
        $this->assertDatabaseHas('explore_releases', ['id'=>$published->id,'status'=>'published']);
    }

    public function test_inactive_module_and_invalid_release_are_not_accessible_and_empty_state_is_clear(): void
    {
        $this->module->update(['is_active'=>false]);
        $this->get('/jelajahi/semaphore')->assertNotFound();
        $this->module->update(['is_active'=>true]);
        $this->get('/jelajahi/semaphore?release=999')->assertNotFound();
        $this->get('/jelajahi/semaphore')->assertOk()->assertSee('data-semaphore-study', false);
        $this->get('/jelajahi/semaphore?mode=latihan')->assertOk()
            ->assertSee('Latihan tersedia saat ada rilis Semaphore aktif')
            ->assertDontSee('data-semaphore-study', false);
    }

    public function test_practice_checks_answer_on_server_and_keeps_the_submitted_release(): void
    {
        $first = $this->published(['A','B']);
        $question = $this->get('/jelajahi/semaphore?mode=latihan&jenis=alfabet&release='.$first->id);
        $challenge = $question->viewData('challenge');
        $symbol = $question->viewData('practiceSymbol');
        $options = $question->viewData('practiceOptions');
        $this->published(['C','D']);
        $correct = $this->post('/jelajahi/semaphore/latihan', ['challenge'=>$challenge,'guess'=>$symbol,'jenis'=>'alfabet']);
        $correct->assertOk()->assertSee('Tepat! Posisi bendera tersebut adalah huruf '.$symbol.'.')
            ->assertSee('Materi v1.0');
        $wrong = collect($options)->first(fn (string $option): bool => $option !== $symbol);
        $this->post('/jelajahi/semaphore/latihan', ['challenge'=>$challenge,'guess'=>$wrong,'jenis'=>'alfabet'])
            ->assertOk()->assertSee('Belum tepat. Huruf atau angka yang sesuai adalah huruf '.$symbol.'.')
            ->assertDontSee('data-semaphore-study', false);
    }

    public function test_tampered_or_unavailable_guess_is_rejected(): void
    {
        $release = $this->published(['A','B']);
        $question = $this->get('/jelajahi/semaphore?mode=latihan&jenis=alfabet&release='.$release->id);
        $symbol = $question->viewData('practiceSymbol');
        $options = $question->viewData('practiceOptions');
        $challenge = Crypt::encryptString(json_encode(['release'=>$release->id,'symbol'=>$symbol,'options'=>$options,'issued'=>now()->timestamp,'nonce'=>'n'], JSON_THROW_ON_ERROR));
        $this->post('/jelajahi/semaphore/latihan', ['challenge'=>'broken','guess'=>$symbol])->assertSessionHasErrors('challenge');
        $this->post('/jelajahi/semaphore/latihan', ['challenge'=>$challenge,'guess'=>'?'])->assertSessionHasErrors('guess');
        $draft = $this->draft('Not public');
        $draftToken = Crypt::encryptString(json_encode(['release'=>$draft->id,'symbol'=>'A','options'=>['A','B','C','D'],'issued'=>now()->timestamp,'nonce'=>'n'], JSON_THROW_ON_ERROR));
        $this->post('/jelajahi/semaphore/latihan', ['challenge'=>$draftToken,'guess'=>'A'])->assertNotFound();
    }

    public function test_explore_hub_links_semaphore_and_sitemap_lists_only_stable_public_url(): void
    {
        $this->published(['A','B']);
        $this->get('/jelajahi')->assertOk()->assertSee(route('explore.semaphore.index'))->assertSee('Buka simulator');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/jelajahi/semaphore')->assertDontSee('/jelajahi/semaphore/latihan');
    }

    private function draft(string $title): ExploreRelease
    {
        return $this->service->createDraft($this->admin, $this->module, ['title'=>$title]);
    }

    private function published(array $letters): ExploreRelease
    {
        $draft = $this->draft('Materi semaphore');
        $this->service->syncSemaphoreLessons($this->admin, $draft, $this->lessonRows($letters));
        return $this->service->publish($this->admin, $draft);
    }

    private function lessonRows(array $letters): array
    {
        return array_map(fn ($letter, $index) => ['content_key'=>'huruf-'.strtolower($letter),'title'=>'Huruf '.$letter,'instruction'=>'Arah bendera untuk '.$letter.'.','example_text'=>null,'sort_order'=>$index+1], $letters, array_keys($letters));
    }
}
