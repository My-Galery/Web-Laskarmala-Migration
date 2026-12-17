<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class ExploreQuizQuestion extends Model
{
    protected $fillable = [
        'explore_release_id', 'explore_category_id', 'content_key', 'prompt', 'explanation', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $question): void {
            $question->assertReleaseMutable($question->explore_release_id);
            $question->assertCategoryMatchesRelease($question->explore_release_id, $question->explore_category_id);
        });
        static::updating(function (self $question): void {
            $question->assertReleaseMutable($question->getRawOriginal('explore_release_id'));
            $question->assertReleaseMutable($question->explore_release_id);
            $question->assertCategoryMatchesRelease($question->explore_release_id, $question->explore_category_id);
        });
        static::deleting(function (self $question): void {
            $question->assertReleaseMutable($question->getRawOriginal('explore_release_id'));
        });
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(ExploreRelease::class, 'explore_release_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExploreCategory::class, 'explore_category_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ExploreQuizOption::class, 'explore_quiz_question_id')->orderBy('sort_order');
    }

    private function assertReleaseMutable(mixed $releaseId): void
    {
        if ($releaseId !== null && ExploreRelease::query()->published()->whereKey($releaseId)->exists()) {
            throw new LogicException('Content in a published Explore release is immutable.');
        }
    }

    private function assertCategoryMatchesRelease(mixed $releaseId, mixed $categoryId): void
    {
        if ($releaseId === null || $categoryId === null) {
            return;
        }

        $releaseModuleId = ExploreRelease::query()->whereKey($releaseId)->value('explore_module_id');
        $categoryModuleId = ExploreCategory::query()->whereKey($categoryId)->value('explore_module_id');
        if ($releaseModuleId === null || $categoryModuleId === null || (int) $releaseModuleId !== (int) $categoryModuleId) {
            throw new LogicException('Explore question category must belong to the same module as its release.');
        }
    }
}
