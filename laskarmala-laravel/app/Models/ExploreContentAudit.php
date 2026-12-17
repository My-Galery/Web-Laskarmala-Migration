<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExploreContentAudit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'explore_module_id', 'explore_release_id', 'related_release_id', 'actor_user_id', 'actor_username',
        'action', 'subject_type', 'subject_key', 'summary', 'created_at',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(ExploreModule::class, 'explore_module_id');
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(ExploreRelease::class, 'explore_release_id');
    }

    public function relatedRelease(): BelongsTo
    {
        return $this->belongsTo(ExploreRelease::class, 'related_release_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
