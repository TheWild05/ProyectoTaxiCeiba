<?php

namespace App\Filament\Widgets;

use App\Services\RespaldoBaseDatos;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class EstadoSistema extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected function getStats(): array
    {
        try {
            DB::select('select 1');
            $baseEnLinea = true;
        } catch (\Throwable $e) {
            $baseEnLinea = false;
        }

        $respaldos = app(RespaldoBaseDatos::class)->listar();
        $ultimo = $respaldos[0] ?? null;

        // El respaldo es reciente si tiene menos de un dia
        $reciente = $ultimo && $ultimo['fecha']->gt(now()->subDay());

        return [
            Stat::make('Base de datos', $baseEnLinea ? 'En línea' : 'Sin conexión')
                ->color($baseEnLinea ? 'success' : 'danger'),

            Stat::make('Último respaldo', $ultimo ? $ultimo['fecha']->format('d/m/Y H:i') : 'Ninguno')
                ->description($ultimo ? $ultimo['tamano'] : 'Crea uno desde la sección Respaldos')
                ->color($reciente ? 'success' : 'danger'),

            Stat::make('Respaldos guardados', count($respaldos)),
        ];
    }
}
