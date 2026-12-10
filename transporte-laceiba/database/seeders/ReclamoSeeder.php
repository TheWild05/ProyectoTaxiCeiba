<?php

namespace Database\Seeders;

use App\Models\Reclamo;
use App\Models\Usuario;
use App\Models\Viaje;
use Illuminate\Database\Seeder;

class ReclamoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Usuario::where('rol', 'administrador')->first();

        $viajes = Viaje::where('estado', 'finalizado')
            ->whereNotNull('conductor_id')
            ->inRandomOrder()
            ->limit(5)
            ->get();

        // Dos abiertos, uno en revision, uno resuelto sin reembolso y uno rechazado.
        // Ningun reembolso se siembra: se hace desde Filament para que se vea el flujo.
        $estados = ['abierto', 'abierto', 'en_revision', 'resuelto', 'rechazado'];

        foreach ($viajes as $i => $viaje) {
            $estado = $estados[$i];
            $atendido = $estado !== 'abierto';

            Reclamo::factory()->create([
                'viaje_id' => $viaje->id,
                'usuario_id' => $viaje->pasajero_id,
                'estado' => $estado,
                'respuesta' => match ($estado) {
                    'resuelto' => 'Se revisó el viaje y se habló con el conductor.',
                    'rechazado' => 'El cobro coincide con la tarifa vigente al momento del viaje.',
                    default => null,
                },
                'atendido_por' => $atendido ? $admin?->id : null,
                'atendido_en' => in_array($estado, ['resuelto', 'rechazado']) ? now()->subDay() : null,
            ]);
        }
    }
}
