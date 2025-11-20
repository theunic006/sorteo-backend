<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sorteo;
use App\Models\Ganador;
use App\Models\Participante;
use App\Models\Ticket;
use App\Models\Compra;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PublicController extends Controller
{
    /**
     * Obtener sorteos activos para la página pública
     */
    public function sorteosActivos()
    {
        try {
            $sorteos = Sorteo::where('estado', 'activo')
                ->with(['premios'])
                ->orderBy('id', 'desc')
                ->get()
                ->map(function ($sorteo) {
                    return [
                        'id' => $sorteo->id,
                        'nombre' => $sorteo->nombre,
                        'descripcion' => $sorteo->descripcion,
                        'fecha_sorteo' => $sorteo->fecha_sorteo,
                        'hora_sorteo' => $sorteo->hora_sorteo,
                        'precio_ticket' => $sorteo->precio_ticket,
                        'tickets_disponibles' => $sorteo->tickets_disponibles,
                        'tickets_vendidos' => $sorteo->tickets_vendidos,
                        'porcentaje_venta' => $sorteo->porcentaje_venta,
                        'imagen' => $sorteo->imagen_url,
                        'imagen_url' => $sorteo->imagen_url,
                        'imagen_card_url' => $sorteo->imagen_card_url,
                        'imagen_slider_url' => $sorteo->imagen_slider_url,
                        'premios' => $sorteo->premios->map(function ($premio) {
                            return [
                                'posicion' => $premio->posicion,
                                'descripcion' => $premio->descripcion,
                                'valor' => $premio->valor,
                                'imagen' => $premio->imagen_url
                            ];
                        })
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $sorteos
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar sorteos activos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener ganadores recientes
     */
    public function ganadoresRecientes()
    {
        try {
            $ganadores = Ganador::with(['participante', 'sorteo', 'premio', 'ticket'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($ganador) {
                    return [
                        'id' => $ganador->id,
                        'participante' => [
                            'nombre' => $ganador->participante->nombre,
                            'dni' => substr($ganador->participante->dni, 0, 3) . '****' . substr($ganador->participante->dni, -2), // Ocultar parte del DNI
                        ],
                        'sorteo' => [
                            'nombre' => $ganador->sorteo->nombre,
                            'fecha' => $ganador->sorteo->fecha_sorteo
                        ],
                        'premio' => [
                            'posicion' => $ganador->premio->posicion,
                            'descripcion' => $ganador->premio->descripcion,
                            'valor' => $ganador->premio->valor
                        ],
                        'ticket' => [
                            'numero' => $ganador->ticket->numero
                        ],
                        'fecha_sorteo' => $ganador->created_at
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $ganadores
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar ganadores recientes',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Consultar tickets por DNI
     */
    public function consultarTickets(Request $request)
    {
        $request->validate([
            'dni' => 'required|string|min:8'
        ]);

        try {
            $participante = Participante::where('dni', $request->dni)
                ->with(['compras.sorteo', 'tickets'])
                ->first();

            if (!$participante) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron registros con este DNI'
                ], 404);
            }

            $tickets = $participante->tickets->map(function ($ticket) {
                return [
                    'numero' => $ticket->numero,
                    'estado' => $ticket->estado,
                    'sorteo' => $ticket->sorteo->nombre,
                    'fecha_sorteo' => $ticket->sorteo->fecha_sorteo
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'participante' => [
                        'nombre' => $participante->nombre,
                        'dni' => $participante->dni,
                        'email' => $participante->email,
                        'celular' => $participante->celular,
                        'estado' => 'Cliente registrado satisfactoriamente'
                    ],
                    'total_compras' => $participante->compras->count(),
                    'total_tickets' => $participante->tickets->count(),
                    'tickets' => $tickets,
                    'compras' => $participante->compras->map(function ($compra) {
                        return [
                            'fecha' => $compra->created_at->format('d/m/Y'),
                            'sorteo' => $compra->sorteo->nombre,
                            'cantidad_tickets' => $compra->cantidad_tickets,
                            'monto_total' => $compra->monto_total,
                            'estado' => $compra->estado
                        ];
                    })
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al consultar tickets',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener detalle de un sorteo específico
     */
    public function detalleSorteo($id)
    {
        try {
            $sorteo = Sorteo::with(['premios'])
                ->where('id', $id)
                ->where('estado', 'activo')
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $sorteo->id,
                    'nombre' => $sorteo->nombre,
                    'descripcion' => $sorteo->descripcion,
                    'fecha_sorteo' => $sorteo->fecha_sorteo,
                    'hora_sorteo' => $sorteo->hora_sorteo,
                    'precio_ticket' => $sorteo->precio_ticket,
                    'tickets_disponibles' => $sorteo->tickets_disponibles,
                    'tickets_vendidos' => $sorteo->tickets_vendidos,
                    'tickets_restantes' => $sorteo->tickets_disponibles - $sorteo->tickets_vendidos,
                    'porcentaje_venta' => $sorteo->porcentaje_venta,
                    'imagen' => $sorteo->imagen_url,
                    'estado' => $sorteo->estado,
                    'premios' => $sorteo->premios->sortBy('posicion')->map(function ($premio) {
                        return [
                            'id' => $premio->id,
                            'posicion' => $premio->posicion,
                            'descripcion' => $premio->descripcion,
                            'valor' => $premio->valor,
                            'imagen' => $premio->imagen_url
                        ];
                    })->values()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Sorteo no encontrado',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Obtener historial de ganadores (sorteos finalizados)
     */
    public function historialGanadores(Request $request)
    {
        try {
            $query = Sorteo::where('estado', 'finalizado')
                ->with(['ganadores.participante', 'ganadores.premio', 'ganadores.ticket']);

            // Filtro por año/mes si se proporciona
            if ($request->has('year')) {
                $query->whereYear('fecha_sorteo', $request->year);
            }
            if ($request->has('month')) {
                $query->whereMonth('fecha_sorteo', $request->month);
            }

            $sorteos = $query->orderBy('fecha_sorteo', 'desc')->get();

            $historial = $sorteos->map(function ($sorteo) {
                return [
                    'sorteo' => [
                        'id' => $sorteo->id,
                        'nombre' => $sorteo->nombre,
                        'fecha' => $sorteo->fecha_sorteo,
                        'imagen' => $sorteo->imagen_url
                    ],
                    'ganadores' => $sorteo->ganadores->map(function ($ganador) {
                        return [
                            'posicion' => $ganador->premio->posicion,
                            'participante' => [
                                'nombre' => $ganador->participante->nombre,
                                'dni' => substr($ganador->participante->dni, 0, 3) . '****' . substr($ganador->participante->dni, -2)
                            ],
                            'premio' => [
                                'descripcion' => $ganador->premio->descripcion,
                                'valor' => $ganador->premio->valor
                            ],
                            'ticket_ganador' => $ganador->ticket->numero
                        ];
                    })
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $historial
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar historial de ganadores',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Procesar la participación/compra de tickets
     */
    public function participar(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'sorteo_id' => 'required|exists:sorteos,id',
                'dni' => 'required|string|min:8|max:8',
                'nombre' => 'required|string|min:3|max:255',
                'celular' => 'required|string|min:9|max:9',
                'email' => 'required|email|max:255',
                'departamento' => 'required|string|max:100',
                'direccion' => 'nullable|string|max:255',
                'cantidad_tickets' => 'required|integer|min:1',
                'monto_total' => 'required|numeric|min:0',
                'comprobante' => 'required|image|mimes:jpeg,png,jpg|max:5120' // 5MB
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Verificar que el sorteo esté activo
            $sorteo = Sorteo::findOrFail($request->sorteo_id);
            if ($sorteo->estado !== 'activo') {
                return response()->json([
                    'success' => false,
                    'message' => 'Este sorteo no está activo'
                ], 400);
            }

            // Verificar que haya tickets disponibles
            $tickets_restantes = $sorteo->tickets_disponibles - $sorteo->tickets_vendidos;
            if ($tickets_restantes < $request->cantidad_tickets) {
                return response()->json([
                    'success' => false,
                    'message' => "Solo quedan {$tickets_restantes} tickets disponibles"
                ], 400);
            }

            // Buscar o crear participante
            $participante = Participante::firstOrCreate(
                ['dni' => $request->dni],
                [
                    'nombre_completo' => $request->nombre,
                    'celular' => $request->celular,
                    'email' => $request->email,
                    'departamento' => $request->departamento,
                    'direccion' => $request->direccion
                ]
            );

            // Si ya existe, actualizar datos
            if (!$participante->wasRecentlyCreated) {
                $participante->update([
                    'nombre_completo' => $request->nombre,
                    'celular' => $request->celular,
                    'email' => $request->email,
                    'departamento' => $request->departamento,
                    'direccion' => $request->direccion
                ]);
            }

            // Guardar comprobante de pago
            $comprobantePath = null;
            if ($request->hasFile('comprobante')) {
                $file = $request->file('comprobante');
                $filename = 'comprobante_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $comprobantePath = $file->storeAs('comprobantes', $filename, 'public');
            }

            // Crear la compra
            $compra = Compra::create([
                'participante_id' => $participante->id,
                'sorteo_id' => $sorteo->id,
                'cantidad_tickets' => $request->cantidad_tickets,
                'monto_total' => $request->monto_total,
                'metodo_pago' => 'transferencia',
                'comprobante_pago' => $comprobantePath,
                'estado' => 'pendiente',
                'notas' => 'Compra realizada desde formulario público'
            ]);

            // Generar números de tickets
            $ticketsGenerados = $this->generarNumerosTickets($sorteo, $compra, $request->cantidad_tickets);

            // Actualizar cantidad de tickets vendidos del sorteo
            $sorteo->increment('tickets_vendidos', $request->cantidad_tickets);

            DB::commit();

            // Enviar notificaciones por WhatsApp
            try {
                $whatsappService = app(WhatsAppService::class);
                $whatsappService->notificarCompra($participante, $ticketsGenerados, $sorteo);
                $whatsappService->notificarAdminCompra($compra, $participante);
            } catch (\Exception $e) {
                // Log error pero no fallar la compra si WhatsApp falla
                Log::error('Error enviando notificación WhatsApp: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => '¡Compra registrada exitosamente!',
                'data' => [
                    'compra_id' => $compra->id,
                    'participante' => [
                        'nombre' => $participante->nombre_completo,
                        'dni' => $participante->dni,
                        'email' => $participante->email
                    ],
                    'tickets' => $ticketsGenerados,
                    'total_pagado' => $compra->monto_total,
                    'sorteo' => [
                        'nombre' => $sorteo->nombre,
                        'fecha_sorteo' => $sorteo->fecha_sorteo
                    ]
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Error al procesar la compra: ' . $e->getMessage(), [
                'exception' => $e,
                'request_data' => $request->except(['comprobante'])
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la compra',
                'error' => config('app.debug') ? $e->getMessage() : 'Error interno del servidor'
            ], 500);
        }
    }

    /**
     * Generar números de tickets secuenciales
     */
    private function generarNumerosTickets($sorteo, $compra, $cantidad)
    {
        $tickets = [];

        // Obtener el último número de ticket generado para este sorteo
        $ultimoTicket = Ticket::where('sorteo_id', $sorteo->id)
            ->orderBy('numero_ticket', 'desc')
            ->first();

        // Comenzar desde 100000 o desde el siguiente número disponible
        $numeroInicial = $ultimoTicket ? (int)$ultimoTicket->numero_ticket + 1 : 100000;

        for ($i = 0; $i < $cantidad; $i++) {
            $numero = str_pad($numeroInicial + $i, 6, '0', STR_PAD_LEFT);

            $ticket = Ticket::create([
                'sorteo_id' => $sorteo->id,
                'participante_id' => $compra->participante_id,
                'compra_id' => $compra->id,
                'numero_ticket' => $numero
            ]);

            $tickets[] = [
                'numero' => $numero,
                'id' => $ticket->id
            ];
        }

        return $tickets;
    }
}
