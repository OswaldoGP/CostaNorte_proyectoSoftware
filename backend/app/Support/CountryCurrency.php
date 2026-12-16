<?php

namespace App\Support;

/** RN27: divisa que corresponde a cada pais del selector. */
class CountryCurrency
{
    public const MAP = [
        'México' => 'MXN',
        'Estados Unidos' => 'USD',
        'Canadá' => 'CAD',
        'Colombia' => 'COP',
        'Argentina' => 'ARS',
        'Chile' => 'CLP',
        'Perú' => 'PEN',
        'Brasil' => 'BRL',
        'Guatemala' => 'GTQ',
        'Costa Rica' => 'CRC',
        'Uruguay' => 'UYU',
        'España' => 'EUR',
        'Reino Unido' => 'GBP',
        'Japón' => 'JPY',
        'Otro' => null,
    ];

    /** Tasas de referencia por defecto (unidades de la divisa por 1 MXN). */
    public const DEFAULT_RATES = [
        'MXN' => '1.000000',
        'USD' => '0.055000',
        'EUR' => '0.050000',
        'CAD' => '0.076000',
        'COP' => '220.000000',
        'ARS' => '55.000000',
        'CLP' => '52.000000',
        'PEN' => '0.205000',
        'BRL' => '0.310000',
        'GTQ' => '0.425000',
        'CRC' => '28.000000',
        'UYU' => '2.300000',
        'GBP' => '0.043000',
        'JPY' => '8.400000',
    ];

    /** @return array<string, string> Mapa inverso divisa => pais principal */
    public static function countriesByCurrency(): array
    {
        $out = [];
        foreach (self::MAP as $country => $code) {
            if ($code !== null && ! isset($out[$code])) {
                $out[$code] = $country;
            }
        }

        return $out;
    }
}
