<?php

namespace Database\Seeders;

use App\Support\CountryCurrency;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Catalogo completo de divisas y tasas iniciales por pais (RN24, RN27). */
class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $rows = [
            ['MXN', 'Peso mexicano', '$'],
            ['USD', 'Dólar estadounidense', 'US$'],
            ['EUR', 'Euro', '€'],
            ['CAD', 'Dólar canadiense', 'CA$'],
            ['COP', 'Peso colombiano', 'COP$'],
            ['ARS', 'Peso argentino', 'AR$'],
            ['CLP', 'Peso chileno', 'CLP$'],
            ['PEN', 'Sol peruano', 'S/'],
            ['BRL', 'Real brasileño', 'R$'],
            ['GTQ', 'Quetzal guatemalteco', 'Q'],
            ['CRC', 'Colón costarricense', '₡'],
            ['UYU', 'Peso uruguayo', '$U'],
            ['GBP', 'Libra esterlina', '£'],
            ['JPY', 'Yen japonés', '¥'],
        ];

        foreach ($rows as [$code, $name, $symbol]) {
            $exists = DB::table('currencies')->where('code', $code)->exists();
            if (! $exists) {
                DB::table('currencies')->insert([
                    'code' => $code,
                    'name' => $name,
                    'symbol' => $symbol,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('currencies')->where('code', $code)->update([
                    'name' => $name,
                    'symbol' => $symbol,
                    'updated_at' => $now,
                ]);
            }
        }

        $gestorId = DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->where('roles.name', 'gestor')
            ->orderBy('users.id')
            ->value('users.id');

        if (! $gestorId) {
            return;
        }

        $currencyIds = DB::table('currencies')->pluck('id', 'code');

        foreach (CountryCurrency::DEFAULT_RATES as $code => $defaultRate) {
            $currencyId = $currencyIds[$code] ?? null;
            if (! $currencyId) {
                continue;
            }

            // Solo inserta tasa inicial si esa divisa aun no tiene ninguna (respeta RN25/RN26).
            $hasRate = DB::table('exchange_rates')->where('currency_id', $currencyId)->exists();
            if (! $hasRate) {
                DB::table('exchange_rates')->insert([
                    'currency_id' => $currencyId,
                    'rate' => $defaultRate,
                    'set_by' => $gestorId,
                    'created_at' => $now,
                ]);
            }
        }
    }
}
