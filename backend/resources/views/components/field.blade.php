@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'options' => null, 'placeholder' => null, 'bag' => 'default'])
{{-- Campo con etiqueta, ayuda y error. Con "options" es una lista; con type="textarea", un texto largo. --}}
@php
    $error = $errors->getBag($bag)->first($name);
    $current = $type === 'password' ? null : old($name, $value);
    $control = $attributes->except('class')->merge([
        'id' => $name, 'name' => $name, 'class' => 'input',
        'aria-invalid' => $error ? 'true' : null,
        'aria-describedby' => trim(($hint ? "$name-hint " : '').($error ? "$name-error" : '')) ?: null,
    ]);
@endphp
<div {{ $attributes->only('class')->class('field') }}>
    <label for="{{ $name }}">{{ $label }}</label>
    @if ($options !== null)
        <select {{ $control }}>
            @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea {{ $control }}>{{ $current }}</textarea>
    @else
        <input {{ $control->merge(['type' => $type, 'value' => $current, 'placeholder' => $placeholder]) }}>
    @endif
    @if ($hint)<p class="hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
    @if ($error)<p class="field-error" id="{{ $name }}-error">{{ $error }}</p>@endif
</div>
