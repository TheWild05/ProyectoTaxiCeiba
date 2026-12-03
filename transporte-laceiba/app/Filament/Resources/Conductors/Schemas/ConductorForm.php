<?php

namespace App\Filament\Resources\Conductors\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ConductorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('usuario_id')
                    ->label('Conductor')
                    ->relationship('usuario', 'nombre')
                    ->disabled(),
                TextInput::make('dni_archivo')
                    ->label('DNI')
                    ->required(),
                TextInput::make('licencia_archivo')
                    ->label('Licencia')
                    ->required(),
                TextInput::make('tarjeta_circulacion_archivo')
                    ->label('Tarjeta de circulación')
                    ->required(),
                Select::make('estado_aprobacion')
                    ->label('Estado')
                    ->options([
                        'pendiente' => 'Pendiente',
                        'aprobado' => 'Aprobado',
                        'rechazado' => 'Rechazado',
                        'suspendido' => 'Suspendido',
                    ])
                    ->required(),
                TextInput::make('motivo_estado')
                    ->label('Motivo')
                    ->maxLength(255),
                Toggle::make('disponible'),
                TextInput::make('latitud')
                    ->numeric(),
                TextInput::make('longitud')
                    ->numeric(),
                TextInput::make('banco')
                    ->maxLength(80),
                TextInput::make('numero_cuenta')
                    ->label('Número de cuenta')
                    ->maxLength(40),
                TextInput::make('titular_cuenta')
                    ->label('Titular de la cuenta')
                    ->maxLength(100),
                // Se llenan solos al cambiar el estado
                Select::make('revisado_por')
                    ->label('Revisado por')
                    ->relationship('revisor', 'nombre')
                    ->disabled(),
                DateTimePicker::make('revisado_en')
                    ->label('Fecha de revisión')
                    ->disabled(),
            ]);
    }
}
