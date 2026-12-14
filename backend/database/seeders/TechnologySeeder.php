<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TechnologySeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $rows = [
            ['React', 'frontend', 'Interfaces dinámicas con componentes reutilizables.'],
            ['Vue.js', 'frontend', 'Framework progresivo, fácil de aprender.'],
            ['Laravel', 'backend', 'Framework PHP con autenticación, ORM y migraciones.'],
            ['Node.js', 'backend', 'JavaScript en el servidor, útil para APIs en tiempo real.'],
            ['Python', 'backend', 'Versátil para APIs, automatización y análisis de datos.'],
            ['Flutter', 'móvil', 'Una sola base de código para Android y iOS.'],
            ['React Native', 'móvil', 'Apps móviles con React y código compartido.'],
            ['MariaDB', 'bd', 'Base de datos relacional robusta y de código abierto.'],
            ['PostgreSQL', 'bd', 'Base relacional avanzada, buena para consultas complejas.'],
            ['MongoDB', 'bd', 'Base documental flexible para datos sin esquema fijo.'],
            ['Docker', 'devops', 'Entornos reproducibles y despliegue simple.'],
        ];

        DB::table('technologies')->insertOrIgnore(array_map(fn ($r) => [
            'name' => $r[0],
            'category' => $r[1],
            'justification' => $r[2],
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows));
    }
}
