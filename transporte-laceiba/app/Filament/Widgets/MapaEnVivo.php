<?php

namespace App\Filament\Widgets;

use App\Models\Conductor;
use App\Models\Viaje;
use Filament\Widgets\Widget;
use Livewire\Attributes\Renderless;

class MapaEnVivo extends Widget
{
    protected static ?int $sort = 25;

    protected string $view = 'filament.widgets.mapa-en-vivo';

    protected int | string | array $columnSpan = 'full';

    // Lo llama el mapa cada pocos segundos, sin volver a dibujar el widget
    #[Renderless]
    public function puntos(): array
    {
        $estadosActivos = ['aceptado', 'en_camino', 'en_curso'];

        // Mismo criterio que la tarjeta "Conductores conectados"
        $conductores = Conductor::with('usuario:id,nombre')
            ->where('estado_aprobacion', 'aprobado')
            ->whereNotNull('latitud')
            ->whereNotNull('longitud')
            ->where(function ($consulta) use ($estadosActivos) {
                $consulta->where('disponible', true)
                    ->orWhereHas('viajes', fn ($viajes) => $viajes->whereIn('estado', $estadosActivos));
            })
            ->withExists(['viajes as en_viaje' => fn ($viajes) => $viajes->whereIn('estado', $estadosActivos)])
            ->get()
            ->map(fn ($conductor) => [
                'nombre' => $conductor->usuario->nombre,
                'lat' => (float) $conductor->latitud,
                'lng' => (float) $conductor->longitud,
                'en_viaje' => (bool) $conductor->en_viaje,
            ])
            ->values()
            ->all();

        $viajes = Viaje::with('conductor.usuario:id,nombre')
            ->whereIn('estado', $estadosActivos)
            ->get()
            ->map(fn ($viaje) => [
                'estado' => $viaje->estado,
                'conductor' => $viaje->conductor?->usuario?->nombre,
                'origen_texto' => $viaje->origen_texto,
                'origen_lat' => (float) $viaje->origen_latitud,
                'origen_lng' => (float) $viaje->origen_longitud,
                'destino_texto' => $viaje->destino_texto,
                'destino_lat' => (float) $viaje->destino_latitud,
                'destino_lng' => (float) $viaje->destino_longitud,
            ])
            ->values()
            ->all();

        return [
            'conductores' => $conductores,
            'viajes' => $viajes,
        ];
    }
}
