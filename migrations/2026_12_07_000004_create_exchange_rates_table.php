<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RN24/RN25: tasa configurable por el gestor. Solo se agregan filas (historial),
// nunca se sobrescribe. rate = unidades de la divisa por 1 MXN.
return new class extends Migration {
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->constrained('currencies');
            $table->decimal('rate', 14, 6);
            $table->foreignId('set_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['currency_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
