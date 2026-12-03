<x-layouts.admin :title="$banner->exists ? $banner->title : 'Añadir banner'">
    <form class="form" method="post" enctype="multipart/form-data" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}">
        @csrf @if ($banner->exists) @method('put') @endif
        <div class="form-section">
            <x-field name="title" label="Título" :value="$banner->title" maxlength="200" required />
            <x-field name="subtitle" label="Texto secundario" type="textarea" :value="$banner->subtitle" maxlength="1000" />
            <x-media-field name="image" label="Imagen panorámica" :value="$banner->image_url" />
        </div>
        <div class="form-section">
            <h2>Enlace</h2>
            <div class="form-grid">
                <x-field name="movie_id" label="Película" :value="$banner->movie_id" :options="$movies" placeholder="Ninguna" />
                <x-field name="series_id" label="Serie" :value="$banner->series_id" :options="$series" placeholder="Ninguna" />
                <x-field name="cta_label" label="Texto del botón" :value="$banner->cta_label" placeholder="Ver detalles" maxlength="80" />
                <x-field name="sort_order" label="Orden" type="number" :value="$banner->sort_order" min="0" hint="Los números menores salen primero" />
            </div>
        </div>
        <div class="form-section">
            <h2>Cuándo se muestra</h2>
            <div class="form-grid">
                <x-field name="starts_at" label="Desde" type="datetime-local" :value="$banner->starts_at?->format('Y-m-d\TH:i')" />
                <x-field name="ends_at" label="Hasta" type="datetime-local" :value="$banner->ends_at?->format('Y-m-d\TH:i')" />
            </div>
            <x-check name="is_active" label="Visible" :checked="$banner->is_active" />
        </div>
        <div class="form-actions">
            <button class="btn btn-primary">{{ $banner->exists ? 'Guardar cambios' : 'Crear banner' }}</button>
            <a class="btn" href="{{ route('admin.banners') }}">Volver</a>
        </div>
    </form>
</x-layouts.admin>
