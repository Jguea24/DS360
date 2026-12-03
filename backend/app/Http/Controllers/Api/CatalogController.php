<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Movie;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function home(): JsonResponse
    {
        return response()->json(['data' => $this->catalog->home()]);
    }

    public function movies(Request $request)
    {
        return $this->catalog->movies($this->filters($request));
    }

    public function movie(string $slug): JsonResponse
    {
        return response()->json(['data' => $this->catalog->movie($slug)]);
    }

    public function moviePlayback(string $slug): JsonResponse
    {
        $movie = Movie::query()->published()->where('slug', $slug)->firstOrFail();

        return response()->json(['data' => $this->catalog->playback($movie)]);
    }

    public function series(Request $request)
    {
        return $this->catalog->series($this->filters($request));
    }

    public function serie(string $slug): JsonResponse
    {
        return response()->json(['data' => $this->catalog->seriesDetail($slug)]);
    }

    public function episodePlayback(Episode $episode): JsonResponse
    {
        abort_unless($episode->isAvailable(), 404);

        return response()->json(['data' => $this->catalog->playback($episode)]);
    }

    public function genres(): JsonResponse
    {
        return response()->json(['data' => $this->catalog->genres()]);
    }

    private function filters(Request $request): array
    {
        return [
            'search' => $request->string('search')->trim()->toString(),
            'genre' => $request->string('genre')->toString(),
            'featured' => $request->boolean('featured'),
            'per_page' => $request->integer('per_page', 20),
        ];
    }
}
