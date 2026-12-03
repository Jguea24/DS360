<x-layouts.admin :title="$archived ? 'Series archivadas' : 'Series'">
    <x-slot:actions><x-title-toolbar section="series" :search="$search" :archived="$archived" create="Añadir serie" /></x-slot:actions>
    @if ($items->isEmpty())
        <p class="empty">{{ $search ? "Ninguna serie coincide con «{$search}»" : ($archived ? 'No hay series archivadas' : 'Añade tu primera serie y después sus temporadas') }}</p>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Título</th><th>Estado</th><th>Temporadas</th><th><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td><div class="cell-title">
                            @if ($item->poster_url)<img class="thumb" src="{{ $item->poster_url }}" alt="" loading="lazy">@else<span class="thumb"></span>@endif
                            <div>
                                @if ($item->trashed()){{ $item->title }}@else<a href="{{ route('admin.series.edit', $item->id) }}">{{ $item->title }}</a>@endif
                                <div class="sub tabular">{{ implode(', ', array_filter([$item->first_air_year, ...$item->genres->pluck('name')])) }}</div>
                            </div>
                        </div></td>
                        <td><x-status :on="$item->status === 'published'" /></td>
                        <td class="tabular">{{ $item->seasons_count }}</td>
                        <td><x-title-actions section="series" :item="$item" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        <x-pager :items="$items" />
    @endif
</x-layouts.admin>
