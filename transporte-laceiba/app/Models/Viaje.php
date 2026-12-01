<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Viaje extends Model
{
    protected $table = 'viajes';

    protected $fillable = [
        'pasajero_id',
        'conductor_id',
        'vehiculo_id',
        'origen_texto',
        'origen_latitud',
        'origen_longitud',
        'destino_texto',
        'destino_latitud',
        'destino_longitud',
        'distancia_km',
        'estado',
        'precio',
        'comision_plataforma',
        'ganancia_conductor',
        'token_seguimiento',
        'aceptado_en',
        'llegada_en',
        'iniciado_en',
        'finalizado_en',
        'cancelado_en',
        'cancelado_por',
    ];

    public function pasajero()
    {
        return $this->belongsTo(User::class, 'pasajero_id');
    }
}
