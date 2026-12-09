<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conductor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConductorController extends Controller
{
    // BUSCAR CONDUCTORES CERCANOS
    public function index(Request $request)
    {
        $datos = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        // Calcular distancia entre el pasajero y los conductores
        $distancia = '(6371 * acos(least(1, cos(radians(?)) * cos(radians(latitud))
            * cos(radians(longitud) - radians(?)) + sin(radians(?)) * sin(radians(latitud)))))';

        $conductores = Conductor::query()
            ->selectRaw("$distancia as distancia_km", [
                $datos['lat'],
                $datos['lng'],
                $datos['lat'],
            ])
            ->where('estado_aprobacion', 'aprobado')
            ->where('disponible', true)
            ->whereNotNull('latitud')
            ->whereNotNull('longitud')
            ->orderBy('distancia_km')
            ->limit(10)
            ->get();

        $lista = $conductores->map(fn ($conductor) => [
            'distancia_km' => round((float) $conductor->distancia_km, 1),
        ]);

        return response()->json([
            'conductores' => $lista,
        ], 200);
    }

    // ACTUALIZAR DISPONIBILIDAD DEL CONDUCTOR
    public function disponibilidad(Request $request)
    {
        $datos = $request->validate([
            'disponible' => 'required|boolean',
        ]);

        return DB::transaction(function () use ($request, $datos) {

            $conductor = $request->user()
                ->conductor()
                ->lockForUpdate()
                ->first();

            if (!$conductor) {
                return response()->json([
                    'message' => 'Conductor no encontrado',
                ], 404);
            }

            if ($datos['disponible'] &&
                $conductor->estado_aprobacion !== 'aprobado') {

                return response()->json([
                    'message' => 'Tu cuenta aún no está aprobada',
                ], 403);
            }

            $conductor->disponible = $datos['disponible'];
            $conductor->save();

            return response()->json([
                'message' => 'Disponibilidad actualizada correctamente',
                'disponible' => (bool) $conductor->disponible,
            ], 200);
        });
    }

    // ACTUALIZAR UBICACION DEL CONDUCTOR
    public function ubicacion(Request $request)
    {
        $datos = $request->validate([
            'latitud' => 'required|numeric|between:-90,90',
            'longitud' => 'required|numeric|between:-180,180',
        ]);

        return DB::transaction(function () use ($request, $datos) {

            $conductor = $request->user()
                ->conductor()
                ->lockForUpdate()
                ->first();

            if (!$conductor ||
                $conductor->estado_aprobacion !== 'aprobado') {

                return response()->json([
                    'message' => 'Conductor no autorizado',
                ], 403);
            }

            $conductor->latitud = $datos['latitud'];
            $conductor->longitud = $datos['longitud'];
            $conductor->ubicacion_actualizada_en = now();

            $conductor->save();

            return response()->json([
                'message' => 'Ubicación actualizada correctamente',
                'latitud' => $conductor->latitud,
                'longitud' => $conductor->longitud,
                'ubicacion_actualizada_en' => $conductor->ubicacion_actualizada_en,
            ], 200);
        });
    }
}