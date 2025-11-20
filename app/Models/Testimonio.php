<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimonio extends Model
{
    use HasFactory;

    protected $table = 'testimonios';

    protected $fillable = [
        'ganador_id',
        'nombre',
        'testimonio',
        'foto',
        'rating',
        'mostrar_en_home',
        'orden',
    ];

    protected $casts = [
        'rating' => 'integer',
        'mostrar_en_home' => 'boolean',
        'orden' => 'integer',
    ];

    // Relaciones
    public function ganador()
    {
        return $this->belongsTo(Ganador::class);
    }

    // Scopes
    public function scopeParaHome($query)
    {
        return $query->where('mostrar_en_home', true)
                    ->orderBy('orden', 'asc')
                    ->orderBy('created_at', 'desc');
    }

    // Accessors
    public function getFotoUrlAttribute()
    {
        if (!$this->foto) return null;
        return asset('storage/' . $this->foto);
    }
}
