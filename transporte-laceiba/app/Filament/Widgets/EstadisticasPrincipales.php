<?php

namespace App\Filament\Widgets;

use App\Models\Calificacion;
use App\Models\Conductor;
use App\Models\Pago;
use App\Models\Reclamo;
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

        // Un pago reembolsado sigue contando como cobrado; el reembolso se resta aparte
        $ingresos = Pago::whereIn('estado', ['aprobado', 'reembolsado'])->sum('monto');

        // Solo viajes con pago aprobado
        $comision = Viaje::where('estado', 'finalizado')
            ->whereHas('pagos', fn ($consulta) => $consulta->whereIn('estado', ['aprobado', 'reembolsado']))
            ->sum('comision_plataforma');

        $reembolsos = Reclamo::where('estado', 'resuelto')->sum('monto_reembolso');
        $reclamosPendientes = Reclamo::whereIn('estado', ['abierto', 'en_revision'])->count();

        $retiros = Retiro::where('estado', 'pendiente');
        $cantidadRetiros = $retiros->count();
        $montoRetiros = $retiros->sum('monto');

        // Calificaciones de 1 a 5 estrellas; las de 2 o menos las revisa el administrador
        $promedio = Calificacion::avg('puntuacion');
        $calificacionesBajas = Calificacion::where('puntuacion', '<=', 2)->count();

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

            Stat::make('Comisión de la plataforma', 'L ' . number_format($comision, 2))
                ->description('Neta de reembolsos: L ' . number_format($comision - $reembolsos, 2)),

            Stat::make('Reclamos por atender', $reclamosPendientes)
                ->description('L ' . number_format($reembolsos, 2) . ' reembolsados')
                ->color($reclamosPendientes > 0 ? 'warning' : 'success'),

            Stat::make('Calificación promedio', $promedio ? number_format($promedio, 2) . ' / 5' : 'Sin datos')
                ->description(Calificacion::count() . ' calificaciones')
                ->color('info'),

            Stat::make('Calificaciones bajas', $calificacionesBajas)
                ->description('De 1 o 2 estrellas')
                ->color($calificacionesBajas > 0 ? 'danger' : 'success'),

            Stat::make('Retiros pendientes', $cantidadRetiros)
                ->description('L ' . number_format($montoRetiros, 2) . ' por aprobar')
                ->color('warning'),
        ];
    }
}
