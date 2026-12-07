<?php

namespace App\Filament\Resources\Reclamos\Schemas;

use App\Models\Reclamo;
use App\Models\Viaje;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

// Para registrar un reclamo que llega por telefono o en persona
class ReclamoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('viaje_id')
                    ->label('Viaje')
                    ->options(fn () => Viaje::with('pasajero')
                        ->where('estado', 'finalizado')
                        ->orderByDesc('finalizado_en')
                        ->limit(100)
                        ->get()
                        ->mapWithKeys(fn (Viaje $viaje) => [
                            $viaje->id => '#' . $viaje->id . ' - ' . $viaje->pasajero->nombre . ' - ' . $viaje->origen_texto,
                        ]))
                    ->searchable()
                    ->required(),
                Select::make('tipo')
                    ->options(Reclamo::TIPOS)
                    ->required(),
                Textarea::make('descripcion')
                    ->label('Descripción')
                    ->required()
                    ->rows(4)
                    ->maxLength(1000)
                    ->columnSpanFull(),
            ]);
    }
}
