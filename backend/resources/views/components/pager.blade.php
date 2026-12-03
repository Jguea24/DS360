@props(['items'])
@if ($items->hasPages())
    <nav class="pager" aria-label="Páginas">
        @if ($items->previousPageUrl())<a class="btn" href="{{ $items->previousPageUrl() }}">Anterior</a>@else<span></span>@endif
        <span class="muted tabular">Página {{ $items->currentPage() }} de {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl())<a class="btn" href="{{ $items->nextPageUrl() }}">Siguiente</a>@else<span></span>@endif
    </nav>
@endif
