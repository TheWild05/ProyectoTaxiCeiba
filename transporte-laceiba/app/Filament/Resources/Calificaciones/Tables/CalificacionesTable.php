<?php

namespace App\Filament\Resources\Calificaciones\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CalificacionesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('viaje_id')
                    ->label('Viaje')
                    ->prefix('#')
                    ->sortable(),
                TextColumn::make('calificador.nombre')
                    ->label('Calificó')
                    ->searchable(),
                TextColumn::make('calificado.nombre')
                    ->label('Calificado')
                    ->searchable(),
                TextColumn::make('calificado.rol')
                    ->label('Rol del calificado')
                    ->badge(),
                TextColumn::make('puntuacion')
                    ->label('Puntuación')
                    ->formatStateUsing(fn ($state) => $state . ' / 5')
                    ->badge()
                    ->color(fn ($state) => match (true) {
                        $state <= 2 => 'danger',
                        $state == 3 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),
                TextColumn::make('comentario')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->comentario)
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('bajas')
                    ->label('Solo calificaciones bajas (1 o 2)')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->where('puntuacion', '<=', 2)),
                SelectFilter::make('puntuacion')
                    ->label('Puntuación')
                    ->options([
                        1 => '1 estrella',
                        2 => '2 estrellas',
                        3 => '3 estrellas',
                        4 => '4 estrellas',
                        5 => '5 estrellas',
                    ]),
            ])
            ->recordUrl(null);
    }
}
