<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Participante extends Model
{
    use HasFactory;

    protected $table = 'participantes';

    protected $fillable = [
        'dni',
        'nombre_completo',
        'celular',
        'email',
        'departamento',
        'direccion',
        'acepta_terminos',
    ];

    protected $casts = [
        'acepta_terminos' => 'boolean',
    ];

    // Relaciones
    public function compras()
    {
        return $this->hasMany(Compra::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function ganadores()
    {
        return $this->hasMany(Ganador::class);
    }

    public function notificaciones()
    {
        return $this->hasMany(Notificacion::class);
    }

    // Accessors
    public function getTotalTicketsAttribute()
    {
        return $this->tickets()->count();
    }

    public function getTotalComprasAttribute()
    {
        return $this->compras()->sum('monto_total');
    }

    public function getEsGanadorAttribute()
    {
        return $this->ganadores()->exists();
    }
}
