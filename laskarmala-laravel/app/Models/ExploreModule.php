<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class ExploreModule extends Model
{
    protected $fillable = ['slug', 'name', 'type', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $module): void {
            if ($module->releases()->exists() && $module->isDirty(['slug', 'name', 'type'])) {
                throw new LogicException('Explore module identity cannot change after a release exists.');
            }
        });

        static::deleting(function (self $module): void {
            if ($module->releases()->exists()) {
                throw new LogicException('Explore modules with releases cannot be deleted.');
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(ExploreCategory::class, 'explore_module_id');
    }

    public function releases(): HasMany
    {
        return $this->hasMany(ExploreRelease::class, 'explore_module_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(ExploreContentAudit::class, 'explore_module_id');
    }
}
