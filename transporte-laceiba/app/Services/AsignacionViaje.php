<?php

namespace App\Services;

use App\Models\Conductor;
use App\Models\Viaje;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AsignacionViaje
{
    private const TIEMPO_RESPUESTA = 30;

    // MINUTOS MAXIMOS SIN ACTUALIZAR LA UBICACION
    public const UBICACION_MAXIMA_MINUTOS = 5;

    // CONDUCTORES QUE PUEDEN RECIBIR VIAJES
    public function elegibles()
    {
        return Conductor::query()
            ->where('estado_aprobacion', 'aprobado')
            ->where('disponible', true)
            ->whereNotNull('latitud')
            ->whereNotNull('longitud')
            ->where(
                'ubicacion_actualizada_en',
                '>=',
                now()->subMinutes(self::UBICACION_MAXIMA_MINUTOS)
            )
            ->whereHas('usuario', function ($consulta) {
                $consulta->where('estado', 'activo')
                    ->where('rol', 'conductor');
            })
            ->whereHas('vehiculos', function ($consulta) {
                $consulta->where('activo', true);
            })
            ->whereDoesntHave('viajes', function ($consulta) {
                $consulta->whereIn('estado', [
                    'aceptado',
                    'en_camino',
                    'en_curso',
                ]);
            });
    }

    // BUSCAR AL CONDUCTOR MAS CERCANO
    private function buscarConductor(Viaje $viaje, array $excluidos)
    {
        $distancia = '(6371 * acos(greatest(-1, least(1,
            cos(radians(?)) * cos(radians(latitud))
            * cos(radians(longitud) - radians(?))
            + sin(radians(?)) * sin(radians(latitud))
        ))))';

        return $this->elegibles()
            ->whereNotIn('conductores.id', $excluidos)
            ->selectRaw("conductores.id, $distancia as distancia_km", [
                $viaje->origen_latitud,
                $viaje->origen_longitud,
                $viaje->origen_latitud,
            ])
            ->orderBy('distancia_km')
            ->orderBy('conductores.id')
            ->first();
    }

    // ACTUALIZAR OFERTA DE FORMA SEGURA
    public function actualizar(Viaje $viaje): ?array
    {
        return DB::transaction(function () use ($viaje) {

            $viaje = Viaje::lockForUpdate()->findOrFail($viaje->id);

            return $this->actualizarBloqueado($viaje);
        });
    }

    // EJECUTAR CON EL VIAJE BLOQUEADO EN UNA TRANSACCION
    public function actualizarBloqueado(Viaje $viaje): ?array
    {
        $clave = 'oferta_viaje_' . $viaje->id;

        if ($viaje->estado !== 'solicitado' ||
            $viaje->conductor_id !== null) {

            return null;
        }

        $ahora = now()->timestamp;

        $oferta = Cache::get($clave, [
            'conductor_id' => null,
            'expira_en' => null,
            'distancia_km' => null,
            'intentados' => [],
            'rechazados' => [],
            'reintentar_en' => 0,
        ]);

        // MANTENER LA OFERTA SI TODAVIA ES VALIDA
        if (
            $oferta['conductor_id'] !== null &&
            $oferta['expira_en'] > $ahora &&
            $this->elegibles()
                ->whereKey($oferta['conductor_id'])
                ->exists()
        ) {
            return $oferta;
        }

        // ESPERAR ANTES DE VOLVER A BUSCAR
        if ($oferta['reintentar_en'] > $ahora) {
            return $oferta;
        }

        // EXCLUIR CONDUCTORES QUE YA RECIBIERON O RECHAZARON
        $excluidos = array_unique(array_merge(
            $oferta['intentados'],
            $oferta['rechazados']
        ));

        $conductor = $this->buscarConductor($viaje, $excluidos);

        // NO HAY MAS CONDUCTORES DISPONIBLES
        if (!$conductor) {

            $oferta['conductor_id'] = null;
            $oferta['expira_en'] = null;
            $oferta['distancia_km'] = null;
            $oferta['intentados'] = [];
            $oferta['reintentar_en'] = $ahora + 30;

            Cache::put($clave, $oferta, now()->addDay());

            return $oferta;
        }

        // OFRECER EL VIAJE AL SIGUIENTE CONDUCTOR
        $oferta['conductor_id'] = (int) $conductor->id;
        $oferta['expira_en'] = $ahora + self::TIEMPO_RESPUESTA;
        $oferta['distancia_km'] = round($conductor->distancia_km, 1);
        $oferta['intentados'][] = (int) $conductor->id;
        $oferta['reintentar_en'] = 0;

        Cache::put($clave, $oferta, now()->addDay());

        return $oferta;
    }

    // RECHAZAR LA OFERTA Y BUSCAR OTRO CONDUCTOR
    public function rechazarBloqueado(Viaje $viaje, array $oferta): void
    {
        $oferta['rechazados'][] = $oferta['conductor_id'];

        $oferta['conductor_id'] = null;
        $oferta['expira_en'] = null;
        $oferta['distancia_km'] = null;
        $oferta['reintentar_en'] = 0;

        Cache::put(
            'oferta_viaje_' . $viaje->id,
            $oferta,
            now()->addDay()
        );

        $this->actualizarBloqueado($viaje);
    }

    // REVISAR TODOS LOS VIAJES PENDIENTES
    public function actualizarPendientes(): void
    {
        Viaje::where('estado', 'solicitado')
            ->whereNull('conductor_id')
            ->chunkById(50, function ($viajes) {

                foreach ($viajes as $viaje) {
                    $this->actualizar($viaje);
                }
            });
    }
}