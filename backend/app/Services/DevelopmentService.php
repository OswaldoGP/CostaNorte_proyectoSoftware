<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Extra;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** RN17-RN19, RN21-RN23: desarrollo por etapas, revision de calidad, entrega. */
class DevelopmentService
{
    public function __construct(
        private ProjectStatusService $statuses,
        private QuoteCalculator $calculator,
    ) {
    }

    /**
     * Organiza las etapas. Con "Anticipo recibido" el proyecto pasa a "En desarrollo" (RN17);
     * ya en desarrollo, solo agrega etapas nuevas.
     */
    public function addStages(Project $project, User $gestor, array $stages): void
    {
        if (in_array($project->status, [ProjectStatus::Solicitado, ProjectStatus::RequiereInformacion, ProjectStatus::Cotizado], true)) {
            throw ValidationException::withMessages(['stages' => ['El desarrollo no inicia hasta que se reciba el anticipo.']]);
        }
        if (! in_array($project->status, [ProjectStatus::AnticipoRecibido, ProjectStatus::EnDesarrollo], true)) {
            throw ValidationException::withMessages(['stages' => ['Ya no se pueden agregar etapas a este proyecto.']]);
        }

        DB::transaction(function () use ($project, $gestor, $stages) {
            $position = (int) Stage::where('project_id', $project->id)->max('position');

            foreach (array_values($stages) as $s) {
                $position++;
                Stage::create([
                    'project_id' => $project->id,
                    'name' => $s['name'],
                    'responsible' => $s['responsible'] ?? null,
                    'due_date' => $s['due_date'] ?? null,
                    'position' => $position,
                    'status' => 'pendiente',
                    'progress' => 0,
                    'updated_by' => $gestor->id,
                ]);
            }

            AuditLogger::log('etapas.agregadas', $gestor->id, $project->id, ['cantidad' => count($stages)]);

            if ($project->status === ProjectStatus::AnticipoRecibido) {
                $this->statuses->transition($project, ProjectStatus::EnDesarrollo, $gestor);
            }
        });
    }

    /** RN21: solo el gestor actualiza el avance. */
    public function updateStage(Project $project, Stage $stage, User $gestor, array $data): Stage
    {
        if ($project->status !== ProjectStatus::EnDesarrollo) {
            throw ValidationException::withMessages(['status' => ['El avance solo se actualiza con el proyecto «En desarrollo».']]);
        }

        $progress = match ($data['status']) {
            'completada' => 100,
            'pendiente' => 0,
            default => (int) $data['progress'],
        };

        $changes = ['status' => $data['status'], 'progress' => $progress, 'updated_by' => $gestor->id];
        foreach (['note', 'responsible', 'due_date'] as $field) {
            if (array_key_exists($field, $data)) {
                $changes[$field] = $data[$field];
            }
        }
        $stage->update($changes);

        AuditLogger::log('etapa.actualizada', $gestor->id, $project->id, [
            'etapa' => $stage->name,
            'estado' => $data['status'],
            'avance' => $progress,
        ]);

        return $stage;
    }

