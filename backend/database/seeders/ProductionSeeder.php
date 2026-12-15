<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Datos base para produccion: sin usuarios ni contrasenas de demostracion. */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('roles')->insertOrIgnore([
            ['name' => 'cliente', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'gestor', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('currencies')->insertOrIgnore([
            ['code' => 'MXN', 'name' => 'Peso mexicano', 'symbol' => '$', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'USD', 'name' => 'Dólar', 'symbol' => 'US$', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // CAD, COP, ARS, CLP, PEN (sin tasa) y el catalogo de tecnologias
        $this->call([CurrencySeeder::class, TechnologySeeder::class]);
    }
}
