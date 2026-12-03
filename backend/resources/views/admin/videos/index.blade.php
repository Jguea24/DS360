<x-layouts.admin title="Videos">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('admin.videos.create') }}"><x-icon name="plus" />Añadir video</a></x-slot:actions>
    @if ($videos->isEmpty())
        <p class="empty">Añade un video para que una película o un episodio se pueda ver</p>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Título</th><th>Subtítulos</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
                @foreach ($videos as $video)
                    <tr>
                        <td>
                            <div class="cell-title"><a href="{{ route('admin.videos.edit', $video) }}">{{ $video->sourceable?->title ?? 'Título archivado' }}</a></div>
                            <div class="sub">{{ implode(', ', array_filter([$video->provider, $video->language_code, $video->quality])) }}</div>
                        </td>
                        <td>{{ $video->subtitle_url ? 'Sí' : 'No' }}</td>
                        <td><x-status :on="$video->is_active" yes="Activo" no="Inactivo" /></td>
                        <td><div class="row-actions">
                            <x-action :action="route('admin.videos.destroy', $video)" method="delete" danger confirm="¿Eliminar este video? Si es un archivo subido, también se borra del servidor.">Eliminar</x-action>
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        <x-pager :items="$videos" />
    @endif
</x-layouts.admin>
