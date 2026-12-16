<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PDO;

/**
 * Exportacion e importacion de respaldos de la base de datos en SQL y JSON
 * usando directamente la conexion PDO de Laravel (sin depender de binarios externos).
 */
class DatabaseBackupService
{
    /** Tablas de infraestructura de Laravel excluidas por defecto en respaldos de aplicacion. */
    public const SYSTEM_TABLES = [
        'migrations',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'password_reset_tokens',
        'personal_access_tokens',
    ];

    /** Resumen de tablas, registros y tamano de la base de datos actual. */
    public function summary(): array
    {
        $dbName = DB::getDatabaseName();
        $versionRow = DB::selectOne('SELECT VERSION() AS v');
        $metaRows = DB::select(
            "SELECT TABLE_NAME, (COALESCE(DATA_LENGTH, 0) + COALESCE(INDEX_LENGTH, 0)) AS size_bytes
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
             ORDER BY TABLE_NAME",
            [$dbName]
        );

        $tables = [];
        $totalRows = 0;
        $totalBytes = 0;

        foreach ($metaRows as $row) {
            $name = $row->TABLE_NAME;
            $count = (int) DB::table($name)->count();
            $bytes = (int) $row->size_bytes;
            $isSystem = in_array($name, self::SYSTEM_TABLES, true);

            $tables[] = [
                'name' => $name,
                'rows' => $count,
                'size_bytes' => $bytes,
                'is_system' => $isSystem,
            ];

            $totalRows += $count;
            $totalBytes += $bytes;
        }

        return [
            'database' => $dbName,
            'driver' => DB::getDriverName(),
            'version' => $versionRow->v ?? '',
            'tables_count' => count($tables),
            'total_rows' => $totalRows,
            'total_size_bytes' => $totalBytes,
            'tables' => $tables,
        ];
    }