    /** RN23: costo extra durante el desarrollo, solo con justificacion. */
    public function addExtra(Project $project, User $gestor, string|float|int $percent, string $justification): Extra
    {
        if ($project->status !== ProjectStatus::EnDesarrollo) {
            throw ValidationException::withMessages(['percent' => ['Los extras de desarrollo se agregan con el proyecto «En desarrollo».']]);
        }

        $quote = Quote::where('project_id', $project->id)->where('status', 'aceptada')->orderByDesc('version')->first();
        if (! $quote) {
            throw ValidationException::withMessages(['percent' => ['No hay una cotización aceptada sobre la cual calcular el extra.']]);
        }

        $amountMxn = $this->calculator->money(
            bcdiv(bcmul($this->calculator->n($quote->base_price), $this->calculator->n($percent), 8), '100', 8)
        );
        $converted = $this->calculator->convertWithIva($amountMxn, $quote->exchange_rate, $quote->iva_rate);

        return DB::transaction(function () use ($project, $gestor, $quote, $percent, $justification, $amountMxn, $converted) {
            $extra = Extra::create([
                'project_id' => $project->id,
                'quote_id' => $quote->id,
                'percent' => $percent,
                'amount' => $amountMxn,
                'justification' => $justification,
                'origin' => 'desarrollo',
                'created_by' => $gestor->id,
            ]);

            AuditLogger::log('extra.agregado', $gestor->id, $project->id, [
                'porcentaje' => (string) $percent,
                'monto_mxn' => $amountMxn,
                'monto_convertido_con_iva' => $converted,
                'justificacion' => $justification,
            ]);
            AuditLogger::log('divisa.conversion', $gestor->id, $project->id, [
                'origen' => 'extra',
                'de' => 'MXN',
                'tasa' => (string) $quote->exchange_rate,
                'monto_mxn' => $amountMxn,
                'monto_convertido' => $converted,
            ]);

            return $extra;
        });
    }

    /**
     * Revision de calidad obligatoria (diagrama). Aprobada: se solicita el pago final y el proyecto
     * pasa a "Pendiente de pago". Con observaciones: se registran y se sigue trabajando.
     * RN18: solo con todas las etapas completas.
     */
    public function reviewQuality(Project $project, User $gestor, bool $passed, ?string $notes): void
    {
        if ($project->status !== ProjectStatus::EnDesarrollo) {
            throw ValidationException::withMessages(['passed' => ['La revisión de calidad se hace con el proyecto «En desarrollo».']]);
        }

        $stages = Stage::where('project_id', $project->id)->get();
        if ($stages->isEmpty() || $stages->contains(fn ($s) => $s->status !== 'completada')) {
            throw ValidationException::withMessages(['passed' => ['Todas las etapas deben estar completas antes de solicitar el pago final.']]);
        }

        if (! $passed) {
            if (blank($notes)) {
                throw ValidationException::withMessages(['notes' => ['Escribe las observaciones y correcciones.']]);
            }
            DB::transaction(function () use ($project, $gestor, $notes) {
                $this->comment($project, $gestor, "Revisión de calidad: observaciones y correcciones.\n" . $notes);
                AuditLogger::log('calidad.observaciones', $gestor->id, $project->id, ['observaciones' => $notes]);
            });

            return;
        }

        DB::transaction(function () use ($project, $gestor, $notes) {
            AuditLogger::log('calidad.aprobada', $gestor->id, $project->id, ['notas' => $notes]);
            $this->statuses->transition($project, ProjectStatus::PendientePago, $gestor);
            AuditLogger::log('pago.final_solicitado', $gestor->id, $project->id);
        });
    }

    /** RN19: el proyecto pasa a "Entregado" unicamente despues de "Pagado". */
    public function deliver(Project $project, User $gestor, ?string $previewUrl, ?string $note): void
    {
        if ($project->status !== ProjectStatus::Pagado) {
            throw ValidationException::withMessages(['status' => ['El proyecto solo se entrega después de «Pagado».']]);
        }

        DB::transaction(function () use ($project, $gestor, $previewUrl, $note) {
            if ($previewUrl) {
                $project->forceFill(['preview_url' => $previewUrl])->save();
            }
            $this->statuses->transition($project, ProjectStatus::Entregado, $gestor);
            if (filled($note)) {
                $this->comment($project, $gestor, "Entrega del proyecto.\n" . $note);
            }
            AuditLogger::log('proyecto.entregado', $gestor->id, $project->id, ['previsualizacion' => (bool) $previewUrl]);
        });
    }

    private function comment(Project $project, User $author, string $body): void
    {
        DB::table('comments')->insert([
            'project_id' => $project->id,
            'user_id' => $author->id,
            'body' => $body,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
