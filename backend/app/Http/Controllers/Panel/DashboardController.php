<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $active = fn ($sources) => $sources->active();

        return view('admin.dashboard', [
            'stats' => [
                'Películas publicadas' => [Movie::published()->count(), Movie::count()],
                'Series publicadas' => [Series::published()->count(), Series::count()],
                'Episodios publicados' => [Episode::published()->count(), Episode::count()],
            ],
            'moviesWithoutVideo' => Movie::published()->whereDoesntHave('videoSources', $active)
                ->latest('published_at')->limit(8)->get(),
            'episodesWithoutVideo' => Episode::published()->whereDoesntHave('videoSources', $active)
                ->whereHas('season.series')->with('season.series')->latest('published_at')->limit(8)->get(),
            'activity' => AdminActivityLog::with('admin:id,name')->latest('id')->limit(10)->get(),
        ]);
    }
}
