<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Viaje;
use App\Services\CobroViaje;
use Illuminate\Http\Request;

class PagoController extends Controller
{
    public function index(Request $request)
    {
        $pagos = Pago::with('viaje')
            ->whereHas('viaje', function ($query) use ($request) {
                $query->where('pasajero_id', $request->user()->id);
            })
            ->get();

        return response()->json($pagos);
    }

    public function show(Request $request, $id)
    {
        $pago = Pago::with('viaje')
            ->whereHas('viaje', function ($query) use ($request) {
                $query->where('pasajero_id', $request->user()->id);
            })
            ->findOrFail($id);

        return response()->json($pago);
    }

    // Paga un viaje finalizado. Sirve tambien para reintentar si el cobro automatico fallo.
    public function store(Request $request, CobroViaje $cobroViaje)
    {
        $datos = $request->validate([
            'viaje_id' => 'required|integer|exists:viajes,id',
            'metodo_pago_id' => 'nullable|integer',
        ]);

        $viaje = Viaje::where(
            'pasajero_id', $request->user()->id
        )->findOrFail($datos['viaje_id']);

        if ($viaje->estado !== 'finalizado') {
            return response()->json([
                'message' => 'El viaje debe estar finalizado'
            ], 400);
        }

        $yaPagado = Pago::where('viaje_id', $viaje->id)
            ->whereIn('estado', ['aprobado', 'reembolsado'])
            ->exists();

        if ($yaPagado) {
            return response()->json([
                'message' => 'El viaje ya esta pagado'
            ], 400);
        }

        // La tarjeta tiene que ser del pasajero que paga
        $tarjeta = null;

        if (!empty($datos['metodo_pago_id'])) {
            $tarjeta = $request->user()->metodosPago()->find($datos['metodo_pago_id']);

            if (!$tarjeta) {
                return response()->json([
                    'message' => 'La tarjeta no existe'
                ], 422);
            }
        }

        $cobro = $cobroViaje->cobrar($viaje, $tarjeta);

        if (!$cobro['pago']) {
            return response()->json([
                'message' => 'Guarda una tarjeta para poder pagar'
            ], 422);
        }

        if ($cobro['pago']->estado === 'fallido') {
            return response()->json([
                'message' => $cobro['mensaje'],
                'pago' => $cobro['pago']
            ], 402);
        }

        return response()->json([
            'message' => 'Pago aprobado',
            'pago' => $cobro['pago']
        ], 201);
    }
}
