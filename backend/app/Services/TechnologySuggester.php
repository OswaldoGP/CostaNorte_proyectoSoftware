<?php

namespace App\Services;

use App\Models\Technology;

/** RN06: el sistema sugiere tecnologias con su justificacion; el cliente puede cambiarlas. */
class TechnologySuggester
{
    public const MAP = [
        'Sitio web' => [
            'React' => 'Permite crear páginas dinámicas con componentes reutilizables.',
            'Laravel' => 'Facilita administrar contenido y formularios de contacto de forma segura.',
            'MariaDB' => 'Guarda el contenido y los mensajes de forma confiable.',
            'Docker' => 'Hace que el despliegue sea igual en desarrollo y en producción.',
        ],
        'Aplicación web' => [
            'React' => 'Ideal para pantallas interactivas que cambian sin recargar la página.',
            'Laravel' => 'Trae autenticación, roles y API listos, lo que acelera el desarrollo.',
            'MariaDB' => 'Base relacional adecuada para datos que se relacionan entre sí.',
            'Docker' => 'Entornos reproducibles y despliegue simple.',
        ],
        'Tienda en línea' => [
            'React' => 'Catálogo y carrito fluidos para quien compra.',
            'Laravel' => 'Maneja pedidos, usuarios y pagos con validaciones sólidas.',
            'MariaDB' => 'Mantiene consistentes el inventario y los pedidos mediante transacciones.',
            'Docker' => 'Facilita escalar y actualizar la tienda sin cambios de entorno.',
        ],
        'Aplicación móvil' => [
            'Flutter' => 'Un solo código para Android y iOS reduce tiempo y costo.',
            'Laravel' => 'Sirve la API que consume la aplicación.',
            'MariaDB' => 'Almacena los datos de la app de forma confiable.',
        ],
        'Sistema de gestión' => [
            'Laravel' => 'Roles, permisos y reportes son su fortaleza.',
            'React' => 'Paneles y tablas interactivas para el trabajo diario.',
            'MariaDB' => 'Integridad entre datos relacionados, clave en un sistema de gestión.',
            'Docker' => 'Despliegue estable y fácil de replicar.',
        ],
        'API / Backend' => [
            'Laravel' => 'Rutas, validación y autenticación listas para construir una API.',
            'MariaDB' => 'Almacenamiento relacional robusto.',
            'Docker' => 'Despliegue consistente en cualquier servidor.',
        ],
        'Otro' => [
            'React' => 'Interfaces flexibles para casi cualquier necesidad.',
            'Laravel' => 'Base sólida para la lógica del sistema.',
            'MariaDB' => 'Base de datos relacional de uso general.',
        ],
    ];

    /** @return array<int, string> */
    public static function types(): array
    {
        return array_keys(self::MAP);
    }

    /** @return array<int, array{id:int,name:string,reason:string}> */
    public function suggest(string $type): array
    {
        $entries = self::MAP[$type] ?? [];
        $techs = Technology::whereIn('name', array_keys($entries))->get()->keyBy('name');

        $out = [];
        foreach ($entries as $name => $reason) {
            $tech = $techs->get($name);
            if ($tech) {
                $out[] = ['id' => $tech->id, 'name' => $name, 'reason' => $reason];
            }
        }

        return $out;
    }
}
