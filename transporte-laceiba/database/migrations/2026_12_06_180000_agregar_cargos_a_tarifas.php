<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Los valores por defecto dejan la tarifa como estaba: solo precio por km
    public function up(): void
    {
        Schema::table('tarifas', function (Blueprint $table) {
            $table->decimal('tarifa_base', 8, 2)->default(0)->after('nombre');
            $table->decimal('precio_por_minuto', 8, 2)->default(0)->after('precio_por_km');
            $table->decimal('tarifa_minima', 8, 2)->default(0)->after('precio_por_minuto');
            $table->decimal('recargo_nocturno', 5, 2)->default(0)->after('tarifa_minima');
            $table->time('hora_inicio_noche')->default('22:00:00')->after('recargo_nocturno');
            $table->time('hora_fin_noche')->default('05:00:00')->after('hora_inicio_noche');
        });

        DB::statement("ALTER TABLE tarifas ADD CONSTRAINT chk_tarifas_cargos CHECK (tarifa_base >= 0 AND precio_por_minuto >= 0 AND tarifa_minima >= 0 AND recargo_nocturno >= 0 AND recargo_nocturno <= 100)");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE tarifas DROP CHECK chk_tarifas_cargos");

        Schema::table('tarifas', function (Blueprint $table) {
            $table->dropColumn([
                'tarifa_base',
                'precio_por_minuto',
                'tarifa_minima',
                'recargo_nocturno',
                'hora_inicio_noche',
                'hora_fin_noche',
            ]);
        });
    }
};
