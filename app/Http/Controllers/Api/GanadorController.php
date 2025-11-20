<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ganador;
use Illuminate\Http\Request;

class GanadorController extends Controller
{
    public function index()
    {
        try {
            $ganadores = Ganador::with(['participante', 'sorteo', 'premio', 'ticket'])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($ganador) {
                    return [
                        'id' => $ganador->id,
                        'participante' => [
                            'id' => $ganador->participante->id,
                            'nombre' => $ganador->participante->nombre,
                            'email' => $ganador->participante->email,
                            'dni' => $ganador->participante->dni,
                        ],
                        'sorteo' => [
                            'id' => $ganador->sorteo->id,
                            'nombre' => $ganador->sorteo->nombre,
                        ],
                        'premio' => [
                            'id' => $ganador->premio->id,
                            'nombre' => $ganador->premio->nombre,
                            'valor' => $ganador->premio->valor,
                            'posicion' => $ganador->premio->posicion,
                        ],
                        'ticket' => [
                            'id' => $ganador->ticket->id,
                            'numero' => $ganador->ticket->numero,
                        ],
                        'premio_entregado' => $ganador->premio_entregado,
                        'fecha_entrega' => $ganador->fecha_entrega,
                        'created_at' => $ganador->created_at->format('Y-m-d H:i:s'),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $ganadores
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener ganadores',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
