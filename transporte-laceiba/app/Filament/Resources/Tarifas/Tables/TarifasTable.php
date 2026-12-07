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
use Illuminate\Support\Carbon;

class TarifasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->searchable(),
                TextColumn::make('tarifa_base')
                    ->label('Base')
                    ->prefix('L ')
                    ->numeric(2),
                TextColumn::make('precio_por_km')
                    ->label('Por km')
                    ->prefix('L ')
                    ->numeric(2),
                TextColumn::make('precio_por_minuto')
                    ->label('Por minuto')
                    ->prefix('L ')
                    ->numeric(2),
                TextColumn::make('tarifa_minima')
                    ->label('Mínima')
                    ->prefix('L ')
                    ->numeric(2),
                TextColumn::make('recargo_nocturno')
                    ->label('Recargo nocturno')
                    ->suffix('%')
                    ->numeric(2)
                    ->description(fn (Tarifa $record) => substr($record->hora_inicio_noche, 0, 5) . ' a ' . substr($record->hora_fin_noche, 0, 5)),
                TextColumn::make('comision_porcentaje')
                    ->label('Comisión')
                    ->suffix('%')
                    ->numeric(2),
                // Sirve para comprobar de un vistazo como queda el precio de un viaje de 4 km y 10 minutos
                TextColumn::make('ejemplo_dia')
                    ->label('Ejemplo de día')
                    ->state(fn (Tarifa $record) => 'L ' . number_format($record->calcular(4, 10, Carbon::parse('today 12:00', 'America/Tegucigalpa'))['precio'], 2))
                    ->tooltip('Viaje de 4 km y 10 minutos a las 12:00'),
                TextColumn::make('ejemplo_noche')
                    ->label('Ejemplo de noche')
                    ->state(fn (Tarifa $record) => 'L ' . number_format($record->calcular(4, 10, Carbon::parse('today 23:30', 'America/Tegucigalpa'))['precio'], 2))
                    ->tooltip('Viaje de 4 km y 10 minutos a las 23:30'),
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
                // La tarifa activa no se puede borrar
                DeleteAction::make()
                    ->hidden(fn (Tarifa $record) => $record->activa),
            ]);
    }
}
