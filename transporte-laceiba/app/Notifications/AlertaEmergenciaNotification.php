<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AlertaEmergenciaNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $viajeId,
        private readonly int $solicitanteId,
        private readonly string $rolSolicitante
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'tipo' => 'emergencia_viaje',
            'mensaje' => 'Se recibió una alerta de emergencia en un viaje activo.',
            'viaje_id' => $this->viajeId,
            'solicitante_id' => $this->solicitanteId,
            'rol_solicitante' => $this->rolSolicitante,
            'registrada_en' => now()->toIso8601String(),
        ];
    }
}
