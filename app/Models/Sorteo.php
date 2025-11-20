<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sorteo extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'sorteos';

    protected $fillable = [
        'nombre',
        'descripcion',
        'fecha_sorteo',
        'hora_sorteo',
        'cantidad_premios',
        'tickets_disponibles',
        'tickets_vendidos',
        'precio_ticket',
        'descripcion_adicional',
        'estado',
        'imagen',
        'imagen_card',
        'imagen_slider',
        'enlace_facebook_live',
    ];

    protected $casts = [
        'fecha_sorteo' => 'date',
        'precio_ticket' => 'decimal:2',
        'cantidad_premios' => 'integer',
        'tickets_disponibles' => 'integer',
        'tickets_vendidos' => 'integer',
    ];

    // Relaciones
    public function premios()
    {
        return $this->hasMany(Premio::class);
    }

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

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('estado', 'activo');
    }

    public function scopeProximos($query)
    {
        return $query->where('estado', 'proximo');
    }

    public function scopeCerrados($query)
    {
        return $query->where('estado', 'cerrado');
    }

    // Accessors
    public function getPorcentajeVentaAttribute()
    {
        if ($this->tickets_disponibles == 0) return 0;
        return ($this->tickets_vendidos / $this->tickets_disponibles) * 100;
    }

    public function getImagenUrlAttribute()
    {
        if (!$this->imagen) return null;
        return asset('storage/' . $this->imagen);
    }

    public function getImagenCardUrlAttribute()
    {
        if (!$this->imagen_card) return null;
        return asset('storage/' . $this->imagen_card);
    }

    public function getImagenSliderUrlAttribute()
    {
        if (!$this->imagen_slider) return null;
        return asset('storage/' . $this->imagen_slider);
    }
}
