@php
    $current = old('target', $target);
    $languages = ['es' => 'Español', 'en' => 'Inglés', 'fr' => 'Francés'];
    $selectedSubtitles = session()->hasOldInput() ? (array) old('subtitle_languages', []) : ($video->subtitle_languages ?? []);
@endphp
<x-layouts.admin :title="$video->exists ? 'Editar video' : 'Añadir video'" :intro="$video->sourceable?->title">
    <form class="form" method="post" enctype="multipart/form-data" action="{{ $video->exists ? route('admin.videos.update', $video) : route('admin.videos.store') }}">
        @csrf @if ($video->exists) @method('put') @endif
        <div class="form-section">
            @unless ($video->exists)
                <div class="field">
                    <label for="target">Película o episodio</label>
                    <select class="input" id="target" name="target" required>
                        <option value="">Elige un título</option>
                        <optgroup label="Películas">
                            @foreach ($movies as $id => $name)<option value="movie:{{ $id }}" @selected($current === "movie:$id")>{{ $name }}</option>@endforeach
                        </optgroup>
                        <optgroup label="Episodios">
                            @foreach ($episodes as $episode)
                                <option value="episode:{{ $episode->id }}" @selected($current === "episode:{$episode->id}")>{{ $episode->season->series->title }}, T{{ $episode->season->season_number }} E{{ $episode->episode_number }}: {{ $episode->title }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                    @error('target')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            @endunless
            <x-field name="video_file" label="Subir archivo" type="file" accept="video/mp4,video/quicktime" :hint="($isPrivate ? 'Ya hay un archivo guardado; sube otro para reemplazarlo. ' : '').'MP4 o MOV, hasta 38 MB'" />
            <x-field name="source_url" label="O dirección de streaming" :value="$isPrivate ? null : $video->source_url" placeholder="https://" hint="Enlace directo a un MP4 o a una lista HLS (.m3u8)" />
        </div>
        <div class="form-section">
            <h2>Versión</h2>
            <div class="form-grid">
                <x-field name="language_code" label="Idioma del audio" :value="$video->language_code" :options="$languages + array_filter([$video->language_code => $video->language_code])" required />
                <x-field name="quality" label="Calidad" :value="$video->quality" placeholder="1080p" />
                <x-field name="provider" label="Proveedor" :value="$video->provider" required hint="Deja self-hosted si subes el archivo" />
            </div>
        </div>
        <div class="form-section">
            <h2>Subtítulos</h2>
            <div class="form-grid">
                <x-field name="subtitle_file" label="Subir archivo" type="file" accept=".vtt,.srt" hint="VTT o SRT" />
                <x-field name="subtitle_url" label="O dirección" :value="$video->subtitle_url" placeholder="https://" />
            </div>
            <fieldset class="checks">
                <legend class="label">Idioma de los subtítulos</legend>
                @foreach ($languages as $code => $name)
                    <label class="check"><input type="checkbox" name="subtitle_languages[]" value="{{ $code }}" @checked(in_array($code, $selectedSubtitles))>{{ $name }}</label>
                @endforeach
            </fieldset>
        </div>
        <x-check name="is_active" label="Disponible para ver" :checked="$video->is_active" />
        <div class="form-actions">
            <button class="btn btn-primary">{{ $video->exists ? 'Guardar cambios' : 'Guardar video' }}</button>
            <a class="btn" href="{{ route('admin.videos') }}">Volver</a>
        </div>
    </form>
</x-layouts.admin>
