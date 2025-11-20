<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    /**
     * Listar auditorías con filtros opcionales
     */
    public function index(Request $request)
    {
        $query = Auditoria::with('user:id,name,email');

        // Filtro por usuario
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filtro por acción
        if ($request->has('accion')) {
            $query->where('accion', $request->accion);
        }

        // Filtro por modelo
        if ($request->has('modelo')) {
            $query->where('modelo', $request->modelo);
        }

        // Filtro por rango de fechas
        if ($request->has('fecha_inicio')) {
            $query->whereDate('created_at', '>=', $request->fecha_inicio);
        }

        if ($request->has('fecha_fin')) {
            $query->whereDate('created_at', '<=', $request->fecha_fin);
        }

        // Ordenar por más reciente
        $auditorias = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 50);

        return response()->json($auditorias);
    }

    /**
     * Obtener detalle de una auditoría específica
     */
    public function show($id)
    {
        $auditoria = Auditoria::with('user')->findOrFail($id);

        return response()->json($auditoria);
    }

    /**
     * Obtener estadísticas de auditoría
     */
    public function estadisticas(Request $request)
    {
        $dias = $request->dias ?? 30;

        $stats = [
            'total_acciones' => Auditoria::where('created_at', '>=', now()->subDays($dias))->count(),
            'por_accion' => Auditoria::selectRaw('accion, COUNT(*) as total')
                ->where('created_at', '>=', now()->subDays($dias))
                ->groupBy('accion')
                ->get(),
            'por_modelo' => Auditoria::selectRaw('modelo, COUNT(*) as total')
                ->where('created_at', '>=', now()->subDays($dias))
                ->groupBy('modelo')
                ->get(),
            'por_usuario' => Auditoria::selectRaw('user_id, COUNT(*) as total')
                ->with('user:id,name')
                ->where('created_at', '>=', now()->subDays($dias))
                ->whereNotNull('user_id')
                ->groupBy('user_id')
                ->get(),
            'acciones_recientes' => Auditoria::with('user:id,name')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
        ];

        return response()->json($stats);
    }

    /**
     * Obtener historial de cambios de un modelo específico
     */
    public function historialModelo(Request $request, $modelo, $modeloId)
    {
        $historial = Auditoria::where('modelo', $modelo)
            ->where('modelo_id', $modeloId)
            ->with('user:id,name,email')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($historial);
    }
}
