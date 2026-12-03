<?php

namespace Database\Factories;

class PuntosLaCeiba
{
    // Puntos sobre calles de La Ceiba, [latitud, longitud]
    const PUNTOS = [
        [15.783997, -86.782294],
        [15.779854, -86.790273],
        [15.777994, -86.774963],
        [15.770302, -86.780702],
        [15.774879, -86.795266],
        [15.770001, -86.800001],
        [15.775000, -86.765075],
        [15.769808, -86.792993],
        [15.765018, -86.809962],
    ];

    public static function uno(): array
    {
        return self::PUNTOS[array_rand(self::PUNTOS)];
    }

    // Dos puntos distintos para origen y destino
    public static function dos(): array
    {
        $indices = array_rand(self::PUNTOS, 2);

        return [self::PUNTOS[$indices[0]], self::PUNTOS[$indices[1]]];
    }

    // Distancia en km entre dos puntos (Haversine), con un 30% extra por las curvas de las calles
    public static function kilometros(array $a, array $b): float
    {
        $radio = 6371;
        $dLat = deg2rad($b[0] - $a[0]);
        $dLng = deg2rad($b[1] - $a[1]);

        $h = sin($dLat / 2) ** 2
            + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLng / 2) ** 2;

        $km = 2 * $radio * asin(sqrt($h)) * 1.3;

        return max(1, round($km, 2));
    }
}
