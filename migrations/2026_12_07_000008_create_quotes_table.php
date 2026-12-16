<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RN10: solo el gestor cotiza. RN12: total = (base + extras) x tasa x (1 + iva).
// RN26: exchange_rate e iva_rate quedan fijos en la cotizacion (snapshot).
// RN14: si se re-cotiza, se crea una nueva version y la anterior pasa a 'reemplazada'.
return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version')->default(1);
            $table->decimal('base_price', 14, 2);
            $table->decimal('extras_amount', 14, 2)->default(0);
            $table->decimal('exchange_rate', 14, 6);
            $table->decimal('iva_rate', 5, 4)->default(0.16);
            $table->decimal('total', 14, 2);
            $table->foreignId('currency_id')->constrained('currencies');
            $table->string('status', 20)->default('vigente'); // vigente|aceptada|rechazada|reemplazada
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
    }
};
