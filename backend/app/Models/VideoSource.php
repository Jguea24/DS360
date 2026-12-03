<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class VideoSource extends Model
{
    protected $fillable = [
        'provider', 'provider_asset_id', 'source_url', 'subtitle_url', 'language_code', 'subtitle_languages', 'quality', 'format', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'source_url' => 'encrypted',
            'subtitle_languages' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function sourceable(): MorphTo
    {
        return $this->morphTo();
    }
}
