<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retiros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conductor_id')->constrained('conductores')->restrictOnDelete();
            $table->decimal('monto', 10, 2);
            $table->string('estado', 15)->default('pendiente');
            $table->timestamps();

            $table->index(['conductor_id', 'estado'], 'idx_retiros_conductor');
        });

        DB::statement("ALTER TABLE retiros ADD CONSTRAINT chk_retiros_estado CHECK (estado IN ('pendiente','aprobado','pagado','rechazado'))");
        DB::statement("ALTER TABLE retiros ADD CONSTRAINT chk_retiros_monto CHECK (monto > 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('retiros');
    }
};