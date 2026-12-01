<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conductores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->unique()->constrained('usuarios')->restrictOnDelete();
            $table->string('dni_archivo');
            $table->string('licencia_archivo');
            $table->string('tarjeta_circulacion_archivo');
            $table->string('estado_aprobacion', 20)->default('pendiente');
            $table->string('motivo_estado')->nullable();
            $table->boolean('disponible')->default(false);
            $table->decimal('latitud', 10, 7)->nullable();
            $table->decimal('longitud', 10, 7)->nullable();
            $table->dateTime('ubicacion_actualizada_en')->nullable();
            $table->string('banco', 80)->nullable();
            $table->string('numero_cuenta', 40)->nullable();
            $table->string('titular_cuenta', 100)->nullable();
            $table->foreignId('revisado_por')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->dateTime('revisado_en')->nullable();
            $table->timestamps();

            $table->index(['estado_aprobacion', 'disponible', 'latitud', 'longitud'], 'idx_conductores_busqueda');
        });

        DB::statement("ALTER TABLE conductores ADD CONSTRAINT chk_conductores_estado CHECK (estado_aprobacion IN ('pendiente','aprobado','rechazado','suspendido'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('conductores');
    }
};