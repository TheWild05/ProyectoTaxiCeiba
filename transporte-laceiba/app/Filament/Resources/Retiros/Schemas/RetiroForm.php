<?php

namespace App\Filament\Resources\Retiros\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RetiroForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('conductor_id')
                    ->relationship('conductor', 'id')
                    ->required(),
                TextInput::make('monto')
                    ->required()
                    ->numeric(),
                TextInput::make('estado')
                    ->required()
                    ->default('pendiente'),
            ]);
    }
}
