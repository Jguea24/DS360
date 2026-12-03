@props(['title', 'css' => []])
@php
    // La fecha del archivo evita que el navegador use una versión antigua.
    $asset = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#141415">
    <title>{{ $title }} · Cine360</title>
    @foreach (['base', ...$css] as $file)
        <link rel="stylesheet" href="{{ $asset("css/{$file}.css") }}">
    @endforeach
    {{ $head ?? '' }}
</head>
<body>
{{ $slot }}
<script src="{{ $asset('js/cine360.js') }}" defer></script>
</body>
</html>
