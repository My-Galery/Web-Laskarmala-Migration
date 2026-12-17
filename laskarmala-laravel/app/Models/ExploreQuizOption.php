<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ExploreQuizOption extends Model
{
    protected $fillable = ['explore_quiz_question_id', 'option_key', 'label', 'is_correct', 'sort_order'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $option): void {
            $option->assertQuestionMutable($option->explore_quiz_question_id);
        });
        static::updating(function (self $option): void {
            $option->assertQuestionMutable($option->getRawOriginal('explore_quiz_question_id'));
            $option->assertQuestionMutable($option->explore_quiz_question_id);
        });
        static::deleting(function (self $option): void {
            $option->assertQuestionMutable($option->getRawOriginal('explore_quiz_question_id'));
        });
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ExploreQuizQuestion::class, 'explore_quiz_question_id');
    }

    private function assertQuestionMutable(mixed $questionId): void
    {
        if ($questionId !== null && $this->questionIsPublished($questionId)) {
            throw new LogicException('Content in a published Explore release is immutable.');
        }
    }

    private function questionIsPublished(mixed $questionId): bool
    {
        return ExploreQuizQuestion::query()->whereKey($questionId)
            ->whereHas('release', fn ($query) => $query->published())->exists();
    }
}
