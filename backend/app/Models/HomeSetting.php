<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeSetting extends Model
{
    protected $fillable = [
        'hero_movie_id', 'banner_image_url', 'cover_image_url', 'hero_title', 'hero_description',
        'primary_cta_label', 'primary_cta_action', 'sections',
    ];

    protected function casts(): array
    {
        return ['sections' => 'array'];
    }

    public function heroMovie(): BelongsTo
    {
        return $this->belongsTo(Movie::class, 'hero_movie_id');
    }
}
