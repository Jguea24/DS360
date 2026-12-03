@props(['item'])
<div class="poster">
    @if ($item['poster_url'] ?? null)
        <img src="{{ $item['poster_url'] }}" alt="" loading="lazy" width="400" height="600">
    @else
        <span aria-hidden="true">{{ $item['title'] }}</span>
    @endif
</div>
