<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->string('q')->trim()->toString(),
            'genre' => $request->string('categoria')->toString(),
            'per_page' => 24,
        ];
        $genres = $this->catalog->genres();

        return view('site.index', [
            'filters' => $filters,
            'genres' => $genres,
            'genre' => $genres->firstWhere('slug', $filters['genre']),
            'home' => $this->catalog->home(),
            'movies' => $this->catalog->movies($filters)->items(),
            'series' => $this->catalog->series($filters)->items(),
        ]);
    }

    public function movie(string $slug): View
    {
        return view('site.movie', ['movie' => $this->catalog->movie($slug)]);
    }

    public function series(string $slug): View
    {
        return view('site.series', ['series' => $this->catalog->seriesDetail($slug)]);
    }
}
