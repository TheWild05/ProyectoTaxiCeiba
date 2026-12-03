<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Viaje;
use Illuminate\Http\Request;

class SolicitudController extends Controller
{
    // Viajes que todavia no tienen conductor
    public function index(Request $request)
    {
        $conductor = $request->user()->conductor;

        if (!$conductor || $conductor->estado_aprobacion !== 'aprobado') {
            return response()->json([
                'message' => 'Tu cuenta de conductor aún no está aprobada'
            ], 403);
        }

        $consulta = Viaje::where('estado', 'solicitado')
            ->whereNull('conductor_id');

        if ($conductor->latitud !== null && $conductor->longitud !== null) {
            // Distancia del conductor hasta el punto de inicio de cada viaje
            $distancia = '(6371 * acos(least(1, cos(radians(?)) * cos(radians(origen_latitud))
                * cos(radians(origen_longitud) - radians(?)) + sin(radians(?)) * sin(radians(origen_latitud)))))';

            $consulta->selectRaw("viajes.*, $distancia as distancia_conductor", [
                $conductor->latitud, $conductor->longitud, $conductor->latitud,
            ])->orderBy('distancia_conductor');
        } else {
            $consulta->latest();
        }

        $solicitudes = $consulta->limit(20)->get()->map(function ($viaje) {
            return [
                'id' => $viaje->id,
                'origen_texto' => $viaje->origen_texto,
                'origen_latitud' => (float) $viaje->origen_latitud,
                'origen_longitud' => (float) $viaje->origen_longitud,
                'destino_texto' => $viaje->destino_texto,
                'destino_latitud' => (float) $viaje->destino_latitud,
                'destino_longitud' => (float) $viaje->destino_longitud,
                'distancia_km' => (float) $viaje->distancia_km,
                'precio' => (float) $viaje->precio,
                'distancia_conductor' => isset($viaje->distancia_conductor)
                    ? round($viaje->distancia_conductor, 1)
                    : null,
            ];
        });

        return response()->json([
            'solicitudes' => $solicitudes,
        ], 200);
    }
}
