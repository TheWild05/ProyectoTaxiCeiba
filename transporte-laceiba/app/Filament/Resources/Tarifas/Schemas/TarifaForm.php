<?php

namespace App\Filament\Resources\Tarifas\Schemas;

use App\Models\Tarifa;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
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
                TextInput::make('tarifa_base')
                    ->label('Tarifa base')
                    ->helperText('Se cobra solo por iniciar el viaje.')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(9999)
                    ->prefix('L'),
                TextInput::make('precio_por_km')
                    ->label('Precio por kilómetro')
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->maxValue(9999)
                    ->prefix('L'),
                TextInput::make('precio_por_minuto')
                    ->label('Precio por minuto')
                    ->helperText('Déjalo en 0 si no se cobra por tiempo.')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(9999)
                    ->prefix('L'),
                TextInput::make('tarifa_minima')
                    ->label('Tarifa mínima')
                    ->helperText('Ningún viaje cuesta menos que esto. Con 0 no hay mínimo.')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(9999)
                    ->prefix('L'),
                TextInput::make('recargo_nocturno')
                    ->label('Recargo nocturno')
                    ->helperText('Porcentaje que se suma al precio dentro del horario nocturno. Con 0 no hay recargo.')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%'),
                TimePicker::make('hora_inicio_noche')
                    ->label('La noche empieza a las')
                    ->seconds(false)
                    ->required()
                    ->default('22:00'),
                TimePicker::make('hora_fin_noche')
                    ->label('La noche termina a las')
                    ->seconds(false)
                    ->required()
                    ->default('05:00'),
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
