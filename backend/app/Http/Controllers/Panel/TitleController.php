<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\MovieRequest;
use App\Models\Genre;
use App\Models\Movie;
use App\Models\Series;
use App\Services\CatalogAuditLogger;
use App\Services\MediaStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Acciones comunes a películas y series. */
abstract class TitleController extends Controller
{
    /** @var class-string<Movie|Series> */
    protected string $model;

    /** Carpeta de vistas y prefijo de las rutas: "movies" o "series". */
    protected string $section;

    /** Prefijo en el registro de actividad: "movie" o "series". */
    protected string $auditName;

    public function __construct(private readonly CatalogAuditLogger $audit, private readonly MediaStorage $media) {}

    abstract protected function listQuery(): Builder;

    /** Relaciones que necesita la pantalla de edición. */
    abstract protected function editRelations(): array;

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $archived = $request->boolean('archivadas');

        return view("admin.{$this->section}.index", [
            'items' => $this->listQuery()->with('genres')
                ->when($archived, fn (Builder $query) => $query->onlyTrashed())
                ->when($search, fn (Builder $query) => $query->where('title', 'like', "%{$search}%"))
                ->latest('id')->paginate(30)->withQueryString(),
            'search' => $search,
            'archived' => $archived,
        ]);
    }

    public function create(): View
    {
        return $this->form(new $this->model);
    }

    public function edit(int $id): View
    {
        return $this->form($this->model::with($this->editRelations())->findOrFail($id));
    }

    public function toggle(Request $request, int $id): RedirectResponse
    {
        $title = $this->model::findOrFail($id);
        $publish = $title->status !== 'published';
        $publish ? $title->publish() : $title->unpublish();
        $this->log($request, $publish ? 'published' : 'unpublished', $title);

        return back()->with('success', $publish ? "«{$title->title}» ya está en el catálogo." : "«{$title->title}» se retiró del catálogo.");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $title = $this->model::findOrFail($id);
        $title->delete();
        $this->log($request, 'archived', $title);

        return redirect()->route("admin.{$this->section}")->with('success', "«{$title->title}» se archivó. Puedes restaurar el título cuando quieras.");
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $title = $this->model::onlyTrashed()->findOrFail($id);
        $title->restore();
        $this->log($request, 'restored', $title);

        return redirect()->route("admin.{$this->section}")->with('success', "«{$title->title}» vuelve a estar disponible.");
    }

    protected function storeTitle(MovieRequest $request): RedirectResponse
    {
        $title = new $this->model(['status' => 'draft', 'slug' => $this->model::uniqueSlug($request->validated('title'))]);
        $this->save($request, $title);
        $this->log($request, 'created', $title);

        return redirect()->route("admin.{$this->section}")->with('success', "«{$title->title}» se guardó como borrador.");
    }

    protected function updateTitle(MovieRequest $request, int $id): RedirectResponse
    {
        $title = $this->model::findOrFail($id);
        $this->save($request, $title);
        $this->log($request, 'updated', $title);

        return redirect()->route("admin.{$this->section}.edit", $title->id)->with('success', 'Cambios guardados.');
    }

    private function form(Movie|Series $title): View
    {
        return view("admin.{$this->section}.form", [
            'title' => $title,
            'genres' => Genre::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    private function save(MovieRequest $request, Movie|Series $title): void
    {
        $data = $this->media->replaceWithUploads($request->validated(), [
            'poster_file' => 'poster_url', 'backdrop_file' => 'backdrop_url',
        ]);

        DB::transaction(function () use ($title, $data): void {
            $title->fill(Arr::except($data, 'genre_ids'))->save();
            $title->genres()->sync($data['genre_ids'] ?? []);
        });
    }

    private function log(Request $request, string $action, Movie|Series $title): void
    {
        $this->audit->record($request, "{$this->auditName}.{$action}", $title, ['title' => $title->title]);
    }
}
