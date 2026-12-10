<?php

namespace Database\Seeders;

use App\Models\Calificacion;
use App\Models\Viaje;
use Illuminate\Database\Seeder;

class CalificacionSeeder extends Seeder
{
    private const COMENTARIOS_BUENOS = [
        'Muy buen servicio',
        'Llegó rápido',
        'Conductor amable',
        'Viaje tranquilo',
        'Todo bien',
    ];

    private const COMENTARIOS_MALOS = [
        'Tardó mucho en llegar',
        'Manejo brusco',
        'No conocía la ruta',
    ];

    public function run(): void
    {
        $viajes = Viaje::where('estado', 'finalizado')
            ->whereNotNull('conductor_id')
            ->with('conductor')
            ->get();

        foreach ($viajes as $viaje) {
            // El pasajero califica al conductor casi siempre
            if (fake()->boolean(80)) {
                $this->calificar($viaje->id, $viaje->pasajero_id, $viaje->conductor->usuario_id);
            }

            // El conductor califica al pasajero algunas veces
            if (fake()->boolean(50)) {
                $this->calificar($viaje->id, $viaje->conductor->usuario_id, $viaje->pasajero_id);
            }
        }
    }

    private function calificar(int $viajeId, int $calificadorId, int $calificadoId): void
    {
        $puntuacion = fake()->randomElement([5, 5, 5, 4, 4, 3, 2, 1]);

        $comentario = null;

        if (fake()->boolean(50)) {
            $comentario = $puntuacion <= 2
                ? fake()->randomElement(self::COMENTARIOS_MALOS)
                : fake()->randomElement(self::COMENTARIOS_BUENOS);
        }

        // La pareja viaje + calificador es unica, asi se puede correr mas de una vez
        Calificacion::firstOrCreate(
            ['viaje_id' => $viajeId, 'calificador_id' => $calificadorId],
            ['calificado_id' => $calificadoId, 'puntuacion' => $puntuacion, 'comentario' => $comentario]
        );
    }
}
