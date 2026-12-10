<?php

namespace App\Filament\Resources\Cupones\Tables;

use App\Models\Cupon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CuponesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->limit(40)
                    ->placeholder('-'),
                TextColumn::make('porcentaje')
                    ->label('Descuento')
                    ->suffix('%')
                    ->numeric(2),
                TextColumn::make('usos')
                    ->label('Usos')
                    ->state(fn (Cupon $record) => $record->usos_actuales . ' / ' . ($record->usos_maximos ?? 'sin límite')),
                TextColumn::make('vence_en')
                    ->label('Vence')
                    ->date('d/m/Y')
                    ->placeholder('Sin fecha')
                    ->sortable(),
                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('activar')
                    ->label('Activar')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Los pasajeros podrán usar este cupón en sus viajes.')
                    ->visible(fn (Cupon $record) => !$record->activo)
                    ->action(function (Cupon $record) {
                        $record->update(['activo' => true]);
                        Notification::make()->title('Cupón activado')->success()->send();
                    }),
                Action::make('desactivar')
                    ->label('Desactivar')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Cupon $record) => $record->activo)
                    ->action(function (Cupon $record) {
                        $record->update(['activo' => false]);
                        Notification::make()->title('Cupón desactivado')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
