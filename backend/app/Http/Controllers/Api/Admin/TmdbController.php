<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TmdbController extends Controller
{
    public function search(Request $request)
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:150'],
            'language' => ['sometimes', 'string', 'max:10'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ]);
        $response = $this->tmdbRequest('/search/movie', [
            'query' => $data['query'],
            'language' => $data['language'] ?? 'es-ES',
            'page' => $data['page'] ?? 1,
            'include_adult' => false,
        ]);
        if ($response instanceof JsonResponse) {
            return $response;
        }

        return response()->json(['data' => collect($response['results'] ?? [])->map(fn (array $item) => [
            'tmdb_id' => $item['id'] ?? null,
            'title' => $item['title'] ?? null,
            'synopsis' => $item['overview'] ?? null,
            'release_year' => isset($item['release_date']) ? (int) substr($item['release_date'], 0, 4) : null,
            'poster_url' => $this->imageUrl($item['poster_path'] ?? null, 'w500'),
            'backdrop_url' => $this->imageUrl($item['backdrop_path'] ?? null, 'original'),
            'rating' => $item['adult'] ?? false ? '18+' : null,
        ])->all(), 'page' => $response['page'] ?? 1, 'total_pages' => $response['total_pages'] ?? 1]);
    }

    public function import(Request $request, CatalogAuditLogger $audit)
    {
        $data = $request->validate(['tmdb_id' => ['required', 'integer', 'min:1']]);
        if (Movie::withTrashed()->where('tmdb_id', $data['tmdb_id'])->exists()) {
            return response()->json(['message' => 'Esta película ya fue importada.'], 409);
        }

        $details = $this->tmdbRequest('/movie/'.$data['tmdb_id'], ['language' => 'es-ES']);
        if ($details instanceof JsonResponse) {
            return $details;
        }

        $title = $details['title'] ?? $details['original_title'] ?? null;
        if (! $title) {
            return response()->json(['message' => 'TMDB no devolvió un título válido.'], 422);
        }

        $movie = Movie::create([
            'title' => $title,
            'slug' => Movie::uniqueSlug($title),
            'synopsis' => $details['overview'] ?? null,
            'release_year' => isset($details['release_date']) ? (int) substr($details['release_date'], 0, 4) : null,
            'runtime_minutes' => $details['runtime'] ?? null,
            'rating' => $details['adult'] ?? false ? '18+' : null,
            'poster_url' => $this->imageUrl($details['poster_path'] ?? null, 'w500'),
            'backdrop_url' => $this->imageUrl($details['backdrop_path'] ?? null, 'original'),
            'tmdb_id' => $data['tmdb_id'],
            'status' => 'draft',
        ]);

        $this->syncGenres($movie, $details['genres'] ?? []);
        $audit->record($request, 'movie.imported_from_tmdb', $movie, ['tmdb_id' => $data['tmdb_id'], 'title' => $movie->title]);

        return response()->json(['data' => $movie->load('genres')], 201);
    }

    public function searchSeries(Request $request)
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:150'],
            'language' => ['sometimes', 'string', 'max:10'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ]);
        $response = $this->tmdbRequest('/search/tv', [
            'query' => $data['query'],
            'language' => $data['language'] ?? 'es-ES',
            'page' => $data['page'] ?? 1,
        ]);
        if ($response instanceof JsonResponse) {
            return $response;
        }

        return response()->json(['data' => collect($response['results'] ?? [])->map(fn (array $item) => [
            'tmdb_id' => $item['id'] ?? null,
            'title' => $item['name'] ?? null,
            'synopsis' => $item['overview'] ?? null,
            'first_air_year' => isset($item['first_air_date']) ? (int) substr($item['first_air_date'], 0, 4) : null,
            'poster_url' => $this->imageUrl($item['poster_path'] ?? null, 'w500'),
            'backdrop_url' => $this->imageUrl($item['backdrop_path'] ?? null, 'original'),
        ])->all(), 'page' => $response['page'] ?? 1, 'total_pages' => $response['total_pages'] ?? 1]);
    }

    public function importSeries(Request $request, CatalogAuditLogger $audit)
    {
        $data = $request->validate(['tmdb_id' => ['required', 'integer', 'min:1']]);
        if (Series::withTrashed()->where('tmdb_id', $data['tmdb_id'])->exists()) {
            return response()->json(['message' => 'Esta serie ya fue importada.'], 409);
        }
        $details = $this->tmdbRequest('/tv/'.$data['tmdb_id'], ['language' => 'es-ES']);
        if ($details instanceof JsonResponse) {
            return $details;
        }

        $title = $details['name'] ?? $details['original_name'] ?? null;
        if (! $title) {
            return response()->json(['message' => 'TMDB no devolvió un título válido.'], 422);
        }

        $series = Series::create([
            'title' => $title,
            'slug' => Series::uniqueSlug($title),
            'synopsis' => $details['overview'] ?? null,
            'first_air_year' => isset($details['first_air_date']) ? (int) substr($details['first_air_date'], 0, 4) : null,
            'rating' => null,
            'poster_url' => $this->imageUrl($details['poster_path'] ?? null, 'w500'),
            'backdrop_url' => $this->imageUrl($details['backdrop_path'] ?? null, 'original'),
            'tmdb_id' => $data['tmdb_id'],
            'status' => 'draft',
        ]);
        $this->syncGenres($series, $details['genres'] ?? []);
        $audit->record($request, 'series.imported_from_tmdb', $series, ['tmdb_id' => $data['tmdb_id'], 'title' => $series->title]);

        return response()->json(['data' => $series->load('genres')], 201);
    }

    private function syncGenres(Movie|Series $catalogItem, array $tmdbGenres): void
    {
        $genreIds = collect($tmdbGenres)->map(function (array $genre) {
            $name = trim($genre['name'] ?? '');
            if ($name === '') {
                return null;
            }
            $slug = Str::slug($name);
            $existing = Genre::where('name', $name)->orWhere('slug', $slug)->first();

            return ($existing ?? Genre::create([
                'name' => $name,
                'slug' => $slug,
                'is_visible' => true,
            ]))->id;
        })->filter()->all();
        $catalogItem->genres()->sync($genreIds);
    }

    private function tmdbRequest(string $path, array $query): array|JsonResponse
    {
        $token = config('services.tmdb.read_access_token');
        if (! $token) {
            return response()->json(['message' => 'TMDB no está configurado en el entorno del backend.'], 503);
        }

        try {
            $response = Http::acceptJson()->withToken($token)->timeout(12)
                ->get('https://api.themoviedb.org/3'.$path, $query);
        } catch (ConnectionException) {
            return response()->json(['message' => 'No se pudo conectar con TMDB.'], 502);
        }

        if ($response->status() === 404) {
            return response()->json(['message' => 'No se encontró ese registro en TMDB.'], 404);
        }
        if ($response->failed()) {
            return response()->json(['message' => 'TMDB rechazó la solicitud. Revisa la configuración del servidor.'], 502);
        }

        return $response->json();
    }

    private function imageUrl(?string $path, string $size): ?string
    {
        return $path ? rtrim(config('services.tmdb.image_base_url'), '/').'/'.$size.'/'.ltrim($path, '/') : null;
    }
}
