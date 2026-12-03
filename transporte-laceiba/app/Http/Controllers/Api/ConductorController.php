<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conductor;
use Illuminate\Http\Request;

class ConductorController extends Controller
{
    public function index(Request $request)
    {
        $datos = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        // Distancia en km entre el punto de inicio y cada conductor (fórmula de Haversine)
        $distancia = '(6371 * acos(least(1, cos(radians(?)) * cos(radians(latitud))
            * cos(radians(longitud) - radians(?)) + sin(radians(?)) * sin(radians(latitud)))))';

        $conductores = Conductor::with([
                'usuario:id,nombre',
                'vehiculos' => fn ($consulta) => $consulta->where('activo', true),
            ])
            ->selectRaw("conductores.*, $distancia as distancia_km", [
                $datos['lat'], $datos['lng'], $datos['lat'],
            ])
            ->where('estado_aprobacion', 'aprobado')
            ->where('disponible', true)
            ->whereNotNull('latitud')
            ->whereNotNull('longitud')
            ->orderBy('distancia_km')
            ->limit(10)
            ->get();

        // Solo se devuelven los datos que el pasajero necesita ver
        $lista = $conductores->map(function ($conductor) {
            $vehiculo = $conductor->vehiculos->first();

            return [
                'id' => $conductor->id,
                'nombre' => $conductor->usuario->nombre,
                'distancia_km' => round($conductor->distancia_km, 1),
                'vehiculo' => $vehiculo ? [
                    'marca' => $vehiculo->marca,
                    'modelo' => $vehiculo->modelo,
                    'color' => $vehiculo->color,
                    'placa' => $vehiculo->placa,
                ] : null,
            ];
        });

        return response()->json([
            'conductores' => $lista,
        ], 200);
    }
}
