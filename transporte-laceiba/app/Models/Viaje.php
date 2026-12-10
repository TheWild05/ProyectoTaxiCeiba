<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Viaje extends Model
{
    use HasFactory;

    protected $table = 'viajes';

    protected $fillable = [
        'pasajero_id',
        'conductor_id',
        'vehiculo_id',
        'cupon_id',
        'origen_texto',
        'origen_latitud',
        'origen_longitud',
        'destino_texto',
        'destino_latitud',
        'destino_longitud',
        'distancia_km',
        'estado',
        'precio',
        'descuento',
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

    protected function casts(): array
    {
        return [
            'origen_latitud' => 'decimal:7',
            'origen_longitud' => 'decimal:7',
            'destino_latitud' => 'decimal:7',
            'destino_longitud' => 'decimal:7',
            'distancia_km' => 'decimal:2',
            'precio' => 'decimal:2',
            'descuento' => 'decimal:2',
            'comision_plataforma' => 'decimal:2',
            'ganancia_conductor' => 'decimal:2',
            'aceptado_en' => 'datetime',
            'llegada_en' => 'datetime',
            'iniciado_en' => 'datetime',
            'finalizado_en' => 'datetime',
            'cancelado_en' => 'datetime'
        ];
    }

    public function pasajero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'pasajero_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Conductor::class, 'conductor_id');
    }

    public function cupon(): BelongsTo
    {
        return $this->belongsTo(Cupon::class, 'cupon_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'viaje_id');
    }

    public function calificaciones(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'viaje_id');
    }

    public function reclamos(): HasMany
    {
        return $this->hasMany(Reclamo::class, 'viaje_id');
    }
}
