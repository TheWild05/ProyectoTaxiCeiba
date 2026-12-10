<?php

namespace App\Filament\Resources\Cupones\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CuponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('codigo')
                    ->label('Código')
                    ->helperText('Se guarda en mayúsculas. Es lo que escribe el pasajero.')
                    ->required()
                    ->maxLength(30)
                    ->unique(ignoreRecord: true),
                TextInput::make('descripcion')
                    ->label('Descripción')
                    ->maxLength(150),
                TextInput::make('porcentaje')
                    ->label('Descuento')
                    ->helperText('Máximo 90% para que el viaje no quede gratis. Lo paga la plataforma, no el conductor.')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(90)
                    ->suffix('%'),
                TextInput::make('usos_maximos')
                    ->label('Usos máximos')
                    ->helperText('Déjalo vacío si no tiene límite.')
                    ->numeric()
                    ->minValue(1)
                    ->default(null),
                TextInput::make('usos_actuales')
                    ->label('Usos hasta ahora')
                    ->numeric()
                    ->default(0)
                    ->disabled()
                    ->dehydrated(false),
                DatePicker::make('vence_en')
                    ->label('Vence el')
                    ->helperText('Sirve hasta el final de ese día. Vacío es sin fecha de vencimiento.')
                    ->default(null),
                Toggle::make('activo')
                    ->label('Cupón activo')
                    ->helperText('Mientras esté apagado, los pasajeros no pueden usarlo.')
                    ->default(false),
            ]);
    }
}
