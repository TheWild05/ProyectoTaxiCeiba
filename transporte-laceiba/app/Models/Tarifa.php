<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Tarifa extends Model
{
    use HasFactory;

    // La hora del recargo nocturno se toma con la hora de Honduras
    private const ZONA_HORARIA = 'America/Tegucigalpa';

    // Si no se manda la duracion, se estima con esta velocidad promedio
    private const KM_POR_HORA = 25;

    protected $table = 'tarifas';

    protected $fillable = [
        'nombre',
        'tarifa_base',
        'precio_por_km',
        'precio_por_minuto',
        'tarifa_minima',
        'recargo_nocturno',
        'hora_inicio_noche',
        'hora_fin_noche',
        'comision_porcentaje',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'tarifa_base' => 'decimal:2',
            'precio_por_km' => 'decimal:2',
            'precio_por_minuto' => 'decimal:2',
            'tarifa_minima' => 'decimal:2',
            'recargo_nocturno' => 'decimal:2',
            'comision_porcentaje' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    // proteccion de tarifas, para que haya una activa por los momentos, 
    protected static function booted(): void
    {
        static::saved(function (Tarifa $tarifa) {
            if ($tarifa->activa) {
                Tarifa::where('id', '!=', $tarifa->id)
                    ->where('activa', true)
                    ->update(['activa' => false]);
            }
        });

        // La tarifa activa no se puede borrar, los viajes nuevos la necesitan
        static::deleting(function (Tarifa $tarifa) {
            if ($tarifa->activa) {
                return false;
            }
        });
    }

    public static function actual(): ?Tarifa
    {
        return static::where('activa', true)->first();
    }

    // Dice si a esa hora aplica el recargo nocturno
    public function esNocturno(?Carbon $fecha = null): bool
    {
        $inicio = substr($this->hora_inicio_noche, 0, 5);
        $fin = substr($this->hora_fin_noche, 0, 5);

        if ($this->recargo_nocturno <= 0 || $inicio === $fin) {
            return false;
        }

        $hora = ($fecha ?? now())->copy()->setTimezone(self::ZONA_HORARIA)->format('H:i');

        // El horario nocturno normalmente cruza la medianoche (ej. 22:00 a 05:00)
        if ($inicio > $fin) {
            return $hora >= $inicio || $hora < $fin;
        }

        return $hora >= $inicio && $hora < $fin;
    }

    // Precio de un viaje: base + km + minutos, con recargo nocturno y minimo
    public function calcular(float $km, ?float $minutos = null, ?Carbon $fecha = null): array
    {
        $minutos ??= ($km / self::KM_POR_HORA) * 60;

        $subtotal = $this->tarifa_base
            + $km * $this->precio_por_km
            + $minutos * $this->precio_por_minuto;

        $nocturno = $this->esNocturno($fecha);

        if ($nocturno) {
            $subtotal += $subtotal * $this->recargo_nocturno / 100;
        }

        $precio = round(max($subtotal, $this->tarifa_minima), 2);
        $comision = round($precio * $this->comision_porcentaje / 100, 2);

        return [
            'precio' => $precio,
            'comision' => $comision,
            'ganancia' => round($precio - $comision, 2),
            'nocturno' => $nocturno,
        ];
    }
}
