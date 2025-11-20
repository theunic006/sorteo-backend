<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    use HasFactory;

    protected $table = 'notificaciones';

    protected $fillable = [
        'participante_id',
        'tipo',
        'destinatario',
        'asunto',
        'mensaje',
        'estado',
        'respuesta_api',
        'intentos',
        'enviado_en',
    ];

    protected $casts = [
        'respuesta_api' => 'array',
        'intentos' => 'integer',
        'enviado_en' => 'datetime',
    ];

    // Relaciones
    public function participante()
    {
        return $this->belongsTo(Participante::class);
    }

    // Scopes
    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopeEnviados($query)
    {
        return $query->where('estado', 'enviado');
    }

    public function scopeFallidos($query)
    {
        return $query->where('estado', 'fallido');
    }

    // Métodos
    public function marcarComoEnviado($respuesta = null)
    {
        $this->update([
            'estado' => 'enviado',
            'enviado_en' => now(),
            'respuesta_api' => $respuesta,
        ]);
    }

    public function marcarComoFallido($respuesta = null)
    {
        $this->update([
            'estado' => 'fallido',
            'intentos' => $this->intentos + 1,
            'respuesta_api' => $respuesta,
        ]);
    }
}
