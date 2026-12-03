<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Series extends Model
{
    use HasFactory, HasUniqueSlug, Publishable, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'synopsis', 'first_air_year', 'rating', 'poster_url', 'backdrop_url',
        'tmdb_id', 'status', 'is_featured', 'is_recommended', 'published_at',
    ];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_recommended' => 'boolean', 'published_at' => 'datetime'];
    }

    public function scopeForCatalog(Builder $query): void
    {
        $query->published()->with('genres')->withCount(['seasons as season_count' => fn ($seasons) => $seasons
            ->whereHas('episodes', fn ($episodes) => $episodes->published())]);
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'series_genre');
    }

    public function seasons(): HasMany
    {
        return $this->hasMany(Season::class)->orderBy('season_number');
    }
}
