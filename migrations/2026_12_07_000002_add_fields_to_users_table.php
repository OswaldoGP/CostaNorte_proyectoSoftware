<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RN02: nombre, telefono, correo (unico) y contrasena.
// RN03: password nullable y created_by para registro asistido por el gestor.
// El telefono es obligatorio en la validacion de la app (Parte 2), no en BD.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 25)->nullable()->after('email');
            $table->foreignId('role_id')->after('phone')->constrained('roles');
            $table->foreignId('created_by')->nullable()->after('role_id')
                ->constrained('users')->nullOnDelete();
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn('phone');
        });
    }
};
