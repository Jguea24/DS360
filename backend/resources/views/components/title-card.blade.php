@props(['item', 'type'])
<a class="title-card" href="{{ route($type === 'movie' ? 'catalog.movie' : 'catalog.series', $item['slug']) }}">
    <x-poster :item="$item" />
    <div>
        <h3>{{ $item['title'] }}</h3>
        <p class="tabular">{{ $item['release_year'] ?? $item['first_air_year'] ?? '' }}</p>
    </div>
</a>
