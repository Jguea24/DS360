@props(['title', 'intro' => null])
@php
    $menu = [
        'dashboard' => ['Resumen', 'layout-dashboard'], 'movies' => ['Películas', 'film'], 'series' => ['Series', 'tv'],
        'videos' => ['Videos', 'video'], 'genres' => ['Categorías', 'tag'], 'banners' => ['Banners', 'image'], 'settings' => ['Portada', 'panel-top'],
    ];
    $section = explode('.', (string) request()->route()?->getName())[1] ?? '';
    $section = in_array($section, ['episodes', 'seasons'], true) ? 'series' : $section;
@endphp
<x-layouts.base :title="$title" :css="['admin']">
    <a class="skip" href="#contenido">Ir al contenido</a>
    <div class="layout">
        <aside class="side">
            <a href="{{ route('admin.dashboard') }}" aria-label="Cine360, resumen"><x-wordmark /></a>
            <nav aria-label="Panel de administración">
                @foreach ($menu as $name => [$label, $icon])
                    <a href="{{ route("admin.$name") }}" @if ($section === $name) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
                @endforeach
            </nav>
            <div class="side-foot">
                <a href="{{ route('public.catalog') }}"><x-icon name="external-link" />Ver catálogo</a>
                <a href="{{ route('admin.profile') }}"><x-icon name="user" />{{ auth()->user()->name }}</a>
                <form method="post" action="{{ route('admin.logout') }}">@csrf<button><x-icon name="log-out" />Cerrar sesión</button></form>
            </div>
        </aside>
        <main class="main" id="contenido">
            <header class="page-head">
                <div>
                    <h1>{{ $title }}</h1>
                    @if ($intro)<p>{{ $intro }}</p>@endif
                </div>
                @isset($actions)<div class="toolbar">{{ $actions }}</div>@endisset
            </header>
            @if (session('success'))<p class="notice" role="status">{{ session('success') }}</p>@endif
            <x-errors />
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