    /** Genera un volcado SQL compatible con MariaDB/MySQL (estructura, datos y triggers). */
    public function exportSql(bool $includeSystem = false): string
    {
        $pdo = DB::connection()->getPdo();
        $dbName = DB::getDatabaseName();
        $version = DB::selectOne('SELECT VERSION() AS v')->v ?? '';
        $tables = $this->tablesToExport($includeSystem);
        $triggersByTable = $this->triggersByTable();

        $out = [];
        $out[] = '-- CostaNorte — Respaldo de base de datos';
        $out[] = '-- Base de datos: ' . $dbName;
        $out[] = '-- Motor: ' . $version;
        $out[] = '-- Generado (UTC): ' . now()->utc()->toIso8601String();
        $out[] = '-- Incluye tablas de sistema: ' . ($includeSystem ? 'Si' : 'No');
        $out[] = '';
        $out[] = 'SET NAMES utf8mb4;';
        $out[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $out[] = "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';";
        $out[] = '';

        foreach ($tables as $table) {
            $quotedTable = $this->quoteIdentifier($table);

            $out[] = '-- --------------------------------------------------------';
            $out[] = "-- Estructura de tabla para {$quotedTable}";
            $out[] = '-- --------------------------------------------------------';

            foreach ($triggersByTable[$table] ?? [] as $trigger) {
                $out[] = 'DROP TRIGGER IF EXISTS ' . $this->quoteIdentifier($trigger->Trigger) . ';';
            }

            $out[] = "DROP TABLE IF EXISTS {$quotedTable};";

            $createRow = (array) DB::selectOne("SHOW CREATE TABLE {$quotedTable}");
            $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? '';
            $out[] = $createSql . ';';
            $out[] = '';

            $columns = Schema::getColumnListing($table);
            if ($columns === []) {
                continue;
            }

            $columnList = implode(', ', array_map(fn (string $c) => $this->quoteIdentifier($c), $columns));
            $batch = [];
            $hasRows = false;

            foreach (DB::table($table)->cursor() as $row) {
                $hasRows = true;
                $rowArray = (array) $row;
                $values = [];
                foreach ($columns as $col) {
                    $values[] = $this->formatSqlValue($pdo, $rowArray[$col] ?? null);
                }
                $batch[] = '(' . implode(', ', $values) . ')';

                if (count($batch) >= 100) {
                    $out[] = "INSERT INTO {$quotedTable} ({$columnList}) VALUES\n" . implode(",\n", $batch) . ';';
                    $batch = [];
                }
            }

            if ($batch !== []) {
                $out[] = "INSERT INTO {$quotedTable} ({$columnList}) VALUES\n" . implode(",\n", $batch) . ';';
            }

            if ($hasRows) {
                $out[] = '';
            }
        }

        // Recrear triggers al final para no bloquear los INSERT durante la restauracion.
        $triggerStatements = [];
        foreach ($tables as $table) {
            foreach ($triggersByTable[$table] ?? [] as $trigger) {
                $triggerStatements[] = sprintf(
                    'CREATE TRIGGER %s %s %s ON %s FOR EACH ROW %s;;',
                    $this->quoteIdentifier($trigger->Trigger),
                    $trigger->Timing,
                    $trigger->Event,
                    $this->quoteIdentifier($table),
                    rtrim((string) $trigger->Statement, ';')
                );
            }
        }

        if ($triggerStatements !== []) {
            $out[] = '-- --------------------------------------------------------';
            $out[] = '-- Triggers';
            $out[] = '-- --------------------------------------------------------';
            $out[] = 'DELIMITER ;;';
            foreach ($triggerStatements as $stmt) {
                $out[] = $stmt;
            }
            $out[] = 'DELIMITER ;';
            $out[] = '';
        }

        $out[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $out[] = '';

        return implode("\n", $out);
    }

    /** Genera un respaldo estructurado en formato JSON (tablas y filas). */
    public function exportJson(bool $includeSystem = false): array
    {
        $tables = $this->tablesToExport($includeSystem);
        $data = [];

        foreach ($tables as $table) {
            $data[$table] = DB::table($table)
                ->get()
                ->map(fn ($row) => (array) $row)
                ->values()
                ->all();
        }

        return [
            'app' => 'CostaNorte',
            'format_version' => 1,
            'exported_at' => now()->utc()->toIso8601String(),
            'database' => DB::getDatabaseName(),
            'include_system' => $includeSystem,
            'tables' => $data,
        ];
    }

    /** Importa un archivo SQL ejecutando sus sentencias con soporte para DELIMITER y triggers. */
    public function importSql(string $sql, ?int $currentTokenId = null): array
    {
        $sql = $this->stripBom($sql);
        $statements = $this->splitSqlStatements($sql);

        if ($statements === []) {
            throw new InvalidArgumentException('El archivo SQL no contiene sentencias ejecutables.');
        }

        $tokenSnapshot = $this->snapshotToken($currentTokenId);
        $pdo = DB::connection()->getPdo();
        $executed = 0;

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($statements as $statement) {
                $pdo->exec($statement);
                $executed++;
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            $this->restoreTokenIfNeeded($tokenSnapshot);
        }

        return [
            'format' => 'sql',
            'statements_executed' => $executed,
        ];
    }

    /** Importa un archivo JSON restaurando los datos de cada tabla incluida. */
    public function importJson(string $rawJson, ?int $currentTokenId = null): array
    {
        $rawJson = $this->stripBom($rawJson);
        $payload = json_decode($rawJson, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($payload)) {
            throw new InvalidArgumentException('El archivo JSON no tiene un formato válido.');
        }

        if (! isset($payload['tables']) || ! is_array($payload['tables']) || $payload['tables'] === []) {
            throw new InvalidArgumentException('El respaldo JSON debe contener un objeto "tables" con al menos una tabla.');
        }

        $existingTables = $this->allTableNames();
        $columnsByTable = [];

        foreach ($payload['tables'] as $table => $rows) {
            if (! is_string($table) || ! in_array($table, $existingTables, true)) {
                throw new InvalidArgumentException("La tabla '{$table}' no existe en la base de datos actual.");
            }
            if (! is_array($rows) || ! array_is_list($rows)) {
                throw new InvalidArgumentException("Los datos de la tabla '{$table}' deben ser una lista de registros.");
            }

            $validColumns = Schema::getColumnListing($table);
            $columnsByTable[$table] = array_flip($validColumns);

            foreach ($rows as $index => $row) {
                if (! is_array($row)) {
                    throw new InvalidArgumentException("Registro inválido en '{$table}' (posición {$index}).");
                }
                foreach (array_keys($row) as $col) {
                    if (! isset($columnsByTable[$table][$col])) {
                        throw new InvalidArgumentException("La columna '{$col}' no existe en la tabla '{$table}'.");
                    }
                }
            }
        }

        $tokenSnapshot = $this->snapshotToken($currentTokenId);
        $pdo = DB::connection()->getPdo();
        $tablesRestored = 0;
        $rowsRestored = 0;

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($payload['tables'] as $table => $rows) {
                $quotedTable = $this->quoteIdentifier($table);
                // TRUNCATE es DDL en MariaDB y limpia tablas incluso con triggers BEFORE DELETE (RN30).
                $pdo->exec("TRUNCATE TABLE {$quotedTable}");

                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table($table)->insert($chunk);
                    $rowsRestored += count($chunk);
                }
                $tablesRestored++;
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            $this->restoreTokenIfNeeded($tokenSnapshot);
        }

        return [
            'format' => 'json',
            'tables_restored' => $tablesRestored,
            'rows_restored' => $rowsRestored,
        ];
    }

    /** Divide un script SQL en sentencias respetando comillas, comentarios y DELIMITER. */
    public function splitSqlStatements(string $sql): array
    {
        $sql = str_replace(["\r\n", "\r"], "\n", $sql);
        $len = strlen($sql);
        $delimiter = ';';
        $statements = [];
        $buffer = '';

        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;
        $atLineStart = true;

        $i = 0;
        while ($i < $len) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            // Directiva DELIMITER al inicio de linea fuera de cadenas/comentarios
            if ($atLineStart && ! $inSingle && ! $inDouble && ! $inBacktick && ! $inLineComment && ! $inBlockComment) {
                if (preg_match('/^[ \t]*DELIMITER[ \t]+([^\s]+)/i', substr($sql, $i), $m)) {
                    $delimiter = $m[1];
                    $newlinePos = strpos($sql, "\n", $i);
                    $i = $newlinePos === false ? $len : $newlinePos + 1;
                    $atLineStart = true;
                    continue;
                }
            }

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                    $atLineStart = true;
                }
                $i++;
                continue;
            }

            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i += 2;
                } else {
                    $i++;
                }
                $atLineStart = false;
                continue;
            }

            if ($inSingle) {
                $buffer .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $buffer .= $next;
                    $i += 2;
                    continue;
                }
                if ($ch === "'") {
                    if ($next === "'") {
                        $buffer .= $next;
                        $i += 2;
                        continue;
                    }
                    $inSingle = false;
                }
                $atLineStart = ($ch === "\n");
                $i++;
                continue;
            }

            if ($inDouble) {
                $buffer .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $buffer .= $next;
                    $i += 2;
                    continue;
                }
                if ($ch === '"') {
                    if ($next === '"') {
                        $buffer .= $next;
                        $i += 2;
                        continue;
                    }
                    $inDouble = false;
                }
                $atLineStart = ($ch === "\n");
                $i++;
                continue;
            }

            if ($inBacktick) {
                $buffer .= $ch;
                if ($ch === '`') {
                    if ($next === '`') {
                        $buffer .= $next;
                        $i += 2;
                        continue;
                    }
                    $inBacktick = false;
                }
                $atLineStart = ($ch === "\n");
                $i++;
                continue;
            }

            // Inicio de comentarios fuera de cadenas
            if ($ch === '-' && $next === '-') {
                $third = $i + 2 < $len ? $sql[$i + 2] : "\n";
                if ($third === ' ' || $third === "\t" || $third === "\n") {
                    $inLineComment = true;
                    $i += 2;
                    continue;
                }
            }
            if ($ch === '#') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                // Conservar comentarios condicionales de MariaDB/MySQL (/*!...*/)
                $third = $i + 2 < $len ? $sql[$i + 2] : '';
                if ($third !== '!') {
                    $inBlockComment = true;
                    $i += 2;
                    continue;
                }
            }

            // Verificar delimitador actual
            $delimLen = strlen($delimiter);
            if ($delimLen > 0 && substr($sql, $i, $delimLen) === $delimiter) {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                $i += $delimLen;
                $atLineStart = false;
                continue;
            }

            if ($ch === "'") {
                $inSingle = true;
            } elseif ($ch === '"') {
                $inDouble = true;
            } elseif ($ch === '`') {
                $inBacktick = true;
            }

            $buffer .= $ch;
            $atLineStart = ($ch === "\n");
            $i++;
        }

        $trimmed = trim($buffer);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }

    /** @return list<string> */
    private function allTableNames(): array
    {
        $rows = DB::select(
            "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME",
            [DB::getDatabaseName()]
        );

        return array_map(fn ($r) => $r->TABLE_NAME, $rows);
    }

    /** @return list<string> */
    private function tablesToExport(bool $includeSystem): array
    {
        $all = $this->allTableNames();
        if ($includeSystem) {
            return $all;
        }

        return array_values(array_filter(
            $all,
            fn (string $table) => ! in_array($table, self::SYSTEM_TABLES, true)
        ));
    }

    /** @return array<string, list<object>> */
    private function triggersByTable(): array
    {
        $grouped = [];
        foreach (DB::select('SHOW TRIGGERS') as $trigger) {
            $grouped[$trigger->Table][] = $trigger;
        }

        return $grouped;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function formatSqlValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }

    private function stripBom(string $content): string
    {
        return str_starts_with($content, "\xEF\xBB\xBF") ? substr($content, 3) : $content;
    }

    private function snapshotToken(?int $tokenId): ?array
    {
        if (! $tokenId || ! Schema::hasTable('personal_access_tokens')) {
            return null;
        }

        $row = DB::table('personal_access_tokens')->where('id', $tokenId)->first();

        return $row ? (array) $row : null;
    }

    /** Preserva la sesion activa del gestor si el respaldo reemplazo personal_access_tokens. */
    private function restoreTokenIfNeeded(?array $snapshot): void
    {
        if (! $snapshot || ! Schema::hasTable('personal_access_tokens') || ! Schema::hasTable('users')) {
            return;
        }

        $exists = DB::table('personal_access_tokens')->where('id', $snapshot['id'])->exists();
        if ($exists) {
            return;
        }

        $userExists = DB::table('users')->where('id', $snapshot['tokenable_id'])->exists();
        if ($userExists) {
            DB::table('personal_access_tokens')->insert($snapshot);
        }
    }
}
