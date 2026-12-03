<?php

namespace App\Filament\Resources\Tarifas\Schemas;

use App\Models\Tarifa;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TarifaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->required()
                    ->maxLength(60),
                TextInput::make('precio_por_km')
                    ->label('Precio por kilómetro')
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->maxValue(9999)
                    ->prefix('L'),
                TextInput::make('comision_porcentaje')
                    ->label('Comisión de la plataforma')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%'),
                Toggle::make('activa')
                    ->label('Tarifa activa')
                    ->helperText('Solo puede haber una activa. Para cambiarla, activa otra desde la lista.')
                    ->disabled(fn (?Tarifa $record) => $record?->activa === true)
                    ->default(false),
            ]);
    }
}
