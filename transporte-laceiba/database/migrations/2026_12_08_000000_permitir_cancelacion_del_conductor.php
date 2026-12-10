<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Ahora el conductor tambien puede cancelar un viaje, no solo el pasajero
    public function up(): void
    {
        $this->quitarRestriccion();

        DB::statement("ALTER TABLE viajes ADD CONSTRAINT chk_viajes_cancelado_por CHECK (cancelado_por IS NULL OR cancelado_por IN ('pasajero','conductor','sistema','administrador'))");
    }

    public function down(): void
    {
        // Los viajes que cancelo un conductor se dejan como cancelados por el sistema
        DB::table('viajes')->where('cancelado_por', 'conductor')->update(['cancelado_por' => 'sistema']);

        $this->quitarRestriccion();

        DB::statement("ALTER TABLE viajes ADD CONSTRAINT chk_viajes_cancelado_por CHECK (cancelado_por IS NULL OR cancelado_por IN ('pasajero','sistema','administrador'))");
    }

    // MariaDB y MySQL 8.0.19 en adelante usan DROP CONSTRAINT; MySQL mas viejo usa DROP CHECK
    private function quitarRestriccion(): void
    {
        try {
            DB::statement('ALTER TABLE viajes DROP CONSTRAINT chk_viajes_cancelado_por');
        } catch (\Throwable $e) {
            DB::statement('ALTER TABLE viajes DROP CHECK chk_viajes_cancelado_por');
        }
    }
};
