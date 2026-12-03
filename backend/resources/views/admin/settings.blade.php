<x-layouts.admin title="Portada" intro="Se muestra al inicio cuando no hay banners visibles">
    <form class="form" method="post" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}">
        @csrf @method('put')
        <div class="form-section">
            <x-field name="hero_movie_id" label="Película destacada" :value="$settings->hero_movie_id" :options="$movies" placeholder="La más reciente" />
            <x-field name="hero_title" label="Título" :value="$settings->hero_title" hint="Vacío usa el título de la película" />
            <x-field name="hero_description" label="Descripción" type="textarea" :value="$settings->hero_description" />
            <div class="form-grid">
                <x-field name="primary_cta_label" label="Texto del botón" :value="$settings->primary_cta_label" placeholder="Ver detalles" />
                <x-field name="primary_cta_action" label="Acción del botón en la app" :value="$settings->primary_cta_action" placeholder="movie:mi-pelicula" />
                <x-media-field name="banner_image" file="banner_file" label="Imagen panorámica" :value="$settings->banner_image_url" />
                <x-media-field name="cover_image" file="cover_file" label="Imagen de portada" :value="$settings->cover_image_url" />
            </div>
        </div>
        <div class="form-actions"><button class="btn btn-primary">Guardar portada</button></div>
    </form>
</x-layouts.admin>
