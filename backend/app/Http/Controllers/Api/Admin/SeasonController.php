<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Season;
use App\Models\Series;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeasonController extends Controller
{
    public function index(Series $series)
    {
        return response()->json(['data' => $series->seasons()->with('episodes')->get()]);
    }

    public function store(Request $request, Series $series, CatalogAuditLogger $audit)
    {
        $data = $request->validate([
            'season_number' => ['required', 'integer', 'min:0', 'max:1000', Rule::unique('seasons')->where('series_id', $series->id)],
            'title' => ['sometimes', 'nullable', 'string', 'max:200'],
            'synopsis' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ]);
        $season = $series->seasons()->create($data);
        $audit->record($request, 'season.created', $season, ['season_number' => $season->season_number]);

        return response()->json(['data' => $season], 201);
    }

    public function update(Request $request, Season $season, CatalogAuditLogger $audit)
    {
        $season->update($request->validate([
            'season_number' => ['sometimes', 'integer', 'min:0', 'max:1000', Rule::unique('seasons')->where('series_id', $season->series_id)->ignore($season)],
            'title' => ['sometimes', 'nullable', 'string', 'max:200'],
            'synopsis' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ]));
        $audit->record($request, 'season.updated', $season, ['season_number' => $season->season_number]);

        return response()->json(['data' => $season]);
    }

    public function destroy(Request $request, Season $season, CatalogAuditLogger $audit)
    {
        $audit->record($request, 'season.deleted', $season, ['season_number' => $season->season_number]);
        $season->delete();

        return response()->json(['message' => 'Temporada eliminada.']);
    }
}
