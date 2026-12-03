<x-layouts.admin title="Mi perfil">
    <form class="form" method="post" action="{{ route('admin.profile.update') }}">
        @csrf @method('put')
        <div class="form-section">
            <div class="form-grid">
                <x-field name="name" label="Nombre" :value="auth()->user()->name" autocomplete="name" required />
                <x-field name="email" label="Correo" type="email" :value="auth()->user()->email" autocomplete="email" required />
            </div>
        </div>
        <div class="form-section">
            <h2>Cambiar contraseña</h2>
            <div class="form-grid">
                <x-field name="password" label="Contraseña nueva" type="password" hint="Mínimo 10 caracteres. Vacía conserva la actual" minlength="10" autocomplete="new-password" />
                <x-field name="password_confirmation" label="Repite la contraseña nueva" type="password" minlength="10" autocomplete="new-password" />
            </div>
        </div>
        <x-field name="current_password" label="Contraseña actual, para confirmar los cambios" type="password" autocomplete="current-password" required />
        <div class="form-actions"><button class="btn btn-primary">Guardar perfil</button></div>
    </form>
</x-layouts.admin>
