<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JoinApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'full_name', 'student_number', 'class_name', 'major', 'email', 'phone', 'motivation',
        'experience', 'status', 'admin_notes', 'reviewed_by', 'reviewed_at', 'privacy_accepted_at',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
