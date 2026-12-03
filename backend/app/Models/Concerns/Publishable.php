<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Reglas únicas de publicación para películas, series y episodios. */
trait Publishable
{
    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), 'published')
            ->where(fn (Builder $q) => $q->whereNull($this->qualifyColumn('published_at'))
                ->orWhere($this->qualifyColumn('published_at'), '<=', now()));
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && (! $this->published_at || $this->published_at->lte(now()));
    }

    public function publish(): void
    {
        $this->forceFill(['status' => 'published', 'published_at' => now()])->save();
    }

    public function unpublish(): void
    {
        $this->forceFill(['status' => 'draft', 'published_at' => null])->save();
    }
}
