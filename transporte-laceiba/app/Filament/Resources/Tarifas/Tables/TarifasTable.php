<?php

namespace App\Filament\Resources\Tarifas\Tables;

use App\Models\Tarifa;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TarifasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->searchable(),
                TextColumn::make('precio_por_km')
                    ->label('Precio por km')
                    ->prefix('L ')
                    ->numeric(2),
                TextColumn::make('comision_porcentaje')
                    ->label('Comisión')
                    ->suffix('%')
                    ->numeric(2),
                IconColumn::make('activa')
                    ->label('Activa')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Última modificación')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('activa', 'desc')
            ->recordActions([
                Action::make('activar')
                    ->label('Activar')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Los viajes nuevos usarán esta tarifa. Los viajes ya hechos no cambian.')
                    ->visible(fn (Tarifa $record) => !$record->activa)
                    ->action(function (Tarifa $record) {
                        $record->update(['activa' => true]);
                        Notification::make()->title('Tarifa activada')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
