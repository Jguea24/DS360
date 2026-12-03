@props(['action', 'method' => 'post', 'confirm' => null, 'danger' => false, 'quiet' => true])
{{-- Botón que envía una acción del panel, con confirmación opcional. --}}
<form method="post" action="{{ $action }}" @if ($confirm) data-confirm="{{ $confirm }}" @endif>
    @csrf
    @if ($method !== 'post') @method($method) @endif
    <button {{ $attributes->class(['btn', 'btn-quiet' => $quiet, 'btn-danger' => $danger]) }}>{{ $slot }}</button>
</form>
