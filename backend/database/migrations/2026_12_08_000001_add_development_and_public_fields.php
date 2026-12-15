<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Diagrama: el gestor organiza etapas con responsables y fechas estimadas.
// RN28/RN29: resumen comercial y previsualizacion para la vista publica.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('stages', function (Blueprint $table) {
            $table->string('responsible', 120)->nullable()->after('name');
            $table->date('due_date')->nullable()->after('responsible');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->text('public_summary')->nullable()->after('is_public');
            $table->string('preview_url', 500)->nullable()->after('public_summary');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['public_summary', 'preview_url']);
        });
        Schema::table('stages', function (Blueprint $table) {
            $table->dropColumn(['responsible', 'due_date']);
        });
    }
};
