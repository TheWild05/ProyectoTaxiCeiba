<?php

namespace App\Filament\Resources\Vehiculos\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class VehiculoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('conductor_id')
                    ->relationship('conductor', 'id')
                    ->required(),
                TextInput::make('marca')
                    ->required(),
                TextInput::make('modelo')
                    ->required(),
                TextInput::make('anio')
                    ->required()
                    ->numeric(),
                TextInput::make('color')
                    ->required(),
                TextInput::make('placa')
                    ->required(),
                TextInput::make('foto_vehiculo')
                    ->default(null),
                TextInput::make('foto_placa')
                    ->default(null),
                Toggle::make('activo')
                    ->required(),
            ]);
    }
}
