<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ExploreSemaphoreLesson extends Model
{
    protected $fillable = [
        'explore_release_id', 'explore_category_id', 'content_key', 'title', 'instruction', 'example_text', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $lesson): void {
            $lesson->assertReleaseMutable($lesson->explore_release_id);
            $lesson->assertCategoryMatchesRelease($lesson->explore_release_id, $lesson->explore_category_id);
        });
        static::updating(function (self $lesson): void {
            $lesson->assertReleaseMutable($lesson->getRawOriginal('explore_release_id'));
            $lesson->assertReleaseMutable($lesson->explore_release_id);
            $lesson->assertCategoryMatchesRelease($lesson->explore_release_id, $lesson->explore_category_id);
        });
        static::deleting(function (self $lesson): void {
            $lesson->assertReleaseMutable($lesson->getRawOriginal('explore_release_id'));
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
            throw new LogicException('Semaphore lesson category must belong to the same module as its release.');
        }
    }
}
