<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Premio extends Model
{
    use HasFactory;

    protected $table = 'premios';

    protected $fillable = [
        'sorteo_id',
        'posicion',
        'descripcion',
        'tipo_vehiculo',
        'marca',
        'modelo',
        'anio',
        'valor_estimado',
        'imagen',
        'detalles_adicionales',
    ];

    protected $casts = [
        'posicion' => 'integer',
        'valor_estimado' => 'decimal:2',
    ];

    // Relaciones
    public function sorteo()
    {
        return $this->belongsTo(Sorteo::class);
    }

    public function ganador()
    {
        return $this->hasOne(Ganador::class);
    }

    // Accessors
    public function getImagenUrlAttribute()
    {
        if (!$this->imagen) return null;
        return asset('storage/' . $this->imagen);
    }

    public function getNombreCompletoAttribute()
    {
        $partes = array_filter([
            $this->tipo_vehiculo,
            $this->marca,
            $this->modelo,
            $this->anio
        ]);
        return implode(' ', $partes) ?: $this->descripcion;
    }
}
