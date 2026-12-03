<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\VideoSource;
use App\Services\CatalogAuditLogger;
use App\Services\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VideoSourceController extends Controller
{
    public function index(Request $request)
    {
        return VideoSource::query()
            ->when($request->filled('active'), fn ($query) => $query->where('is_active', $request->boolean('active')))
            ->latest('id')->paginate(min(max($request->integer('per_page', 20), 1), 100));
    }

    public function store(Request $request, CatalogAuditLogger $audit)
    {
        $data = $request->validate($this->rules());
        $movieId = $data['movie_id'] ?? null;
        $episodeId = $data['episode_id'] ?? null;
        unset($data['movie_id'], $data['episode_id']);

        if ((bool) $movieId === (bool) $episodeId) {
            throw ValidationException::withMessages(['movie_id' => ['Indica exactamente una película o un episodio.']]);
        }
        if (empty($data['source_url']) && empty($data['provider_asset_id'])) {
            throw ValidationException::withMessages(['source_url' => ['Indica una URL de origen o un identificador del proveedor.']]);
        }

        $parent = $movieId ? Movie::findOrFail($movieId) : Episode::findOrFail($episodeId);
        $source = $parent->videoSources()->create($data);
        $audit->record($request, 'video_source.created', $source, ['provider' => $source->provider]);

        return response()->json(['data' => $source], 201);
    }

    public function show(VideoSource $video)
    {
        return response()->json(['data' => $video->load('sourceable')]);
    }

    public function update(Request $request, VideoSource $video, CatalogAuditLogger $audit)
    {
        $video->update($request->validate($this->rules(false)));
        $audit->record($request, 'video_source.updated', $video, ['provider' => $video->provider]);

        return response()->json(['data' => $video]);
    }

    public function activate(Request $request, VideoSource $video, CatalogAuditLogger $audit)
    {
        $video->forceFill(['is_active' => true])->save();
        $audit->record($request, 'video_source.activated', $video, ['provider' => $video->provider]);

        return response()->json(['data' => $video]);
    }

    public function deactivate(Request $request, VideoSource $video, CatalogAuditLogger $audit)
    {
        $video->forceFill(['is_active' => false])->save();
        $audit->record($request, 'video_source.deactivated', $video, ['provider' => $video->provider]);

        return response()->json(['data' => $video]);
    }

    public function destroy(Request $request, VideoSource $video, CatalogAuditLogger $audit, MediaStorage $media)
    {
        $audit->record($request, 'video_source.deleted', $video, ['provider' => $video->provider]);
        $media->deleteVideo($video->source_url);
        $video->delete();

        return response()->json(['message' => 'Fuente de reproducción eliminada.']);
    }

    private function rules(bool $withParent = true): array
    {
        return [
            'movie_id' => [$withParent ? 'required_without:episode_id' : 'prohibited', 'integer', 'exists:movies,id'],
            'episode_id' => [$withParent ? 'required_without:movie_id' : 'prohibited', 'integer', 'exists:episodes,id'],
            'provider' => [$withParent ? 'required' : 'sometimes', 'string', 'max:80'],
            'provider_asset_id' => ['sometimes', 'nullable', 'string', 'max:255'],
            'source_url' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'subtitle_url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'language_code' => ['sometimes', 'string', 'max:12'],
            'subtitle_languages' => ['sometimes', 'array', 'max:20'],
            'subtitle_languages.*' => ['string', 'max:12'],
            'quality' => ['sometimes', 'nullable', 'string', 'max:30'],
            'format' => ['sometimes', 'nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
