<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Season;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EpisodeController extends Controller
{
    public function index(Season $season)
    {
        return response()->json(['data' => $season->episodes()->with('videoSources')->get()]);
    }

    public function store(Request $request, Season $season, CatalogAuditLogger $audit)
    {
        $episode = $season->episodes()->create($request->validate($this->rules($season)));
        $audit->record($request, 'episode.created', $episode, ['title' => $episode->title]);

        return response()->json(['data' => $episode], 201);
    }

    public function show(Episode $episode)
    {
        return response()->json(['data' => $episode->load('videoSources')]);
    }

    public function update(Request $request, Episode $episode, CatalogAuditLogger $audit)
    {
        $episode->update($request->validate($this->rules($episode->season, $episode)));
        $audit->record($request, 'episode.updated', $episode, ['title' => $episode->title]);

        return response()->json(['data' => $episode->load('videoSources')]);
    }

    public function destroy(Request $request, Episode $episode, CatalogAuditLogger $audit)
    {
        $episode->delete();
        $audit->record($request, 'episode.archived', $episode, ['title' => $episode->title]);

        return response()->json(['message' => 'Episodio archivado.']);
    }

    public function publish(Request $request, Episode $episode, CatalogAuditLogger $audit)
    {
        $episode->publish();
        $audit->record($request, 'episode.published', $episode, ['title' => $episode->title]);

        return response()->json(['data' => $episode]);
    }

    public function unpublish(Request $request, Episode $episode, CatalogAuditLogger $audit)
    {
        $episode->unpublish();
        $audit->record($request, 'episode.unpublished', $episode, ['title' => $episode->title]);

        return response()->json(['data' => $episode]);
    }

    private function rules(Season $season, ?Episode $episode = null): array
    {
        return [
            'episode_number' => [$episode ? 'sometimes' : 'required', 'integer', 'min:1', 'max:10000',
                Rule::unique('episodes')->where('season_id', $season->id)->ignore($episode)],
            'title' => [$episode ? 'sometimes' : 'required', 'string', 'max:200'],
            'synopsis' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'runtime_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,1000'],
            'still_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ];
    }
}
