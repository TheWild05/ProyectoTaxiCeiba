<?php

namespace App\Filament\Resources\Pagos\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PagosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('viaje.id')
                    ->label('Viaje')
                    ->prefix('#')
                    ->sortable(),
                TextColumn::make('viaje.pasajero.nombre')
                    ->label('Pasajero')
                    ->searchable(),
                TextColumn::make('metodoPago.marca')
                    ->label('Tarjeta')
                    ->formatStateUsing(fn ($state, $record) => $state . ' ****' . $record->metodoPago->ultimos_cuatro),
                TextColumn::make('monto')
                    ->prefix('L ')
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'pendiente' => 'warning',
                        'aprobado' => 'success',
                        'fallido' => 'danger',
                        'reembolsado' => 'gray',
                    }),
                TextColumn::make('referencia_transaccion')
                    ->label('Referencia')
                    ->limit(12)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pagado_en')
                    ->label('Fecha de pago')
                    ->dateTime()
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('estado')
                    ->options([
                        'pendiente' => 'Pendiente',
                        'aprobado' => 'Aprobado',
                        'fallido' => 'Fallido',
                        'reembolsado' => 'Reembolsado',
                    ]),
            ])
            ->recordUrl(null);
    }
}
