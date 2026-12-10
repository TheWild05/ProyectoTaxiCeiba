<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class EstadoViajeNotification extends Notification
{
    public function __construct(
        public int $viajeId,
        public string $evento,
        public string $mensaje
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'viaje_id' => $this->viajeId,
            'evento' => $this->evento,
            'mensaje' => $this->mensaje,
        ];
    }
}