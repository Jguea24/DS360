<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Movie extends Model
{
    use HasFactory, HasUniqueSlug, Publishable, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'synopsis', 'release_year', 'runtime_minutes', 'rating',
        'poster_url', 'backdrop_url', 'trailer_url', 'tmdb_id', 'status', 'is_featured', 'is_recommended', 'published_at',
    ];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_recommended' => 'boolean', 'published_at' => 'datetime'];
    }

    public function scopeForCatalog(Builder $query): void
    {
        $query->published()->with('genres')
            ->withExists(['videoSources as video_available' => fn ($sources) => $sources->active()]);
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'movie_genre');
    }

    public function videoSources(): MorphMany
    {
        return $this->morphMany(VideoSource::class, 'sourceable');
    }
}
