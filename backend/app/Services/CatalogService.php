<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\HomeSetting;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/** Consultas del catálogo público. Solo devuelve contenido publicado. */
class CatalogService
{
    public const HOME_CACHE_KEY = 'catalog.home';

    private const SECTION_LIMIT = 20;

    public function __construct(private readonly CatalogPresenter $presenter) {}

    public function home(): array
    {
        $payload = Cache::remember(self::HOME_CACHE_KEY, now()->addMinutes(2), fn () => $this->buildHome());

        return $this->presenter->withMediaUrls($payload);
    }

    public function movies(array $filters = []): LengthAwarePaginator
    {
        return $this->paginate(Movie::query()->forCatalog(), $filters)
            ->through(fn (Movie $movie) => $this->presenter->withMediaUrls($this->presenter->movie($movie)));
    }

    public function series(array $filters = []): LengthAwarePaginator
    {
        return $this->paginate(Series::query()->forCatalog(), $filters)
            ->through(fn (Series $series) => $this->presenter->withMediaUrls($this->presenter->series($series)));
    }

    public function movie(string $slug): array
    {
        $movie = Movie::query()->forCatalog()->where('slug', $slug)->firstOrFail();

        return $this->presenter->withMediaUrls($this->presenter->movie($movie));
    }

    /** Serie con sus temporadas y episodios publicados. */
    public function seriesDetail(string $slug): array
    {
        $series = Series::query()->forCatalog()->where('slug', $slug)->with([
            'seasons' => fn ($seasons) => $seasons->whereHas('episodes', fn ($episodes) => $episodes->published()),
            'seasons.episodes' => fn ($episodes) => $episodes->published()
                ->withExists(['videoSources as video_available' => fn ($sources) => $sources->active()]),
        ])->firstOrFail();

        return $this->presenter->withMediaUrls([
            ...$this->presenter->series($series),
            'seasons' => $series->seasons->map(fn ($season) => $this->presenter->season($season))->values()->all(),
        ]);
    }

    public function genres(): Collection
    {
        return Genre::where('is_visible', true)
            ->where(fn ($query) => $query->whereHas('movies', fn ($movies) => $movies->published())
                ->orWhereHas('series', fn ($series) => $series->published()))
            ->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug', 'description']);
    }

    /** Fuentes de video activas de un título ya comprobado como público. */
    public function playback(Movie|Episode $title): array
    {
        return $title->videoSources()->active()->get()
            ->map(fn ($source) => $this->presenter->playback($source))->values()->all();
    }

    private function buildHome(): array
    {
        $settings = HomeSetting::with('heroMovie.genres')->find(1);
        $sections = collect($settings?->sections ?? [])
            ->filter(fn (array $section) => (bool) ($section['visible'] ?? true))
            ->sortBy(fn (array $section) => $section['sort_order'] ?? 0)
            ->map(fn (array $section) => [...$section, 'items' => $this->sectionItems($section)]);

        return [
            'settings' => $settings ? $settings->only([
                'banner_image_url', 'cover_image_url', 'hero_title', 'hero_description',
                'primary_cta_label', 'primary_cta_action',
            ]) : [],
            'hero_movie' => $settings?->heroMovie?->isPublished() ? $this->presenter->movie($settings->heroMovie) : null,
            'banners' => Banner::with(['movie.genres', 'series.genres'])->live()
                ->orderBy('sort_order')->orderByDesc('id')->get()
                ->map(fn (Banner $banner) => $this->presenter->banner($banner))->values()->all(),
            'sections' => $sections->values()->all(),
        ];
    }

    private function sectionItems(array $section): array
    {
        $source = $section['source'] ?? '';
        if ($source === 'manual') {
            return $this->manualItems($section['items'] ?? []);
        }
        $types = match ($section['content_type'] ?? 'movies') {
            'series' => ['series'],
            'mixed' => ['movie', 'series'],
            default => ['movie'],
        };

        return collect($types)->flatMap(fn (string $type) => $this->queryFor($type)
            ->when($source === 'featured', fn (Builder $q) => $q->where('is_featured', true))
            ->when($source === 'recommended', fn (Builder $q) => $q->where('is_recommended', true))
            ->when($source === 'genre' && ! empty($section['genre_id']), fn (Builder $q) => $q->whereHas(
                'genres', fn (Builder $genres) => $genres->whereKey($section['genre_id'])->where('is_visible', true),
            ))
            ->latest('published_at')->limit(self::SECTION_LIMIT)->get()
            ->map(fn (Movie|Series $record) => $this->item($record)))->values()->all();
    }

    private function manualItems(array $items): array
    {
        return collect($items)->take(self::SECTION_LIMIT)
            ->map(fn (array $item) => $this->queryFor(($item['type'] ?? '') === 'series' ? 'series' : 'movie')->find($item['id'] ?? 0))
            ->filter()->map(fn (Movie|Series $record) => $this->item($record))->values()->all();
    }

    private function queryFor(string $type): Builder
    {
        return $type === 'series' ? Series::query()->forCatalog() : Movie::query()->forCatalog();
    }

    private function item(Movie|Series $record): array
    {
        return $record instanceof Movie
            ? ['type' => 'movie', 'content' => $this->presenter->movie($record)]
            : ['type' => 'series', 'content' => $this->presenter->series($record)];
    }

    private function paginate(Builder $query, array $filters): LengthAwarePaginator
    {
        return $query
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filters['genre'] ?? null, fn (Builder $q, string $genre) => $q->whereHas(
                'genres', fn (Builder $genres) => $genres->where('slug', $genre)->where('is_visible', true),
            ))
            ->when($filters['featured'] ?? false, fn (Builder $q) => $q->where('is_featured', true))
            ->latest('published_at')->latest('id')
            ->paginate(min(max((int) ($filters['per_page'] ?? 20), 1), 50));
    }
}
