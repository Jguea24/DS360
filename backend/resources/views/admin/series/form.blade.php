<x-layouts.admin :title="$title->exists ? $title->title : 'Añadir serie'">
    @if ($title->exists)
        <x-slot:actions>
            <x-status :on="$title->status === 'published'" />
            <x-action :action="route('admin.series.toggle', $title->id)" :quiet="false">{{ $title->status === 'published' ? 'Retirar del catálogo' : 'Publicar' }}</x-action>
        </x-slot:actions>
        <section class="panel">
            <h2>Temporadas y episodios</h2>
            @foreach ($title->seasons as $season)
                <div class="season">
                    <div class="season-head">
                        <h3>Temporada {{ $season->season_number }}@if ($season->title): {{ $season->title }}@endif</h3>
                        <a class="btn btn-quiet" href="{{ route('admin.episodes.create', $season) }}"><x-icon name="plus" />Añadir episodio</a>
                    </div>
                    @if ($season->episodes->isNotEmpty())
                        <div class="table-wrap"><table>
                            <thead><tr><th>Episodio</th><th>Estado</th><th>Video</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                            <tbody>
                                @foreach ($season->episodes as $episode)
                                    <tr>
                                        <td><div class="cell-title"><span class="muted tabular">{{ $episode->episode_number }}</span>@if ($episode->trashed()){{ $episode->title }}@else<a href="{{ route('admin.episodes.edit', $episode) }}">{{ $episode->title }}</a>@endif</div></td>
                                        <td>@if ($episode->trashed())<span class="muted">Archivado</span>@else<x-status :on="$episode->status === 'published'" />@endif</td>
                                        <td><x-status :on="$episode->has_video" yes="Listo" no="Falta" /></td>
                                        <td><div class="row-actions">
                                            @if ($episode->trashed())
                                                <x-action :action="route('admin.episodes.restore', $episode->id)">Restaurar</x-action>
                                            @else
                                                <x-action :action="route('admin.episodes.toggle', $episode)">{{ $episode->status === 'published' ? 'Retirar' : 'Publicar' }}</x-action>
                                                <x-action :action="route('admin.episodes.destroy', $episode)" method="delete" danger :confirm="'¿Archivar «'.$episode->title.'»?'">Archivar</x-action>
                                            @endif
                                        </div></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </div>
            @endforeach
            <form class="inline-form" method="post" action="{{ route('admin.seasons.store', $title->id) }}">
                @csrf
                <x-field name="season_number" label="Nueva temporada" type="number" :value="(int) $title->seasons->max('season_number') + 1" bag="season" min="1" max="1000" required />
                <x-field name="season_title" label="Título (opcional)" bag="season" />
                <button class="btn">Añadir temporada</button>
            </form>
        </section>
    @endif
    <form class="form" method="post" enctype="multipart/form-data" action="{{ $title->exists ? route('admin.series.update', $title->id) : route('admin.series.store') }}">
        @csrf @if ($title->exists) @method('put') @endif
        <div class="form-section">
            @if ($title->exists)<h2>Datos de la serie</h2>@endif
            <x-field name="title" label="Título" :value="$title->title" maxlength="200" required />
            <x-field name="synopsis" label="Sinopsis" type="textarea" :value="$title->synopsis" />
            <div class="form-grid">
                <x-field name="first_air_year" label="Año de estreno" type="number" :value="$title->first_air_year" min="1888" max="2100" />
                <x-field name="rating" label="Clasificación" :value="$title->rating" hint="Por ejemplo, TV-14" />
            </div>
        </div>
        <div class="form-section">
            <h2>Imágenes</h2>
            <div class="form-grid">
                <x-media-field name="poster" label="Cartel vertical" :value="$title->poster_url" />
                <x-media-field name="backdrop" label="Imagen panorámica" :value="$title->backdrop_url" />
            </div>
        </div>
        <div class="form-section">
            <h2>Dónde aparece</h2>
            <x-genre-checks :genres="$genres" :selected="$title->genres->modelKeys()" />
            <div class="checks">
                <x-check name="is_featured" label="Destacada" :checked="$title->is_featured" />
                <x-check name="is_recommended" label="Recomendada" :checked="$title->is_recommended" />
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary">{{ $title->exists ? 'Guardar cambios' : 'Guardar borrador' }}</button>
            <a class="btn" href="{{ route('admin.series') }}">Volver</a>
        </div>
    </form>
</x-layouts.admin>
