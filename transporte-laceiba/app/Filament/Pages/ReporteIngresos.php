<?php

namespace App\Filament\Pages;

use App\Models\Reclamo;
use App\Models\Viaje;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

class ReporteIngresos extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Reporte de ingresos';

    protected static ?string $title = 'Reporte de ingresos';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.reporte-ingresos';

    public string $periodo = 'mes';

    public ?string $desde = null;

    public ?string $hasta = null;

    // Fecha de inicio y de fin segun el periodo elegido
    private function rango(): array
    {
        $hoy = now();

        if ($this->periodo === 'hoy') {
            return [$hoy->copy()->startOfDay(), $hoy->copy()->endOfDay()];
        }

        if ($this->periodo === 'semana') {
            return [$hoy->copy()->startOfWeek(), $hoy->copy()->endOfWeek()];
        }

        if ($this->periodo === 'mes') {
            return [$hoy->copy()->startOfMonth(), $hoy->copy()->endOfMonth()];
        }

        if ($this->periodo === 'mes_pasado') {
            $pasado = $hoy->copy()->subMonthNoOverflow();

            return [$pasado->copy()->startOfMonth(), $pasado->copy()->endOfMonth()];
        }

        if ($this->periodo === 'anio') {
            return [$hoy->copy()->startOfYear(), $hoy->copy()->endOfYear()];
        }

        // Rango personalizado
        $inicio = $this->desde ? Carbon::parse($this->desde) : $hoy->copy()->startOfMonth();
        $fin = $this->hasta ? Carbon::parse($this->hasta) : $hoy->copy();

        if ($inicio->gt($fin)) {
            [$inicio, $fin] = [$fin, $inicio];
        }

        return [$inicio->startOfDay(), $fin->endOfDay()];
    }

    public function datos(): array
    {
        [$inicio, $fin] = $this->rango();

        // Solo viajes finalizados y cobrados, igual que el dashboard
        $viajes = Viaje::where('estado', 'finalizado')
            ->whereHas('pagos', fn ($consulta) => $consulta->whereIn('estado', ['aprobado', 'reembolsado']))
            ->whereBetween('finalizado_en', [$inicio, $fin])
            ->get(['finalizado_en', 'precio', 'comision_plataforma', 'ganancia_conductor']);

        // Si el periodo es un año se agrupa por mes, en los demas por dia
        $porMes = $this->periodo === 'anio';

        $filas = $viajes
            ->groupBy(fn ($viaje) => $viaje->finalizado_en->format($porMes ? 'Y-m' : 'Y-m-d'))
            ->map(fn ($grupo, $clave) => [
                'etiqueta' => Carbon::parse($clave . ($porMes ? '-01' : ''))->format($porMes ? 'm/Y' : 'd/m/Y'),
                'viajes' => $grupo->count(),
                'ingresos' => $grupo->sum('precio'),
                'comision' => $grupo->sum('comision_plataforma'),
                'ganancia' => $grupo->sum('ganancia_conductor'),
            ])
            ->sortKeysDesc()
            ->values();

        // Reembolsos hechos en el periodo (por la fecha en que se atendio el reclamo)
        $reembolsos = Reclamo::where('estado', 'resuelto')
            ->whereBetween('atendido_en', [$inicio, $fin])
            ->sum('monto_reembolso');

        return [
            'inicio' => $inicio,
            'fin' => $fin,
            'porMes' => $porMes,
            'filas' => $filas,
            'viajes' => $viajes->count(),
            'ingresos' => $viajes->sum('precio'),
            'comision' => $viajes->sum('comision_plataforma'),
            'ganancia' => $viajes->sum('ganancia_conductor'),
            'reembolsos' => $reembolsos,
            'neto' => $viajes->sum('comision_plataforma') - $reembolsos,
        ];
    }
}
