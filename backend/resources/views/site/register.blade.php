<x-layouts.base title="Crear cuenta">
    <main class="auth">
        <div class="auth-box">
            <header>
                <a href="{{ route('public.catalog') }}" aria-label="Volver al catálogo"><x-wordmark /></a>
                <h1>Crea tu cuenta</h1>
            </header>
            <form method="post" action="{{ route('viewer.register.store') }}">
                @csrf
                <x-field name="first_name" label="Nombre" autocomplete="given-name" required />
                <x-field name="last_name" label="Apellido" autocomplete="family-name" required />
                <x-field name="email" label="Correo" type="email" autocomplete="email" required />
                <x-field name="password" label="Contraseña" type="password" hint="Mínimo 8 caracteres" minlength="8" autocomplete="new-password" required />
                <x-field name="password_confirmation" label="Repite la contraseña" type="password" autocomplete="new-password" required />
                <button class="btn btn-primary">Crear cuenta</button>
            </form>
            <p>¿Ya tienes cuenta? <a class="link" href="{{ route('viewer.login') }}">Entra</a></p>
        </div>
    </main>
</x-layouts.base>
