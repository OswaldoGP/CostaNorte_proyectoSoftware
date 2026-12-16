<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RN15/RN16/RN20: anticipo y pago final con monto, fecha, divisa y tasa usada.
return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20); // anticipo|final
            $table->decimal('amount', 14, 2);
            $table->foreignId('currency_id')->constrained('currencies');
            $table->decimal('exchange_rate', 14, 6);
            $table->date('paid_at');
            $table->text('invoice_info')->nullable();
            $table->foreignId('registered_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
