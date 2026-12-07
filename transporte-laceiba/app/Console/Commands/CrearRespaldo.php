<?php

namespace App\Console\Commands;

use App\Services\RespaldoBaseDatos;
use Illuminate\Console\Command;

class CrearRespaldo extends Command
{
    protected $signature = 'respaldo:crear';

    protected $description = 'Guarda un respaldo de la base de datos en storage/app/respaldos';

    public function handle(RespaldoBaseDatos $respaldo): int
    {
        $resultado = $respaldo->crear();

        if (!$resultado['ok']) {
            $this->error($resultado['mensaje']);

            return self::FAILURE;
        }

        $this->info($resultado['mensaje']);

        return self::SUCCESS;
    }
}
