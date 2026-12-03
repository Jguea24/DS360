<x-layouts.admin title="Banners" intro="Imágenes grandes al inicio de la web y la app">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.banners.create') }}"><x-icon name="plus" />Añadir banner</a></x-slot:actions>
    @if ($banners->isEmpty())
        <p class="empty">Sin banners, la web muestra la película de la portada</p>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Banner</th><th>Orden</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
                @foreach ($banners as $banner)
                    <tr>
                        <td><div class="cell-title">
                            <img class="thumb thumb-wide" src="{{ $banner->image_url }}" alt="" loading="lazy">
                            <div>
                                <a href="{{ route('admin.banners.edit', $banner) }}">{{ $banner->title }}</a>
                                <div class="sub">{{ $banner->movie?->title ?? $banner->series?->title ?? 'Sin enlace' }}</div>
                            </div>
                        </div></td>
                        <td class="tabular">{{ $banner->sort_order }}</td>
                        <td><x-status :on="$banner->is_active" yes="Visible" no="Oculto" /></td>
                        <td><div class="row-actions">
                            <x-action :action="route('admin.banners.toggle', $banner)">{{ $banner->is_active ? 'Ocultar' : 'Mostrar' }}</x-action>
                            <x-action :action="route('admin.banners.destroy', $banner)" method="delete" danger :confirm="'¿Archivar el banner «'.$banner->title.'»?'">Archivar</x-action>
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
</x-layouts.admin>
