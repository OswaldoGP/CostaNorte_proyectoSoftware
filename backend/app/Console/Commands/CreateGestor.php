<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateGestor extends Command
{
    protected $signature = 'gestor:create {email} {name}';

    protected $description = 'Crea un usuario gestor y pide la contraseña de forma segura (para producción).';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('El correo no es válido.');

            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('Ya existe un usuario con ese correo.');

            return self::FAILURE;
        }

        $roleId = Role::where('name', 'gestor')->value('id');
        if (! $roleId) {
            $this->error('Faltan los roles. Ejecuta primero: php artisan db:seed --class=ProductionSeeder --force');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Contraseña (mínimo 12 caracteres)');
        if (strlen($password) < 12) {
            $this->error('La contraseña debe tener al menos 12 caracteres.');

            return self::FAILURE;
        }
        if ($password !== (string) $this->secret('Repite la contraseña')) {
            $this->error('Las contraseñas no coinciden.');

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $this->argument('name'),
            'email' => $email,
            'password' => $password,
            'role_id' => $roleId,
            'email_verified_at' => now(),
        ]);

        // La tasa de MXN (divisa base) siempre vale 1.
        $mxn = DB::table('currencies')->where('code', 'MXN')->value('id');
        if ($mxn && ! DB::table('exchange_rates')->where('currency_id', $mxn)->exists()) {
            DB::table('exchange_rates')->insert(['currency_id' => $mxn, 'rate' => 1, 'set_by' => $user->id]);
        }

        AuditLogger::log('usuario.gestor_creado_por_consola', $user->id, null, ['email' => $email]);
        $this->info("Gestor {$email} creado.");

        return self::SUCCESS;
    }
}
