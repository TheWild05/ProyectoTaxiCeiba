<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reclamos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('viaje_id')->constrained('viajes')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $table->string('tipo', 25);
            $table->text('descripcion');
            $table->string('estado', 15)->default('abierto');
            $table->text('respuesta')->nullable();
            // Si el reclamo termina en reembolso, aqui queda el monto devuelto
            $table->decimal('monto_reembolso', 10, 2)->nullable();
            $table->foreignId('atendido_por')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->dateTime('atendido_en')->nullable();
            $table->timestamps();

            $table->index('estado', 'idx_reclamos_estado');
            $table->index('viaje_id', 'idx_reclamos_viaje');
        });

        DB::statement("ALTER TABLE reclamos ADD CONSTRAINT chk_reclamos_tipo CHECK (tipo IN ('cobro_incorrecto','conducta','seguridad','otro'))");
        DB::statement("ALTER TABLE reclamos ADD CONSTRAINT chk_reclamos_estado CHECK (estado IN ('abierto','en_revision','resuelto','rechazado'))");
        DB::statement("ALTER TABLE reclamos ADD CONSTRAINT chk_reclamos_reembolso CHECK (monto_reembolso IS NULL OR monto_reembolso > 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('reclamos');
    }
};
