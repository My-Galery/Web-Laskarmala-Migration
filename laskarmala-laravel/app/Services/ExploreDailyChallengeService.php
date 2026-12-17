<?php

namespace App\Services;

use App\Models\ExploreModule;
use App\Support\SemaphoreAlphabet;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ExploreDailyChallengeService
{
    public const TIMEZONE = 'Asia/Jakarta';

    public function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->format('Y-m-d');
    }

    /** @return array<string, mixed>|null */
    public function current(): ?array
    {
        $now = CarbonImmutable::now(self::TIMEZONE);
        $date = $now->format('Y-m-d');
        $candidates = $this->candidates();
        if ($candidates->isEmpty()) return null;

        $key = 'explore:daily-challenge:v1:'.$date;
        $selected = null;
        try { $selected = Cache::get($key); } catch (Throwable) {}
        $challenge = is_array($selected) && $this->stillEligible($selected)
            ? $selected
            : (is_string($selected) ? $candidates->firstWhere('id', $selected) : null);
        if ($challenge === null) {
            $day = intdiv($now->startOfDay()->getTimestamp(), 86400);
            $challenge = $candidates->values()->get($day % $candidates->count());
            try { Cache::put($key, $challenge, max(1, $now->diffInSeconds($now->startOfDay()->addDay()))); } catch (Throwable) {}
        }

        return $challenge + ['date' => $date];
    }

    /** @return \Illuminate\Support\Collection<int, array<string, mixed>> */
    private function candidates(): \Illuminate\Support\Collection
    {
        $items = collect();
        $modules = ExploreModule::query()->active()->whereIn('type', ['quiz', 'semaphore'])->get();
        foreach ($modules as $module) {
            if ($module->type === 'quiz') {
                $release = $module->releases()->publiclyAvailable()->whereHas('quizQuestions')->orderByDesc('version_major')->orderByDesc('version_minor')->first();
                if ($release) $items->push([
                    'id' => 'quiz:'.$release->id, 'type' => 'quiz', 'release_id' => (int) $release->id,
                    'title' => 'Selesaikan kuis: '.$release->title, 'description' => 'Uji pengetahuan kepramukaan melalui materi yang telah diterbitkan.',
                    'instruction' => 'Kerjakan kuis sampai jawabanmu diperiksa oleh server.', 'category' => 'Kuis Pramuka',
                    'version' => $release->version_label, 'href' => route('explore.quiz.start', $release->id),
                ]);
            } elseif ($module->type === 'semaphore') {
                $release = $module->releases()->publiclyAvailable()->whereHas('semaphoreLessons')->orderByDesc('version_major')->orderByDesc('version_minor')->first();
                if ($release) {
                    $letters = $release->semaphoreLessons()->get(['content_key'])
                        ->map(fn ($lesson) => SemaphoreAlphabet::letterFromContentKey($lesson->content_key))
                        ->filter()->unique()->values();
                    if ($letters->count() < 2) continue;
                    foreach ($letters as $letter) {
                    $items->push([
                        'id' => 'semaphore:'.$release->id.':'.$letter, 'type' => 'semaphore', 'release_id' => (int) $release->id,
                        'content_key' => $letter, 'title' => 'Kenali isyarat semaphore: huruf '.$letter,
                        'description' => 'Pelajari posisi bendera dari materi '.$release->version_label.' lalu jawab latihan.',
                        'instruction' => 'Pilih huruf yang sesuai dengan posisi bendera; jawaban diperiksa server.',
                        'category' => 'Simulator Semaphore', 'version' => $release->version_label,
                        'href' => route('explore.semaphore.index', ['release' => $release->id, 'mode' => 'latihan', 'jenis' => 'alfabet', 'tantangan' => 1]),
                    ]);
                    }
                }
            }
        }

        return $items->sortBy('id')->values();
    }

    /** Keep a cached daily snapshot when a newer release appears, but honor deactivation or removal. */
    private function stillEligible(array $candidate): bool
    {
        if (! in_array($candidate['type'] ?? null, ['quiz', 'semaphore'], true)
            || ! is_int($candidate['release_id'] ?? null)) return false;
        $module = ExploreModule::query()->active()->where('type', $candidate['type'])->first();
        if (! $module) return false;
        $release = $module->releases()->publiclyAvailable()->whereKey($candidate['release_id'])->first();
        if (! $release) return false;

        return match ($candidate['type']) {
            'quiz' => $release->quizQuestions()->exists(),
            'semaphore' => is_string($candidate['content_key'] ?? null)
                && SemaphoreAlphabet::pose((string) $candidate['content_key']) !== null
                && $release->semaphoreLessons()->get(['content_key'])
                    ->map(fn ($lesson) => SemaphoreAlphabet::letterFromContentKey($lesson->content_key))
                    ->filter()->unique()->count() >= 2
                && $release->semaphoreLessons()->get(['content_key'])
                    ->contains(fn ($lesson) => SemaphoreAlphabet::letterFromContentKey($lesson->content_key) === $candidate['content_key']),
            default => false,
        };
    }
}
