<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\Request;

class GenreController extends Controller
{
    public function index()
    {
        return Genre::withCount(['movies', 'series'])->orderBy('sort_order')->orderBy('name')->paginate(100);
    }

    public function store(Request $request, CatalogAuditLogger $audit)
    {
        $data = $this->validated($request);
        $data['slug'] = Genre::uniqueSlug($data['slug'] ?? $data['name']);
        $genre = Genre::create($data);
        $audit->record($request, 'genre.created', $genre, ['name' => $genre->name]);

        return response()->json(['data' => $genre], 201);
    }

    public function update(Request $request, Genre $genre, CatalogAuditLogger $audit)
    {
        $data = $this->validated($request, $genre);
        if (filled($data['slug'] ?? null)) {
            $data['slug'] = Genre::uniqueSlug($data['slug'], $genre->id);
        } else {
            unset($data['slug']);
        }
        $genre->update($data);
        $audit->record($request, 'genre.updated', $genre, ['name' => $genre->name]);

        return response()->json(['data' => $genre]);
    }

    public function destroy(Request $request, Genre $genre, CatalogAuditLogger $audit)
    {
        $genre->delete();
        $audit->record($request, 'genre.deleted', $genre, ['name' => $genre->name]);

        return response()->json(['message' => 'Categoría eliminada.']);
    }

    private function validated(Request $request, ?Genre $genre = null): array
    {
        $suffix = $genre ? ','.$genre->id : '';

        return $request->validate([
            'name' => [$genre ? 'sometimes' : 'required', 'string', 'max:100', 'unique:genres,name'.$suffix],
            'slug' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'is_visible' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
        ]);
    }
}
