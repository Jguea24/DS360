@props(['name', 'label', 'checked' => false])
{{-- Tras un error de validación manda lo que marcó la persona, no el valor guardado. --}}
<label class="check">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(session()->hasOldInput() ? old($name) : $checked)>
    {{ $label }}
</label>
