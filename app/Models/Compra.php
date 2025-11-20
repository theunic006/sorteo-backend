<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Compra extends Model
{
    use HasFactory;

    protected $table = 'compras';

    protected $fillable = [
        'participante_id',
        'sorteo_id',
        'cantidad_tickets',
        'monto_total',
        'metodo_pago',
        'comprobante_pago',
        'estado',
        'codigo_referencia',
        'fecha_verificacion',
        'verificado_por',
        'notas',
        'notificacion_enviada',
    ];

    protected $casts = [
        'cantidad_tickets' => 'integer',
        'monto_total' => 'decimal:2',
        'fecha_verificacion' => 'datetime',
        'notificacion_enviada' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($compra) {
            if (!$compra->codigo_referencia) {
                $compra->codigo_referencia = 'REF-' . strtoupper(Str::random(10));
            }
        });
    }

    // Relaciones
    public function participante()
    {
        return $this->belongsTo(Participante::class);
    }

    public function sorteo()
    {
        return $this->belongsTo(Sorteo::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function verificador()
    {
        return $this->belongsTo(User::class, 'verificado_por');
    }

    // Scopes
    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopeVerificados($query)
    {
        return $query->where('estado', 'verificado');
    }

    // Accessors
    public function getComprobanteUrlAttribute()
    {
        if (!$this->comprobante_pago) return null;
        return asset('storage/' . $this->comprobante_pago);
    }
}
