<?php

namespace App\Filament\Pages;

use App\Services\RespaldoBaseDatos;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class Respaldos extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Respaldos';

    protected static ?string $title = 'Respaldos de la base de datos';

    protected static ?int $navigationSort = 21;

    protected string $view = 'filament.pages.respaldos';

    // Los respaldos tienen datos personales, solo los ve el administrador
    public static function canAccess(): bool
    {
        return auth()->user()?->rol === 'administrador';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('crear')
                ->label('Crear respaldo ahora')
                ->action(function () {
                    $resultado = app(RespaldoBaseDatos::class)->crear();

                    $notificacion = Notification::make()->title($resultado['mensaje']);

                    $resultado['ok'] ? $notificacion->success() : $notificacion->danger();

                    $notificacion->send();
                }),
        ];
    }

    public function respaldos(): array
    {
        return app(RespaldoBaseDatos::class)->listar();
    }

    public function descargar(string $nombre)
    {
        $ruta = app(RespaldoBaseDatos::class)->ruta($nombre);

        abort_if(!$ruta, 404);

        return response()->download($ruta);
    }
}
