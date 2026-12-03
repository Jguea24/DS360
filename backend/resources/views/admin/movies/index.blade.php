<x-layouts.admin :title="$archived ? 'Películas archivadas' : 'Películas'">
    <x-slot:actions><x-title-toolbar section="movies" :search="$search" :archived="$archived" create="Añadir película" /></x-slot:actions>
    @if ($items->isEmpty())
        <p class="empty">{{ $search ? "Ninguna película coincide con «{$search}»" : ($archived ? 'No hay películas archivadas' : 'Añade tu primera película para empezar el catálogo') }}</p>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Título</th><th>Estado</th><th>Video</th><th><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td><div class="cell-title">
                            @if ($item->poster_url)<img class="thumb" src="{{ $item->poster_url }}" alt="" loading="lazy">@else<span class="thumb"></span>@endif
                            <div>
                                @if ($item->trashed()){{ $item->title }}@else<a href="{{ route('admin.movies.edit', $item->id) }}">{{ $item->title }}</a>@endif
                                <div class="sub tabular">{{ implode(', ', array_filter([$item->release_year, ...$item->genres->pluck('name')])) }}</div>
                            </div>
                        </div></td>
                        <td><x-status :on="$item->status === 'published'" /></td>
                        <td><x-status :on="$item->has_video" yes="Listo" no="Falta" /></td>
                        <td><x-title-actions section="movies" :item="$item" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        <x-pager :items="$items" />
    @endif
</x-layouts.admin>
