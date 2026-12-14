<?php

namespace App\Services;

use App\Models\Quote;

/**
 * RN12: Total = (Precio base + Extras) x Tipo de cambio x 1.16 (IVA Mexico).
 * Usa bcmath y redondea a 2 decimales (mitad hacia arriba) para evitar errores de flotantes.
 * El precio base y los extras estan en MXN; la tasa convierte a la divisa del proyecto.
 */
class QuoteCalculator
{
    public const IVA = '0.16';

    /** @param array<int, mixed> $extraPercents */
    public function calculate(string|float|int $base, array $extraPercents, string|float|int $rate, string $iva = self::IVA): array
    {
        $base = $this->n($base);
        $rate = $this->n($rate);

        $extraAmounts = [];
        $extrasTotal = '0.00';
        foreach ($extraPercents as $percent) {
            $amount = $this->money(bcdiv(bcmul($base, $this->n($percent), 8), '100', 8));
            $extraAmounts[] = $amount;
            $extrasTotal = bcadd($extrasTotal, $amount, 2);
        }

        $subtotalMxn = bcadd($this->money($base), $extrasTotal, 2);
        $converted = bcmul($subtotalMxn, $rate, 8);
        $subtotal = $this->money($converted);
        $total = $this->money(bcmul($converted, bcadd('1', $iva, 8), 8));

        return [
            'base_price' => $this->money($base),
            'extras_amount' => $extrasTotal,
            'extra_amounts' => $extraAmounts,
            'subtotal_mxn' => $subtotalMxn,
            'exchange_rate' => bcadd($rate, '0', 6),
            'subtotal' => $subtotal,
            'iva_rate' => $iva,
            'iva_amount' => bcsub($total, $subtotal, 2),
            'total' => $total,
        ];
    }

    /** Desglose de una cotizacion ya guardada (misma aritmetica que calculate). */
    public function linesFor(Quote $quote): array
    {
        $subtotalMxn = bcadd($this->money($this->n($quote->base_price)), $this->money($this->n($quote->extras_amount)), 2);
        $subtotal = $this->money(bcmul($subtotalMxn, $this->n($quote->exchange_rate), 8));

        return [
            'subtotal_mxn' => $subtotalMxn,
            'subtotal' => $subtotal,
            'iva_amount' => bcsub($this->money($this->n($quote->total)), $subtotal, 2),
        ];
    }

    /** MXN -> divisa del proyecto, con IVA (para extras durante el desarrollo, RN23). */
    public function convertWithIva(string|float|int $mxn, string|float|int $rate, string $iva = self::IVA): string
    {
        return $this->money(bcmul(bcmul($this->n($mxn), $this->n($rate), 8), bcadd('1', $iva, 8), 8));
    }

    public function money(string|float|int $value): string
    {
        return bcadd((string) $value, '0.005', 2);
    }

    public function n(string|float|int|null $value): string
    {
        return number_format((float) $value, 8, '.', '');
    }
}
