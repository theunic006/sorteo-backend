<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sorteo;
use App\Models\Premio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class SorteoController extends Controller
{
    /**
     * Listar todos los sorteos
     */
    public function index(Request $request)
    {
        $query = Sorteo::with('premios');

        // Filtro por estado
        if ($request->has('estado')) {
            $query->where('estado', $request->estado);
        }

        // Ordenar
        $sorteos = $query->orderBy('fecha_sorteo', 'desc')->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $sorteos->map(function ($sorteo) {
                return [
                    'id' => $sorteo->id,
                    'nombre' => $sorteo->nombre,
                    'descripcion' => $sorteo->descripcion,
                    'fecha_sorteo' => $sorteo->fecha_sorteo,
                    'hora_sorteo' => $sorteo->hora_sorteo,
                    'estado' => $sorteo->estado,
                    'tickets_disponibles' => $sorteo->tickets_disponibles,
                    'tickets_vendidos' => $sorteo->tickets_vendidos,
                    'porcentaje_venta' => $sorteo->porcentaje_venta,
                    'precio_ticket' => $sorteo->precio_ticket,
                    'imagen_url' => $sorteo->imagen_url,
                    'imagen_card_url' => $sorteo->imagen_card_url,
                    'imagen_slider_url' => $sorteo->imagen_slider_url,
                    'premios_count' => $sorteo->premios->count(),
                    'created_at' => $sorteo->created_at->format('d/m/Y H:i'),
                ];
            }),
            'meta' => [
                'current_page' => $sorteos->currentPage(),
                'last_page' => $sorteos->lastPage(),
                'per_page' => $sorteos->perPage(),
                'total' => $sorteos->total(),
            ],
        ]);
    }

    /**
     * Crear nuevo sorteo
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'descripcion' => 'required|string',
            'fecha_sorteo' => 'required|date',
            'hora_sorteo' => 'required',
            'tickets_disponibles' => 'required|integer|min:100',
            'precio_ticket' => 'required|numeric|min:0',
            'estado' => 'nullable|in:pendiente,activo,finalizado,cancelado',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'imagen_card' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'imagen_slider' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'premios' => 'nullable|array|max:5',
            'premios.*.posicion' => 'integer|between:1,5',
            'premios.*.nombre' => 'required_with:premios|string|max:255',
            'premios.*.descripcion' => 'nullable|string',
            'premios.*.valor' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // Crear sorteo
            $sorteo = new Sorteo();
            $sorteo->nombre = $validated['nombre'];
            $sorteo->descripcion = $validated['descripcion'];
            $sorteo->fecha_sorteo = $validated['fecha_sorteo'];
            $sorteo->hora_sorteo = $validated['hora_sorteo'];
            $sorteo->tickets_disponibles = $validated['tickets_disponibles'];
            $sorteo->precio_ticket = $validated['precio_ticket'];
            $sorteo->estado = $validated['estado'] ?? 'pendiente';

            // Subir imagen principal si existe
            if ($request->hasFile('imagen')) {
                $path = $request->file('imagen')->store('sorteos', 'public');
                $sorteo->imagen = $path;
            }

            // Subir imagen_card si existe
            if ($request->hasFile('imagen_card')) {
                $path = $request->file('imagen_card')->store('sorteos/cards', 'public');
                $sorteo->imagen_card = $path;
            }

            // Subir imagen_slider si existe
            if ($request->hasFile('imagen_slider')) {
                $path = $request->file('imagen_slider')->store('sorteos/sliders', 'public');
                $sorteo->imagen_slider = $path;
            }

            $sorteo->save();

            // Crear premios si existen
            if (isset($validated['premios']) && is_array($validated['premios'])) {
                foreach ($validated['premios'] as $premioData) {
                    $premio = new Premio();
                    $premio->sorteo_id = $sorteo->id;
                    $premio->posicion = $premioData['posicion'] ?? 1;
                    $premio->nombre = $premioData['nombre'];
                    $premio->descripcion = $premioData['descripcion'] ?? null;
                    $premio->valor = $premioData['valor'] ?? 0;
                    $premio->save();
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sorteo creado exitosamente',
                'data' => [
                    'id' => $sorteo->id,
                    'nombre' => $sorteo->nombre,
                    'fecha_sorteo' => $sorteo->fecha_sorteo,
                    'estado' => $sorteo->estado,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el sorteo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ver detalle de un sorteo
     */
    public function show($id)
    {
        $sorteo = Sorteo::with(['premios', 'compras.participante', 'ganadores.participante'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $sorteo->id,
                'nombre' => $sorteo->nombre,
                'descripcion' => $sorteo->descripcion,
                'fecha_sorteo' => $sorteo->fecha_sorteo,
                'hora_sorteo' => $sorteo->hora_sorteo,
                'estado' => $sorteo->estado,
                'tickets_disponibles' => $sorteo->tickets_disponibles,
                'tickets_vendidos' => $sorteo->tickets_vendidos,
                'porcentaje_venta' => $sorteo->porcentaje_venta,
                'precio_ticket' => $sorteo->precio_ticket,
                'imagen_url' => $sorteo->imagen_url,
                'imagen_card_url' => $sorteo->imagen_card_url,
                'imagen_slider_url' => $sorteo->imagen_slider_url,
                'premios' => $sorteo->premios->map(function ($premio) {
                    return [
                        'id' => $premio->id,
                        'posicion' => $premio->posicion,
                        'nombre' => $premio->nombre,
                        'descripcion' => $premio->descripcion,
                    ];
                }),
                'total_compras' => $sorteo->compras->count(),
                'total_ganadores' => $sorteo->ganadores->count(),
                'created_at' => $sorteo->created_at->format('d/m/Y H:i'),
                'updated_at' => $sorteo->updated_at->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * Actualizar sorteo
     */
    public function update(Request $request, $id)
    {
        $sorteo = Sorteo::findOrFail($id);

        $validated = $request->validate([
            'nombre' => 'nullable|string|max:255',
            'descripcion' => 'nullable|string',
            'fecha_sorteo' => 'nullable|date',
            'hora_sorteo' => 'nullable',
            'tickets_disponibles' => 'nullable|integer|min:100',
            'precio_ticket' => 'nullable|numeric|min:0',
            'estado' => 'nullable|in:pendiente,activo,finalizado,cancelado',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'imagen_card' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'imagen_slider' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        DB::beginTransaction();
        try {
            // Actualizar campos básicos solo si están presentes
            if ($request->has('nombre')) $sorteo->nombre = $request->input('nombre');
            if ($request->has('descripcion')) $sorteo->descripcion = $request->input('descripcion');
            if ($request->has('fecha_sorteo')) $sorteo->fecha_sorteo = $request->input('fecha_sorteo');
            if ($request->has('hora_sorteo')) $sorteo->hora_sorteo = $request->input('hora_sorteo');
            if ($request->has('tickets_disponibles')) $sorteo->tickets_disponibles = $request->input('tickets_disponibles');
            if ($request->has('precio_ticket')) $sorteo->precio_ticket = $request->input('precio_ticket');
            if ($request->has('estado')) $sorteo->estado = $request->input('estado');

            // Actualizar imagen principal si existe
            if ($request->hasFile('imagen')) {
                // Eliminar imagen anterior
                if ($sorteo->imagen) {
                    Storage::disk('public')->delete($sorteo->imagen);
                }
                $path = $request->file('imagen')->store('sorteos', 'public');
                $sorteo->imagen = $path;
            }

            // Actualizar imagen_card si existe
            if ($request->hasFile('imagen_card')) {
                // Eliminar imagen anterior
                if ($sorteo->imagen_card) {
                    Storage::disk('public')->delete($sorteo->imagen_card);
                }
                $path = $request->file('imagen_card')->store('sorteos/cards', 'public');
                $sorteo->imagen_card = $path;
            }

            // Actualizar imagen_slider si existe
            if ($request->hasFile('imagen_slider')) {
                // Eliminar imagen anterior
                if ($sorteo->imagen_slider) {
                    Storage::disk('public')->delete($sorteo->imagen_slider);
                }
                $path = $request->file('imagen_slider')->store('sorteos/sliders', 'public');
                $sorteo->imagen_slider = $path;
            }

            $sorteo->save();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sorteo actualizado exitosamente',
                'data' => [
                    'id' => $sorteo->id,
                    'nombre' => $sorteo->nombre,
                    'estado' => $sorteo->estado,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar sorteo: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el sorteo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Eliminar sorteo (soft delete)
     */
    public function destroy($id)
    {
        $sorteo = Sorteo::findOrFail($id);

        // No permitir eliminar si está activo o tiene ventas
        if ($sorteo->estado === 'activo') {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar un sorteo activo',
            ], 422);
        }

        if ($sorteo->compras()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar un sorteo con compras asociadas',
            ], 422);
        }

        $sorteo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sorteo eliminado exitosamente',
        ]);
    }

    /**
     * Activar sorteo
     */
    public function activar($id)
    {
        $sorteo = Sorteo::findOrFail($id);

        // Verificar que tenga premios
        if ($sorteo->premios()->count() === 0) {
            return response()->json([
                'success' => false,
                'message' => 'El sorteo debe tener al menos un premio',
            ], 422);
        }

        // Desactivar otros sorteos activos
        Sorteo::where('estado', 'activo')->update(['estado' => 'pendiente']);

        $sorteo->estado = 'activo';
        $sorteo->save();

        return response()->json([
            'success' => true,
            'message' => 'Sorteo activado exitosamente',
            'data' => [
                'id' => $sorteo->id,
                'nombre' => $sorteo->nombre,
                'estado' => $sorteo->estado,
            ],
        ]);
    }

    /**
     * Finalizar sorteo
     */
    public function finalizar($id)
    {
        $sorteo = Sorteo::findOrFail($id);

        if ($sorteo->estado === 'finalizado') {
            return response()->json([
                'success' => false,
                'message' => 'El sorteo ya está finalizado',
            ], 422);
        }

        $sorteo->estado = 'finalizado';
        $sorteo->save();

        return response()->json([
            'success' => true,
            'message' => 'Sorteo finalizado exitosamente',
            'data' => [
                'id' => $sorteo->id,
                'nombre' => $sorteo->nombre,
                'estado' => $sorteo->estado,
            ],
        ]);
    }
}
