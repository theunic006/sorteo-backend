<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sorteo;
use App\Models\Compra;
use App\Models\Participante;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    /**
     * Generar reporte de tickets vendidos por sorteo
     */
    public function reporteTicketsSorteo($sorteoId)
    {
        try {
            $sorteo = Sorteo::with(['tickets.participante', 'tickets.compra'])->findOrFail($sorteoId);

            $tickets = $sorteo->tickets()
                ->with(['participante', 'compra'])
                ->orderBy('numero', 'asc')
                ->get()
                ->map(function ($ticket) {
                    return [
                        'numero' => $ticket->numero,
                        'participante' => [
                            'dni' => $ticket->participante->dni,
                            'nombre' => $ticket->participante->nombre,
                            'celular' => $ticket->participante->celular,
                            'email' => $ticket->participante->email
                        ],
                        'fecha_compra' => $ticket->compra->created_at->format('d/m/Y H:i'),
                        'monto' => $ticket->compra->monto_total,
                        'estado' => $ticket->estado
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'sorteo' => [
                        'nombre' => $sorteo->nombre,
                        'fecha_sorteo' => $sorteo->fecha_sorteo,
                        'total_tickets' => $tickets->count()
                    ],
                    'tickets' => $tickets
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar reporte',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reporte de ingresos por sorteo
     */
    public function reporteIngresos(Request $request)
    {
        try {
            $query = Compra::with(['sorteo', 'participante'])
                ->where('estado', 'verificado');

            // Filtros opcionales
            if ($request->has('sorteo_id')) {
                $query->where('sorteo_id', $request->sorteo_id);
            }

            if ($request->has('fecha_inicio')) {
                $query->whereDate('created_at', '>=', $request->fecha_inicio);
            }

            if ($request->has('fecha_fin')) {
                $query->whereDate('created_at', '<=', $request->fecha_fin);
            }

            $compras = $query->get();

            $resumen = [
                'total_compras' => $compras->count(),
                'total_tickets_vendidos' => $compras->sum('cantidad_tickets'),
                'ingreso_total' => $compras->sum('monto_total'),
                'ingreso_promedio' => $compras->avg('monto_total'),
            ];

            // Agrupar por sorteo
            $porSorteo = $compras->groupBy('sorteo_id')->map(function ($comprasSorteo, $sorteoId) {
                $sorteo = $comprasSorteo->first()->sorteo;
                return [
                    'sorteo' => $sorteo->nombre,
                    'total_compras' => $comprasSorteo->count(),
                    'tickets_vendidos' => $comprasSorteo->sum('cantidad_tickets'),
                    'ingreso_total' => $comprasSorteo->sum('monto_total')
                ];
            })->values();

            return response()->json([
                'success' => true,
                'data' => [
                    'resumen' => $resumen,
                    'por_sorteo' => $porSorteo,
                    'detalle_compras' => $compras->map(function ($compra) {
                        return [
                            'fecha' => $compra->created_at->format('d/m/Y H:i'),
                            'participante' => $compra->participante->nombre,
                            'dni' => $compra->participante->dni,
                            'sorteo' => $compra->sorteo->nombre,
                            'cantidad_tickets' => $compra->cantidad_tickets,
                            'monto' => $compra->monto_total,
                            'metodo_pago' => $compra->metodo_pago
                        ];
                    })
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar reporte de ingresos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reporte de participantes por departamento
     */
    public function reporteParticipantesDepartamento()
    {
        try {
            $participantes = Participante::select('departamento', DB::raw('count(*) as total'))
                ->groupBy('departamento')
                ->orderBy('total', 'desc')
                ->get();

            $conCompras = Participante::has('compras')
                ->select('departamento', DB::raw('count(*) as total'))
                ->groupBy('departamento')
                ->get()
                ->keyBy('departamento');

            $data = $participantes->map(function ($item) use ($conCompras) {
                return [
                    'departamento' => $item->departamento,
                    'total_registrados' => $item->total,
                    'total_con_compras' => $conCompras->get($item->departamento)->total ?? 0
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar reporte',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Dashboard estadísticas generales
     */
    public function estadisticasGenerales()
    {
        try {
            $totalParticipantes = Participante::count();
            $totalCompras = Compra::where('estado', 'verificado')->count();
            $totalIngresos = Compra::where('estado', 'verificado')->sum('monto_total');
            $totalTicketsVendidos = Ticket::count();

            $sorteosActivos = Sorteo::where('estado', 'activo')->count();
            $sorteosFinalizados = Sorteo::where('estado', 'finalizado')->count();

            // Compras recientes (últimas 10)
            $comprasRecientes = Compra::with(['participante', 'sorteo'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($compra) {
                    return [
                        'id' => $compra->id,
                        'fecha' => $compra->created_at->format('d/m/Y H:i'),
                        'participante' => $compra->participante->nombre,
                        'sorteo' => $compra->sorteo->nombre,
                        'cantidad_tickets' => $compra->cantidad_tickets,
                        'monto' => $compra->monto_total,
                        'estado' => $compra->estado
                    ];
                });

            // Ventas por mes (últimos 6 meses)
            $ventasPorMes = Compra::where('estado', 'verificado')
                ->where('created_at', '>=', now()->subMonths(6))
                ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mes, COUNT(*) as total_compras, SUM(monto_total) as ingresos')
                ->groupBy('mes')
                ->orderBy('mes', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'resumen' => [
                        'total_participantes' => $totalParticipantes,
                        'total_compras' => $totalCompras,
                        'total_ingresos' => $totalIngresos,
                        'total_tickets_vendidos' => $totalTicketsVendidos,
                        'sorteos_activos' => $sorteosActivos,
                        'sorteos_finalizados' => $sorteosFinalizados
                    ],
                    'compras_recientes' => $comprasRecientes,
                    'ventas_por_mes' => $ventasPorMes
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
