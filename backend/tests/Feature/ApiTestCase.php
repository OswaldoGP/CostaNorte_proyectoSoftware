<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Base de las pruebas de API: roles, divisas, tasas y dos usuarios (gestor y cliente). */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $gestor;

    protected User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now();
        DB::table('roles')->insert([
            ['name' => 'cliente', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'gestor', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('currencies')->insert([
            ['code' => 'MXN', 'name' => 'Peso', 'symbol' => '$', 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'USD', 'name' => 'Dólar', 'symbol' => 'US$', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->gestor = $this->makeUser('Gestor', 'gestor@test.com', 'gestor');
        $this->client = $this->makeUser('Ana', 'ana@test.com', 'cliente');

        $this->setRate('MXN', '1');
        $this->setRate('USD', '0.055');
    }

    protected function makeUser(string $name, string $email, string $role): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'phone' => '5511111111',
            'password' => 'password123',
            'role_id' => DB::table('roles')->where('name', $role)->value('id'),
        ]);
    }

    protected function setRate(string $code, string $rate): void
    {
        DB::table('exchange_rates')->insert([
            'currency_id' => DB::table('currencies')->where('code', $code)->value('id'),
            'rate' => $rate,
            'set_by' => $this->gestor->id,
        ]);
    }

    /** Proyecto en USD, estado Solicitado, del cliente indicado. */
    protected function makeProject(?User $owner = null, array $overrides = []): Project
    {
        $owner ??= $this->client;

        return Project::create($overrides + [
            'user_id' => $owner->id,
            'created_by' => $owner->id,
            'name' => 'Demo',
            'software_type' => 'Aplicación web',
            'description' => 'Necesito una aplicación web de pruebas',
            'country' => 'México',
            'currency_id' => DB::table('currencies')->where('code', 'USD')->value('id'),
            'client_estimate' => 5000,
            'contact_name' => 'Ana',
            'contact_email' => 'ana@test.com',
            'contact_phone' => '5511111111',
            'status' => ProjectStatus::Solicitado,
        ]);
    }

    protected function actingAsUser(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }

    /** El gestor cotiza: base 10,000 MXN + 10% de extra (en USD a 0.055 = 701.80). */
    protected function quote(Project $project, array $body = []): TestResponse
    {
        return $this->actingAsUser($this->gestor)->postJson("/api/gestor/projects/{$project->id}/quotes", $body + [
            'base_price' => '10000.00',
            'extras' => [['percent' => '10', 'justification' => 'Integración con un servicio externo']],
        ]);
    }
}
