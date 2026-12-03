<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Season;
use App\Rules\MediaReference;
use App\Services\CatalogAuditLogger;
use App\Services\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EpisodeController extends Controller
{
    public function __construct(private readonly CatalogAuditLogger $audit, private readonly MediaStorage $media) {}

    public function create(Season $season): View
    {
        return view('admin.series.episode', [
            'season' => $season->load('series'),
            'episode' => new Episode(['episode_number' => (int) $season->episodes()->withTrashed()->max('episode_number') + 1]),
        ]);
    }

    public function edit(Episode $episode): View
    {
        return view('admin.series.episode', ['season' => $episode->season->load('series'), 'episode' => $episode->load('videoSources')]);
    }

    public function store(Request $request, Season $season): RedirectResponse
    {
        $episode = $season->episodes()->create($this->validated($request, $season));
        $this->log($request, 'created', $episode);

        return $this->backToSeries($episode, "«{$episode->title}» se guardó como borrador.");
    }

    public function update(Request $request, Episode $episode): RedirectResponse
    {
        $episode->update($this->validated($request, $episode->season, $episode));
        $this->log($request, 'updated', $episode);

        return $this->backToSeries($episode, 'Episodio guardado.');
    }

    public function toggle(Request $request, Episode $episode): RedirectResponse
    {
        $publish = $episode->status !== 'published';
        $publish ? $episode->publish() : $episode->unpublish();
        $this->log($request, $publish ? 'published' : 'unpublished', $episode);

        return $this->backToSeries($episode, $publish ? 'Episodio publicado.' : 'Episodio retirado del catálogo.');
    }

    public function destroy(Request $request, Episode $episode): RedirectResponse
    {
        $episode->delete();
        $this->log($request, 'archived', $episode);

        return $this->backToSeries($episode, 'Episodio archivado.');
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $episode = Episode::onlyTrashed()->findOrFail($id);
        $episode->restore();
        $this->log($request, 'restored', $episode);

        return $this->backToSeries($episode, 'Episodio restaurado.');
    }

    private function validated(Request $request, Season $season, ?Episode $episode = null): array
    {
        $data = $request->validate([
            'episode_number' => ['required', 'integer', 'min:1', 'max:10000', Rule::unique('episodes')->where('season_id', $season->id)->ignore($episode)],
            'title' => ['required', 'string', 'max:200'],
            'synopsis' => ['nullable', 'string', 'max:10000'],
            'runtime_minutes' => ['nullable', 'integer', 'between:1,1000'],
            'still_url' => ['nullable', 'string', 'max:2048', new MediaReference],
            'still_file' => ['nullable', 'image', 'max:10240'],
        ], ['episode_number.unique' => 'Ya hay un episodio con ese número en la temporada. Revisa también los archivados.']);

        return $this->media->replaceWithUploads($data, ['still_file' => 'still_url']);
    }

    private function backToSeries(Episode $episode, string $message): RedirectResponse
    {
        return redirect()->route('admin.series.edit', $episode->season->series_id)->with('success', $message);
    }

    private function log(Request $request, string $action, Episode $episode): void
    {
        $this->audit->record($request, "episode.{$action}", $episode, ['title' => $episode->title]);
    }
}
