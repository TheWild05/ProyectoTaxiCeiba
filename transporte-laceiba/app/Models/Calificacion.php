<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Calificacion extends Model
{
    use HasFactory;

    protected $table = 'calificaciones';

    protected $fillable = [
        'viaje_id',
        'calificador_id',
        'calificado_id',
        'puntuacion',
        'comentario',
    ];

    protected function casts(): array
    {
        return [
            'puntuacion' => 'integer',
        ];
    }

    public function viaje(): BelongsTo
    {
        return $this->belongsTo(Viaje::class, 'viaje_id');
    }

    // Quien pone la calificacion
    public function calificador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'calificador_id');
    }

    // Quien la recibe (id de usuarios, no de conductores)
    public function calificado(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'calificado_id');
    }
}
