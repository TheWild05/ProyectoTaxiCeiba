<?php

namespace App\Filament\Resources\Retiros\Tables;

use App\Models\Retiro;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RetirosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('conductor.usuario.nombre')
                    ->label('Conductor')
                    ->searchable(),
                TextColumn::make('monto')
                    ->prefix('L ')
                    ->numeric(2)
                    ->sortable(),
                TextColumn::make('conductor.banco')
                    ->label('Banco')
                    ->placeholder('-'),
                TextColumn::make('conductor.numero_cuenta')
                    ->label('Cuenta')
                    ->placeholder('-')
                    ->copyable(),
                TextColumn::make('conductor.titular_cuenta')
                    ->label('Titular')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'pendiente' => 'warning',
                        'aprobado' => 'info',
                        'pagado' => 'success',
                        'rechazado' => 'danger',
                    }),
                TextColumn::make('created_at')
                    ->label('Solicitado')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('estado')
                    ->options([
                        'pendiente' => 'Pendiente',
                        'aprobado' => 'Aprobado',
                        'pagado' => 'Pagado',
                        'rechazado' => 'Rechazado',
                    ]),
            ])
            ->recordUrl(null)
            ->recordActions([
                Action::make('aprobar')
                    ->label('Aprobar')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Retiro $record) => $record->estado === 'pendiente')
                    ->action(function (Retiro $record) {
                        $record->update(['estado' => 'aprobado']);
                        Notification::make()->title('Retiro aprobado')->success()->send();
                    }),
                Action::make('rechazar')
                    ->label('Rechazar')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Retiro $record) => $record->estado === 'pendiente')
                    ->action(function (Retiro $record) {
                        $record->update(['estado' => 'rechazado']);
                        Notification::make()->title('Retiro rechazado')->success()->send();
                    }),
                Action::make('pagar')
                    ->label('Marcar como pagado')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Confirma que ya se hizo la transferencia a la cuenta del conductor.')
                    ->visible(fn (Retiro $record) => $record->estado === 'aprobado')
                    ->action(function (Retiro $record) {
                        $record->update(['estado' => 'pagado']);
                        Notification::make()->title('Retiro marcado como pagado')->success()->send();
                    }),
            ]);
    }
}
