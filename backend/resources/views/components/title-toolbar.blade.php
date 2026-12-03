@props(['section', 'search', 'archived', 'create'])
<form class="toolbar" role="search">
    <input class="input" type="search" name="q" value="{{ $search }}" placeholder="Buscar" aria-label="Buscar por título">
    @if ($archived)<input type="hidden" name="archivadas" value="1">@endif
</form>
<a class="btn" href="{{ route("admin.$section", $archived ? [] : ['archivadas' => 1]) }}">{{ $archived ? 'Ver activas' : 'Ver archivadas' }}</a>
<a class="btn btn-primary" href="{{ route("admin.$section.create") }}"><x-icon name="plus" />{{ $create }}</a>
