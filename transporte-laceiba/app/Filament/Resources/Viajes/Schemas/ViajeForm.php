<?php

namespace App\Filament\Resources\Viajes\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ViajeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('pasajero_id')
                    ->relationship('pasajero', 'id')
                    ->required(),
                Select::make('conductor_id')
                    ->relationship('conductor', 'id')
                    ->default(null),
                Select::make('vehiculo_id')
                    ->relationship('vehiculo', 'id')
                    ->default(null),
                TextInput::make('origen_texto')
                    ->required(),
                TextInput::make('origen_latitud')
                    ->required()
                    ->numeric(),
                TextInput::make('origen_longitud')
                    ->required()
                    ->numeric(),
                TextInput::make('destino_texto')
                    ->required(),
                TextInput::make('destino_latitud')
                    ->required()
                    ->numeric(),
                TextInput::make('destino_longitud')
                    ->required()
                    ->numeric(),
                TextInput::make('distancia_km')
                    ->required()
                    ->numeric(),
                TextInput::make('estado')
                    ->required()
                    ->default('solicitado'),
                TextInput::make('precio')
                    ->required()
                    ->numeric(),
                TextInput::make('comision_plataforma')
                    ->numeric()
                    ->default(null),
                TextInput::make('ganancia_conductor')
                    ->numeric()
                    ->default(null),
                TextInput::make('token_seguimiento')
                    ->default(null),
                DateTimePicker::make('aceptado_en'),
                DateTimePicker::make('llegada_en'),
                DateTimePicker::make('iniciado_en'),
                DateTimePicker::make('finalizado_en'),
                DateTimePicker::make('cancelado_en'),
                TextInput::make('cancelado_por')
                    ->default(null),
            ]);
    }
}
