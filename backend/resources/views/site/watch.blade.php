@php
    $languages = ['es' => 'Español', 'en' => 'Inglés', 'fr' => 'Francés'];
    $label = fn (array $source) => implode(' · ', array_filter([$languages[$source['language_code']] ?? $source['language_code'], $source['quality']]));
@endphp
<x-layouts.base :title="$heading" :css="['site']">
    <div class="watch">
        <header>
            <a class="btn" href="{{ $backUrl }}" aria-label="Volver a la ficha"><x-icon name="arrow-left" /></a>
            <div>
                <h1>{{ $heading }}</h1>
                @if ($context)<p>{{ $context }}</p>@endif
            </div>
        </header>
        <main class="watch-stage">
            @if ($sources)
                <video controls playsinline preload="metadata" data-player data-progress="{{ $progressKey }}"
                    data-hls="{{ asset('js/vendor/hls.min.js') }}" aria-label="{{ $heading }}"></video>
                <p class="watch-message" role="alert" data-player-error hidden>No se pudo reproducir este video. Recarga la página o prueba otra versión.</p>
            @else
                <p class="watch-message">Este título todavía no tiene un video disponible.</p>
            @endif
        </main>
        <footer>
            @if (count($sources) > 1)
                <label for="source">Versión</label>
                <select class="input" id="source" data-player-source>
                    @foreach ($sources as $source)<option value="{{ $loop->index }}">{{ $label($source) }}</option>@endforeach
                </select>
            @endif
            @if ($sources && $runtime)<span class="ends-at" data-ends-in="{{ $runtime }}" hidden></span>@endif
            @if ($next)
                <a class="btn" href="{{ route('watch.episode', $next) }}">Siguiente: {{ Str::limit($next->title, 40) }}<x-icon name="chevron-right" /></a>
            @endif
        </footer>
    </div>
    <script type="application/json" id="player-sources">@json($sources, JSON_HEX_TAG | JSON_HEX_AMP)</script>
</x-layouts.base>
