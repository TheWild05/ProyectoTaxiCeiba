<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Viajes\ViajeResource;
use App\Models\Usuario;
use App\Notifications\AlertaEmergenciaNotification;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Notifications\DatabaseNotification;

class AlertasEmergencia extends TableWidget
{
    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        // Se busca por tipo y por administrador porque la API las guarda con el modelo Usuario
        return $table
            ->query(fn () => DatabaseNotification::query()
                ->where('type', AlertaEmergenciaNotification::class)
                ->where('notifiable_type', Usuario::class)
                ->where('notifiable_id', auth()->id())
                ->whereNull('read_at')
                ->latest())
            ->heading('Alertas de emergencia sin atender')
            ->poll('15s')
            ->paginated(false)
            ->columns([
                TextColumn::make('viaje')
                    ->label('Viaje')
                    ->state(fn ($record) => '#' . ($record->data['viaje_id'] ?? '-')),

                TextColumn::make('quien')
                    ->label('Avisó')
                    ->state(fn ($record) => ucfirst($record->data['rol_solicitante'] ?? '-'))
                    ->badge()
                    ->color('danger'),

                TextColumn::make('created_at')
                    ->label('Recibida')
                    ->dateTime('d/m/Y H:i', 'America/Tegucigalpa'),
            ])
            ->recordActions([
                Action::make('verViaje')
                    ->label('Ver viaje')
                    ->url(fn ($record) => ViajeResource::getUrl('edit', [
                        'record' => $record->data['viaje_id'],
                    ])),

                Action::make('atendida')
                    ->label('Marcar atendida')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->markAsRead();

                        Notification::make()
                            ->title('Alerta marcada como atendida')
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading('No hay alertas pendientes');
    }
}
