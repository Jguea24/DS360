<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\BannerRequest;
use App\Models\Banner;
use App\Models\Movie;
use App\Models\Series;
use App\Services\CatalogAuditLogger;
use App\Services\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(private readonly CatalogAuditLogger $audit, private readonly MediaStorage $media) {}

    public function index(): View
    {
        return view('admin.banners.index', ['banners' => Banner::with(['movie', 'series'])->orderBy('sort_order')->orderByDesc('id')->get()]);
    }

    public function create(): View
    {
        return $this->form(new Banner(['is_active' => true, 'sort_order' => (int) Banner::max('sort_order') + 1]));
    }

    public function edit(Banner $banner): View
    {
        return $this->form($banner);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $banner = Banner::create($this->data($request));
        $this->log($request, 'created', $banner);

        return redirect()->route('admin.banners')->with('success', 'Banner creado.');
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $banner->update($this->data($request));
        $this->log($request, 'updated', $banner);

        return redirect()->route('admin.banners')->with('success', 'Banner guardado.');
    }

    public function toggle(Request $request, Banner $banner): RedirectResponse
    {
        $banner->update(['is_active' => ! $banner->is_active]);
        $this->log($request, $banner->is_active ? 'activated' : 'deactivated', $banner);

        return back()->with('success', $banner->is_active ? 'Banner visible.' : 'Banner oculto.');
    }

    public function destroy(Request $request, Banner $banner): RedirectResponse
    {
        $banner->delete();
        $this->log($request, 'archived', $banner);

        return redirect()->route('admin.banners')->with('success', 'Banner archivado.');
    }

    private function form(Banner $banner): View
    {
        return view('admin.banners.form', [
            'banner' => $banner,
            'movies' => Movie::orderBy('title')->pluck('title', 'id'),
            'series' => Series::orderBy('title')->pluck('title', 'id'),
        ]);
    }

    private function data(BannerRequest $request): array
    {
        return $this->media->replaceWithUploads($request->validated(), ['image_file' => 'image_url']);
    }

    private function log(Request $request, string $action, Banner $banner): void
    {
        $this->audit->record($request, "banner.{$action}", $banner, ['title' => $banner->title]);
    }
}
