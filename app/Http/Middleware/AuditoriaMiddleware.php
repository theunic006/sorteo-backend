<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Auditoria;

class AuditoriaMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Solo auditar peticiones autenticadas y métodos que modifican datos
        if (auth()->check() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {

            // Determinar la acción basada en el método HTTP
            $accion = match($request->method()) {
                'POST' => 'crear',
                'PUT', 'PATCH' => 'editar',
                'DELETE' => 'eliminar',
                default => 'accion'
            };

            // Extraer información del modelo desde la ruta si es posible
            $routeName = $request->route()->getName();
            $routeParams = $request->route()->parameters();

            // Intentar determinar el modelo y ID desde la ruta
            $modelo = null;
            $modeloId = null;

            // Mapeo de rutas a modelos
            if (str_contains($request->path(), 'sorteos')) {
                $modelo = 'Sorteo';
                $modeloId = $routeParams['sorteo'] ?? $routeParams['id'] ?? null;
            } elseif (str_contains($request->path(), 'compras')) {
                $modelo = 'Compra';
                $modeloId = $routeParams['compra'] ?? $routeParams['id'] ?? null;
            } elseif (str_contains($request->path(), 'ganador')) {
                $modelo = 'Ganador';
                $modeloId = $routeParams['ganador'] ?? $routeParams['id'] ?? null;
            } elseif (str_contains($request->path(), 'premios')) {
                $modelo = 'Premio';
                $modeloId = $routeParams['premio'] ?? $routeParams['id'] ?? null;
            }

            // Obtener descripción específica según la acción
            $descripcion = $this->generarDescripcion($request, $accion, $modelo);

            // Registrar auditoría si se pudo determinar el modelo
            if ($modelo) {
                Auditoria::registrar(
                    $accion,
                    $modelo,
                    $modeloId,
                    null, // datos_anteriores (se pueden capturar con observers)
                    $request->all(), // datos_nuevos
                    $descripcion
                );
            }
        }

        return $response;
    }

    /**
     * Generar descripción legible de la acción
     */
    private function generarDescripcion(Request $request, string $accion, ?string $modelo): string
    {
        $path = $request->path();

        if (str_contains($path, 'sortear')) {
            return 'Sorteo realizado automáticamente';
        }

        if (str_contains($path, 'verificar')) {
            return 'Compra verificada y tickets activados';
        }

        if (str_contains($path, 'notificar')) {
            return 'Ganador notificado';
        }

        $acciones = [
            'crear' => 'creado',
            'editar' => 'actualizado',
            'eliminar' => 'eliminado'
        ];

        return ($modelo ?? 'Registro') . ' ' . ($acciones[$accion] ?? $accion) . ' desde panel admin';
    }
}
