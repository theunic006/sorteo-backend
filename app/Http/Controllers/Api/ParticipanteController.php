<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Participante;
use Illuminate\Http\Request;

class ParticipanteController extends Controller
{
    public function index(Request $request)
    {
        try {
            $participantes = Participante::withCount(['compras', 'tickets'])
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($participante) {
                    return [
                        'id' => $participante->id,
                        'nombre' => $participante->nombre,
                        'email' => $participante->email,
                        'dni' => $participante->dni,
                        'telefono' => $participante->telefono,
                        'total_compras' => $participante->compras_count,
                        'total_tickets' => $participante->tickets_count,
                        'created_at' => $participante->created_at,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $participantes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar participantes: ' . $e->getMessage()
            ], 500);
        }
    }
}

