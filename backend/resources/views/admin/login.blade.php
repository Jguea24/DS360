<x-layouts.base title="Panel privado">
    <main class="auth">
        <div class="auth-box">
            <header>
                <x-wordmark />
                <h1>Panel privado</h1>
                <p class="muted">Solo para cuentas con rol de administración</p>
            </header>
            <form method="post" action="{{ route('admin.login') }}">
                @csrf
                <x-field name="email" label="Correo" type="email" autocomplete="username" required />
                <x-field name="password" label="Contraseña" type="password" autocomplete="current-password" required />
                <button class="btn btn-primary">Iniciar sesión</button>
            </form>
            <a class="link" href="{{ route('public.catalog') }}">Ir al catálogo</a>
        </div>
    </main>
</x-layouts.base>
