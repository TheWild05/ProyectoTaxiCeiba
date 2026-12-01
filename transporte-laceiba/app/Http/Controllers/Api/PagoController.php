<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Viaje;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PagoController extends Controller
{
    // Listar pagos del pasajero
    public function index(Request $request)
    {
        $pagos = Pago::with('viaje')
            ->whereHas('viaje', function ($query) use ($request) {
                $query->where('pasajero_id', $request->user()->id);
            })
            ->get();

        return response()->json($pagos);
    }

    // Buscar pago por ID
    public function show(Request $request, $id)
    {
        $pago = Pago::with('viaje')
            ->whereHas('viaje', function ($query) use ($request) {
                $query->where('pasajero_id', $request->user()->id);
            })
            ->findOrFail($id);

        return response()->json($pago);
    }

    // Registrar pago simulado
    public function store(Request $request)
    {
        abort_unless(app()->environment('local'), 403);

        $datos = $request->validate([
            'viaje_id' => 'required|integer|exists:viajes,id',
            'metodo_pago_id' => 'required|integer|min:1',
        ]);

        $viaje = Viaje::where(
            'pasajero_id', $request->user()->id
        )->findOrFail($datos['viaje_id']);

        if ($viaje->estado !== 'finalizado') {
            return response()->json([
                'message' => 'El viaje debe estar finalizado'
            ], 400);
        }

        $existe = Pago::where('viaje_id', $viaje->id)
            ->whereIn('estado', ['pendiente', 'aprobado'])
            ->exists();

        if ($existe) {
            return response()->json([
                'message' => 'El viaje ya tiene un pago registrado'
            ], 400);
        }

        $pago = Pago::create([
            'viaje_id' => $viaje->id,
            'metodo_pago_id' => $datos['metodo_pago_id'],
            'monto' => $viaje->precio,
            'estado' => 'pendiente',
            'referencia_transaccion' => Str::uuid()->toString(),
        ]);

        return response()->json([
            'message' => 'Pago registrado correctamente',
            'pago' => $pago
        ], 201);
    }

    // Actualizar estado del pago simulado
    public function updateEstado(Request $request, $id)
    {
        abort_unless(app()->environment('local'), 403);

        $datos = $request->validate([
            'estado' => 'required|in:aprobado,fallido,reembolsado',
        ]);

        $pago = Pago::whereHas('viaje', function ($query) use ($request) {
            $query->where('pasajero_id', $request->user()->id);
        })->findOrFail($id);

        $transiciones = [
            'pendiente' => ['aprobado', 'fallido'],
            'aprobado' => ['reembolsado'],
        ];

        if (!in_array(
            $datos['estado'],
            $transiciones[$pago->estado] ?? []
        )) {
            return response()->json([
                'message' => 'Cambio de estado no permitido'
            ], 400);
        }

        $pago->estado = $datos['estado'];

        if ($datos['estado'] === 'aprobado') {
            $pago->pagado_en = now();
        }

        $pago->save();

        return response()->json([
            'message' => 'Estado del pago actualizado',
            'pago' => $pago
        ]);
    }
}
