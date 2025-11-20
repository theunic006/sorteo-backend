<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\Ticket;
use App\Models\Configuracion;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompraController extends Controller
{
    /**
     * Listar todas las compras
     */
    public function index(Request $request)
    {
        $query = Compra::with(['participante', 'sorteo', 'tickets']);

        // Filtro por estado
        if ($request->has('estado')) {
            $query->where('estado', $request->estado);
        }

        // Filtro por sorteo
        if ($request->has('sorteo_id')) {
            $query->where('sorteo_id', $request->sorteo_id);
        }

        // Búsqueda por código
        if ($request->has('search')) {
            $query->where('codigo_referencia', 'like', '%' . $request->search . '%');
        }

        // Ordenar
        $compras = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $compras->map(function ($compra) {
                return [
                    'id' => $compra->id,
                    'codigo_referencia' => $compra->codigo_referencia,
                    'participante' => [
                        'id' => $compra->participante->id,
                        'nombre_completo' => $compra->participante->nombre . ' ' . $compra->participante->apellido,
                        'dni' => $compra->participante->dni,
                        'telefono' => $compra->participante->telefono,
                        'email' => $compra->participante->email,
                    ],
                    'sorteo' => [
                        'id' => $compra->sorteo->id,
                        'nombre' => $compra->sorteo->nombre,
                    ],
                    'monto' => (float) $compra->monto_total,
                    'cantidad_tickets' => $compra->cantidad_tickets,
                    'metodo_pago' => $compra->metodo_pago,
                    'estado' => $compra->estado,
                    'comprobante_url' => $compra->comprobante_url,
                    'tickets' => $compra->tickets->pluck('numero_ticket'),
                    'notas' => $compra->notas,
                    'fecha_compra' => $compra->created_at->format('d/m/Y H:i'),
                ];
            }),
            'meta' => [
                'current_page' => $compras->currentPage(),
                'last_page' => $compras->lastPage(),
                'per_page' => $compras->perPage(),
                'total' => $compras->total(),
            ],
        ]);
    }

    /**
     * Ver detalle de una compra
     */
    public function show($id)
    {
        $compra = Compra::with(['participante', 'sorteo', 'tickets'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $compra->id,
                'codigo_referencia' => $compra->codigo_referencia,
                'participante' => [
                    'id' => $compra->participante->id,
                    'nombre' => $compra->participante->nombre,
                    'apellido' => $compra->participante->apellido,
                    'dni' => $compra->participante->dni,
                    'telefono' => $compra->participante->telefono,
                    'email' => $compra->participante->email,
                    'direccion' => $compra->participante->direccion,
                ],
                'sorteo' => [
                    'id' => $compra->sorteo->id,
                    'nombre' => $compra->sorteo->nombre,
                    'fecha_sorteo' => $compra->sorteo->fecha_sorteo,
                ],
                'monto' => (float) $compra->monto_total,
                'cantidad_tickets' => $compra->cantidad_tickets,
                'metodo_pago' => $compra->metodo_pago,
                'estado' => $compra->estado,
                'comprobante_url' => $compra->comprobante_url,
                'tickets' => $compra->tickets->map(function ($ticket) {
                    return [
                        'id' => $ticket->id,
                        'numero_ticket' => $ticket->numero_ticket,
                        'es_ganador' => $ticket->es_ganador,
                    ];
                }),
                'notas' => $compra->notas,
                'fecha_compra' => $compra->created_at->format('d/m/Y H:i:s'),
                'verificado_en' => $compra->updated_at->format('d/m/Y H:i:s'),
            ],
        ]);
    }

    /**
     * Verificar compra (aprobar pago)
     */
    public function verificar(Request $request, $id)
    {
        $compra = Compra::with(['tickets', 'participante'])->findOrFail($id);

        if ($compra->estado !== 'pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Esta compra ya ha sido procesada',
            ], 422);
        }

        $validated = $request->validate([
            'notas' => 'nullable|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            // Actualizar estado de la compra
            $compra->estado = 'verificado';
            $compra->notas = $validated['notas'] ?? null;
            $compra->save();

            // Enviar notificación por WhatsApp
            try {
                $whatsappService = app(WhatsAppService::class);
                $whatsappService->notificarVerificacion(
                    $compra->participante,
                    $compra->tickets,
                    $compra->sorteo
                );
            } catch (\Exception $e) {
                Log::error('Error enviando notificación de verificación: ' . $e->getMessage());
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Compra verificada exitosamente',
                'data' => [
                    'id' => $compra->id,
                    'codigo_referencia' => $compra->codigo_referencia,
                    'estado' => $compra->estado,
                    'tickets' => $compra->tickets->pluck('numero_ticket'),
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al verificar la compra: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Rechazar compra
     */
    public function rechazar(Request $request, $id)
    {
        $compra = Compra::with(['tickets'])->findOrFail($id);

        if ($compra->estado !== 'pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Esta compra ya ha sido procesada',
            ], 422);
        }

        $validated = $request->validate([
            'notas' => 'required|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            // Actualizar estado de la compra
            $compra->estado = 'rechazado';
            $compra->notas = $validated['notas'];
            $compra->save();

            // Liberar los tickets (eliminarlos ya que la compra fue rechazada)
            $compra->tickets()->delete();

            // Enviar notificación de rechazo por WhatsApp
            try {
                $whatsappService = app(WhatsAppService::class);
                $whatsappService->notificarRechazo(
                    $compra->participante,
                    $compra,
                    $validated['notas']
                );
            } catch (\Exception $e) {
                Log::error('Error enviando notificación de rechazo: ' . $e->getMessage());
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Compra rechazada exitosamente',
                'data' => [
                    'id' => $compra->id,
                    'codigo_referencia' => $compra->codigo_referencia,
                    'estado' => $compra->estado,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al rechazar la compra: ' . $e->getMessage(),
            ], 500);
        }
    }
}
