<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Berita extends Model
{
    use HasFactory;

    protected $table = 'berita';

    protected $fillable = [
        'legacy_uuid', 'category_id', 'slug', 'title', 'excerpt', 'category_label', 'published_at',
        'author_name', 'tags', 'content', 'cover_image_path', 'cover_image_alt', 'status',
        'seo_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'tags' => 'array', 'content' => 'array'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function getCategoryNameAttribute(): ?string
    {
        return $this->category_label ?? $this->category?->name;
    }
}
