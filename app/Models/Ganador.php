<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ganador extends Model
{
    use HasFactory;

    protected $table = 'ganadores';

    protected $fillable = [
        'sorteo_id',
        'participante_id',
        'ticket_id',
        'premio_id',
        'posicion',
        'numero_ticket',
        'estado_notificacion',
        'estado_reclamo',
        'foto_ganador',
        'video_sorteo',
        'fecha_notificacion',
        'fecha_entrega',
        'notas',
    ];

    protected $casts = [
        'posicion' => 'integer',
        'fecha_notificacion' => 'datetime',
        'fecha_entrega' => 'datetime',
    ];

    // Relaciones
    public function sorteo()
    {
        return $this->belongsTo(Sorteo::class);
    }

    public function participante()
    {
        return $this->belongsTo(Participante::class);
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function premio()
    {
        return $this->belongsTo(Premio::class);
    }

    public function testimonios()
    {
        return $this->hasMany(Testimonio::class);
    }

    // Accessors
    public function getFotoUrlAttribute()
    {
        if (!$this->foto_ganador) return null;
        return asset('storage/' . $this->foto_ganador);
    }

    public function getVideoUrlAttribute()
    {
        if (!$this->video_sorteo) return null;
        return asset('storage/' . $this->video_sorteo);
    }

    public function getDniOcultoAttribute()
    {
        $dni = $this->participante->dni;
        $longitud = strlen($dni);
        if ($longitud <= 4) return $dni;

        $visible = substr($dni, 0, 2) . str_repeat('*', $longitud - 4) . substr($dni, -2);
        return $visible;
    }
}
