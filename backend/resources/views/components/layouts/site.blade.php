@props(['title'])
<x-layouts.base :title="$title" :css="['site']">
    <a class="skip" href="#contenido">Ir al contenido</a>
    <header class="site-head">
        <div class="shell">
            <a href="{{ route('public.catalog') }}" aria-label="Cine360, inicio"><x-wordmark /></a>
            <nav class="site-nav" aria-label="Catálogo">
                <a href="{{ route('public.catalog') }}#peliculas">Películas</a>
                <a href="{{ route('public.catalog') }}#series">Series</a>
            </nav>
            <form class="site-search" action="{{ route('public.catalog') }}" role="search">
                <x-icon name="search" />
                <input class="input" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar" aria-label="Buscar un título">
            </form>
            <div class="site-account">
                @auth
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}">Panel</a>
                    @endif
                    <form method="post" action="{{ route('viewer.logout') }}">@csrf<button>Salir</button></form>
                @else
                    <a href="{{ route('viewer.login') }}">Entrar</a>
                @endauth
            </div>
        </div>
    </header>
    <main id="contenido">{{ $slot }}</main>
    <footer class="site-foot"><div class="shell">© {{ date('Y') }} Cine360</div></footer>
</x-layouts.base>
