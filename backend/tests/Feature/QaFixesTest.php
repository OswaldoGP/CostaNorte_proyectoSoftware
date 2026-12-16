<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use Illuminate\Support\Facades\DB;

/** Pruebas de las correcciones que salieron del recorrido de QA. */
class QaFixesTest extends ApiTestCase
{
    public function test_las_rutas_api_sin_sesion_responden_401_json_aunque_no_manden_accept(): void
    {
        $this->get('/api/me')->assertStatus(401)->assertJson(['message' => 'Unauthenticated.']);
    }

    /** RN26 */
    public function test_la_divisa_deja_de_ser_editable_al_aceptar_la_cotizacion(): void
    {
        $project = $this->makeProject();
        $quoteId = $this->quote($project)->json('data.id');

        $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}")
            ->assertOk()->assertJsonPath('project.can_change_currency', true);

        $this->actingAsUser($this->client)
            ->postJson("/api/projects/{$project->id}/quotes/{$quoteId}/accept")->assertOk();

        $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}")
            ->assertOk()->assertJsonPath('project.can_change_currency', false);
    }

    /** RN14 */
    public function test_el_cliente_ve_el_motivo_de_una_recotizacion(): void
    {
        $project = $this->makeProject();
        $first = $this->quote($project)->json('data.id');

        $this->actingAsUser($this->client)
            ->postJson("/api/projects/{$project->id}/quotes/{$first}/reject", ['reason' => 'Muy caro'])
            ->assertOk();

        $this->quote($project, ['reason' => 'Se ajustó el alcance a petición del cliente'])->assertCreated();

        $res = $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}/quotes")->assertOk();
        $this->assertSame('Se ajustó el alcance a petición del cliente', $res->json('quotes.0.reason'));
        $this->assertNull($res->json('quotes.1.reason'));
    }

    /** RN23 / RN25: los extras de desarrollo no contaminan la lista de extras de cotizacion y auditan divisa destino */
    public function test_extras_de_desarrollo_no_se_mezclan_en_cotizacion_y_registran_divisa_destino(): void
    {
        $project = $this->makeProject();
        $quoteId = $this->quote($project)->assertCreated()->json('data.id');

        $this->actingAsUser($this->client)->postJson("/api/projects/{$project->id}/quotes/{$quoteId}/accept")->assertOk();
        $this->actingAsUser($this->gestor)->postJson("/api/gestor/projects/{$project->id}/payments", [
            'amount' => '200.00',
            'paid_at' => now()->toDateString(),
        ])->assertCreated();
        $this->actingAsUser($this->gestor)->postJson("/api/gestor/projects/{$project->id}/stages", [
            'stages' => [['name' => 'Backend']],
        ])->assertCreated();

        $this->actingAsUser($this->gestor)->postJson("/api/gestor/projects/{$project->id}/extras", [
            'percent' => '10',
            'justification' => 'Módulo adicional de reportes',
        ])->assertCreated();

        // QuoteResource solo debe listar el extra de cotizacion (1), no el de desarrollo
        $quotes = $this->actingAsUser($this->gestor)->getJson("/api/projects/{$project->id}/quotes")->assertOk();
        $this->assertCount(1, $quotes->json('quotes.0.extras'));

        // Costos y pagos debe sumar quote (701.80) + extra desarrollo (63.80) = 765.60
        $this->actingAsUser($this->gestor)->getJson("/api/projects/{$project->id}/finances")
            ->assertOk()
            ->assertJsonPath('summary.total', '765.60');

        // RN25: el log divisa.conversion del extra incluye la divisa destino ('a' => 'USD')
        $log = DB::table('audit_logs')
            ->where('action', 'divisa.conversion')
            ->where('project_id', $project->id)
            ->orderByDesc('id')
            ->first();
        $details = json_decode($log->details, true);
        $this->assertSame('extra', $details['origen']);
        $this->assertSame('USD', $details['a']);
    }

    /** RN24: no se permite crear un proyecto en una divisa sin tasa configurada */
    public function test_no_se_puede_crear_proyecto_en_divisa_sin_tasa(): void
    {
        $cadId = DB::table('currencies')->insertGetId([
            'code' => 'CAD', 'name' => 'Dólar canadiense', 'symbol' => '$', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $techId = DB::table('technologies')->insertGetId([
            'name' => 'Laravel', 'category' => 'backend', 'justification' => 'API', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAsUser($this->client)->postJson('/api/projects', [
            'name' => 'Proyecto CAD',
            'software_type' => 'Aplicación web',
            'description' => 'Descripción suficientemente larga para pasar validación.',
            'country' => 'Canadá',
            'currency_id' => $cadId,
            'client_estimate' => 5000,
            'technology_ids' => [$techId],
            'contact_name' => 'Ana',
            'contact_email' => 'ana@test.com',
            'contact_phone' => '5511111111',
        ])->assertStatus(422)->assertJsonValidationErrors('currency_id');
    }

    /** El cliente realiza anticipo y pago final, y el gestor decide entregar, retener o devolver a desarrollo */
    public function test_cliente_realiza_pagos_y_gestor_decide_si_entregar_o_no(): void
    {
        $project = $this->makeProject();
        $today = now()->toDateString();

        $quoteId = $this->quote($project)->assertCreated()->json('data.id');
        $this->actingAsUser($this->client)->postJson("/api/projects/{$project->id}/quotes/{$quoteId}/accept")->assertOk();

        // El cliente ve can_pay=true y realiza el anticipo
        $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}/finances")
            ->assertOk()
            ->assertJsonPath('can_pay', true)
            ->assertJsonPath('payment_type', 'anticipo');

        // El gestor no paga por un cliente con cuenta propia en la ruta de cliente
        $this->actingAsUser($this->gestor)
            ->postJson("/api/projects/{$project->id}/payments", ['amount' => '200.00', 'paid_at' => $today])
            ->assertForbidden();

        // Cliente realiza anticipo
        $this->actingAsUser($this->client)
            ->postJson("/api/projects/{$project->id}/payments", ['amount' => '200.00', 'paid_at' => $today])
            ->assertCreated();
        $this->assertSame(ProjectStatus::AnticipoRecibido, $project->fresh()->status);

        // Gestor organiza, completa etapas y aprueba calidad
        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/stages", ['stages' => [['name' => 'Implementación']]])
            ->assertCreated();
        $stageId = DB::table('stages')->where('project_id', $project->id)->value('id');
        $this->actingAsUser($this->gestor)
            ->patchJson("/api/gestor/projects/{$project->id}/stages/{$stageId}", ['status' => 'completada'])
            ->assertOk();
        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/quality-review", ['passed' => true])
            ->assertOk();
        $this->assertSame(ProjectStatus::PendientePago, $project->fresh()->status);

        // Cliente realiza pago final
        $this->actingAsUser($this->client)
            ->postJson("/api/projects/{$project->id}/payments", ['amount' => '501.80', 'paid_at' => $today])
            ->assertCreated();
        $this->assertSame(ProjectStatus::Pagado, $project->fresh()->status);

        // Gestor decide retener entrega primero (hold)
        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/reject-delivery", [
                'decision' => 'hold',
                'reason' => 'Falta validar comprobante de transferencia bancaria.',
            ])->assertOk();
        $this->assertSame(ProjectStatus::Pagado, $project->fresh()->status);
        $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}/development")
            ->assertOk()
            ->assertJsonPath('delivery_rejection.reason', 'Falta validar comprobante de transferencia bancaria.');

        // Gestor decide devolver a En desarrollo (return)
        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/reject-delivery", [
                'decision' => 'return',
                'reason' => 'Requiere ajuste de diseño antes de entregar.',
            ])->assertOk();
        $this->assertSame(ProjectStatus::EnDesarrollo, $project->fresh()->status);

        // Al volver a aprobar calidad con saldo ya liquidado, regresa a Pagado sin cobrar de nuevo
        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/quality-review", ['passed' => true])
            ->assertOk();
        $this->assertSame(ProjectStatus::Pagado, $project->fresh()->status);

        // Finalmente el gestor aprueba y entrega el proyecto
        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/deliver", ['preview_url' => 'https://demo.example.com'])
            ->assertOk();
        $this->assertSame(ProjectStatus::Entregado, $project->fresh()->status);
    }
}
