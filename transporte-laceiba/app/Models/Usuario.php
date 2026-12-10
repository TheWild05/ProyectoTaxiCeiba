<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'usuarios';

    public const ROL_PASAJERO = 'pasajero';
    public const ROL_CONDUCTOR = 'conductor';
    public const ROL_ADMIN = 'administrador';

    protected $fillable = [
        'nombre',
        'email',
        'telefono',
        'password',
        'rol',
        'estado',
        'foto',
        'verificado_en',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'verificado_en' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function conductor(): HasOne
    {
        return $this->hasOne(Conductor::class, 'usuario_id');
    }

    public function viajes(): HasMany
    {
        return $this->hasMany(Viaje::class, 'pasajero_id');
    }

    public function metodosPago(): HasMany
    {
        return $this->hasMany(MetodoPago::class, 'usuario_id');
    }

    public function calificacionesRecibidas(): HasMany
    {
        return $this->hasMany(Calificacion::class, 'calificado_id');
    }
}