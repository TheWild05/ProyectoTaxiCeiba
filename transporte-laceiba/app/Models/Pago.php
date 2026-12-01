<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    protected $table = 'pagos';

    protected $fillable = [
        'viaje_id',
        'metodo_pago_id',
        'monto',
        'estado',
        'referencia_transaccion',
        'pagado_en',
    ];

    public function viaje()
    {
        return $this->belongsTo(Viaje::class, 'viaje_id');
    }
}
