<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarifas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60);
            $table->decimal('precio_por_km', 8, 2);
            $table->decimal('comision_porcentaje', 5, 2);
            $table->boolean('activa')->default(false);
            $table->timestamps();

            $table->index('activa', 'idx_tarifas_activa');
        });

        DB::statement("ALTER TABLE tarifas ADD CONSTRAINT chk_tarifas_precio CHECK (precio_por_km > 0)");
        DB::statement("ALTER TABLE tarifas ADD CONSTRAINT chk_tarifas_comision CHECK (comision_porcentaje >= 0 AND comision_porcentaje <= 100)");
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifas');
    }
};
