<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class ExploreCategory extends Model
{
    protected $fillable = ['explore_module_id', 'name', 'slug', 'description', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        foreach (['updating', 'deleting'] as $event) {
            static::{$event}(function (self $category): void {
                $hasPublishedContent = $category->quizQuestions()
                    ->whereHas('release', fn ($query) => $query->published())->exists()
                    || $category->semaphoreLessons()
                        ->whereHas('release', fn ($query) => $query->published())->exists()
                    || $category->checklistItems()
                        ->whereHas('release', fn ($query) => $query->published())->exists();

                if ($hasPublishedContent) {
                    throw new LogicException('Explore categories referenced by published content are immutable.');
                }
            });
        }
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(ExploreModule::class, 'explore_module_id');
    }

    public function quizQuestions(): HasMany
    {
        return $this->hasMany(ExploreQuizQuestion::class, 'explore_category_id');
    }

    public function semaphoreLessons(): HasMany
    {
        return $this->hasMany(ExploreSemaphoreLesson::class, 'explore_category_id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ExploreChecklistItem::class, 'explore_category_id');
    }
}
