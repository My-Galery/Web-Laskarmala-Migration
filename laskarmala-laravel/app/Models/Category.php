<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['type', 'name', 'slug', 'description'];

    public function berita(): HasMany
    {
        return $this->hasMany(Berita::class);
    }

    public function hacks(): HasMany
    {
        return $this->hasMany(Hack::class);
    }
}
