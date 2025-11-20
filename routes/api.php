<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\SorteoController;
use App\Http\Controllers\Api\Admin\CompraController;
use App\Http\Controllers\Api\Admin\SorteoGanadoresController;
use App\Http\Controllers\Api\Admin\ReporteController;
use App\Http\Controllers\Api\ParticipanteController;
use App\Http\Controllers\Api\GanadorController;
use App\Http\Controllers\Admin\WhatsAppController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Rutas públicas de autenticación
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

// Rutas públicas (sin autenticación)
Route::get('sorteos-activos', [PublicController::class, 'sorteosActivos']);
Route::get('ganadores-recientes', [PublicController::class, 'ganadoresRecientes']);
Route::post('consultar-tickets', [PublicController::class, 'consultarTickets']);
Route::get('sorteo/{id}', [PublicController::class, 'detalleSorteo']);
Route::get('historial-ganadores', [PublicController::class, 'historialGanadores']);
Route::post('participar', [PublicController::class, 'participar']);

// Rutas protegidas con autenticación
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });

    // Rutas de administración
    Route::prefix('admin')->group(function () {
        // Dashboard
        Route::get('dashboard', [DashboardController::class, 'index']);

        // Sorteos
        Route::prefix('sorteos')->group(function () {
            Route::get('/', [SorteoController::class, 'index']);
            Route::post('/', [SorteoController::class, 'store']);
            Route::get('{id}', [SorteoController::class, 'show']);
            Route::put('{id}', [SorteoController::class, 'update']);
            Route::post('{id}', [SorteoController::class, 'update']); // Soporte para FormData con _method=PUT
            Route::delete('{id}', [SorteoController::class, 'destroy']);
            Route::post('{id}/activar', [SorteoController::class, 'activar']);
            Route::post('{id}/finalizar', [SorteoController::class, 'finalizar']);
        });

        // Compras
        Route::prefix('compras')->group(function () {
            Route::get('/', [CompraController::class, 'index']);
            Route::get('{id}', [CompraController::class, 'show']);
            Route::post('{id}/verificar', [CompraController::class, 'verificar']);
            Route::post('{id}/rechazar', [CompraController::class, 'rechazar']);
        });

        // Participantes
        Route::get('participantes', [ParticipanteController::class, 'index']);

        // Ganadores
        Route::get('ganadores', [GanadorController::class, 'index']);

        // Gestión de Sorteos y Ganadores
        Route::prefix('sorteos')->group(function () {
            Route::post('{id}/sortear', [SorteoGanadoresController::class, 'sortearGanadores']);
            Route::get('{id}/ganadores', [SorteoGanadoresController::class, 'ganadoresPorSorteo']);
            Route::post('ganador/asignar', [SorteoGanadoresController::class, 'asignarGanadorManual']);
            Route::post('ganador/{id}/notificar', [SorteoGanadoresController::class, 'notificarGanador']);
            Route::delete('ganador/{id}', [SorteoGanadoresController::class, 'eliminarGanador']);
        });

        // Reportes
        Route::prefix('reportes')->group(function () {
            Route::get('estadisticas', [ReporteController::class, 'estadisticasGenerales']);
            Route::get('ingresos', [ReporteController::class, 'reporteIngresos']);
            Route::get('participantes-departamento', [ReporteController::class, 'reporteParticipantesDepartamento']);
            Route::get('tickets-sorteo/{id}', [ReporteController::class, 'reporteTicketsSorteo']);
        });

        // Auditoría
        Route::prefix('auditoria')->group(function () {
            Route::get('/', [\App\Http\Controllers\Api\Admin\AuditoriaController::class, 'index']);
            Route::get('estadisticas', [\App\Http\Controllers\Api\Admin\AuditoriaController::class, 'estadisticas']);
            Route::get('{id}', [\App\Http\Controllers\Api\Admin\AuditoriaController::class, 'show']);
            Route::get('historial/{modelo}/{modeloId}', [\App\Http\Controllers\Api\Admin\AuditoriaController::class, 'historialModelo']);
        });

        // WhatsApp
        Route::prefix('whatsapp')->group(function () {
            Route::get('status', [WhatsAppController::class, 'status']);
            Route::get('qr', [WhatsAppController::class, 'getQR']);
            Route::post('test', [WhatsAppController::class, 'sendTest']);
        });
    });
});
