<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Models\Viaje;
use App\Notifications\AlertaEmergenciaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ViajeCompartidoController extends Controller
{
    private const ESTADOS_ACTIVOS = [
        'aceptado',
        'en_camino',
        'en_curso',
    ];

    public function generar(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $viaje = Viaje::where('pasajero_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if (
                !in_array($viaje->estado, self::ESTADOS_ACTIVOS, true) ||
                $viaje->conductor_id === null
            ) {
                return response()->json([
                    'message' => 'El seguimiento solo está disponible para viajes activos con conductor asignado.',
                ], 409);
            }

            if ($viaje->token_seguimiento === null) {
                do {
                    $token = Str::random(64);
                } while (
                    Viaje::where('token_seguimiento', $token)->exists()
                );

                $viaje->token_seguimiento = $token;
                $viaje->save();
            }

            return response()->json([
                'token' => $viaje->token_seguimiento,
                'enlace' => rtrim((string) config('app.url'), '/')
                    . '/api/seguimiento/'
                    . $viaje->token_seguimiento,
            ], 200);
        });
    }

    public function consultar(string $token)
    {
        $viaje = Viaje::with([
            'conductor:id,usuario_id,latitud,longitud,ubicacion_actualizada_en',
            'conductor.usuario:id,nombre',
            'vehiculo:id,marca,modelo,anio,color,placa',
        ])
            ->where('token_seguimiento', $token)
            ->whereIn('estado', self::ESTADOS_ACTIVOS)
            ->firstOrFail();

        $conductor = $viaje->conductor;
        $ubicacion = null;

        if (
            $conductor &&
            $conductor->latitud !== null &&
            $conductor->longitud !== null
        ) {
            $ubicacion = [
                'latitud' => (float) $conductor->latitud,
                'longitud' => (float) $conductor->longitud,
                'actualizada_en' => $conductor->ubicacion_actualizada_en,
            ];
        }

        $vehiculo = $viaje->vehiculo;

        return response()->json([
            'origen' => $viaje->origen_texto,
            'destino' => $viaje->destino_texto,
            'estado' => $viaje->estado,
            'conductor' => $conductor ? [
                'nombre' => $conductor->usuario?->nombre,
            ] : null,
            'vehiculo' => $vehiculo ? [
                'marca' => $vehiculo->marca,
                'modelo' => $vehiculo->modelo,
                'anio' => $vehiculo->anio,
                'color' => $vehiculo->color,
                'placa' => $vehiculo->placa,
            ] : null,
            'ubicacion' => $ubicacion,
        ]);
    }

    public function emergencia(Request $request, int $id)
    {
        $usuario = $request->user();

        if (
            $usuario->estado !== 'activo' ||
            !in_array($usuario->rol, [
                Usuario::ROL_PASAJERO,
                Usuario::ROL_CONDUCTOR,
            ], true)
        ) {
            return response()->json([
                'message' => 'Usuario no autorizado',
            ], 403);
        }

        return DB::transaction(function () use ($id, $usuario) {
            $viaje = Viaje::with('conductor')
                ->whereIn('estado', self::ESTADOS_ACTIVOS)
                ->lockForUpdate()
                ->findOrFail($id);

            $esPasajero = (int) $viaje->pasajero_id === (int) $usuario->id;
            $esConductor = $viaje->conductor &&
                (int) $viaje->conductor->usuario_id === (int) $usuario->id;

            if (!$esPasajero && !$esConductor) {
                return response()->json([
                    'message' => 'Solo los participantes del viaje pueden enviar una alerta.',
                ], 403);
            }

            if (!Schema::hasTable('notifications')) {
                return response()->json([
                    'message' => 'La función de alertas no está disponible hasta que se incorpore la tabla de notificaciones.',
                ], 503);
            }

            $administradores = Usuario::query()
                ->where('rol', Usuario::ROL_ADMIN)
                ->where('estado', 'activo')
                ->get();

            if ($administradores->isEmpty()) {
                return response()->json([
                    'message' => 'La función de alertas no está disponible porque no hay administradores activos.',
                ], 503);
            }

            foreach ($administradores as $administrador) {
                $administrador->notify(new AlertaEmergenciaNotification(
                    (int) $viaje->id,
                    (int) $usuario->id,
                    $usuario->rol
                ));
            }

            return response()->json([
                'message' => 'Alerta registrada y enviada a los administradores del sistema.',
            ], 201);
        });
    }
}
