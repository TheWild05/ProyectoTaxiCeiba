<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tarifa;
use App\Models\Viaje;
use App\Services\CobroViaje;
use Illuminate\Http\Request;

class ViajeController extends Controller
{
    public function index(Request $request)
    {
        $viajes = Viaje::with('pasajero')
            ->where('pasajero_id', $request->user()->id)
            ->get();

        return response()->json($viajes);
    }

    public function show(Request $request, $id)
    {
        $viaje = Viaje::with('pasajero')
            ->where('pasajero_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json($viaje);
    }

    public function estimar(Request $request)
    {
        $datos = $request->validate([
            'distancia_km' => 'required|numeric|min:0.1|max:1000',
        ]);

        $tarifa = Tarifa::actual();

        if (!$tarifa) {
            return response()->json([
                'message' => 'No hay una tarifa configurada'
            ], 503);
        }

        return response()->json([
            'distancia_km' => $datos['distancia_km'],
            'precio_por_km' => $tarifa->precio_por_km,
            'precio' => round($datos['distancia_km'] * $tarifa->precio_por_km, 2),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'origen_texto' => 'required|string|max:200',
            'origen_latitud' => 'required|numeric|between:-90,90',
            'origen_longitud' => 'required|numeric|between:-180,180',
            'destino_texto' => 'required|string|max:200',
            'destino_latitud' => 'required|numeric|between:-90,90',
            'destino_longitud' => 'required|numeric|between:-180,180',
            'distancia_km' => 'required|numeric|min:0.1|max:1000',
        ]);

        $tarifa = Tarifa::actual();

        if (!$tarifa) {
            return response()->json([
                'message' => 'No hay una tarifa configurada'
            ], 503);
        }

        $precio = round($datos['distancia_km'] * $tarifa->precio_por_km, 2);
        $comision = round($precio * $tarifa->comision_porcentaje / 100, 2);

        $viaje = Viaje::create([
            ...$datos,
            'pasajero_id' => $request->user()->id,
            'precio' => $precio,
            'comision_plataforma' => $comision,
            'ganancia_conductor' => round($precio - $comision, 2),
            'estado' => 'solicitado',
        ]);

        return response()->json([
            'message' => 'Viaje solicitado correctamente',
            'viaje' => $viaje
        ], 201);
    }

    public function updateEstado(Request $request, $id)
    {
        abort_unless(app()->environment('local'), 403);

        $datos = $request->validate([
            'estado' => 'required|in:aceptado,en_camino,en_curso,finalizado',
        ]);

        $viaje = Viaje::where(
            'pasajero_id', $request->user()->id
        )->findOrFail($id);

        $transiciones = [
            'solicitado' => 'aceptado',
            'aceptado' => 'en_camino',
            'en_camino' => 'en_curso',
            'en_curso' => 'finalizado',
        ];

        if (($transiciones[$viaje->estado] ?? null) !== $datos['estado']) {
            return response()->json([
                'message' => 'Cambio de estado no permitido'
            ], 422);
        }

        $fechas = [
            'aceptado' => 'aceptado_en',
            'en_camino' => 'llegada_en',
            'en_curso' => 'iniciado_en',
            'finalizado' => 'finalizado_en',
        ];

        $viaje->estado = $datos['estado'];

        if ($datos['estado'] !== 'en_camino') {
            $viaje->{$fechas[$datos['estado']]} = now();
        }

        $viaje->save();

        $respuesta = [
            'message' => 'Estado actualizado correctamente',
            'viaje' => $viaje
        ];

        // Al finalizar el viaje se cobra a la tarjeta predeterminada del pasajero
        if ($viaje->estado === 'finalizado') {
            $cobro = app(CobroViaje::class)->cobrar($viaje);

            $respuesta['pago'] = $cobro['pago'];
            $respuesta['mensaje_pago'] = $cobro['mensaje'];
        }

        return response()->json($respuesta);
    }

    public function cancelar(Request $request, $id)
    {
        $viaje = Viaje::where(
            'pasajero_id', $request->user()->id
        )->findOrFail($id);

        if (!in_array($viaje->estado, [
            'solicitado', 'aceptado', 'en_camino'
        ])) {
            return response()->json([
                'message' => 'No se puede cancelar este viaje'
            ], 400);
        }

        // Un viaje cancelado no genera comision ni ganancia
        $viaje->update([
            'estado' => 'cancelado',
            'cancelado_en' => now(),
            'cancelado_por' => 'pasajero',
            'comision_plataforma' => null,
            'ganancia_conductor' => null,
        ]);

        return response()->json([
            'message' => 'Viaje cancelado correctamente',
            'viaje' => $viaje
        ]);
    }
}
