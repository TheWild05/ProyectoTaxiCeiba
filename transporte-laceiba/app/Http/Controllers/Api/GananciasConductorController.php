<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conductor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class GananciasConductorController extends Controller
{
    private const ZONA_HONDURAS = 'America/Tegucigalpa';

    public function index(Request $request)
    {
        $conductor = Conductor::where(
            'usuario_id',
            $request->user()->id
        )->firstOrFail();

        $ahora = CarbonImmutable::now(self::ZONA_HONDURAS);
        $ahoraUtc = $ahora->utc();
        $inicioDiaUtc = $ahora->startOfDay()->utc();
        $inicioSemanaUtc = $ahora
            ->startOfWeek(CarbonImmutable::MONDAY)
            ->startOfDay()
            ->utc();

        $viajesCobrados = $this->viajesCobrados($conductor);

        $gananciaDia = (clone $viajesCobrados)
            ->whereBetween('finalizado_en', [$inicioDiaUtc, $ahoraUtc])
            ->sum('ganancia_conductor');

        $gananciaSemana = (clone $viajesCobrados)
            ->whereBetween('finalizado_en', [$inicioSemanaUtc, $ahoraUtc])
            ->sum('ganancia_conductor');

        $historial = $this->viajesCobrados($conductor)
            ->select([
                'id',
                'finalizado_en',
                'origen_texto',
                'destino_texto',
                'ganancia_conductor',
            ])
            ->orderByDesc('finalizado_en')
            ->paginate(20);

        $historial->getCollection()->transform(function ($viaje) {
            return [
                'fecha' => $viaje->finalizado_en
                    ? CarbonImmutable::parse($viaje->finalizado_en, 'UTC')
                        ->setTimezone(self::ZONA_HONDURAS)
                        ->toIso8601String()
                    : null,
                'origen' => $viaje->origen_texto,
                'destino' => $viaje->destino_texto,
                'ganancia' => (float) $viaje->ganancia_conductor,
            ];
        });

        return response()->json([
            'ganancias' => [
                'dia' => round((float) $gananciaDia, 2),
                'semana' => round((float) $gananciaSemana, 2),
                'totales' => $conductor->gananciasCobradas(),
            ],
            'historial' => $historial,
        ]);
    }

    private function viajesCobrados(Conductor $conductor): HasMany
    {
        return $conductor->viajes()
            ->where('estado', 'finalizado')
            ->whereHas('pagos', function ($consulta) {
                $consulta->whereIn('estado', ['aprobado', 'reembolsado']);
            });
    }
}
