<x-layouts.admin title="Categorías">
    <form class="inline-form" method="post" action="{{ route('admin.genres.store') }}">
        @csrf
        <x-field name="name" label="Nueva categoría" maxlength="100" required />
        <button class="btn btn-primary">Añadir</button>
    </form>
    @if ($genres->isEmpty())
        <p class="empty">Las categorías permiten filtrar el catálogo, por ejemplo Comedia o Documental</p>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Categoría</th><th>Títulos</th><th><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
                @foreach ($genres as $genre)
                    @php $bag = $errors->getBag('genre'.$genre->id); @endphp
                    <tr>
                        <td>
                            <form class="inline-form" method="post" action="{{ route('admin.genres.update', $genre) }}">
                                @csrf @method('put')
                                <input class="input" style="width: 240px" name="name" value="{{ $genre->name }}" aria-label="Nombre de {{ $genre->name }}" maxlength="100" required>
                                <label class="check"><input type="checkbox" name="is_visible" value="1" @checked($genre->is_visible)>Visible</label>
                                <button class="btn btn-quiet">Guardar</button>
                            </form>
                            @if ($bag->any())<p class="field-error" role="alert">{{ $bag->first() }}</p>@endif
                        </td>
                        <td class="tabular">{{ $genre->movies_count + $genre->series_count }}</td>
                        <td><div class="row-actions"><x-action :action="route('admin.genres.destroy', $genre)" method="delete" danger :confirm="'¿Eliminar «'.$genre->name.'»? Sus títulos no se borran.'">Eliminar</x-action></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    @endif
</x-layouts.admin>
