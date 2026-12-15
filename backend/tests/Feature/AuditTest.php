<?php

namespace Tests\Feature;

use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class AuditTest extends ApiTestCase
{
    /** RN30 */
    public function test_los_registros_de_auditoria_no_se_editan(): void
    {
        AuditLogger::log('prueba.accion', $this->gestor->id);

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('action', 'prueba.accion')->update(['action' => 'editada']);
    }

    /** RN30 */
    public function test_los_registros_de_auditoria_no_se_eliminan(): void
    {
        AuditLogger::log('prueba.accion', $this->gestor->id);

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('action', 'prueba.accion')->delete();
    }

    /** RN30: un error se corrige con un nuevo registro */
    public function test_una_correccion_agrega_un_registro_y_no_modifica_el_original(): void
    {
        $id = DB::table('audit_logs')->insertGetId(['action' => 'prueba.accion', 'user_id' => $this->gestor->id]);

        $this->actingAsUser($this->gestor)
            ->postJson('/api/gestor/audit-logs/corrections', ['audit_log_id' => $id, 'note' => 'Se registró por error'])
            ->assertCreated();

        $this->assertSame('prueba.accion', DB::table('audit_logs')->where('id', $id)->value('action'));
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'auditoria.correccion')->count());
    }

    /** RN32 */
    public function test_solo_los_gestores_acceden_a_reportes_y_auditoria(): void
    {
        foreach (['/api/gestor/reports', '/api/gestor/audit-logs'] as $url) {
            $this->actingAsUser($this->client)->getJson($url)->assertForbidden();
            $this->actingAsUser($this->gestor)->getJson($url)->assertOk();
        }

        $this->actingAsUser($this->client)->postJson('/api/gestor/reports/generate')->assertForbidden();
    }

    /** RN31 */
    public function test_el_reporte_resume_cotizaciones_conversiones_y_extras(): void
    {
        $project = $this->makeProject();
        $this->quote($project, ['extras' => [['percent' => '25', 'justification' => 'Trabajo adicional no previsto']]])->assertCreated();

        $id = $this->actingAsUser($this->gestor)->postJson('/api/gestor/reports/generate')->assertCreated()->json('id');

        $res = $this->getJson("/api/gestor/reports/{$id}")
            ->assertOk()
            ->assertJsonPath('summary.quotes.count', 1)
            ->assertJsonPath('summary.conversions.count', 1)
            ->assertJsonPath('summary.extras.count', 1)
            ->assertJsonPath('summary.extras.max_percent', 25);

        $this->assertNotEmpty($res->json('summary.anomalies')); // 25% supera el umbral de 20%
    }

    /** RN30: los reportes tampoco se editan */
    public function test_los_reportes_no_se_editan(): void
    {
        $id = $this->actingAsUser($this->gestor)->postJson('/api/gestor/reports/generate')->json('id');

        $this->expectException(QueryException::class);
        DB::table('audit_reports')->where('id', $id)->update(['summary' => '{}']);
    }
}
