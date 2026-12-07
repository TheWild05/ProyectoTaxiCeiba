<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conductor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RetiroController extends Controller
{
    // El conductor siempre sale del usuario autenticado, nunca del cuerpo de la peticion
    private function conductorDe(Request $request): Conductor
    {
        $conductor = Conductor::where('usuario_id', $request->user()->id)->first();

        abort_if(!$conductor, 403, 'No tienes un perfil de conductor');

        return $conductor;
    }

    public function index(Request $request)
    {
        $retiros = $this->conductorDe($request)
            ->retiros()
            ->orderByDesc('created_at')
            ->get();

        return response()->json($retiros);
    }

    public function show(Request $request, $id)
    {
        $retiro = $this->conductorDe($request)->retiros()->findOrFail($id);

        return response()->json($retiro);
    }

    public function saldo(Request $request)
    {
        $conductor = $this->conductorDe($request);

        $pendiente = $conductor->retiros()->where('estado', 'pendiente')->sum('monto');

        return response()->json([
            'ganado' => round($conductor->gananciasCobradas(), 2),
            'retirado' => round($conductor->totalRetirado(), 2),
            'disponible' => max(0, $conductor->saldo()),
            'pendiente_de_aprobar' => round((float) $pendiente, 2),
            'cuenta' => [
                'banco' => $conductor->banco,
                'ultimos_digitos' => $conductor->numero_cuenta ? substr($conductor->numero_cuenta, -4) : null,
                'titular' => $conductor->titular_cuenta,
            ],
        ]);
    }

    public function guardarCuenta(Request $request)
    {
        $datos = $request->validate([
            'banco' => 'required|string|max:80',
            'numero_cuenta' => 'required|digits_between:6,20',
            'titular_cuenta' => 'required|string|max:100',
        ]);

        $conductor = $this->conductorDe($request);

        $conductor->update($datos);

        return response()->json([
            'message' => 'Cuenta bancaria guardada correctamente'
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'monto' => 'required|numeric|min:0.01|max:99999999.99',
        ]);

        $conductor = $this->conductorDe($request);

        if ($conductor->estado_aprobacion !== 'aprobado') {
            return response()->json([
                'message' => 'Tu cuenta de conductor todavia no esta aprobada'
            ], 403);
        }

        if (!$conductor->banco || !$conductor->numero_cuenta || !$conductor->titular_cuenta) {
            return response()->json([
                'message' => 'Guarda tu cuenta bancaria antes de pedir un retiro'
            ], 422);
        }

        $monto = round((float) $datos['monto'], 2);

        $retiro = DB::transaction(function () use ($conductor, $monto) {
            // Se bloquea al conductor para que dos peticiones juntas no gasten el mismo saldo
            Conductor::whereKey($conductor->id)->lockForUpdate()->first();

            if ($monto > $conductor->saldo()) {
                return null;
            }

            return $conductor->retiros()->create([
                'monto' => $monto,
                'estado' => 'pendiente',
            ]);
        });

        if (!$retiro) {
            return response()->json([
                'message' => 'El monto supera tu saldo disponible',
                'disponible' => max(0, $conductor->saldo()),
            ], 422);
        }

        return response()->json([
            'message' => 'Retiro solicitado correctamente',
            'retiro' => $retiro
        ], 201);
    }
}
