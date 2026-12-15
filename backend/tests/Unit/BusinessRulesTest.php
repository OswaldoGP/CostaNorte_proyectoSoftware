<?php

namespace Tests\Unit;

use App\Enums\ProjectStatus;
use App\Services\QuoteCalculator;
use PHPUnit\Framework\TestCase;

class BusinessRulesTest extends TestCase
{
    /** RN12: Total = (Precio base + Extras) x Tipo de cambio x 1.16 */
    public function test_rn12_formula_del_total(): void
    {
        $r = (new QuoteCalculator())->calculate('10000', ['10'], '0.055');

        $this->assertSame('1000.00', $r['extras_amount']);
        $this->assertSame('11000.00', $r['subtotal_mxn']);
        $this->assertSame('605.00', $r['subtotal']);
        $this->assertSame('96.80', $r['iva_amount']);
        $this->assertSame('701.80', $r['total']);
    }

    public function test_rn12_sin_extras_y_con_tasa_uno(): void
    {
        $r = (new QuoteCalculator())->calculate('1000', [], '1');

        $this->assertSame('1160.00', $r['total']);
        $this->assertSame('160.00', $r['iva_amount']);
    }

    public function test_rn12_redondeo_a_dos_decimales(): void
    {
        $r = (new QuoteCalculator())->calculate('99.99', ['3'], '18.5');

        $this->assertSame('3.00', $r['extras_amount']);
        $this->assertSame('1905.32', $r['subtotal']);
        $this->assertSame('2210.17', $r['total']);
    }

    /** RN09: los estados siguen un orden y no se puede saltar ninguno. */
    public function test_rn09_no_se_puede_saltar_estados(): void
    {
        $flow = [
            ProjectStatus::Solicitado, ProjectStatus::Cotizado, ProjectStatus::AnticipoRecibido,
            ProjectStatus::EnDesarrollo, ProjectStatus::PendientePago, ProjectStatus::Pagado,
            ProjectStatus::Entregado,
        ];

        for ($i = 0; $i < count($flow) - 1; $i++) {
            $this->assertTrue($flow[$i]->canGoTo($flow[$i + 1]));
            if (isset($flow[$i + 2])) {
                $this->assertFalse($flow[$i]->canGoTo($flow[$i + 2]));
            }
        }

        $this->assertFalse(ProjectStatus::Solicitado->canGoTo(ProjectStatus::Entregado));
        $this->assertSame([], ProjectStatus::Entregado->next());
        $this->assertSame([], ProjectStatus::Rechazado->next());
    }
}
