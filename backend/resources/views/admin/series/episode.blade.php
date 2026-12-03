<x-layouts.admin :title="$episode->exists ? $episode->title : 'Añadir episodio'" :intro="$season->series->title.', temporada '.$season->season_number">
    @if ($episode->exists)
        <x-slot:actions><a class="btn" href="{{ route('admin.videos.create', ['para' => "episode:{$episode->id}"]) }}"><x-icon name="video" />Añadir video</a></x-slot:actions>
    @endif
    <form class="form" method="post" enctype="multipart/form-data" action="{{ $episode->exists ? route('admin.episodes.update', $episode) : route('admin.episodes.store', $season) }}">
        @csrf @if ($episode->exists) @method('put') @endif
        <div class="form-section">
            <x-field name="title" label="Título" :value="$episode->title" maxlength="200" required />
            <div class="form-grid">
                <x-field name="episode_number" label="Número de episodio" type="number" :value="$episode->episode_number" min="1" required />
                <x-field name="runtime_minutes" label="Duración en minutos" type="number" :value="$episode->runtime_minutes" min="1" max="1000" />
            </div>
            <x-field name="synopsis" label="Sinopsis" type="textarea" :value="$episode->synopsis" />
            <x-media-field name="still" label="Imagen del episodio" :value="$episode->still_url" />
        </div>
        <div class="form-actions">
            <button class="btn btn-primary">{{ $episode->exists ? 'Guardar cambios' : 'Guardar borrador' }}</button>
            <a class="btn" href="{{ route('admin.series.edit', $season->series_id) }}">Volver</a>
        </div>
    </form>
</x-layouts.admin>
