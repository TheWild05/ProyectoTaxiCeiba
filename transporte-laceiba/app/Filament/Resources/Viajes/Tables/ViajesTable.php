<?php

namespace App\Filament\Resources\Viajes\Tables;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ViajesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pasajero.nombre')
                    ->label('Pasajero')
                    ->searchable(),
                TextColumn::make('conductor.usuario.nombre')
                    ->label('Conductor')
                    ->placeholder('Sin asignar'),
                TextColumn::make('origen_texto')
                    ->label('Origen')
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('destino_texto')
                    ->label('Destino')
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('distancia_km')
                    ->label('Distancia')
                    ->suffix(' km')
                    ->numeric(1),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'solicitado' => 'warning',
                        'aceptado', 'en_camino' => 'info',
                        'en_curso' => 'primary',
                        'finalizado' => 'success',
                        'cancelado' => 'danger',
                    }),
                TextColumn::make('precio')
                    ->prefix('L ')
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('descuento')
                    ->label('Descuento')
                    ->prefix('L ')
                    ->numeric(2)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('comision_plataforma')
                    ->label('Comisión')
                    ->prefix('L ')
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('ganancia_conductor')
                    ->label('Ganancia del conductor')
                    ->prefix('L ')
                    ->numeric(2)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('finalizado_en')
                    ->label('Finalizado')
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('estado')
                    ->options([
                        'solicitado' => 'Solicitado',
                        'aceptado' => 'Aceptado',
                        'en_camino' => 'En camino',
                        'en_curso' => 'En curso',
                        'finalizado' => 'Finalizado',
                        'cancelado' => 'Cancelado',
                    ]),
                Filter::make('fecha')
                    ->schema([
                        DatePicker::make('desde'),
                        DatePicker::make('hasta'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['desde'], fn (Builder $q, $fecha) => $q->whereDate('created_at', '>=', $fecha))
                            ->when($data['hasta'], fn (Builder $q, $fecha) => $q->whereDate('created_at', '<=', $fecha));
                    }),
            ])
            ->recordUrl(null);
    }
}
