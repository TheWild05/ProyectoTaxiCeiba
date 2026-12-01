<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehiculos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conductor_id')->constrained('conductores')->restrictOnDelete();
            $table->string('marca', 50);
            $table->string('modelo', 50);
            $table->unsignedSmallInteger('anio');
            $table->string('color', 30);
            $table->string('placa', 15)->unique();
            $table->string('foto_vehiculo')->nullable();
            $table->string('foto_placa')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['conductor_id', 'activo'], 'idx_vehiculos_conductor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehiculos');
    }
};