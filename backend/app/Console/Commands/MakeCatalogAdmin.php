<?php

namespace App\Console\Commands;

use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MakeCatalogAdmin extends Command
{
    protected $signature = 'catalog:make-admin {email : Correo de una cuenta registrada}';

    protected $description = 'Asigna el único rol administrador del catálogo a una cuenta existente';

    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();

        if (! $user) {
            $this->components->error('No existe una cuenta con ese correo. Registra primero la cuenta desde la aplicación.');

            return self::FAILURE;
        }

        $currentAdmins = User::where('role', 'admin')->whereKeyNot($user->getKey())->count();
        $message = $currentAdmins
            ? "Esto asignará el rol admin a {$user->email} y revocará el rol admin de {$currentAdmins} cuenta(s). ¿Continuar?"
            : "¿Asignar el rol admin a {$user->email}?";

        if (! $this->confirm($message, false)) {
            $this->components->warn('No se realizaron cambios.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($user): void {
            User::where('role', 'admin')->whereKeyNot($user->getKey())->update(['role' => 'user']);
            $user->forceFill(['role' => 'admin'])->save();

            AdminActivityLog::create([
                'admin_user_id' => null,
                'action' => 'admin.promoted',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'metadata' => ['source' => 'artisan', 'email' => $user->email],
            ]);
        });

        $this->components->info("{$user->email} ahora puede administrar el catálogo. No se ha cambiado su contraseña.");

        return self::SUCCESS;
    }
}
