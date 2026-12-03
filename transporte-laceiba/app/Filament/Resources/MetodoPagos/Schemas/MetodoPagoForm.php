<?php

namespace App\Filament\Resources\MetodoPagos\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MetodoPagoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('usuario_id')
                    ->relationship('usuario', 'id')
                    ->required(),
                TextInput::make('marca')
                    ->required(),
                TextInput::make('ultimos_cuatro')
                    ->required(),
                TextInput::make('token_simulado')
                    ->required(),
                Toggle::make('predeterminada')
                    ->required(),
            ]);
    }
}
