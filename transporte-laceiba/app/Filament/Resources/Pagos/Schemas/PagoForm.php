<?php

namespace App\Filament\Resources\Pagos\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PagoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('viaje_id')
                    ->relationship('viaje', 'id')
                    ->required(),
                Select::make('metodo_pago_id')
                    ->relationship('metodoPago', 'id')
                    ->required(),
                TextInput::make('monto')
                    ->required()
                    ->numeric(),
                TextInput::make('estado')
                    ->required()
                    ->default('pendiente'),
                TextInput::make('referencia_transaccion')
                    ->default(null),
                DateTimePicker::make('pagado_en'),
            ]);
    }
}
