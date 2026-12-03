<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\CatalogAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BannerController extends Controller
{
    public function index(Request $request)
    {
        $query = Banner::query()->with(['movie', 'series']);
        if ($request->boolean('include_archived')) {
            $query->withTrashed();
        }

        return $query->orderBy('sort_order')->orderByDesc('id')->paginate(min(max($request->integer('per_page', 50), 1), 100));
    }

    public function store(Request $request, CatalogAuditLogger $audit)
    {
        $data = $request->validate($this->rules());
        $this->validateTarget($data);
        $banner = Banner::create($data);
        $audit->record($request, 'banner.created', $banner, ['title' => $banner->title]);

        return response()->json(['data' => $banner->load(['movie', 'series'])], 201);
    }

    public function update(Request $request, Banner $banner, CatalogAuditLogger $audit)
    {
        $data = $request->validate($this->rules(false));
        $this->validateTarget([
            ...$banner->only(['movie_id', 'series_id']),
            ...array_intersect_key($data, array_flip(['movie_id', 'series_id'])),
        ]);
        $banner->update($data);
        $audit->record($request, 'banner.updated', $banner, ['title' => $banner->title]);

        return response()->json(['data' => $banner->fresh()->load(['movie', 'series'])]);
    }

    public function destroy(Request $request, Banner $banner, CatalogAuditLogger $audit)
    {
        $audit->record($request, 'banner.archived', $banner, ['title' => $banner->title]);
        $banner->delete();

        return response()->json(['message' => 'Banner archivado.']);
    }

    public function toggle(Request $request, Banner $banner, CatalogAuditLogger $audit)
    {
        $banner->forceFill(['is_active' => ! $banner->is_active])->save();
        $audit->record($request, $banner->is_active ? 'banner.activated' : 'banner.deactivated', $banner, ['title' => $banner->title]);

        return response()->json(['data' => $banner]);
    }

    private function rules(bool $create = true): array
    {
        return [
            'title' => [$create ? 'required' : 'sometimes', 'string', 'max:200'],
            'subtitle' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'image_url' => [$create ? 'required' : 'sometimes', 'string', 'max:2048'],
            'cta_label' => ['sometimes', 'nullable', 'string', 'max:80'],
            'movie_id' => ['sometimes', 'nullable', 'integer', 'exists:movies,id'],
            'series_id' => ['sometimes', 'nullable', 'integer', 'exists:series,id'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    private function validateTarget(array $data): void
    {
        if (! empty($data['movie_id']) && ! empty($data['series_id'])) {
            throw ValidationException::withMessages(['movie_id' => ['El banner puede enlazar a una película o una serie, no a ambas.']]);
        }
    }
}
