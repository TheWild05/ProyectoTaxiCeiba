<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viaje_id')->constrained('viajes')->restrictOnDelete();
            $table->foreignId('calificador_id')->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('calificado_id')->constrained('usuarios')->restrictOnDelete();
            $table->unsignedTinyInteger('puntuacion');
            $table->string('comentario', 500)->nullable();
            $table->timestamps();

            // Cada persona califica una sola vez por viaje
            $table->unique(['viaje_id', 'calificador_id'], 'uq_calificaciones_viaje_calificador');
            $table->index('calificado_id', 'idx_calificaciones_calificado');
        });

        DB::statement("ALTER TABLE calificaciones ADD CONSTRAINT chk_calificaciones_puntuacion CHECK (puntuacion BETWEEN 1 AND 5)");
        DB::statement("ALTER TABLE calificaciones ADD CONSTRAINT chk_calificaciones_distintos CHECK (calificador_id <> calificado_id)");
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones');
    }
};
