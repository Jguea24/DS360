<x-layouts.site :title="$series['title']">
    <article class="detail">
        @if ($series['backdrop_url'])
            <div class="detail-backdrop"><img src="{{ $series['backdrop_url'] }}" alt="" fetchpriority="high"></div>
        @endif
        <div class="shell">
            <div class="detail-grid">
                <x-poster :item="$series" />
                <div class="detail-text">
                    <h1>{{ $series['title'] }}</h1>
                    <div class="meta tabular">
                        @foreach (array_filter([$series['first_air_year'], trans_choice('{0}|{1} 1 temporada|[2,*] :count temporadas', $series['season_count']), $series['rating'], implode(', ', array_column($series['genres'], 'name'))]) as $fact)
                            <span>{{ $fact }}</span>
                        @endforeach
                    </div>
                    @if ($series['synopsis'])<p class="synopsis">{{ $series['synopsis'] }}</p>@endif
                </div>
            </div>
            <div class="seasons">
                @forelse ($series['seasons'] as $season)
                    <section>
                        <h2>Temporada {{ $season['season_number'] }}@if ($season['title']): {{ $season['title'] }}@endif</h2>
                        <ol>
                            @foreach ($season['episodes'] as $episode)
                                <li class="episode">
                                    <span class="muted tabular">{{ $episode['episode_number'] }}</span>
                                    <div class="poster">@if ($episode['still_url'])<img src="{{ $episode['still_url'] }}" alt="" loading="lazy">@endif</div>
                                    <div>
                                        <h3>{{ $episode['title'] }}</h3>
                                        @if ($episode['runtime_minutes'])<p class="tabular">{{ $episode['runtime_minutes'] }} min</p>@endif
                                        @if ($episode['synopsis'])<p>{{ $episode['synopsis'] }}</p>@endif
                                    </div>
                                    @if ($episode['video_available'])
                                        <a class="btn" href="{{ route('watch.episode', $episode['id']) }}" aria-label="Ver {{ $episode['title'] }}"><x-icon name="play" />Ver</a>
                                    @else
                                        <span class="muted">Aún no se puede ver</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @empty
                    <p class="empty">Todavía no hay episodios publicados.</p>
                @endforelse
            </div>
        </div>
    </article>
</x-layouts.site>
