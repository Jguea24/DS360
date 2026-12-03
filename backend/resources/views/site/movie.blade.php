<x-layouts.site :title="$movie['title']">
    <article class="detail">
        @if ($movie['backdrop_url'])
            <div class="detail-backdrop"><img src="{{ $movie['backdrop_url'] }}" alt="" fetchpriority="high"></div>
        @endif
        <div class="shell detail-grid">
            <x-poster :item="$movie" />
            <div class="detail-text">
                <h1>{{ $movie['title'] }}</h1>
                <div class="meta tabular">
                    @foreach (array_filter([$movie['release_year'], $movie['runtime_minutes'] ? $movie['runtime_minutes'].' min' : null, $movie['rating'], implode(', ', array_column($movie['genres'], 'name'))]) as $fact)
                        <span>{{ $fact }}</span>
                    @endforeach
                </div>
                @if ($movie['synopsis'])<p class="synopsis">{{ $movie['synopsis'] }}</p>@endif
                <div class="actions">
                    @if ($movie['video_available'])
                        <a class="btn btn-primary" href="{{ route('watch.movie', $movie['slug']) }}"><x-icon name="play" />Ver película</a>
                    @else
                        <span class="muted">Aún no se puede ver</span>
                    @endif
                    @if ($movie['trailer_url'])
                        <a class="btn" href="{{ $movie['trailer_url'] }}" target="_blank" rel="noopener">Tráiler<x-icon name="external-link" /></a>
                    @endif
                    @if ($movie['video_available'] && $movie['runtime_minutes'])
                        <span class="ends-at" data-ends-in="{{ $movie['runtime_minutes'] }}" hidden></span>
                    @endif
                </div>
            </div>
        </div>
    </article>
</x-layouts.site>
