<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\HomeSetting;
use App\Models\Movie;
use App\Rules\MediaReference;
use App\Services\CatalogAuditLogger;
use App\Services\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'settings' => HomeSetting::find(1) ?? new HomeSetting,
            'movies' => Movie::published()->orderBy('title')->pluck('title', 'id'),
        ]);
    }

    public function update(Request $request, CatalogAuditLogger $audit, MediaStorage $media): RedirectResponse
    {
        $data = $request->validate([
            'hero_movie_id' => ['nullable', 'exists:movies,id'],
            'hero_title' => ['nullable', 'string', 'max:200'],
            'hero_description' => ['nullable', 'string', 'max:5000'],
            'banner_image_url' => ['nullable', 'string', 'max:2048', new MediaReference],
            'cover_image_url' => ['nullable', 'string', 'max:2048', new MediaReference],
            'banner_file' => ['nullable', 'image', 'max:20480'],
            'cover_file' => ['nullable', 'image', 'max:20480'],
            'primary_cta_label' => ['nullable', 'string', 'max:80'],
            'primary_cta_action' => ['nullable', 'string', 'max:255'],
        ]);
        $settings = HomeSetting::find(1) ?? (new HomeSetting)->forceFill(['id' => 1]);
        $settings->fill($media->replaceWithUploads($data, ['banner_file' => 'banner_image_url', 'cover_file' => 'cover_image_url']))->save();
        $audit->record($request, 'home_settings.updated', $settings);

        return back()->with('success', 'Portada guardada.');
    }
}
