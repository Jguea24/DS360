<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MovieController extends Controller
{
    public function index(Request $request)
    {
        $query = Movie::query()->with('genres')->latest('id');
        if ($request->boolean('include_archived')) {
            $query->withTrashed();
        }
        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->string('search')->toString().'%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('genre_id')) {
            $query->whereHas('genres', fn ($genres) => $genres->whereKey($request->integer('genre_id')));
        }

        return $query->paginate(min(max($request->integer('per_page', 20), 1), 100));
    }

    public function store(Request $request, CatalogAuditLogger $audit)
    {
        $data = $request->validate($this->rules());
        $genreIds = $data['genre_ids'] ?? [];
        unset($data['genre_ids']);
        $data['slug'] = Movie::uniqueSlug($data['slug'] ?? $data['title']);
        $data['status'] = 'draft';
        $data['published_at'] = null;

        $movie = DB::transaction(function () use ($data, $genreIds) {
            $movie = Movie::create($data);
            $movie->genres()->sync($genreIds);

            return $movie->load('genres');
        });

        $audit->record($request, 'movie.created', $movie, ['title' => $movie->title]);

        return response()->json(['data' => $movie], 201);
    }

    public function show(Movie $movie)
    {
        return response()->json(['data' => $movie->load('genres')]);
    }

    public function update(Request $request, Movie $movie, CatalogAuditLogger $audit)
    {
        $data = $request->validate($this->rules($movie));
        $genreIds = $data['genre_ids'] ?? null;
        unset($data['genre_ids']);
        if (filled($data['slug'] ?? null)) {
            $data['slug'] = Movie::uniqueSlug($data['slug'], $movie->id);
        } else {
            unset($data['slug']);
        }
        $movie->fill($data)->save();
        if ($genreIds !== null) {
            $movie->genres()->sync($genreIds);
        }
        $movie->load('genres');
        $audit->record($request, 'movie.updated', $movie, ['title' => $movie->title]);

        return response()->json(['data' => $movie]);
    }

    public function destroy(Request $request, Movie $movie, CatalogAuditLogger $audit)
    {
        $movie->delete();
        $audit->record($request, 'movie.archived', $movie, ['title' => $movie->title]);

        return response()->json(['message' => 'Película archivada.']);
    }

    public function publish(Request $request, Movie $movie, CatalogAuditLogger $audit)
    {
        $movie->publish();
        $audit->record($request, 'movie.published', $movie, ['title' => $movie->title]);

        return response()->json(['data' => $movie->load('genres')]);
    }

    public function unpublish(Request $request, Movie $movie, CatalogAuditLogger $audit)
    {
        $movie->unpublish();
        $audit->record($request, 'movie.unpublished', $movie, ['title' => $movie->title]);

        return response()->json(['data' => $movie]);
    }

    public function restore(Request $request, int $movie, CatalogAuditLogger $audit)
    {
        $record = Movie::withTrashed()->findOrFail($movie);
        $record->restore();
        $audit->record($request, 'movie.restored', $record, ['title' => $record->title]);

        return response()->json(['data' => $record->load('genres')]);
    }

    private function rules(?Movie $movie = null): array
    {
        return [
            'title' => [$movie ? 'sometimes' : 'required', 'string', 'max:200'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:220'],
            'synopsis' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'release_year' => ['sometimes', 'nullable', 'integer', 'between:1888,2100'],
            'runtime_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,1000'],
            'rating' => ['sometimes', 'nullable', 'string', 'max:30'],
            'poster_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'backdrop_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'trailer_url' => ['sometimes', 'nullable', 'url:http,https', 'max:2048'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_recommended' => ['sometimes', 'boolean'],
            'genre_ids' => ['sometimes', 'array'],
            'genre_ids.*' => ['integer', 'distinct', 'exists:genres,id'],
        ];
    }
}
