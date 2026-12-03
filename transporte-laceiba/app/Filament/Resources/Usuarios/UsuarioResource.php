<?php

namespace App\Filament\Resources\Usuarios;

use App\Filament\Resources\Usuarios\Pages\ManageUsuarios;
use App\Models\Usuario;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Support\Icons\Heroicon;
use BackedEnum;
use Filament\Tables\Table;

class UsuarioResource extends Resource
{
    protected static ?string $model = Usuario::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable(),
                TextColumn::make('telefono')
                    ->label('Teléfono'),
                TextColumn::make('rol')
                    ->label('Rol')
                    ->badge(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state) => $state === 'activo' ? 'success' : 'danger'),
                TextColumn::make('viajes_count')
                    ->label('Viajes')
                    ->counts('viajes')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Fecha de registro')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('rol')
                    ->options([
                        'pasajero' => 'Pasajero',
                        'conductor' => 'Conductor',
                        'administrador' => 'Administrador',
                    ]),
                SelectFilter::make('estado')
                    ->options([
                        'activo' => 'Activo',
                        'bloqueado' => 'Bloqueado',
                    ]),
            ])
            ->recordActions([
                Action::make('historial')
                    ->label('Historial')
                    ->modalHeading(fn (Usuario $record) => 'Viajes de ' . $record->nombre)
                    ->modalContent(fn (Usuario $record) => view('filament.historial-viajes', [
                        'viajes' => $record->viajes()
                            ->with('conductor.usuario')
                            ->latest()
                            ->limit(30)
                            ->get(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
                Action::make('bloquear')
                    ->label('Bloquear')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('El usuario no podrá iniciar sesión y se cerrarán sus sesiones abiertas.')
                    ->visible(fn (Usuario $record) => $record->estado === 'activo' && $record->rol !== 'administrador')
                    ->action(function (Usuario $record) {
                        $record->update(['estado' => 'bloqueado']);
                        // Cierra sus sesiones abiertas
                        $record->tokens()->delete();
                        Notification::make()->title('Usuario bloqueado')->success()->send();
                    }),
                Action::make('desbloquear')
                    ->label('Desbloquear')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Usuario $record) => $record->estado === 'bloqueado')
                    ->action(function (Usuario $record) {
                        $record->update(['estado' => 'activo']);
                        Notification::make()->title('Usuario desbloqueado')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsuarios::route('/'),
        ];
    }
}
