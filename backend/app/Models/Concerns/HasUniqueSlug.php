<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasUniqueSlug
{
    /** Genera un slug libre, contando también los registros archivados. */
    public static function uniqueSlug(string $text, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($text), 200, '') ?: 'titulo';
        $slug = $base;

        for ($suffix = 2; static::slugTaken($slug, $ignoreId); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    private static function slugTaken(string $slug, ?int $ignoreId): bool
    {
        return static::query()->withoutGlobalScopes()->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }
}
