<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Los cupones nacen desactivados, el administrador los prende desde Filament
    public function up(): void
    {
        Schema::create('cupones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 30)->unique();
            $table->string('descripcion', 150)->nullable();
            $table->decimal('porcentaje', 5, 2);
            $table->unsignedInteger('usos_maximos')->nullable();
            $table->unsignedInteger('usos_actuales')->default(0);
            $table->date('vence_en')->nullable();
            $table->boolean('activo')->default(false);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE cupones ADD CONSTRAINT chk_cupones_porcentaje CHECK (porcentaje > 0 AND porcentaje <= 90)");

        Schema::table('viajes', function (Blueprint $table) {
            $table->foreignId('cupon_id')->nullable()->after('vehiculo_id')->constrained('cupones')->nullOnDelete();
            $table->decimal('descuento', 10, 2)->default(0)->after('precio');
        });
    }

    public function down(): void
    {
        Schema::table('viajes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cupon_id');
            $table->dropColumn('descuento');
        });

        Schema::dropIfExists('cupones');
    }
};
