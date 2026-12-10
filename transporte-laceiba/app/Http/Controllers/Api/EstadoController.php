<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

// Lo consulta un servicio de monitoreo para saber si el sistema esta arriba
class EstadoController extends Controller
{
    public function __invoke()
    {
        try {
            DB::select('select 1');
            $baseDatos = true;
        } catch (\Throwable $e) {
            $baseDatos = false;
        }

        return response()->json([
            'aplicacion' => 'ok',
            'base_datos' => $baseDatos ? 'ok' : 'falla',
            'hora' => now()->toIso8601String(),
        ], $baseDatos ? 200 : 503);
    }
}
