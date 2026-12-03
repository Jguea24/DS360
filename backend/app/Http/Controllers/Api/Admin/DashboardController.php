<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Episode;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Models\VideoSource;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return response()->json(['data' => [
            'movies' => ['total' => Movie::count(), 'published' => Movie::where('status', 'published')->count(), 'draft' => Movie::where('status', 'draft')->count()],
            'series' => ['total' => Series::count(), 'published' => Series::where('status', 'published')->count(), 'draft' => Series::where('status', 'draft')->count()],
            'episodes' => Episode::count(),
            'genres' => Genre::count(),
            'active_video_sources' => VideoSource::where('is_active', true)->count(),
            'recent_activity' => AdminActivityLog::with('admin:id,name,email')->latest('id')->limit(10)->get(),
        ]]);
    }
}
