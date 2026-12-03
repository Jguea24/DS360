<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Episode extends Model
{
    use Publishable, SoftDeletes;

    protected $fillable = [
        'season_id', 'episode_number', 'title', 'synopsis', 'runtime_minutes', 'still_url', 'status', 'published_at',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** Un episodio solo es visible si su serie también está publicada. */
    public function isAvailable(): bool
    {
        return $this->isPublished() && (bool) $this->season?->series?->isPublished();
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    public function videoSources(): MorphMany
    {
        return $this->morphMany(VideoSource::class, 'sourceable');
    }
}
