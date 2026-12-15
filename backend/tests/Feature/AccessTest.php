<?php

namespace Tests\Feature;

class AccessTest extends ApiTestCase
{
    private function payload(array $override = []): array
    {
        return $override + [
            'name' => 'Luis',
            'phone' => '5522222222',
            'email' => 'luis@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }

    /** RN02 */
    public function test_el_correo_no_se_puede_repetir(): void
    {
        $this->postJson('/api/register', $this->payload(['email' => 'ana@test.com']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->postJson('/api/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('user.role', 'cliente');
    }

    /** RN02 */
    public function test_el_registro_exige_telefono(): void
    {
        $data = $this->payload();
        unset($data['phone']);

        $this->postJson('/api/register', $data)->assertStatus(422)->assertJsonValidationErrors('phone');
    }

    /** RN01 */
    public function test_el_cliente_no_entra_a_rutas_del_gestor(): void
    {
        $this->actingAsUser($this->client)->getJson('/api/gestor/clients')->assertForbidden();
        $this->actingAsUser($this->gestor)->getJson('/api/gestor/clients')->assertOk();
    }

    /** RN04 */
    public function test_el_cliente_solo_ve_sus_proyectos(): void
    {
        $other = $this->makeUser('Luis', 'luis@test.com', 'cliente');
        $project = $this->makeProject($this->client);

        $this->actingAsUser($other)->getJson("/api/projects/{$project->id}")->assertNotFound();
        $this->actingAsUser($other)->getJson('/api/projects')->assertOk()->assertJsonCount(0, 'data');

        $this->actingAsUser($this->client)->getJson("/api/projects/{$project->id}")->assertOk();
        $this->actingAsUser($this->gestor)->getJson("/api/projects/{$project->id}")->assertOk();
    }

    /** RN03 */
    public function test_el_gestor_registra_clientes_y_queda_en_auditoria(): void
    {
        $this->actingAsUser($this->gestor)
            ->postJson('/api/gestor/clients', ['name' => 'Marta', 'phone' => '5533333333', 'email' => 'marta@test.com'])
            ->assertCreated();

        $this->assertDatabaseHas('audit_logs', ['action' => 'usuario.creado_por_gestor']);
    }
}
