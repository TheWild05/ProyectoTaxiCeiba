<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cupon extends Model
{
    use HasFactory;

    protected $table = 'cupones';

    protected $fillable = [
        'codigo',
        'descripcion',
        'porcentaje',
        'usos_maximos',
        'usos_actuales',
        'vence_en',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'porcentaje' => 'decimal:2',
            'vence_en' => 'date',
            'activo' => 'boolean',
        ];
    }

    // El codigo siempre se guarda en mayusculas y sin espacios
    public function setCodigoAttribute($valor): void
    {
        $this->attributes['codigo'] = strtoupper(trim($valor));
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class, 'cupon_id');
    }

    // Devuelve un mensaje si el cupon no se puede usar, o null si esta bien
    public function problema(): ?string
    {
        if (!$this->activo) {
            return 'El cupón no es válido';
        }

        if ($this->vence_en && $this->vence_en->copy()->endOfDay()->isPast()) {
            return 'El cupón ya venció';
        }

        if ($this->usos_maximos !== null && $this->usos_actuales >= $this->usos_maximos) {
            return 'El cupón ya no tiene usos disponibles';
        }

        return null;
    }

    public function descuentoDe(float $precio): float
    {
        return round($precio * $this->porcentaje / 100, 2);
    }

    // Si el viaje se cancela, el cupon vuelve a quedar disponible
    public static function devolverUso(Viaje $viaje): void
    {
        if ($viaje->cupon_id) {
            static::where('id', $viaje->cupon_id)
                ->where('usos_actuales', '>', 0)
                ->decrement('usos_actuales');
        }
    }
}
