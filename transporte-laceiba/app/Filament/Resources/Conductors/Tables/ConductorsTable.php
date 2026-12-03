<?php

namespace App\Filament\Resources\Conductors\Tables;

use App\Models\Conductor;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ConductorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('usuario.nombre')
                    ->label('Conductor')
                    ->searchable(),
                TextColumn::make('usuario.telefono')
                    ->label('Teléfono'),
                TextColumn::make('estado_aprobacion')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'aprobado' => 'success',
                        'pendiente' => 'warning',
                        'rechazado' => 'danger',
                        'suspendido' => 'gray',
                    }),
                TextColumn::make('motivo_estado')
                    ->label('Motivo')
                    ->limit(40),
                IconColumn::make('disponible')
                    ->label('Disponible')
                    ->boolean(),
                TextColumn::make('revisor.nombre')
                    ->label('Revisado por'),
                TextColumn::make('revisado_en')
                    ->label('Fecha de revisión')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Registro')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('estado_aprobacion')
                    ->label('Estado')
                    ->options([
                        'pendiente' => 'Pendiente',
                        'aprobado' => 'Aprobado',
                        'rechazado' => 'Rechazado',
                        'suspendido' => 'Suspendido',
                    ]),
            ])
            ->recordActions([
                Action::make('aprobar')
                    ->label('Aprobar')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Conductor $record) => $record->estado_aprobacion !== 'aprobado')
                    ->action(function (Conductor $record) {
                        $record->cambiarEstado('aprobado');
                        Notification::make()->title('Conductor aprobado')->success()->send();
                    }),
                Action::make('rechazar')
                    ->label('Rechazar')
                    ->color('danger')
                    ->visible(fn (Conductor $record) => $record->estado_aprobacion === 'pendiente')
                    ->schema([
                        Textarea::make('motivo')->label('Motivo')->required()->maxLength(255),
                    ])
                    ->action(function (Conductor $record, array $data) {
                        $record->cambiarEstado('rechazado', $data['motivo']);
                        Notification::make()->title('Conductor rechazado')->success()->send();
                    }),
                Action::make('suspender')
                    ->label('Suspender')
                    ->color('gray')
                    ->visible(fn (Conductor $record) => $record->estado_aprobacion === 'aprobado')
                    ->schema([
                        Textarea::make('motivo')->label('Motivo')->required()->maxLength(255),
                    ])
                    ->action(function (Conductor $record, array $data) {
                        $record->cambiarEstado('suspendido', $data['motivo']);
                        Notification::make()->title('Conductor suspendido')->success()->send();
                    }),
                EditAction::make()
                    ->label('Editar'),
            ]);
    }
}
