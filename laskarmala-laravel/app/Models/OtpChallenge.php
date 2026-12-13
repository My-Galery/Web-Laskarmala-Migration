<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpChallenge extends Model
{
    use HasFactory;

    protected $fillable = [
        'legacy_uuid', 'user_id', 'code_hash', 'expires_at', 'attempts', 'used_at', 'purpose',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'attempts' => 'integer', 'used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
