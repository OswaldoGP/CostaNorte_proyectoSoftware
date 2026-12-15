<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Los reportes de auditoria tambien son registros que no se editan ni se eliminan (RN30).
return new class extends Migration {
    public function up(): void
    {
        DB::unprepared("CREATE TRIGGER audit_reports_no_update BEFORE UPDATE ON audit_reports
            FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_reports es inmutable (RN30)'");
        DB::unprepared("CREATE TRIGGER audit_reports_no_delete BEFORE DELETE ON audit_reports
            FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_reports es inmutable (RN30)'");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS audit_reports_no_update');
        DB::unprepared('DROP TRIGGER IF EXISTS audit_reports_no_delete');
    }
};
