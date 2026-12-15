<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Divisas extra para los paises del selector (RN27). Sin tasa hasta que el gestor la configure. */
class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $rows = [
            ['CAD', 'Dólar canadiense', '$'],
            ['COP', 'Peso colombiano', '$'],
            ['ARS', 'Peso argentino', '$'],
            ['CLP', 'Peso chileno', '$'],
            ['PEN', 'Sol peruano', 'S/'],
        ];

        DB::table('currencies')->insertOrIgnore(array_map(fn ($r) => [
            'code' => $r[0], 'name' => $r[1], 'symbol' => $r[2], 'created_at' => $now, 'updated_at' => $now,
        ], $rows));
    }
}
