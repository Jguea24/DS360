<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GenreController extends Controller
{
    public function index(): View
    {
        return view('admin.genres', ['genres' => Genre::withCount(['movies', 'series'])->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request, CatalogAuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:genres,name']], [
            'name.unique' => 'Ya existe una categoría con ese nombre.',
        ]);
        $genre = Genre::create([...$data, 'slug' => Genre::uniqueSlug($data['name'])]);
        $audit->record($request, 'genre.created', $genre, ['title' => $genre->name]);

        return back()->with('success', "Categoría «{$genre->name}» creada.");
    }

    public function update(Request $request, Genre $genre, CatalogAuditLogger $audit): RedirectResponse
    {
        $data = $request->validateWithBag('genre'.$genre->id, [
            'name' => ['required', 'string', 'max:100', Rule::unique('genres')->ignore($genre)],
        ], ['name.unique' => 'Ya existe una categoría con ese nombre.']);
        $genre->update([...$data, 'is_visible' => $request->boolean('is_visible')]);
        $audit->record($request, 'genre.updated', $genre, ['title' => $genre->name]);

        return back()->with('success', "Categoría «{$genre->name}» guardada.");
    }

    public function destroy(Request $request, Genre $genre, CatalogAuditLogger $audit): RedirectResponse
    {
        $genre->delete();
        $audit->record($request, 'genre.deleted', $genre, ['title' => $genre->name]);

        return back()->with('success', "Categoría «{$genre->name}» eliminada.");
    }
}
