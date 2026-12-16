<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('roles')->insertOrIgnore([
            ['name' => 'cliente', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'gestor',  'created_at' => $now, 'updated_at' => $now],
        ]);

        $gestorRole = DB::table('roles')->where('name', 'gestor')->value('id');

        // SOLO DESARROLLO: cambiar la contrasena en produccion.
        DB::table('users')->insertOrIgnore([
            'name' => 'Gestor Demo',
            'email' => 'gestor@example.com',
            'phone' => '5500000000',
            'password' => Hash::make('password'),
            'role_id' => $gestorRole,
            'email_verified_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('currencies')->insertOrIgnore([
            ['code' => 'MXN', 'name' => 'Peso mexicano',  'symbol' => '$',  'created_at' => $now, 'updated_at' => $now],
            ['code' => 'USD', 'name' => 'Dolar',          'symbol' => 'US$', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'EUR', 'name' => 'Euro',           'symbol' => '€',  'created_at' => $now, 'updated_at' => $now],
        ]);

        // Tasas de ejemplo (unidades de la divisa por 1 MXN). El gestor las actualiza (RN24).
        if (DB::table('exchange_rates')->count() === 0) {
            $gestorId = DB::table('users')->where('email', 'gestor@example.com')->value('id');
            $rates = ['MXN' => 1, 'USD' => 0.055, 'EUR' => 0.050];
            foreach ($rates as $code => $rate) {
                DB::table('exchange_rates')->insert([
                    'currency_id' => DB::table('currencies')->where('code', $code)->value('id'),
                    'rate' => $rate,
                    'set_by' => $gestorId,
                ]);
            }
        }

        DB::table('technologies')->insertOrIgnore([
            ['name' => 'React',   'category' => 'frontend', 'justification' => 'Interfaces dinamicas y reutilizables.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Laravel', 'category' => 'backend',  'justification' => 'Framework PHP con autenticacion, ORM y migraciones.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'MariaDB', 'category' => 'bd',       'justification' => 'Base de datos relacional robusta y de codigo abierto.', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Docker',  'category' => 'devops',   'justification' => 'Entornos reproducibles y despliegue simple.', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Divisas adicionales sin tasa (RN24/RN27) y catalogo completo de tecnologias (RN06).
        $this->call([
            CurrencySeeder::class,
            TechnologySeeder::class,
        ]);
    }
}
