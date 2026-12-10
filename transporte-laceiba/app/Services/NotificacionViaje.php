<?php

namespace App\Services;

use App\Models\Viaje;
use App\Notifications\EstadoViajeNotification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class NotificacionViaje
{
    public function enviar(Viaje $viaje, string $evento): void
    {
        $mensajes = [
            'aceptado' => 'Un conductor ha aceptado tu viaje.',
            'llegada' => 'Tu conductor ha llegado al punto de recogida.',
            'finalizado' => 'Tu viaje ha finalizado correctamente.',
            'cancelado_conductor' => 'Tu conductor ha cancelado el viaje.',
        ];

        $mensaje = $mensajes[$evento] ?? null;

        if (!$mensaje) {
            return;
        }

        // COMPROBACION TEMPORAL HASTA TENER LA MIGRACION
        if (!Schema::hasTable('notifications')) {

            Log::warning('La tabla de notificaciones no existe', [
                'viaje_id' => $viaje->id,
                'evento' => $evento,
            ]);

            return;
        }

        $pasajero = $viaje->pasajero;

        if (!$pasajero) {
            return;
        }

        // GUARDAR NOTIFICACION EN LA BASE DE DATOS
        $pasajero->notify(new EstadoViajeNotification(
            $viaje->id,
            $evento,
            $mensaje
        ));

        // SIMULAR CORREOS MEDIANTE EL LOG
        // EL RECIBO FINAL YA LO ENVIA COBROVIAJE
        if (
            $pasajero->email &&
            in_array($evento, [
                'aceptado',
                'llegada',
                'cancelado_conductor',
            ])
        ) {
            $email = $pasajero->email;

            DB::afterCommit(function () use ($email, $mensaje) {

                try {

                    Mail::mailer('log')->raw(
                        $mensaje,
                        function ($correo) use ($email) {
                            $correo->to($email)
                                ->subject('Transporte La Ceiba');
                        }
                    );

                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }
    }
}