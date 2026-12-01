<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('email', 150)->nullable()->unique();
            $table->string('telefono', 20)->nullable()->unique();
            $table->string('password');
            $table->string('rol', 20)->default('pasajero')->index();
            $table->string('estado', 20)->default('activo');
            $table->string('foto')->nullable();
            $table->dateTime('verificado_en')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE usuarios ADD CONSTRAINT chk_usuarios_rol CHECK (rol IN ('pasajero','conductor','administrador'))");
        DB::statement("ALTER TABLE usuarios ADD CONSTRAINT chk_usuarios_estado CHECK (estado IN ('activo','bloqueado'))");
        DB::statement("ALTER TABLE usuarios ADD CONSTRAINT chk_usuarios_contacto CHECK (email IS NOT NULL OR telefono IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};