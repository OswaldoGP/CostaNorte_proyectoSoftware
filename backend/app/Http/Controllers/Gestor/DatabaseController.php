<?php

namespace App\Http\Controllers\Gestor;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\DatabaseBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use Throwable;

/**
 * Apartado de respaldo y restauracion de base de datos (solo gestor).
 */
class DatabaseController extends Controller
{
    public function summary(DatabaseBackupService $service): JsonResponse
    {
        return response()->json($service->summary());
    }

    public function export(Request $request, DatabaseBackupService $service): Response
    {
        $data = $request->validate([
            'format' => ['nullable', 'in:sql,json'],
            'include_system' => ['nullable', 'boolean'],
        ]);

        $format = $data['format'] ?? 'sql';
        $includeSystem = $request->boolean('include_system');
        $stamp = now()->format('Y-m-d_H-i-s');
        $filename = "costanorte_bd_{$stamp}.{$format}";

        AuditLogger::log('bd.exportada', $request->user()->id, null, [
            'formato' => $format,
            'incluir_sistema' => $includeSystem,
            'archivo' => $filename,
        ]);

        if ($format === 'json') {
            $content = json_encode($service->exportJson($includeSystem), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

            return response($content, 200, [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                'Access-Control-Expose-Headers' => 'Content-Disposition',
            ]);
        }

        $content = $service->exportSql($includeSystem);

        return response($content, 200, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Access-Control-Expose-Headers' => 'Content-Disposition',
        ]);
    }

    public function import(Request $request, DatabaseBackupService $service): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:20480'],
        ], [
            'file.required' => 'Selecciona un archivo de respaldo (.sql o .json).',
            'file.file' => 'El archivo cargado no es válido.',
            'file.max' => 'El archivo supera el tamaño máximo permitido (20 MB).',
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['sql', 'json'], true)) {
            return response()->json([
                'message' => 'Solo se admiten archivos con extensión .sql o .json.',
                'errors' => ['file' => ['Solo se admiten archivos .sql o .json.']],
            ], 422);
        }

        $content = $file->get();
        if (trim($content) === '') {
            return response()->json([
                'message' => 'El archivo está vacío.',
                'errors' => ['file' => ['El archivo está vacío.']],
            ], 422);
        }

        $tokenId = $request->user()?->currentAccessToken()?->id;

        try {
            $result = $extension === 'json'
                ? $service->importJson($content, is_numeric($tokenId) ? (int) $tokenId : null)
                : $service->importSql($content, is_numeric($tokenId) ? (int) $tokenId : null);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['file' => [$e->getMessage()]],
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'No se pudo importar el respaldo: ' . $e->getMessage(),
            ], 422);
        }

        // Registrar la importacion en auditoria si la tabla sigue disponible tras la restauracion.
        try {
            AuditLogger::log('bd.importada', $request->user()->id, null, $result + [
                'archivo' => $file->getClientOriginalName(),
            ]);
        } catch (Throwable) {
            // No bloquear la respuesta si el archivo importado omitio la tabla de auditoria.
        }

        return response()->json([
            'message' => 'Base de datos importada correctamente.',
            'result' => $result,
            'summary' => $service->summary(),
        ]);
    }
}
