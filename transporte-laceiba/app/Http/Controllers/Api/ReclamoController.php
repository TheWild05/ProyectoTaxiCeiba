<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reclamo;
use App\Models\Viaje;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReclamoController extends Controller
{
    public function index(Request $request)
    {
        $reclamos = Reclamo::where('usuario_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json($reclamos);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'viaje_id' => 'required|integer|exists:viajes,id',
            'tipo' => ['required', Rule::in(array_keys(Reclamo::TIPOS))],
            'descripcion' => 'required|string|max:1000',
        ]);

        // Solo se puede reclamar un viaje propio y ya terminado
        $viaje = Viaje::where('pasajero_id', $request->user()->id)
            ->findOrFail($datos['viaje_id']);

        if ($viaje->estado !== 'finalizado') {
            return response()->json([
                'message' => 'Solo se pueden reclamar viajes finalizados'
            ], 400);
        }

        $pendiente = Reclamo::where('viaje_id', $viaje->id)
            ->where('usuario_id', $request->user()->id)
            ->whereIn('estado', ['abierto', 'en_revision'])
            ->exists();

        if ($pendiente) {
            return response()->json([
                'message' => 'Ya tienes un reclamo abierto para este viaje'
            ], 422);
        }

        $reclamo = Reclamo::create([
            'viaje_id' => $viaje->id,
            'usuario_id' => $request->user()->id,
            'tipo' => $datos['tipo'],
            'descripcion' => $datos['descripcion'],
            'estado' => 'abierto',
        ]);

        return response()->json([
            'message' => 'Reclamo registrado correctamente',
            'reclamo' => $reclamo
        ], 201);
    }
}
