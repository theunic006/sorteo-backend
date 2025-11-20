<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sorteo;
use App\Models\Compra;
use App\Models\Ticket;
use App\Models\Ganador;
use App\Models\Participante;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Obtener estadísticas del dashboard
     */
    public function index()
    {
        try {
            // Estadísticas generales
            $totalSorteos = Sorteo::count();
            $sorteosActivos = Sorteo::where('estado', 'activo')->count();
            $totalParticipantes = Participante::count();
            $totalGanadores = Ganador::count();

            // Estadísticas de ventas
            $comprasPendientes = Compra::where('estado', 'pendiente')->count();
            $comprasVerificadas = Compra::where('estado', 'verificado')->count();
            $comprasRechazadas = Compra::where('estado', 'rechazado')->count();

            $totalVentas = Compra::where('estado', 'verificado')->sum('monto_total');
            $ventasHoy = Compra::where('estado', 'verificado')
                ->whereDate('created_at', today())
                ->sum('monto_total');

            // Estadísticas de tickets
            $totalTickets = Ticket::count();
            $ticketsVendidos = Ticket::whereHas('compra', function ($query) {
                $query->where('estado', 'verificado');
            })->count();

            $ticketsGanadores = Ticket::where('es_ganador', true)->count();

            // Sorteo activo
            $sorteoActivo = Sorteo::where('estado', 'activo')->first();
            $sorteoActivoData = null;

            if ($sorteoActivo) {
                $sorteoActivoData = [
                    'id' => $sorteoActivo->id,
                    'nombre' => $sorteoActivo->nombre,
                    'descripcion' => $sorteoActivo->descripcion,
                    'fecha_sorteo' => $sorteoActivo->fecha_sorteo,
                    'hora_sorteo' => $sorteoActivo->hora_sorteo,
                    'estado' => $sorteoActivo->estado,
                    'tickets_disponibles' => $sorteoActivo->tickets_disponibles,
                    'tickets_vendidos' => $sorteoActivo->tickets_vendidos,
                    'porcentaje_venta' => $sorteoActivo->porcentaje_venta,
                    'precio_ticket' => $sorteoActivo->precio_ticket,
                    'imagen_url' => $sorteoActivo->imagen_url,
                ];
            }

            // Ventas recientes (últimas 10)
            $ventasRecientes = Compra::with(['participante', 'sorteo'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($compra) {
                    return [
                        'id' => $compra->id,
                        'codigo_referencia' => $compra->codigo_referencia,
                        'participante' => $compra->participante->nombre ?? 'N/A',
                        'sorteo' => $compra->sorteo->nombre ?? 'N/A',
                        'monto' => $compra->monto_total,
                        'cantidad_tickets' => $compra->cantidad_tickets,
                        'estado' => $compra->estado,
                        'metodo_pago' => $compra->metodo_pago,
                        'fecha' => $compra->created_at->format('d/m/Y H:i'),
                    ];
                });

            // Ventas por mes (últimos 6 meses)
            $ventasPorMes = Compra::where('estado', 'verificado')
                ->where('created_at', '>=', now()->subMonths(6))
                ->select(
                    DB::raw('DATE_FORMAT(created_at, "%Y-%m") as mes'),
                    DB::raw('COUNT(*) as total_compras'),
                    DB::raw('SUM(monto_total) as total_monto')
                )
                ->groupBy('mes')
                ->orderBy('mes', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'estadisticas' => [
                        'sorteos' => [
                            'total' => $totalSorteos,
                            'activos' => $sorteosActivos,
                        ],
                        'participantes' => [
                            'total' => $totalParticipantes,
                        ],
                        'ganadores' => [
                            'total' => $totalGanadores,
                        ],
                        'ventas' => [
                            'total' => (float) $totalVentas,
                            'hoy' => (float) $ventasHoy,
                            'pendientes' => $comprasPendientes,
                            'verificadas' => $comprasVerificadas,
                            'rechazadas' => $comprasRechazadas,
                        ],
                        'tickets' => [
                            'total' => $totalTickets,
                            'vendidos' => $ticketsVendidos,
                            'ganadores' => $ticketsGanadores,
                            'disponibles' => $totalTickets - $ticketsVendidos,
                        ],
                    ],
                    'sorteo_activo' => $sorteoActivoData,
                    'ventas_recientes' => $ventasRecientes,
                    'ventas_por_mes' => $ventasPorMes,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar dashboard',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
