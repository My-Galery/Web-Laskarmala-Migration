<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'sender_name', 'email', 'phone', 'subject', 'message', 'status', 'admin_notes', 'read_at',
        'processed_by',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
