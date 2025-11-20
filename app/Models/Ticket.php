<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $table = 'tickets';

    protected $fillable = [
        'compra_id',
        'sorteo_id',
        'participante_id',
        'numero_ticket',
        'es_ganador',
        'posicion_ganadora',
    ];

    protected $casts = [
        'es_ganador' => 'boolean',
        'posicion_ganadora' => 'integer',
    ];

    // Relaciones
    public function compra()
    {
        return $this->belongsTo(Compra::class);
    }

    public function sorteo()
    {
        return $this->belongsTo(Sorteo::class);
    }

    public function participante()
    {
        return $this->belongsTo(Participante::class);
    }

    public function ganador()
    {
        return $this->hasOne(Ganador::class);
    }

    // Scopes
    public function scopeGanadores($query)
    {
        return $query->where('es_ganador', true);
    }

    public function scopeDeSorteo($query, $sorteoId)
    {
        return $query->where('sorteo_id', $sorteoId);
    }
}
