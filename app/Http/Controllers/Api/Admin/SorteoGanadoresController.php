<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sorteo;
use App\Models\Ganador;
use App\Models\Ticket;
use App\Models\Premio;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SorteoGanadoresController extends Controller
{
    /**
     * Realizar sorteo y seleccionar ganadores de forma aleatoria
     */
    public function sortearGanadores($sorteoId)
    {
        try {
            DB::beginTransaction();

            $sorteo = Sorteo::findOrFail($sorteoId);

            // Verificar que el sorteo esté activo o cerrado
            if (!in_array($sorteo->estado, ['activo', 'cerrado'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'El sorteo debe estar activo o cerrado para realizar el sorteo'
                ], 400);
            }

            // Verificar que no haya ganadores ya asignados
            if ($sorteo->ganadores()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este sorteo ya tiene ganadores asignados'
                ], 400);
            }

            // Obtener todos los premios del sorteo ordenados por posición
            $premios = $sorteo->premios()->orderBy('posicion', 'asc')->get();

            if ($premios->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El sorteo no tiene premios configurados'
                ], 400);
            }

            // Obtener todos los tickets activos del sorteo
            $ticketsDisponibles = Ticket::where('sorteo_id', $sorteoId)
                ->where('estado', 'activo')
                ->pluck('id')
                ->toArray();

            if (count($ticketsDisponibles) < $premios->count()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hay suficientes tickets vendidos para todos los premios'
                ], 400);
            }

            $ganadoresData = [];

            // Seleccionar un ganador aleatorio para cada premio
            foreach ($premios as $premio) {
                // Seleccionar un ticket ganador aleatorio
                $ticketGanadorId = $ticketsDisponibles[array_rand($ticketsDisponibles)];
                $ticketGanador = Ticket::with('participante')->find($ticketGanadorId);

                // Crear registro de ganador
                $ganador = Ganador::create([
                    'sorteo_id' => $sorteoId,
                    'participante_id' => $ticketGanador->participante_id,
                    'ticket_id' => $ticketGanador->id,
                    'premio_id' => $premio->id,
                    'fecha_sorteo' => now(),
                    'estado' => 'pendiente_notificacion'
                ]);

                // Marcar el ticket como ganador
                $ticketGanador->update(['estado' => 'ganador']);

                // Remover el ticket de los disponibles para no repetir
                $ticketsDisponibles = array_diff($ticketsDisponibles, [$ticketGanadorId]);

                $ganadoresData[] = [
                    'premio' => $premio->descripcion,
                    'posicion' => $premio->posicion,
                    'participante' => $ticketGanador->participante->nombre,
                    'dni' => $ticketGanador->participante->dni,
                    'numero_ticket' => $ticketGanador->numero
                ];
            }

            // Actualizar estado del sorteo a finalizado
            $sorteo->update(['estado' => 'finalizado']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sorteo realizado exitosamente',
                'data' => [
                    'sorteo' => $sorteo->nombre,
                    'fecha_sorteo' => now()->format('Y-m-d H:i:s'),
                    'ganadores' => $ganadoresData
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al realizar el sorteo',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Asignar ganador manualmente
     */
    public function asignarGanadorManual(Request $request)
    {
        $request->validate([
            'sorteo_id' => 'required|exists:sorteos,id',
            'premio_id' => 'required|exists:premios,id',
            'ticket_numero' => 'required|string|size:6'
        ]);

        try {
            DB::beginTransaction();

            $sorteo = Sorteo::findOrFail($request->sorteo_id);
            $premio = Premio::findOrFail($request->premio_id);

            // Verificar que el premio pertenece al sorteo
            if ($premio->sorteo_id != $sorteo->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'El premio no pertenece a este sorteo'
                ], 400);
            }

            // Verificar que no haya un ganador ya asignado para este premio
            $ganadorExistente = Ganador::where('sorteo_id', $sorteo->id)
                ->where('premio_id', $premio->id)
                ->first();

            if ($ganadorExistente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un ganador asignado para este premio'
                ], 400);
            }

            // Buscar el ticket
            $ticket = Ticket::where('sorteo_id', $sorteo->id)
                ->where('numero', $request->ticket_numero)
                ->where('estado', 'activo')
                ->with('participante')
                ->first();

            if (!$ticket) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró un ticket activo con ese número para este sorteo'
                ], 404);
            }

            // Crear registro de ganador
            $ganador = Ganador::create([
                'sorteo_id' => $sorteo->id,
                'participante_id' => $ticket->participante_id,
                'ticket_id' => $ticket->id,
                'premio_id' => $premio->id,
                'fecha_sorteo' => now(),
                'estado' => 'pendiente_notificacion'
            ]);

            // Marcar el ticket como ganador
            $ticket->update(['estado' => 'ganador']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ganador asignado exitosamente',
                'data' => [
                    'ganador' => [
                        'nombre' => $ticket->participante->nombre,
                        'dni' => $ticket->participante->dni,
                        'ticket' => $ticket->numero,
                        'premio' => $premio->descripcion,
                        'posicion' => $premio->posicion
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al asignar ganador',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener ganadores de un sorteo específico
     */
    public function ganadoresPorSorteo($sorteoId)
    {
        try {
            $sorteo = Sorteo::findOrFail($sorteoId);

            $ganadores = Ganador::where('sorteo_id', $sorteoId)
                ->with(['participante', 'premio', 'ticket'])
                ->orderBy('premio_id', 'asc')
                ->get()
                ->map(function ($ganador) {
                    return [
                        'id' => $ganador->id,
                        'posicion' => $ganador->premio->posicion,
                        'premio' => $ganador->premio->descripcion,
                        'participante' => [
                            'nombre' => $ganador->participante->nombre,
                            'dni' => $ganador->participante->dni,
                            'email' => $ganador->participante->email,
                            'celular' => $ganador->participante->celular
                        ],
                        'ticket_ganador' => $ganador->ticket->numero,
                        'estado' => $ganador->estado,
                        'fecha_sorteo' => $ganador->fecha_sorteo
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

    /**
     * Notificar a un ganador
     */
    public function notificarGanador($ganadorId)
    {
        try {
            $ganador = Ganador::with(['ticket.participante', 'premio', 'ticket.sorteo'])->findOrFail($ganadorId);

            // Enviar notificación por WhatsApp
            try {
                $whatsappService = app(WhatsAppService::class);
                $whatsappService->notificarGanador($ganador);
            } catch (\Exception $e) {
                Log::error('Error enviando notificación de ganador: ' . $e->getMessage());
                // Continuar aunque falle WhatsApp
            }

            $ganador->update(['estado' => 'notificado']);

            return response()->json([
                'success' => true,
                'message' => 'Ganador notificado exitosamente',
                'data' => [
                    'ganador' => $ganador->ticket->participante->nombre,
                    'premio' => $ganador->premio->descripcion
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al notificar ganador',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar un ganador (solo si no ha sido notificado)
     */
    public function eliminarGanador($ganadorId)
    {
        try {
            DB::beginTransaction();

            $ganador = Ganador::findOrFail($ganadorId);

            if ($ganador->estado !== 'pendiente_notificacion') {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar un ganador que ya ha sido notificado'
                ], 400);
            }

            // Restaurar el estado del ticket a activo
            $ganador->ticket->update(['estado' => 'activo']);

            // Eliminar el registro de ganador
            $ganador->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ganador eliminado exitosamente'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar ganador',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
