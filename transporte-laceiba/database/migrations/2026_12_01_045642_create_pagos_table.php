<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viaje_id')->constrained('viajes')->restrictOnDelete();
            $table->foreignId('metodo_pago_id')->constrained('metodos_pago')->restrictOnDelete();
            $table->decimal('monto', 10, 2);
            $table->string('estado', 15)->default('pendiente');
            $table->string('referencia_transaccion', 60)->nullable()->unique();
            $table->dateTime('pagado_en')->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE pagos ADD CONSTRAINT chk_pagos_estado CHECK (estado IN ('pendiente','aprobado','fallido','reembolsado'))");
        DB::statement("ALTER TABLE pagos ADD CONSTRAINT chk_pagos_monto CHECK (monto >= 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};