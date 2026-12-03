@props(['name', 'label', 'value' => null, 'file' => null])
{{-- Imagen: subir archivo o escribir una dirección. "poster" usa poster_url y poster_file. --}}
@php $file ??= $name.'_file'; $url = $name.'_url'; @endphp
<fieldset {{ $attributes->class('field') }}>
    <legend class="label">{{ $label }}</legend>
    <div class="media">
        @if ($value)<img src="{{ $value }}" alt="Imagen actual">@endif
        <div>
            <input class="input" type="file" id="{{ $file }}" name="{{ $file }}" accept="image/*" aria-label="{{ $label }}: subir archivo">
            <input class="input" id="{{ $url }}" name="{{ $url }}" value="{{ old($url, $value) }}" placeholder="o pega una dirección https://" aria-label="{{ $label }}: dirección">
            @foreach ([$file, $url] as $key)
                @error($key)<p class="field-error">{{ $message }}</p>@enderror
            @endforeach
        </div>
    </div>
</fieldset>
