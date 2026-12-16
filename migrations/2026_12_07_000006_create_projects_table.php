<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RN04: user_id = dueno (cliente). RN03: created_by = quien lo registro.
// RN05: los datos obligatorios se validan en la app; client_estimate es
// solo referencial (RN11). RN09: status sigue el orden
// solicitado > cotizado > anticipo_recibido > en_desarrollo >
// pendiente_pago > pagado > entregado (+ requiere_informacion, rechazado).
return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('name');
            $table->string('software_type', 80);
            $table->text('description')->nullable();
            $table->string('country', 80)->index();
            $table->foreignId('currency_id')->constrained('currencies');
            $table->decimal('client_estimate', 14, 2)->nullable();
            $table->string('contact_name');
            $table->string('contact_email');
            $table->string('contact_phone', 25);
            $table->string('status', 30)->default('solicitado')->index();
            $table->boolean('is_public')->default(false); // RN28
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
