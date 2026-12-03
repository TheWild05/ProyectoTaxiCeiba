<?php

namespace App\Filament\Widgets;

use App\Models\Conductor;
use App\Models\Pago;
use App\Models\Retiro;
use App\Models\Viaje;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EstadisticasPrincipales extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        // En curso: desde que un conductor acepta hasta que termina
        $estadosActivos = ['aceptado', 'en_camino', 'en_curso'];

        $viajesEnCurso = Viaje::whereIn('estado', $estadosActivos)->count();
        $viajesEsperando = Viaje::where('estado', 'solicitado')->count();

        // Conductores conectados: aprobados que estan libres o con un viaje activo
        $enViaje = Conductor::whereHas('viajes', fn ($consulta) => $consulta->whereIn('estado', $estadosActivos))->count();

        $conectados = Conductor::where('estado_aprobacion', 'aprobado')
            ->where(function ($consulta) use ($estadosActivos) {
                $consulta->where('disponible', true)
                    ->orWhereHas('viajes', fn ($viajes) => $viajes->whereIn('estado', $estadosActivos));
            })
            ->count();

        $viajesFinalizados = Viaje::where('estado', 'finalizado')->count();

        $ingresos = Pago::where('estado', 'aprobado')->sum('monto');

        // Solo viajes con pago aprobado
        $comision = Viaje::where('estado', 'finalizado')
            ->whereHas('pagos', fn ($consulta) => $consulta->where('estado', 'aprobado'))
            ->sum('comision_plataforma');

        $retiros = Retiro::where('estado', 'pendiente');
        $cantidadRetiros = $retiros->count();
        $montoRetiros = $retiros->sum('monto');

        return [
            Stat::make('Viajes en curso', $viajesEnCurso)
                ->description($viajesEsperando . ' esperando conductor')
                ->color('info'),

            Stat::make('Conductores conectados', $conectados)
                ->description($enViaje . ' en viaje')
                ->color('success'),

            Stat::make('Viajes finalizados', $viajesFinalizados),

            Stat::make('Ingresos cobrados', 'L ' . number_format($ingresos, 2))
                ->color('success'),

            Stat::make('Comisión de la plataforma', 'L ' . number_format($comision, 2)),

            Stat::make('Retiros pendientes', $cantidadRetiros)
                ->description('L ' . number_format($montoRetiros, 2) . ' por aprobar')
                ->color('warning'),
        ];
    }
}
