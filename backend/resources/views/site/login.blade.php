<x-layouts.base title="Entrar">
    <main class="auth">
        <div class="auth-box">
            <header>
                <a href="{{ route('public.catalog') }}" aria-label="Volver al catálogo"><x-wordmark /></a>
                <h1>Entra para ver películas y series</h1>
            </header>
            <form method="post" action="{{ route('viewer.login.store') }}">
                @csrf
                <x-field name="email" label="Correo" type="email" autocomplete="username" required />
                <x-field name="password" label="Contraseña" type="password" autocomplete="current-password" required />
                <x-check name="remember" label="Mantener la sesión abierta" />
                <button class="btn btn-primary">Entrar</button>
            </form>
            <p>¿No tienes cuenta? <a class="link" href="{{ route('viewer.register') }}">Regístrate</a></p>
        </div>
    </main>
</x-layouts.base>
