<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conductor extends Model
{
    use HasFactory;

    protected $table = 'conductores';

    protected $fillable = [
        'usuario_id', 'dni_archivo', 'licencia_archivo', 'tarjeta_circulacion_archivo',
        'estado_aprobacion', 'motivo_estado', 'disponible', 'latitud', 'longitud',
        'ubicacion_actualizada_en', 'banco', 'numero_cuenta', 'titular_cuenta',
        'revisado_por', 'revisado_en',
    ];

    protected function casts(): array
    {
        return [
            'disponible' => 'boolean',
            'latitud' => 'decimal:7',
            'longitud' => 'decimal:7',
            'ubicacion_actualizada_en' => 'datetime',
            'revisado_en' => 'datetime',
        ];
    }

    public function cambiarEstado(string $estado, ?string $motivo = null): void
    {
        $this->estado_aprobacion = $estado;
        $this->motivo_estado = $motivo;
        $this->revisado_por = auth()->id();
        $this->revisado_en = now();

        // Si ya no esta aprobado no puede quedar disponible
        if ($estado !== 'aprobado') {
            $this->disponible = false;
        }

        $this->save();
    }

    // Ganancias de viajes finalizados y cobrados (un reembolso lo absorbe la plataforma)
    public function gananciasCobradas(): float
    {
        return (float) $this->viajes()
            ->where('estado', 'finalizado')
            ->whereHas('pagos', fn ($consulta) => $consulta->whereIn('estado', ['aprobado', 'reembolsado']))
            ->sum('ganancia_conductor');
    }

    // Retiros que ya descuentan del saldo (todos menos los rechazados)
    public function totalRetirado(): float
    {
        return (float) $this->retiros()->where('estado', '!=', 'rechazado')->sum('monto');
    }

    public function saldo(): float
    {
        return round($this->gananciasCobradas() - $this->totalRetirado(), 2);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'revisado_por');
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'conductor_id');
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class, 'conductor_id');
    }

    public function retiros(): HasMany
    {
        return $this->hasMany(Retiro::class, 'conductor_id');
    }
}