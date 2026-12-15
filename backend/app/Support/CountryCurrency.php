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
        'España' => 'EUR',
        'Otro' => null,
    ];
}
