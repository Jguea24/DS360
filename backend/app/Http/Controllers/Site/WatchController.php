<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Movie;
use App\Services\CatalogService;
use Illuminate\View\View;

class WatchController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function movie(string $slug): View
    {
        $movie = Movie::query()->published()->where('slug', $slug)->firstOrFail();

        return $this->player($movie, route('catalog.movie', $movie->slug));
    }

    public function episode(Episode $episode): View
    {
        abort_unless($episode->isAvailable(), 404);
        $series = $episode->season->series;

        return $this->player($episode, route('catalog.series', $series->slug), [
            'context' => "{$series->title}, temporada {$episode->season->season_number}, episodio {$episode->episode_number}",
            'next' => $this->nextEpisode($episode),
        ]);
    }

    private function nextEpisode(Episode $episode): ?Episode
    {
        $season = $episode->season;

        return $season->episodes()->published()->where('episode_number', '>', $episode->episode_number)->first()
            ?? $season->series->seasons()->where('season_number', '>', $season->season_number)
                ->whereHas('episodes', fn ($episodes) => $episodes->published())->first()
                ?->episodes()->published()->first();
    }

    private function player(Movie|Episode $title, string $backUrl, array $extra = []): View
    {
        return view('site.watch', [
            'heading' => $title->title,
            'backUrl' => $backUrl,
            'sources' => array_values(array_filter($this->catalog->playback($title), fn (array $source) => filled($source['source_url']))),
            'runtime' => $title->runtime_minutes,
            'progressKey' => class_basename($title).':'.$title->id,
            'context' => null,
            'next' => null,
            ...$extra,
        ]);
    }
}
