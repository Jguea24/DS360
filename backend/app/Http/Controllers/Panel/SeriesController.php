<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\Panel\SeriesRequest;
use App\Models\Series;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class SeriesController extends TitleController
{
    protected string $model = Series::class;

    protected string $section = 'series';

    protected string $auditName = 'series';

    public function store(SeriesRequest $request): RedirectResponse
    {
        return $this->storeTitle($request);
    }

    public function update(SeriesRequest $request, int $id): RedirectResponse
    {
        return $this->updateTitle($request, $id);
    }

    protected function listQuery(): Builder
    {
        return Series::query()->withCount('seasons');
    }

    protected function editRelations(): array
    {
        return ['genres', 'seasons.episodes' => fn ($episodes) => $episodes->withTrashed()
            ->withExists(['videoSources as has_video' => fn ($sources) => $sources->active()])];
    }
}
