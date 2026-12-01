<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retiro extends Model
{
    use HasFactory;

    use HasFactory;

    protected $table = 'retiros';

    protected $fillable = ['conductor_id', 'monto', 'estado'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2'];
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Conductor::class, 'conductor_id');
    }
}