<?php

namespace App\Models;

use App\Services\PasarelaSimulada;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Reclamo extends Model
{
    use HasFactory;

    protected $table = 'reclamos';

    public const TIPOS = [
        'cobro_incorrecto' => 'Cobro incorrecto',
        'conducta' => 'Conducta del conductor',
        'seguridad' => 'Seguridad',
        'otro' => 'Otro',
    ];

    protected $fillable = [
        'viaje_id',
        'usuario_id',
        'tipo',
        'descripcion',
        'estado',
        'respuesta',
        'monto_reembolso',
        'atendido_por',
        'atendido_en',
    ];

    protected function casts(): array
    {
        return [
            'monto_reembolso' => 'decimal:2',
            'atendido_en' => 'datetime',
        ];
    }

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class, 'viaje_id');
    }

    // Quien presento el reclamo
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    // Administrador que lo atendio
    public function atendidoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'atendido_por');
    }

    public function estaAtendido(): bool
    {
        return in_array($this->estado, ['resuelto', 'rechazado']);
    }

    public function pasarARevision(): void
    {
        $this->update([
            'estado' => 'en_revision',
            'atendido_por' => auth()->id(),
        ]);
    }

    // Cierra el reclamo. Si se indica un monto, se reembolsa a la tarjeta del pago.
    // Devuelve el mensaje del problema, o null si todo salio bien.
    public function resolver(string $respuesta, ?float $monto = null): ?string
    {
        if ($this->estaAtendido()) {
            return 'Este reclamo ya fue atendido';
        }

        $pago = null;

        if ($monto) {
            $pago = $this->viaje->pagos()->where('estado', 'aprobado')->first();

            if (!$pago) {
                return 'El viaje no tiene un pago aprobado para reembolsar';
            }

            if ($monto > (float) $pago->monto) {
                return 'El reembolso no puede ser mayor al pago (L ' . number_format($pago->monto, 2) . ')';
            }

            $reembolso = app(PasarelaSimulada::class)->reembolsar($pago->referencia_transaccion, $monto);

            if (!$reembolso['ok']) {
                return $reembolso['mensaje'];
            }
        }

        DB::transaction(function () use ($respuesta, $monto, $pago) {
            $this->update([
                'estado' => 'resuelto',
                'respuesta' => $respuesta,
                'monto_reembolso' => $monto ?: null,
                'atendido_por' => auth()->id(),
                'atendido_en' => now(),
            ]);

            if ($pago) {
                $pago->update(['estado' => 'reembolsado']);
            }
        });

        return null;
    }

    public function rechazar(string $respuesta): ?string
    {
        if ($this->estaAtendido()) {
            return 'Este reclamo ya fue atendido';
        }

        $this->update([
            'estado' => 'rechazado',
            'respuesta' => $respuesta,
            'atendido_por' => auth()->id(),
            'atendido_en' => now(),
        ]);

        return null;
    }
}
