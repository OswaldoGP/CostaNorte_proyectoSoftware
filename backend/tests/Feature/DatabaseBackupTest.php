<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use DatabaseTruncation;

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

        $this->gestor = User::create([
            'name' => 'Gestor',
            'email' => 'gestor@test.com',
            'phone' => '5511111111',
            'password' => 'password123',
            'role_id' => DB::table('roles')->where('name', 'gestor')->value('id'),
        ]);
        $this->client = User::create([
            'name' => 'Ana',
            'email' => 'ana@test.com',
            'phone' => '5522222222',
            'password' => 'password123',
            'role_id' => DB::table('roles')->where('name', 'cliente')->value('id'),
        ]);
    }

    protected function tearDown(): void
    {
        // Dejar proyecto_test limpio para las pruebas posteriores que usan RefreshDatabase.
        $pdo = DB::connection()->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            $tables = DB::select(
                "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'",
                [DB::getDatabaseName()]
            );
            foreach ($tables as $t) {
                if ($t->TABLE_NAME !== 'migrations') {
                    $pdo->exec('TRUNCATE TABLE `' . str_replace('`', '``', $t->TABLE_NAME) . '`');
                }
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        parent::tearDown();
    }

    public function test_solo_gestores_pueden_acceder_a_respaldos_de_base_de_datos(): void
    {
        $this->getJson('/api/gestor/database/summary')->assertUnauthorized();
        $this->get('/api/gestor/database/export')->assertUnauthorized();

        Sanctum::actingAs($this->client);
        $this->getJson('/api/gestor/database/summary')->assertForbidden();
        $this->getJson('/api/gestor/database/export')->assertForbidden();
        $this->postJson('/api/gestor/database/import', [
            'file' => UploadedFile::fake()->createWithContent('backup.sql', 'SELECT 1;'),
        ])->assertForbidden();

        Sanctum::actingAs($this->gestor);
        $this->getJson('/api/gestor/database/summary')
            ->assertOk()
            ->assertJsonStructure(['database', 'driver', 'tables_count', 'total_rows', 'tables']);
    }

    public function test_exportar_e_importar_sql_restaura_datos_y_triggers(): void
    {
        $project = Project::create([
            'user_id' => $this->client->id,
            'created_by' => $this->client->id,
            'name' => 'Proyecto Original SQL',
            'software_type' => 'Aplicación web',
            'description' => 'Descripción con comillas \'simples\' y acentos áéíóú',
            'country' => 'México',
            'currency_id' => DB::table('currencies')->where('code', 'MXN')->value('id'),
            'client_estimate' => 15000,
            'contact_name' => 'Ana',
            'contact_email' => 'ana@test.com',
            'contact_phone' => '5522222222',
            'status' => ProjectStatus::Solicitado,
        ]);

        Sanctum::actingAs($this->gestor);

        $export = $this->get('/api/gestor/database/export?format=sql');
        $export->assertOk();
        $sql = $export->getContent();

        $this->assertStringContainsString('CREATE TABLE `projects`', $sql);
        $this->assertStringContainsString('Proyecto Original SQL', $sql);
        $this->assertStringContainsString('CREATE TRIGGER `audit_logs_no_delete`', $sql);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'bd.exportada')->count());

        // Modificamos el proyecto y luego restauramos el respaldo SQL
        DB::table('projects')->where('id', $project->id)->update(['name' => 'Nombre Modificado']);
        $this->assertSame('Nombre Modificado', DB::table('projects')->where('id', $project->id)->value('name'));

        $upload = UploadedFile::fake()->createWithContent('respaldo.sql', $sql);
        $this->post('/api/gestor/database/import', ['file' => $upload])
            ->assertOk()
            ->assertJsonPath('result.format', 'sql');

        $this->assertSame('Proyecto Original SQL', DB::table('projects')->where('id', $project->id)->value('name'));
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'bd.importada')->count());
    }

    public function test_exportar_e_importar_json_restaura_datos_con_tablas_inmutables(): void
    {
        $project = Project::create([
            'user_id' => $this->client->id,
            'created_by' => $this->client->id,
            'name' => 'Proyecto Original JSON',
            'software_type' => 'Aplicación móvil',
            'description' => 'Respaldo estructurado JSON',
            'country' => 'México',
            'currency_id' => DB::table('currencies')->where('code', 'USD')->value('id'),
            'client_estimate' => 8000,
            'contact_name' => 'Ana',
            'contact_email' => 'ana@test.com',
            'contact_phone' => '5522222222',
            'status' => ProjectStatus::Solicitado,
        ]);

        Sanctum::actingAs($this->gestor);

        $export = $this->get('/api/gestor/database/export?format=json');
        $export->assertOk();
        $json = $export->getContent();
        $decoded = json_decode($json, true);

        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('projects', $decoded['tables']);
        $this->assertArrayHasKey('audit_logs', $decoded['tables']);

        // Alteramos el dato y restauramos desde JSON
        DB::table('projects')->where('id', $project->id)->update(['name' => 'Alterado']);

        $upload = UploadedFile::fake()->createWithContent('respaldo.json', $json);
        $this->post('/api/gestor/database/import', ['file' => $upload])
            ->assertOk()
            ->assertJsonPath('result.format', 'json');

        $this->assertSame('Proyecto Original JSON', DB::table('projects')->where('id', $project->id)->value('name'));
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'bd.importada')->count());
    }

    public function test_rechaza_archivos_invalidos_o_tablas_inexistentes(): void
    {
        Sanctum::actingAs($this->gestor);

        $badExt = UploadedFile::fake()->createWithContent('datos.txt', 'hola');
        $this->postJson('/api/gestor/database/import', ['file' => $badExt])->assertUnprocessable();

        $badJson = UploadedFile::fake()->createWithContent('malo.json', '{no valido');
        $this->postJson('/api/gestor/database/import', ['file' => $badJson])->assertUnprocessable();

        $unknownTable = UploadedFile::fake()->createWithContent(
            'desconocida.json',
            json_encode(['tables' => ['tabla_falsa' => [['id' => 1]]]])
        );
        $this->postJson('/api/gestor/database/import', ['file' => $unknownTable])->assertUnprocessable();
    }
}
