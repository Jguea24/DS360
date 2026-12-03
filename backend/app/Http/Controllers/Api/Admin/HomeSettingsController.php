<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeSetting;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\Request;

class HomeSettingsController extends Controller
{
    public function show()
    {
        $settings = HomeSetting::with('heroMovie.genres')->find(1);

        return response()->json(['data' => $settings ?? [
            'hero_movie_id' => null, 'banner_image_url' => null, 'cover_image_url' => null,
            'hero_title' => null, 'hero_description' => null, 'primary_cta_label' => null,
            'primary_cta_action' => null, 'sections' => [],
        ]]);
    }

    public function update(Request $request, CatalogAuditLogger $audit)
    {
        $data = $request->validate([
            'hero_movie_id' => ['sometimes', 'nullable', 'exists:movies,id'],
            'banner_image_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'cover_image_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'hero_title' => ['sometimes', 'nullable', 'string', 'max:200'],
            'hero_description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'primary_cta_label' => ['sometimes', 'nullable', 'string', 'max:80'],
            'primary_cta_action' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sections' => ['sometimes', 'array', 'max:30'],
            'sections.*.key' => ['required_with:sections', 'string', 'max:80'],
            'sections.*.title' => ['required_with:sections', 'string', 'max:150'],
            'sections.*.description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'sections.*.content_type' => ['required_with:sections', 'in:movies,series,mixed'],
            'sections.*.source' => ['required_with:sections', 'in:latest,featured,recommended,genre,manual'],
            'sections.*.genre_id' => ['required_if:sections.*.source,genre', 'nullable', 'exists:genres,id'],
            'sections.*.visible' => ['sometimes', 'boolean'],
            'sections.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'sections.*.items' => ['sometimes', 'array', 'max:100'],
            'sections.*.items.*.type' => ['required_with:sections.*.items', 'in:movie,series'],
            'sections.*.items.*.id' => ['required_with:sections.*.items', 'integer', 'min:1'],
        ]);

        $settings = HomeSetting::firstOrNew(['id' => 1]);
        $settings->fill($data)->save();
        $audit->record($request, 'home_settings.updated', $settings, ['sections_count' => count($settings->sections ?? [])]);

        return response()->json(['data' => $settings->fresh()->load('heroMovie.genres')]);
    }
}
