<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\VideoRequest;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\VideoSource;
use App\Services\CatalogAuditLogger;
use App\Services\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function __construct(private readonly CatalogAuditLogger $audit, private readonly MediaStorage $media) {}

    public function index(): View
    {
        return view('admin.videos.index', ['videos' => VideoSource::with('sourceable')->latest('id')->paginate(30)]);
    }

    public function create(Request $request): View
    {
        return $this->form(
            new VideoSource(['is_active' => true, 'language_code' => 'es', 'provider' => 'self-hosted']),
            $request->string('para')->toString(),
        );
    }

    public function edit(VideoSource $video): View
    {
        return $this->form($video->load('sourceable'));
    }

    public function store(VideoRequest $request): RedirectResponse
    {
        $video = $request->targetModel()->videoSources()->create($this->data($request));
        $this->log($request, 'created', $video);

        return redirect()->route('admin.videos')->with('success', 'Video guardado.');
    }

    public function update(VideoRequest $request, VideoSource $video): RedirectResponse
    {
        $data = $this->data($request);
        $previous = $video->source_url;
        // Dejar la dirección vacía conserva el video actual.
        $video->update(blank($data['source_url'] ?? null) ? Arr::except($data, 'source_url') : $data);
        if ($video->source_url !== $previous) {
            $this->media->deleteVideo($previous);
        }
        $this->log($request, 'updated', $video);

        return redirect()->route('admin.videos')->with('success', 'Cambios guardados.');
    }

    public function destroy(Request $request, VideoSource $video): RedirectResponse
    {
        $video->delete();
        $this->media->deleteVideo($video->source_url);
        $this->log($request, 'deleted', $video);

        return redirect()->route('admin.videos')->with('success', 'Video eliminado.');
    }

    private function form(VideoSource $video, string $target = ''): View
    {
        return view('admin.videos.form', [
            'video' => $video,
            'target' => $target,
            'isPrivate' => $this->media->isPrivate($video->source_url),
            'movies' => Movie::orderBy('title')->pluck('title', 'id'),
            'episodes' => Episode::whereHas('season.series')->with('season.series')->orderBy('season_id')->orderBy('episode_number')->get(),
        ]);
    }

    private function data(VideoRequest $request): array
    {
        $data = Arr::except($request->validated(), ['target', 'video_file', 'subtitle_file']);
        if ($request->hasFile('video_file')) {
            $data['source_url'] = $this->media->storeVideo($request->file('video_file'));
        }
        if ($request->hasFile('subtitle_file')) {
            $data['subtitle_url'] = $this->media->storeSubtitle($request->file('subtitle_file'));
        }

        return $data;
    }

    private function log(Request $request, string $action, VideoSource $video): void
    {
        $this->audit->record($request, "video_source.{$action}", $video, ['title' => $video->sourceable?->title]);
    }
}
