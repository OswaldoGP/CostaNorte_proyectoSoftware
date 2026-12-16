<?php

namespace App\Enums;

/**
 * RN09: Solicitado > Cotizado > Anticipo recibido > En desarrollo >
 * Pendiente de pago > Pagado > Entregado. No se puede saltar ninguno.
 * Estados laterales (de los diagramas): requiere_informacion y rechazado.
 */
enum ProjectStatus: string
{
    case Solicitado = 'solicitado';
    case RequiereInformacion = 'requiere_informacion';
    case Cotizado = 'cotizado';
    case AnticipoRecibido = 'anticipo_recibido';
    case EnDesarrollo = 'en_desarrollo';
    case PendientePago = 'pendiente_pago';
    case Pagado = 'pagado';
    case Entregado = 'entregado';
    case Rechazado = 'rechazado';

    public function label(): string
    {
        return match ($this) {
            self::Solicitado => 'Solicitado',
            self::RequiereInformacion => 'Requiere información',
            self::Cotizado => 'Cotizado',
            self::AnticipoRecibido => 'Anticipo recibido',
            self::EnDesarrollo => 'En desarrollo',
            self::PendientePago => 'Pendiente de pago',
            self::Pagado => 'Pagado',
            self::Entregado => 'Entregado',
            self::Rechazado => 'Rechazado',
        };
    }

    /** @return array<int, self> Unicos estados a los que se puede pasar desde este. */
    public function next(): array
    {
        return match ($this) {
            self::Solicitado => [self::Cotizado, self::RequiereInformacion],
            self::RequiereInformacion => [self::Solicitado],
            self::Cotizado => [self::AnticipoRecibido, self::Rechazado],
            self::AnticipoRecibido => [self::EnDesarrollo],
            self::EnDesarrollo => [self::PendientePago],
            self::PendientePago => [self::Pagado],
            self::Pagado => [self::Entregado, self::EnDesarrollo],
            self::Entregado, self::Rechazado => [],
        };
    }

    public function canGoTo(self $to): bool
    {
        return in_array($to, $this->next(), true);
    }

    /** Los datos de la solicitud solo se editan antes de cotizar. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Solicitado, self::RequiereInformacion], true);
    }

    /** La divisa puede cambiarse (RN07) mientras el proyecto siga abierto. */
    public function allowsCurrencyChange(): bool
    {
        return ! in_array($this, [self::Pagado, self::Entregado, self::Rechazado], true);
    }
}
