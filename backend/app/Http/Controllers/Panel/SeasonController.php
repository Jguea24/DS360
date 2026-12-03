<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Series;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeasonController extends Controller
{
    public function store(Request $request, Series $series, CatalogAuditLogger $audit): RedirectResponse
    {
        $data = $request->validateWithBag('season', [
            'season_number' => ['required', 'integer', 'min:1', 'max:1000', Rule::unique('seasons')->where('series_id', $series->id)],
            'season_title' => ['nullable', 'string', 'max:200'],
        ], ['season_number.unique' => 'Esta serie ya tiene una temporada con ese número.']);
        $season = $series->seasons()->create(['season_number' => $data['season_number'], 'title' => $data['season_title'] ?? null]);
        $audit->record($request, 'season.created', $season, ['title' => "{$series->title}, temporada {$season->season_number}"]);

        return back()->with('success', "Temporada {$season->season_number} creada.");
    }
}
