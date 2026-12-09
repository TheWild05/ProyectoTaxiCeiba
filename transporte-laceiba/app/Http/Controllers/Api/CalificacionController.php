<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Calificacion;
use App\Models\Viaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CalificacionController extends Controller
{
    // CALIFICAR UN VIAJE FINALIZADO
    public function store(Request $request, $id)
    {
        $datos = $request->validate([
            'puntuacion' => 'required|integer|min:1|max:5',
            'comentario' => 'nullable|string|max:500',
        ]);

        $usuario = $request->user();

        if ($usuario->estado !== 'activo' ||
            !in_array($usuario->rol, ['pasajero', 'conductor'])) {

            return response()->json([
                'message' => 'Usuario no autorizado',
            ], 403);
        }

        return DB::transaction(function () use ($usuario, $datos, $id) {

            $viaje = Viaje::lockForUpdate()->findOrFail($id);

            // IDENTIFICAR AL CONDUCTOR DEL VIAJE
            $conductor = $viaje->conductor;

            if (!$conductor) {
                return response()->json([
                    'message' => 'El viaje no tiene conductor asignado',
                ], 422);
            }

            // IDENTIFICAR A QUIEN SE ESTA CALIFICANDO
            if (
                $usuario->rol === 'pasajero' &&
                (int) $viaje->pasajero_id === (int) $usuario->id
            ) {

                $calificadoId = $conductor->usuario_id;

            } elseif (
                $usuario->rol === 'conductor' &&
                (int) $conductor->usuario_id === (int) $usuario->id
            ) {

                $calificadoId = $viaje->pasajero_id;

            } else {

                return response()->json([
                    'message' => 'No participaste en este viaje',
                ], 403);
            }

            // COMPROBAR QUE EL VIAJE ESTE FINALIZADO
            if ($viaje->estado !== 'finalizado') {

                return response()->json([
                    'message' => 'Solo puedes calificar viajes finalizados',
                ], 422);
            }

            // EVITAR QUE UN USUARIO SE CALIFIQUE A SI MISMO
            if ((int) $calificadoId === (int) $usuario->id) {

                return response()->json([
                    'message' => 'No puedes calificarte a ti mismo',
                ], 422);
            }

            // EVITAR CALIFICACIONES DUPLICADAS
            $existe = Calificacion::where('viaje_id', $viaje->id)
                ->where('calificador_id', $usuario->id)
                ->exists();

            if ($existe) {

                return response()->json([
                    'message' => 'Ya calificaste este viaje',
                ], 409);
            }

            // GUARDAR CALIFICACION
            $calificacion = Calificacion::create([
                'viaje_id' => $viaje->id,
                'calificador_id' => $usuario->id,
                'calificado_id' => $calificadoId,
                'puntuacion' => $datos['puntuacion'],
                'comentario' => $datos['comentario'] ?? null,
            ]);

            return response()->json([
                'message' => 'Calificación registrada correctamente',
                'calificacion' => $calificacion,
            ], 201);
        });
    }
}