<?php

namespace App\Http\Controllers\Panel;

use App\Http\Requests\Panel\MovieRequest;
use App\Models\Movie;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class MovieController extends TitleController
{
    protected string $model = Movie::class;

    protected string $section = 'movies';

    protected string $auditName = 'movie';

    public function store(MovieRequest $request): RedirectResponse
    {
        return $this->storeTitle($request);
    }

    public function update(MovieRequest $request, int $id): RedirectResponse
    {
        return $this->updateTitle($request, $id);
    }

    protected function listQuery(): Builder
    {
        return Movie::query()->withExists(['videoSources as has_video' => fn ($sources) => $sources->active()]);
    }

    protected function editRelations(): array
    {
        return ['genres', 'videoSources'];
    }
}
