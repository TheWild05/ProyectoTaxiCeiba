<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehiculo extends Model
{
    use HasFactory;

    protected $table = 'vehiculos';

    protected $fillable = [
        'conductor_id', 'marca', 'modelo', 'anio', 'color',
        'placa', 'foto_vehiculo', 'foto_placa', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Conductor::class, 'conductor_id');
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class, 'vehiculo_id');
    }
}