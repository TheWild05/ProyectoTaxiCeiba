<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tarifa extends Model
{
    use HasFactory;

    protected $table = 'tarifas';

    protected $fillable = [
        'nombre',
        'precio_por_km',
        'comision_porcentaje',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'precio_por_km' => 'decimal:2',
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
    }

    
    public static function actual(): ?Tarifa
    {
        return static::where('activa', true)->first();
    }
}
