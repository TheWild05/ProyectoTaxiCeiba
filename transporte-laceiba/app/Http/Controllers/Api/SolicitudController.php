<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Viaje;
use App\Services\AsignacionViaje;
use App\Services\NotificacionViaje;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SolicitudController extends Controller
{
    // CONSULTAR SOLICITUDES OFRECIDAS AL CONDUCTOR
    public function index(Request $request)
    {
        $conductor = $request->user()->conductor;

        if (!$conductor || $conductor->estado_aprobacion !== 'aprobado') {
            return response()->json([
                'message' => 'Tu cuenta de conductor aún no está aprobada',
            ], 403);
        }

        if (!$conductor->disponible) {
            return response()->json([
                'solicitudes' => [],
            ], 200);
        }

        $asignacion = app(AsignacionViaje::class);

        $solicitudes = collect();

        Viaje::where('estado', 'solicitado')
            ->whereNull('conductor_id')
            ->chunkById(50, function ($viajes) use (
                $conductor,
                $asignacion,
                $solicitudes
            ) {

                foreach ($viajes as $viaje) {

                    $oferta = $asignacion->actualizar($viaje);

                    if (!$oferta ||
                        $oferta['conductor_id'] !== (int) $conductor->id ||
                        $oferta['expira_en'] <= now()->timestamp) {
                        continue;
                    }

                    $solicitudes->push([
                        'id' => $viaje->id,
                        'origen_texto' => $viaje->origen_texto,
                        'origen_latitud' => (float) $viaje->origen_latitud,
                        'origen_longitud' => (float) $viaje->origen_longitud,
                        'destino_texto' => $viaje->destino_texto,
                        'destino_latitud' => (float) $viaje->destino_latitud,
                        'destino_longitud' => (float) $viaje->destino_longitud,
                        'distancia_km' => (float) $viaje->distancia_km,
                        'precio' => (float) $viaje->precio,
                        'distancia_conductor' => $oferta['distancia_km'],
                        'segundos_restantes' => max(
                            0,
                            $oferta['expira_en'] - now()->timestamp
                        ),
                    ]);
                }
            });

        return response()->json([
            'solicitudes' => $solicitudes
                ->sortBy('distancia_conductor')
                ->take(20)
                ->values(),
        ], 200);
    }

    // ACEPTAR UNA SOLICITUD
    public function aceptar(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $conductor = $request->user()
                ->conductor()
                ->lockForUpdate()
                ->first();

            if (!$conductor || $conductor->estado_aprobacion !== 'aprobado') {
                return response()->json([
                    'message' => 'Tu cuenta de conductor aún no está aprobada',
                ], 403);
            }

            if (!$conductor->disponible) {
                return response()->json([
                    'message' => 'Debes estar disponible para aceptar viajes',
                ], 409);
            }

            // EVITAR DOS VIAJES ACTIVOS
            $viajeActivo = $conductor->viajes()
                ->whereIn('estado', [
                    'aceptado',
                    'en_camino',
                    'en_curso',
                ])->exists();

            if ($viajeActivo) {
                return response()->json([
                    'message' => 'Ya tienes un viaje activo',
                ], 409);
            }

            $viaje = Viaje::lockForUpdate()->findOrFail($id);

            if ($viaje->estado !== 'solicitado' ||
                $viaje->conductor_id !== null) {

                return response()->json([
                    'message' => 'El viaje ya no está disponible',
                ], 409);
            }

            // COMPROBAR OFERTA DEL CONDUCTOR
            $oferta = app(AsignacionViaje::class)
                ->actualizarBloqueado($viaje);

            if (!$oferta ||
                $oferta['conductor_id'] !== (int) $conductor->id ||
                $oferta['expira_en'] <= now()->timestamp) {

                return response()->json([
                    'message' => 'La oferta expiró o pertenece a otro conductor',
                ], 409);
            }

            $vehiculo = $conductor->vehiculos()
                ->where('activo', true)
                ->first();

            if (!$vehiculo) {
                return response()->json([
                    'message' => 'No tienes un vehículo activo',
                ], 422);
            }

            // ASIGNACION DEFINITIVA
            $viaje->update([
                'conductor_id' => $conductor->id,
                'vehiculo_id' => $vehiculo->id,
                'estado' => 'aceptado',
                'aceptado_en' => now(),
            ]);

            // NOTIFICAR AL PASAJERO
            app(NotificacionViaje::class)
                ->enviar($viaje, 'aceptado');

            return response()->json([
                'message' => 'Viaje aceptado correctamente',
                'viaje' => $viaje,
            ], 200);
        });
    }

    // RECHAZAR UNA SOLICITUD
    public function rechazar(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $conductor = $request->user()
                ->conductor()
                ->lockForUpdate()
                ->first();

            if (!$conductor || $conductor->estado_aprobacion !== 'aprobado') {
                return response()->json([
                    'message' => 'Tu cuenta de conductor aún no está aprobada',
                ], 403);
            }

            $viaje = Viaje::lockForUpdate()->findOrFail($id);

            if ($viaje->estado !== 'solicitado' ||
                $viaje->conductor_id !== null) {

                return response()->json([
                    'message' => 'El viaje ya no está disponible',
                ], 409);
            }

            $asignacion = app(AsignacionViaje::class);

            $oferta = $asignacion->actualizarBloqueado($viaje);

            if (!$oferta ||
                $oferta['conductor_id'] !== (int) $conductor->id ||
                $oferta['expira_en'] <= now()->timestamp) {

                return response()->json([
                    'message' => 'La oferta expiró o pertenece a otro conductor',
                ], 409);
            }

            $asignacion->rechazarBloqueado($viaje, $oferta);

            return response()->json([
                'message' => 'Solicitud rechazada correctamente',
            ], 200);
        });
    }
}