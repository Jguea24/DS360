@php
    $searching = $filters['search'] !== '' || $filters['genre'] !== '';
    $entries = fn (array $items, string $type) => array_map(fn ($item) => ['type' => $type, 'content' => $item], $items);
    $slides = [];
    if (! $searching) {
        foreach ($home['banners'] as $banner) {
            $slides[] = [
                'image' => $banner['image_url'], 'title' => $banner['title'], 'text' => $banner['subtitle'],
                'cta' => $banner['cta_label'] ?: 'Ver detalles',
                'url' => match (true) {
                    (bool) $banner['movie'] => route('catalog.movie', $banner['movie']['slug']),
                    (bool) $banner['series'] => route('catalog.series', $banner['series']['slug']),
                    default => null,
                },
            ];
        }
        $lead = $home['hero_movie'] ?? collect($movies)->first(fn ($movie) => $movie['backdrop_url']);
        if (! $slides && $lead) {
            $custom = $home['hero_movie'] ? $home['settings'] : [];
            $slides[] = [
                'image' => ($custom['banner_image_url'] ?? null) ?: $lead['backdrop_url'] ?: $lead['poster_url'],
                'title' => ($custom['hero_title'] ?? null) ?: $lead['title'],
                'text' => ($custom['hero_description'] ?? null) ?: Str::limit((string) $lead['synopsis'], 180),
                'cta' => ($custom['primary_cta_label'] ?? null) ?: 'Ver detalles',
                'url' => route('catalog.movie', $lead['slug']),
            ];
        }
    }
    $sections = $searching ? [] : array_filter($home['sections'], fn ($section) => $section['items']);
@endphp
<x-layouts.site :title="$searching ? 'Buscar' : 'Películas y series'">
    @if ($slides)
        <section class="hero" aria-label="Destacados">
            <div class="hero-track" data-carousel @if (count($slides) > 1) tabindex="0" @endif>
                @foreach ($slides as $slide)
                    <article class="hero-slide">
                        @if ($slide['image'])
                            <img src="{{ $slide['image'] }}" alt="" width="1920" height="1080" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        @endif
                        <div class="shell hero-text">
                            <{{ $loop->first ? 'h1' : 'h2' }}>{{ $slide['title'] }}</{{ $loop->first ? 'h1' : 'h2' }}>
                            @if ($slide['text'])<p>{{ $slide['text'] }}</p>@endif
                            @if ($slide['url'])<a class="btn btn-primary" href="{{ $slide['url'] }}">{{ $slide['cta'] }}</a>@endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if (count($slides) > 1)
                <div class="hero-controls">
                    <button class="btn" type="button" data-carousel-step="-1" aria-label="Destacado anterior"><x-icon name="chevron-left" /></button>
                    <button class="btn" type="button" data-carousel-step="1" aria-label="Destacado siguiente"><x-icon name="chevron-right" /></button>
                </div>
            @endif
        </section>
    @endif

    <div class="shell browse">
        @if ($searching)
            <div class="row-head"><h1>{{ $filters['search'] !== '' ? "Resultados para «{$filters['search']}»" : ($genre?->name ?? 'Categoría') }}</h1></div>
        @elseif (! $slides)
            <h1 class="sr-only">Películas y series</h1>
        @endif

        @if ($genres->isNotEmpty())
            <nav class="genres" aria-label="Categorías">
                <a href="{{ route('public.catalog') }}" @if (! $searching) aria-current="page" @endif>Todo</a>
                @foreach ($genres as $option)
                    <a href="{{ route('public.catalog', ['categoria' => $option->slug]) }}" @if ($filters['genre'] === $option->slug) aria-current="page" @endif>{{ $option->name }}</a>
                @endforeach
            </nav>
        @endif

        @foreach ($sections as $section)
            <x-title-row :heading="$section['title']" :description="$section['description'] ?? null" :items="$section['items']" />
        @endforeach
        @if ($movies)
            <x-title-row id="peliculas" heading="Películas" :items="$entries($movies, 'movie')" />
        @endif
        @if ($series)
            <x-title-row id="series" heading="Series" :items="$entries($series, 'series')" />
        @endif
        @if (! $movies && ! $series)
            <p class="empty">
                @if ($searching)
                    No encontramos títulos con esa búsqueda. <a class="link" href="{{ route('public.catalog') }}">Ver todo el catálogo</a>
                @else
                    Todavía no hay títulos publicados.
                @endif
            </p>
        @endif
    </div>
</x-layouts.site>
