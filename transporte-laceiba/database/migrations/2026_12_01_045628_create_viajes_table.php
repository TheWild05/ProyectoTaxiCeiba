<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('viajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pasajero_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('conductor_id')->nullable()->constrained('conductores')->restrictOnDelete();
            $table->foreignId('vehiculo_id')->nullable()->constrained('vehiculos')->restrictOnDelete();
            $table->string('origen_texto', 200);
            $table->decimal('origen_latitud', 10, 7);
            $table->decimal('origen_longitud', 10, 7);
            $table->string('destino_texto', 200);
            $table->decimal('destino_latitud', 10, 7);
            $table->decimal('destino_longitud', 10, 7);
            $table->decimal('distancia_km', 8, 2);
            $table->string('estado', 20)->default('solicitado');
            $table->decimal('precio', 10, 2);
            $table->decimal('comision_plataforma', 10, 2)->nullable();
            $table->decimal('ganancia_conductor', 10, 2)->nullable();
            $table->string('token_seguimiento', 64)->nullable()->unique();
            $table->dateTime('aceptado_en')->nullable();
            $table->dateTime('llegada_en')->nullable();
            $table->dateTime('iniciado_en')->nullable();
            $table->dateTime('finalizado_en')->nullable();
            $table->dateTime('cancelado_en')->nullable();
            $table->string('cancelado_por', 20)->nullable();
            $table->timestamps();

            $table->index('estado', 'idx_viajes_estado');
            $table->index(['pasajero_id', 'created_at'], 'idx_viajes_pasajero');
            $table->index(['conductor_id', 'estado'], 'idx_viajes_conductor');
        });

        DB::statement("ALTER TABLE viajes ADD CONSTRAINT chk_viajes_estado CHECK (estado IN ('solicitado','aceptado','en_camino','en_curso','finalizado','cancelado'))");
        DB::statement("ALTER TABLE viajes ADD CONSTRAINT chk_viajes_cancelado_por CHECK (cancelado_por IS NULL OR cancelado_por IN ('pasajero','sistema','administrador'))");
        DB::statement("ALTER TABLE viajes ADD CONSTRAINT chk_viajes_precio CHECK (precio >= 0 AND distancia_km >= 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('viajes');
    }
};