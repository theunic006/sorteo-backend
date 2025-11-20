<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    use HasFactory;

    protected $table = 'configuraciones';

    protected $fillable = [
        'clave',
        'valor',
        'tipo',
        'descripcion',
    ];

    // Método estático para obtener valor
    public static function obtener($clave, $default = null)
    {
        $config = static::where('clave', $clave)->first();

        if (!$config) return $default;

        return match($config->tipo) {
            'numero' => (float) $config->valor,
            'booleano' => filter_var($config->valor, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($config->valor, true),
            default => $config->valor,
        };
    }

    // Método estático para establecer valor
    public static function establecer($clave, $valor, $tipo = 'texto', $descripcion = null)
    {
        $valorGuardado = match($tipo) {
            'json' => json_encode($valor),
            'booleano' => $valor ? '1' : '0',
            default => (string) $valor,
        };

        return static::updateOrCreate(
            ['clave' => $clave],
            [
                'valor' => $valorGuardado,
                'tipo' => $tipo,
                'descripcion' => $descripcion,
            ]
        );
    }
}
