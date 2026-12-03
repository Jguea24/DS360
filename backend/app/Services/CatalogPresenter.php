<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Season;
use App\Models\Series;
use App\Models\VideoSource;
use Illuminate\Support\Collection;

/**
 * Forma pública de los datos del catálogo, compartida por la API y la web.
 *
 * Devuelve solo arrays y valores simples: la portada se guarda en caché y Laravel
 * no restaura objetos desde ella.
 */
class CatalogPresenter
{
    public function __construct(private readonly MediaStorage $media) {}

    public function movie(Movie $movie): array
    {
        return [
            ...$movie->only(['id', 'title', 'slug', 'synopsis', 'release_year', 'runtime_minutes', 'rating', 'poster_url', 'backdrop_url', 'trailer_url', 'is_featured', 'is_recommended']),
            'genres' => $this->genres($movie->genres),
            'video_available' => (bool) ($movie->video_available ?? $movie->videoSources()->active()->exists()),
        ];
    }

    public function series(Series $series): array
    {
        return [
            ...$series->only(['id', 'title', 'slug', 'synopsis', 'first_air_year', 'rating', 'poster_url', 'backdrop_url', 'is_featured', 'is_recommended']),
            'genres' => $this->genres($series->genres),
            'season_count' => (int) ($series->season_count
                ?? $series->seasons()->whereHas('episodes', fn ($episodes) => $episodes->published())->count()),
        ];
    }

    public function season(Season $season): array
    {
        return [
            ...$season->only(['id', 'season_number', 'title', 'synopsis']),
            'episodes' => $season->episodes->map(fn (Episode $episode) => $this->episode($episode))->values()->all(),
        ];
    }

    public function banner(Banner $banner): array
    {
        return [
            ...$banner->only(['id', 'title', 'subtitle', 'image_url', 'cta_label']),
            'movie' => $banner->movie?->isPublished() ? $this->movie($banner->movie) : null,
            'series' => $banner->series?->isPublished() ? $this->series($banner->series) : null,
        ];
    }

    public function playback(VideoSource $source): array
    {
        return [
            'provider' => $source->provider,
            'source_url' => $this->media->playbackUrl($source),
            'language_code' => $source->language_code,
            'subtitle_url' => $this->media->url($source->subtitle_url),
            'subtitle_languages' => $source->subtitle_languages,
            'quality' => $source->quality,
            'format' => $source->format,
        ];
    }

    /** Completa con el dominio actual los campos "*_url" que apuntan a archivos propios. */
    public function withMediaUrls(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = $this->withMediaUrls($value);
            } elseif (is_string($value) && str_ends_with((string) $key, '_url')) {
                $payload[$key] = $this->media->url($value);
            }
        }

        return $payload;
    }

    private function episode(Episode $episode): array
    {
        return [
            ...$episode->only(['id', 'episode_number', 'title', 'synopsis', 'runtime_minutes', 'still_url']),
            'video_available' => (bool) ($episode->video_available ?? $episode->videoSources()->active()->exists()),
        ];
    }

    private function genres(Collection $genres): array
    {
        return $genres->where('is_visible', true)->map->only(['id', 'name', 'slug'])->values()->all();
    }
}
