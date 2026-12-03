<?php

namespace Database\Seeders;

use App\Models\Conductor;
use App\Models\Usuario;
use App\Models\Viaje;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ViajeEnCursoSeeder extends Seeder
{
    public function run(): void
    {
        if (Viaje::whereIn('estado', ['aceptado', 'en_camino', 'en_curso'])->exists()) {
            return;
        }

        $conductores = Conductor::with('vehiculos')
            ->where('estado_aprobacion', 'aprobado')
            ->where('disponible', true)
            ->get()
            ->shuffle()
            ->take(3);

        $pasajeros = Usuario::where('rol', 'pasajero')->where('estado', 'activo')->get();

        // Un viaje recien aceptado, uno en camino y uno ya iniciado
        $estados = ['aceptado', 'en_camino', 'en_curso'];

        foreach ($conductores as $i => $conductor) {
            $estado = $estados[$i];

            Viaje::factory()->state(function (array $attrs) use ($conductor, $pasajeros, $estado) {
                $datos = [
                    'pasajero_id' => $pasajeros->random()->id,
                    'conductor_id' => $conductor->id,
                    'vehiculo_id' => $conductor->vehiculos->first()->id,
                    'estado' => $estado,
                    'comision_plataforma' => round($attrs['precio'] * 0.15, 2),
                    'ganancia_conductor' => round($attrs['precio'] * 0.85, 2),
                    'token_seguimiento' => Str::random(40),
                    'aceptado_en' => now()->subMinutes(10),
                ];

                if ($estado === 'en_curso') {
                    $datos['llegada_en'] = now()->subMinutes(6);
                    $datos['iniciado_en'] = now()->subMinutes(4);
                }

                return $datos;
            })->create();

            // Un conductor con viaje activo ya no esta libre para otros pedidos
            $conductor->update(['disponible' => false]);
        }
    }
}
