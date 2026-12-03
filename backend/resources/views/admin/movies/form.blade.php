<x-layouts.admin :title="$title->exists ? $title->title : 'Añadir película'">
    @if ($title->exists)
        <x-slot:actions>
            <x-status :on="$title->status === 'published'" />
            <a class="btn" href="{{ route('admin.videos.create', ['para' => "movie:{$title->id}"]) }}"><x-icon name="video" />Añadir video</a>
            <x-action :action="route('admin.movies.toggle', $title->id)" :quiet="false">{{ $title->status === 'published' ? 'Retirar del catálogo' : 'Publicar' }}</x-action>
        </x-slot:actions>
    @endif
    <form class="form" method="post" enctype="multipart/form-data" action="{{ $title->exists ? route('admin.movies.update', $title->id) : route('admin.movies.store') }}">
        @csrf @if ($title->exists) @method('put') @endif
        <div class="form-section">
            <x-field name="title" label="Título" :value="$title->title" maxlength="200" required />
            <x-field name="synopsis" label="Sinopsis" type="textarea" :value="$title->synopsis" />
            <div class="form-grid">
                <x-field name="release_year" label="Año" type="number" :value="$title->release_year" min="1888" max="2100" />
                <x-field name="runtime_minutes" label="Duración en minutos" type="number" :value="$title->runtime_minutes" min="1" max="1000" />
                <x-field name="rating" label="Clasificación" :value="$title->rating" hint="Por ejemplo, PG-13" />
                <x-field name="trailer_url" label="Tráiler" type="url" :value="$title->trailer_url" placeholder="https://" />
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
            <a class="btn" href="{{ route('admin.movies') }}">Volver</a>
        </div>
    </form>
</x-layouts.admin>
