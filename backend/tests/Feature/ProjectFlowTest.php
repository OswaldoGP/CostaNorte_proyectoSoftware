<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Quote;
use App\Models\Stage;
use Illuminate\Support\Facades\DB;

class ProjectFlowTest extends ApiTestCase
{
    /** RN10, RN12 */
    public function test_la_cotizacion_aplica_la_formula_y_cambia_el_estado(): void
    {
        $project = $this->makeProject();

        $this->quote($project)
            ->assertCreated()
            ->assertJsonPath('data.total', '701.80')
            ->assertJsonPath('data.status', 'vigente');

        $this->assertSame(ProjectStatus::Cotizado, $project->fresh()->status);
    }

    /** RN10 */
    public function test_el_cliente_no_puede_cotizar(): void
    {
        $project = $this->makeProject();

        $this->actingAsUser($this->client)
            ->postJson("/api/gestor/projects/{$project->id}/quotes", ['base_price' => '1000'])
            ->assertForbidden();
    }

    /** RN13 */
    public function test_todo_extra_exige_justificacion(): void
    {
        $project = $this->makeProject();

        $this->quote($project, ['extras' => [['percent' => '10']]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('extras.0.justification');
    }

    /** RN15 */
    public function test_el_anticipo_solo_se_registra_si_el_cliente_acepto(): void
    {
        $project = $this->makeProject();
        $quoteId = $this->quote($project)->json('data.id');
        $payment = ['amount' => '200.00', 'paid_at' => now()->toDateString()];

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/payments", $payment)
            ->assertStatus(422)
            ->assertJsonValidationErrors('amount');

        $this->actingAsUser($this->client)
            ->postJson("/api/projects/{$project->id}/quotes/{$quoteId}/accept")
            ->assertOk();

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/payments", $payment)
            ->assertCreated();

        $this->assertSame(ProjectStatus::AnticipoRecibido, $project->fresh()->status);
    }

    /** RN17 */
    public function test_no_hay_etapas_ni_desarrollo_sin_anticipo(): void
    {
        $project = $this->makeProject();
        $this->quote($project)->assertCreated();

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/stages", ['stages' => [['name' => 'Diseño']]])
            ->assertStatus(422)
            ->assertJsonValidationErrors('stages');
    }

    /** RN09 */
    public function test_el_gestor_no_puede_saltar_estados(): void
    {
        $project = $this->makeProject();

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/status", ['status' => 'entregado'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    /** RN19 */
    public function test_no_se_entrega_sin_estar_pagado(): void
    {
        $project = $this->makeProject(null, ['status' => ProjectStatus::EnDesarrollo]);

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/deliver", [])
            ->assertStatus(422);

        $this->assertSame(ProjectStatus::EnDesarrollo, $project->fresh()->status);
    }

    /** RN26 */
    public function test_la_tasa_de_una_cotizacion_no_cambia_si_se_actualiza_la_tasa_general(): void
    {
        $project = $this->makeProject();
        $quoteId = $this->quote($project)->json('data.id');
        $usd = DB::table('currencies')->where('code', 'USD')->value('id');

        $this->actingAsUser($this->gestor)
            ->postJson('/api/gestor/exchange-rates', ['currency_id' => $usd, 'rate' => '0.060000'])
            ->assertCreated();

        $this->assertSame('0.055000', Quote::find($quoteId)->exchange_rate);
        $this->assertSame(2, DB::table('exchange_rates')->where('currency_id', $usd)->count()); // RN25: historial
    }

    /** Flujo completo: cotizar, aceptar, anticipo, etapas, calidad, pago final, entrega y vitrina. */
    public function test_flujo_completo_hasta_la_vitrina_publica(): void
    {
        $project = $this->makeProject();
        $today = now()->toDateString();

        $quoteId = $this->quote($project)->json('data.id');
        $this->actingAsUser($this->client)->postJson("/api/projects/{$project->id}/quotes/{$quoteId}/accept")->assertOk();

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/payments", ['amount' => '200.00', 'paid_at' => $today])
            ->assertCreated();

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/stages", ['stages' => [['name' => 'Diseño'], ['name' => 'Backend']]])
            ->assertCreated();
        $this->assertSame(ProjectStatus::EnDesarrollo, $project->fresh()->status);

        // RN18: con etapas pendientes no se solicita el pago final
        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/quality-review", ['passed' => true])
            ->assertStatus(422);

        foreach (Stage::where('project_id', $project->id)->get() as $stage) {
            $this->actingAsUser($this->gestor)
                ->patchJson("/api/gestor/projects/{$project->id}/stages/{$stage->id}", ['status' => 'completada'])
                ->assertOk();
        }

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/quality-review", ['passed' => true])
            ->assertOk();
        $this->assertSame(ProjectStatus::PendientePago, $project->fresh()->status);

        // Saldo = 701.80 - 200.00
        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/payments", ['amount' => '501.80', 'paid_at' => $today])
            ->assertCreated();
        $this->assertSame(ProjectStatus::Pagado, $project->fresh()->status);

        $this->actingAsUser($this->gestor)
            ->postJson("/api/gestor/projects/{$project->id}/deliver", ['preview_url' => 'https://demo.example.com'])
            ->assertOk();
        $this->assertSame(ProjectStatus::Entregado, $project->fresh()->status);

        // RN28: solo el cliente publica
        $summary = 'Aplicación web para gestionar los pedidos de una panadería local.';
        $this->actingAsUser($this->gestor)->postJson("/api/projects/{$project->id}/publish", ['public_summary' => $summary])->assertForbidden();
        $this->actingAsUser($this->client)->postJson("/api/projects/{$project->id}/publish", ['public_summary' => $summary])->assertOk();

        // RN29: la vista publica no expone contacto, costos ni datos del cliente
        $res = $this->getJson("/api/public/projects/{$project->id}")
            ->assertOk()
            ->assertJsonPath('name', 'Demo')
            ->assertJsonPath('preview_url', 'https://demo.example.com')
            ->assertJsonMissingPath('contact');

        foreach (['ana@test.com', '5511111111', 'client_estimate', '701.80', 'Ana'] as $secret) {
            $this->assertStringNotContainsString($secret, $res->getContent());
        }

        $this->assertDatabaseHas('audit_logs', ['action' => 'proyecto.entregado', 'project_id' => $project->id]);
    }

    /** RN28 */
    public function test_no_se_publica_un_proyecto_que_no_esta_entregado(): void
    {
        $project = $this->makeProject();

        $this->actingAsUser($this->client)
            ->postJson("/api/projects/{$project->id}/publish", ['public_summary' => 'Descripción de más de veinte caracteres.'])
            ->assertStatus(422);

        $project->forceFill(['is_public' => true])->save();
        $this->getJson("/api/public/projects/{$project->id}")->assertNotFound();
    }
}
