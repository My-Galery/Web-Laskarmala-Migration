<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hack extends Model
{
    use HasFactory;

    protected $fillable = [
        'legacy_uuid', 'category_id', 'slug', 'title', 'category_label', 'summary', 'keywords',
        'steps', 'quick', 'cover_image_path', 'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['keywords' => 'array', 'steps' => 'array', 'sort_order' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
