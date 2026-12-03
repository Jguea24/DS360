@php
    $actions = [
        'created' => 'se creó', 'updated' => 'se editó', 'published' => 'se publicó', 'unpublished' => 'se retiró', 'archived' => 'se archivó',
        'restored' => 'se restauró', 'deleted' => 'se eliminó', 'activated' => 'se activó', 'deactivated' => 'se ocultó', 'imported_from_tmdb' => 'se importó de TMDB', 'promoted' => 'pasó a administrar',
    ];
    $subjects = ['home_settings' => 'La portada', 'video_source' => 'Un video', 'admin' => 'Una cuenta'];
    $pending = $moviesWithoutVideo->count() + $episodesWithoutVideo->count();
@endphp
<x-layouts.admin title="Resumen">
    <dl class="stats">
        @foreach ($stats as $label => [$published, $total])
            <div class="stat"><dt>{{ $label }}</dt><dd>{{ $published }} <small>de {{ $total }}</small></dd></div>
        @endforeach
    </dl>
    <div class="split">
        <section class="panel">
            <h2>Publicado sin video</h2>
            @if ($pending)
                <ul class="list">
                    @foreach ($moviesWithoutVideo as $movie)
                        <li><span>{{ $movie->title }}</span><a class="btn" href="{{ route('admin.videos.create', ['para' => "movie:{$movie->id}"]) }}" aria-label="Añadir video a {{ $movie->title }}">Añadir video</a></li>
                    @endforeach
                    @foreach ($episodesWithoutVideo as $episode)
                        <li>
                            <span>{{ $episode->title }} <span class="muted">{{ $episode->season->series->title }}, T{{ $episode->season->season_number }} E{{ $episode->episode_number }}</span></span>
                            <a class="btn" href="{{ route('admin.videos.create', ['para' => "episode:{$episode->id}"]) }}" aria-label="Añadir video a {{ $episode->title }}">Añadir video</a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="empty">Todo lo publicado se puede ver</p>
            @endif
        </section>
        <section class="panel">
            <h2>Actividad reciente</h2>
            <ul class="list">
                @forelse ($activity as $entry)
                    @php [$subject, $verb] = explode('.', $entry->action) + [1 => '']; @endphp
                    <li>
                        <span>{{ $entry->metadata['title'] ?? $entry->metadata['name'] ?? $subjects[$subject] ?? 'Un elemento' }} <span class="muted">{{ $actions[$verb] ?? $verb }}</span></span>
                        <time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->locale('es')->diffForHumans(short: true) }}</time>
                    </li>
                @empty
                    <li class="muted">Sin actividad todavía</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.admin>
