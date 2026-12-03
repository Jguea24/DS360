@props(['heading', 'items', 'description' => null])
{{-- items: [['type' => 'movie'|'series', 'content' => [...]], ...] --}}
<section {{ $attributes }}>
    <div class="row-head">
        <h2>{{ $heading }}</h2>
        @if ($description)<p>{{ $description }}</p>@endif
    </div>
    <div class="titles">
        @foreach ($items as $entry)
            <x-title-card :item="$entry['content']" :type="$entry['type']" />
        @endforeach
    </div>
</section>
