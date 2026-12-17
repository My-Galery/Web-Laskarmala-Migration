<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ExploreModule;
use App\Models\ExploreRelease;
use App\Services\ExploreDailyChallengeService;
use App\Support\SemaphoreAlphabet;
use App\Support\SemaphorePracticeBank;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExploreSemaphoreController extends Controller
{
    public function index(Request $request, ExploreDailyChallengeService $challenges): View
    {
        $module = $this->activeModule();
        $release = $this->release($module, $request->query('release'));
        $lessons = $release ? $this->lessons($release) : collect();
        $mode = $request->boolean('tantangan') || $request->query('mode') === 'latihan' ? 'latihan' : 'belajar';
        $catalog = $mode === 'belajar'
            ? $this->catalogData($request->query('bagian') === 'angka' ? 'angka' : 'alfabet', (string) $request->query('karakter', $request->query('huruf', 'A')), $lessons)
            : $this->emptyCatalogData();
        $practiceMode = in_array($request->query('jenis'), ['alfabet', 'angka', 'campuran'], true)
            ? $request->query('jenis') : 'campuran';
        $daily = $challenges->current();
        $dailyTarget = $request->boolean('tantangan') && $daily && $daily['type'] === 'semaphore'
            && (int) $daily['release_id'] === (int) $release?->id ? $daily : null;
        if ($request->boolean('tantangan') && $dailyTarget === null) abort(404);
        if ($dailyTarget !== null) $practiceMode = 'alfabet';
        $question = $mode === 'latihan' && $release
            ? $this->newQuestion($release, $practiceMode, $dailyTarget['content_key'] ?? null, $dailyTarget)
            : null;

        return view('public.semaphore.index', [
            'module' => $module,
            'release' => $release,
            'lessons' => $lessons,
            'mode' => $mode,
            'practiceMode' => $practiceMode,
            'challenge' => $question['token'] ?? null,
            'practiceOptions' => $question['options'] ?? [],
            'practiceSymbol' => $question['symbol'] ?? null,
            'practicePose' => isset($question['symbol']) ? SemaphoreAlphabet::pose($question['symbol']) : null,
        ] + $catalog);
    }

    public function practice(Request $request, ExploreDailyChallengeService $challenges): View
    {
        $input = $request->validate([
            'challenge' => ['required', 'string', 'max:4096'],
            'guess' => ['required', 'string', 'size:1', 'regex:/^[a-z0-9]$/i'],
            'jenis' => ['nullable', 'string', 'in:alfabet,angka,campuran'],
        ]);
        try {
            $payload = json_decode(Crypt::decryptString($input['challenge']), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException $exception) {
            throw ValidationException::withMessages(['challenge' => 'Sesi latihan tidak valid. Muat ulang halaman untuk mencoba lagi.']);
        }
        if (! is_array($payload) || ! isset($payload['release'], $payload['symbol'], $payload['options'], $payload['issued'])
            || ! is_int($payload['release']) || ! is_string($payload['symbol']) || ! is_array($payload['options']) || ! is_int($payload['issued'])
            || $payload['issued'] < now()->subMinutes(30)->timestamp || $payload['issued'] > now()->addMinute()->timestamp) {
            throw ValidationException::withMessages(['challenge' => 'Sesi latihan kedaluwarsa atau tidak valid.']);
        }

        $options = array_values(array_unique(array_filter($payload['options'], fn ($option): bool => is_string($option) && SemaphoreAlphabet::pose($option) !== null)));
        if (count($options) !== 4 || ! in_array($payload['symbol'], $options, true)) {
            throw ValidationException::withMessages(['challenge' => 'Soal latihan tidak valid. Muat soal baru untuk mencoba lagi.']);
        }

        $module = $this->activeModule();
        $release = $this->release($module, $payload['release']);
        $guess = strtoupper($input['guess']);
        if (! in_array($guess, $options, true)) {
            throw ValidationException::withMessages(['guess' => 'Pilih salah satu jawaban yang tersedia pada soal ini.']);
        }
        $isCorrect = hash_equals($payload['symbol'], $guess);
        $practiceMode = $input['jenis'] ?? 'campuran';
        $nextQuestion = $this->newQuestion($release, $practiceMode);
        $daily = $challenges->current();
        $dailyDate = $isCorrect && $daily
            && is_string($payload['daily_id'] ?? null)
            && ($payload['daily_date'] ?? null) === $daily['date']
            && $payload['daily_id'] === $daily['id'] && $daily['type'] === 'semaphore'
                ? $daily['date'] : null;
        $symbolLabel = ctype_digit($payload['symbol']) ? 'angka '.$payload['symbol'] : 'huruf '.$payload['symbol'];
        $feedback = $isCorrect
            ? 'Tepat! Posisi bendera tersebut adalah '.$symbolLabel.'.'
            : 'Belum tepat. Huruf atau angka yang sesuai adalah '.$symbolLabel.'.';

        return view('public.semaphore.index', [
            'module' => $module, 'release' => $release,
            'mode' => 'latihan', 'practiceMode' => $practiceMode,
            'challenge' => $nextQuestion['token'], 'practiceOptions' => $nextQuestion['options'],
            'practiceSymbol' => $nextQuestion['symbol'], 'practicePose' => SemaphoreAlphabet::pose($nextQuestion['symbol']),
            'feedback' => $feedback, 'feedbackCorrect' => $isCorrect,
            'practiceResult' => ['release_id' => (int) $release->id, 'letter' => preg_match('/^[A-Z]$/', $payload['symbol']) ? $payload['symbol'] : null, 'correct' => $isCorrect, 'daily_date' => $dailyDate],
        ] + $this->emptyCatalogData());
    }

    private function activeModule(): ExploreModule
    {
        return ExploreModule::query()->active()->where('type', 'semaphore')->firstOrFail();
    }

    private function release(ExploreModule $module, mixed $releaseId = null): ?ExploreRelease
    {
        $query = $module->releases()->publiclyAvailable();
        if ($releaseId !== null) {
            if ((! is_string($releaseId) && ! is_int($releaseId)) || ! ctype_digit((string) $releaseId)) {
                abort(404);
            }
            $query->whereKey((int) $releaseId);
            return $query->select(['id', 'explore_module_id', 'title', 'version_major', 'version_minor', 'status'])->firstOrFail();
        } else {
            $query->orderByDesc('version_major')->orderByDesc('version_minor');
        }

        return $query->select(['id', 'explore_module_id', 'title', 'version_major', 'version_minor', 'status'])->first();
    }

    private function lessons(ExploreRelease $release): \Illuminate\Support\Collection
    {
        return $release->semaphoreLessons()->get(['id', 'explore_release_id', 'content_key', 'title', 'instruction', 'example_text', 'sort_order'])
            ->map(function ($lesson): ?array {
                $letter = SemaphoreAlphabet::letterFromContentKey($lesson->content_key);
                return $letter ? ['letter' => $letter, 'title' => $lesson->title, 'instruction' => $lesson->instruction, 'example' => $lesson->example_text, 'pose' => SemaphoreAlphabet::pose($letter)] : null;
            })->filter()->unique('letter')->sortBy('letter')->keyBy('letter');
    }

    /** @return array<string, mixed> */
    private function catalogData(string $group, string $requestedSymbol, \Illuminate\Support\Collection $lessons): array
    {
        $catalogSymbols = SemaphoreAlphabet::symbols($group);
        $selected = strtoupper(trim($requestedSymbol));
        if (! in_array($selected, $catalogSymbols, true)) {
            $selected = $catalogSymbols[0];
        }
        $allEntries = collect(['alfabet' => SemaphoreAlphabet::letters(), 'angka' => SemaphoreAlphabet::digits()])
            ->flatMap(fn (array $symbols, string $entryGroup) => collect($symbols)->map(function (string $symbol) use ($entryGroup, $lessons): array {
                $entry = SemaphoreAlphabet::catalogEntry($symbol);
                $lesson = $lessons->get($symbol);
                if ($lesson !== null) {
                    $entry['explanation'] = $lesson['instruction'];
                    $entry['example'] = $lesson['example'];
                } else {
                    $entry['example'] = null;
                }
                $groupSymbols = SemaphoreAlphabet::symbols($entryGroup);
                return $entry + [
                    'group' => $entryGroup,
                    'groupIndex' => array_search($symbol, $groupSymbols, true),
                    'groupTotal' => count($groupSymbols),
                ];
            }))->all();
        $selectedEntry = collect($allEntries)->firstWhere('symbol', $selected);
        $groupSymbols = $group === 'angka' ? SemaphoreAlphabet::digits() : SemaphoreAlphabet::letters();

        return [
            'group' => $group, 'catalogSymbols' => $catalogSymbols, 'selected' => $selected,
            'catalogIndex' => array_search($selected, $catalogSymbols, true),
            'catalogTarget' => $selectedEntry, 'catalogItems' => $allEntries, 'groupSymbols' => $groupSymbols,
        ];
    }

    /** @return array<string, mixed> */
    private function emptyCatalogData(): array
    {
        return ['group' => 'alfabet', 'catalogSymbols' => [], 'selected' => null, 'catalogIndex' => null, 'catalogTarget' => null, 'catalogItems' => [], 'groupSymbols' => []];
    }

    /** @return array{token: string, symbol: string, options: list<string>} */
    private function newQuestion(ExploreRelease $release, string $mode, ?string $forcedSymbol = null, ?array $daily = null): array
    {
        $pool = SemaphorePracticeBank::symbols($mode);
        $symbol = $forcedSymbol !== null && in_array($forcedSymbol, $pool, true) ? $forcedSymbol : $pool[array_rand($pool)];
        $choices = SemaphorePracticeBank::options($symbol, $mode);
        $payload = [
            'release' => (int) $release->id, 'symbol' => $symbol, 'options' => $choices,
            'issued' => now()->timestamp, 'nonce' => Str::random(16),
            'daily_id' => $daily['id'] ?? null, 'daily_date' => $daily['date'] ?? null,
        ];
        return ['token' => Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)), 'symbol' => $symbol, 'options' => $choices];
    }
}
