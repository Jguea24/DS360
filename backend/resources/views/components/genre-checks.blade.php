@props(['genres', 'selected'])
@php $selected = session()->hasOldInput() ? (array) old('genre_ids', []) : $selected; @endphp
<fieldset class="field">
    <legend class="label">Categorías</legend>
    @if ($genres->isEmpty())
        <p class="hint">Aún no hay categorías. <a class="link" href="{{ route('admin.genres') }}">Crear una</a></p>
    @endif
    <div class="checks">
        @foreach ($genres as $genre)
            <label class="check"><input type="checkbox" name="genre_ids[]" value="{{ $genre->id }}" @checked(in_array($genre->id, $selected))>{{ $genre->name }}</label>
        @endforeach
    </div>
</fieldset>
