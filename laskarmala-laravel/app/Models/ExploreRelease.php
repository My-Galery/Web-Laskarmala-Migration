<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;
use App\Services\ExploreContentReleaseService;

/**
 * Lifecycle guards apply to Eloquent model operations. Direct Query Builder or SQL
 * writes bypass model events; application mutations must use the release service.
 */
class ExploreRelease extends Model
{
    private const PROTECTED_ATTRIBUTES = [
        'explore_module_id', 'version_major', 'version_minor', 'status', 'released_at',
        'published_by', 'published_by_username', 'created_by', 'created_by_username',
        'restored_from_release_id', 'new_content_count', 'updated_content_count', 'archived_content_count',
        'withdrawn_at', 'withdrawn_by', 'withdrawal_reason',
    ];

    private const WITHDRAWAL_ATTRIBUTES = ['withdrawn_at', 'withdrawn_by', 'withdrawal_reason'];

    protected $fillable = ['title', 'release_notes'];

    private bool $publicationTransition = false;

    private bool $withdrawalTransition = false;

    public function fill(array $attributes): static
    {
        if (! static::isUnguarded() && array_intersect(self::PROTECTED_ATTRIBUTES, array_keys($attributes)) !== []) {
            throw new LogicException('Explore release lifecycle fields are not mass assignable.');
        }

        return parent::fill($attributes);
    }

    protected function casts(): array
    {
        return [
            'released_at' => 'datetime',
            'withdrawn_at' => 'datetime',
            'version_major' => 'integer',
            'version_minor' => 'integer',
            'new_content_count' => 'integer',
            'updated_content_count' => 'integer',
            'archived_content_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $release): void {
            if ($release->status === 'published'
                || $release->version_major !== null
                || $release->version_minor !== null
                || $release->released_at !== null
                || $release->published_by !== null
                || $release->published_by_username !== null) {
                throw new LogicException('Explore releases must be created as unversioned drafts.');
            }

            $release->status ??= 'draft';
        });

        static::updating(function (self $release): void {
            $originallyPublished = $release->getOriginal('status') === 'published';
            if ($originallyPublished && ! $release->withdrawalTransition) {
                throw new LogicException('Published Explore releases are immutable.');
            }

            if ($release->withdrawalTransition) {
                $allowedDirty = [...self::WITHDRAWAL_ATTRIBUTES, 'updated_at'];
                if (! $originallyPublished
                    || $release->isDirty('status')
                    || array_diff(array_keys($release->getDirty()), $allowedDirty) !== []
                    || $release->getOriginal('withdrawn_at') !== null
                    || $release->withdrawn_at === null
                    || $release->withdrawn_by === null
                    || trim((string) $release->withdrawal_reason) === '') {
                    throw new LogicException('Invalid Explore release withdrawal transition.');
                }
            }

            if (! $release->publicationTransition && ! $release->withdrawalTransition && $release->isDirty(self::PROTECTED_ATTRIBUTES)) {
                throw new LogicException('Explore release lifecycle fields may only be changed by the release service.');
            }

            if ($release->isDirty('status') && $release->status !== 'published') {
                throw new LogicException('Explore release status transition is not allowed.');
            }

            if ($release->status === 'published' && ! $release->publicationTransition && ! $release->withdrawalTransition) {
                throw new LogicException('Drafts can only be published by the release service.');
            }
        });

        static::deleting(function (self $release): void {
            if ($release->status === 'published') {
                throw new LogicException('Published Explore releases cannot be deleted.');
            }
        });
    }

    /** @internal Called only by ExploreContentReleaseService after its publish checks. */
    public function publishSnapshot(ExploreContentReleaseService $service, array $attributes): void
    {
        if (! $service->isActivePublisherFor($this) || $this->status !== 'draft') {
            throw new LogicException('Only a draft can be published.');
        }
        if (($attributes['status'] ?? null) !== 'published'
            || ! isset($attributes['version_major'], $attributes['version_minor'], $attributes['published_by'])) {
            throw new LogicException('A publication requires a complete version snapshot.');
        }

        $this->publicationTransition = true;
        try {
            $this->forceFill($attributes)->save();
        } finally {
            $this->publicationTransition = false;
        }
    }

    /** @internal Called only by ExploreContentReleaseService during an audited withdrawal. */
    public function withdrawSnapshot(ExploreContentReleaseService $service, array $attributes): void
    {
        if (! $service->isActiveWithdrawerFor($this)
            || $this->status !== 'published'
            || $this->withdrawn_at !== null
            || array_diff(array_keys($attributes), self::WITHDRAWAL_ATTRIBUTES) !== []
            || count($attributes) !== count(self::WITHDRAWAL_ATTRIBUTES)) {
            throw new LogicException('Only an available published release can be withdrawn by the release service.');
        }

        $this->withdrawalTransition = true;
        try {
            $this->forceFill($attributes)->save();
        } finally {
            $this->withdrawalTransition = false;
        }
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopePubliclyAvailable(Builder $query): Builder
    {
        return $query->published()->whereNull($query->getModel()->qualifyColumn('withdrawn_at'));
    }

    public function getVersionLabelAttribute(): ?string
    {
        if ($this->status !== 'published' || $this->version_major === null || $this->version_minor === null) {
            return null;
        }

        return 'v'.$this->version_major.'.'.$this->version_minor;
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(ExploreModule::class, 'explore_module_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function withdrawer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'withdrawn_by');
    }

    public function restoredFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'restored_from_release_id');
    }

    public function quizQuestions(): HasMany
    {
        return $this->hasMany(ExploreQuizQuestion::class, 'explore_release_id')->orderBy('sort_order');
    }

    public function semaphoreLessons(): HasMany
    {
        return $this->hasMany(ExploreSemaphoreLesson::class, 'explore_release_id')->orderBy('sort_order');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(ExploreChecklistItem::class, 'explore_release_id')->orderBy('sort_order');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(ExploreContentAudit::class, 'explore_release_id');
    }
}
