<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Series;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeriesController extends Controller
{
    public function index(Request $request)
    {
        $query = Series::with('genres')->withCount('seasons')->latest('id');
        if ($request->boolean('include_archived')) {
            $query->withTrashed();
        }
        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->string('search')->toString().'%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        return $query->paginate(min(max($request->integer('per_page', 20), 1), 100));
    }

    public function store(Request $request, CatalogAuditLogger $audit)
    {
        $data = $request->validate($this->rules());
        $genreIds = $data['genre_ids'] ?? [];
        unset($data['genre_ids']);
        $data['slug'] = Series::uniqueSlug($data['slug'] ?? $data['title']);
        $data['status'] = 'draft';
        $data['published_at'] = null;
        $series = DB::transaction(function () use ($data, $genreIds) {
            $series = Series::create($data);
            $series->genres()->sync($genreIds);

            return $series->load('genres');
        });
        $audit->record($request, 'series.created', $series, ['title' => $series->title]);

        return response()->json(['data' => $series], 201);
    }

    public function show(Series $series)
    {
        return response()->json(['data' => $series->load(['genres', 'seasons.episodes'])]);
    }

    public function update(Request $request, Series $series, CatalogAuditLogger $audit)
    {
        $data = $request->validate($this->rules($series));
        $genreIds = $data['genre_ids'] ?? null;
        unset($data['genre_ids']);
        if (filled($data['slug'] ?? null)) {
            $data['slug'] = Series::uniqueSlug($data['slug'], $series->id);
        } else {
            unset($data['slug']);
        }
        $series->fill($data)->save();
        if ($genreIds !== null) {
            $series->genres()->sync($genreIds);
        }
        $audit->record($request, 'series.updated', $series, ['title' => $series->title]);

        return response()->json(['data' => $series->load('genres')]);
    }

    public function destroy(Request $request, Series $series, CatalogAuditLogger $audit)
    {
        $series->delete();
        $audit->record($request, 'series.archived', $series, ['title' => $series->title]);

        return response()->json(['message' => 'Serie archivada.']);
    }

    public function publish(Request $request, Series $series, CatalogAuditLogger $audit)
    {
        $series->publish();
        $audit->record($request, 'series.published', $series, ['title' => $series->title]);

        return response()->json(['data' => $series]);
    }

    public function unpublish(Request $request, Series $series, CatalogAuditLogger $audit)
    {
        $series->unpublish();
        $audit->record($request, 'series.unpublished', $series, ['title' => $series->title]);

        return response()->json(['data' => $series]);
    }

    public function restore(Request $request, int $series, CatalogAuditLogger $audit)
    {
        $record = Series::withTrashed()->findOrFail($series);
        $record->restore();
        $audit->record($request, 'series.restored', $record, ['title' => $record->title]);

        return response()->json(['data' => $record]);
    }

    private function rules(?Series $series = null): array
    {
        return [
            'title' => [$series ? 'sometimes' : 'required', 'string', 'max:200'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:220'],
            'synopsis' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'first_air_year' => ['sometimes', 'nullable', 'integer', 'between:1888,2100'],
            'rating' => ['sometimes', 'nullable', 'string', 'max:30'],
            'poster_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'backdrop_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_recommended' => ['sometimes', 'boolean'],
            'genre_ids' => ['sometimes', 'array'],
            'genre_ids.*' => ['integer', 'distinct', 'exists:genres,id'],
        ];
    }
}
