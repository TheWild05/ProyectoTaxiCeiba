<?php

namespace App\Filament\Resources\Reclamos\Tables;

use App\Models\Reclamo;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReclamosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('viaje_id')
                    ->label('Viaje')
                    ->prefix('#')
                    ->sortable(),
                TextColumn::make('usuario.nombre')
                    ->label('Pasajero')
                    ->searchable(),
                TextColumn::make('tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Reclamo::TIPOS[$state] ?? $state),
                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->limit(50)
                    ->tooltip(fn (Reclamo $record) => $record->descripcion),
                TextColumn::make('estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst(str_replace('_', ' ', $state)))
                    ->color(fn (string $state) => match ($state) {
                        'abierto' => 'warning',
                        'en_revision' => 'info',
                        'resuelto' => 'success',
                        'rechazado' => 'danger',
                    }),
                TextColumn::make('monto_reembolso')
                    ->label('Reembolso')
                    ->prefix('L ')
                    ->numeric(2)
                    ->placeholder('-'),
                TextColumn::make('respuesta')
                    ->limit(40)
                    ->tooltip(fn (Reclamo $record) => $record->respuesta)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('atendidoPor.nombre')
                    ->label('Atendido por')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('estado')
                    ->options([
                        'abierto' => 'Abierto',
                        'en_revision' => 'En revisión',
                        'resuelto' => 'Resuelto',
                        'rechazado' => 'Rechazado',
                    ]),
                SelectFilter::make('tipo')
                    ->options(Reclamo::TIPOS),
            ])
            ->recordUrl(null)
            ->recordActions([
                Action::make('revisar')
                    ->label('Pasar a revisión')
                    ->color('info')
                    ->modalDescription(fn (Reclamo $record) => $record->descripcion)
                    ->requiresConfirmation()
                    ->visible(fn (Reclamo $record) => $record->estado === 'abierto')
                    ->action(function (Reclamo $record) {
                        $record->pasarARevision();
                        Notification::make()->title('Reclamo en revisión')->success()->send();
                    }),
                Action::make('resolver')
                    ->label('Resolver')
                    ->color('success')
                    ->modalDescription(fn (Reclamo $record) => $record->descripcion)
                    ->schema([
                        Textarea::make('respuesta')
                            ->label('Respuesta al pasajero')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                        TextInput::make('monto_reembolso')
                            ->label('Reembolso a la tarjeta')
                            ->helperText('Opcional. Déjalo vacío si no hay reembolso. No puede ser mayor al pago del viaje.')
                            ->numeric()
                            ->minValue(0.01)
                            ->prefix('L'),
                    ])
                    ->visible(fn (Reclamo $record) => !$record->estaAtendido())
                    ->action(function (Reclamo $record, array $data) {
                        $monto = filled($data['monto_reembolso']) ? (float) $data['monto_reembolso'] : null;

                        $error = $record->resolver($data['respuesta'], $monto);

                        if ($error) {
                            Notification::make()->title($error)->danger()->send();

                            return;
                        }

                        Notification::make()
                            ->title($monto ? 'Reclamo resuelto y reembolso de L ' . number_format($monto, 2) . ' enviado a la tarjeta' : 'Reclamo resuelto')
                            ->success()
                            ->send();
                    }),
                Action::make('rechazar')
                    ->label('Rechazar')
                    ->color('danger')
                    ->modalDescription(fn (Reclamo $record) => $record->descripcion)
                    ->schema([
                        Textarea::make('respuesta')
                            ->label('Motivo del rechazo')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->visible(fn (Reclamo $record) => !$record->estaAtendido())
                    ->action(function (Reclamo $record, array $data) {
                        $error = $record->rechazar($data['respuesta']);

                        if ($error) {
                            Notification::make()->title($error)->danger()->send();

                            return;
                        }

                        Notification::make()->title('Reclamo rechazado')->success()->send();
                    }),
            ]);
    }
}
