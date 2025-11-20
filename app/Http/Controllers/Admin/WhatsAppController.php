<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;

class WhatsAppController extends Controller
{
    private $whatsappService;

    public function __construct(WhatsAppService $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }

    /**
     * Verificar el estado de la conexión de WhatsApp
     */
    public function status(): JsonResponse
    {
        $result = $this->whatsappService->verificarEstado();

        return response()->json($result);
    }

    /**
     * Obtener código QR para conectar WhatsApp
     */
    public function getQR(): JsonResponse
    {
        // Nota: Baileys está teniendo problemas de conexión con WhatsApp (error 405)
        // Esto es un problema conocido con la versión actual
        $result = $this->whatsappService->obtenerQR();

        // Si hay error de conexión de Baileys, mostrar mensaje informativo
        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Baileys no puede conectarse a WhatsApp actualmente (Error 405). ' .
                             'Este es un problema conocido. Por favor considera usar Twilio o whatsapp-web.js como alternativa.',
                'instructions' => 'Para ver los logs de error ejecuta: docker-compose logs whatsapp',
                'baileys_status' => $this->whatsappService->verificarEstado()
            ]);
        }

        return response()->json($result);
    }

    /**
     * Enviar mensaje de prueba
     */
    public function sendTest(): JsonResponse
    {
        $adminPhone = env('WHATSAPP_ADMIN_PHONE');

        if (!$adminPhone) {
            return response()->json([
                'success' => false,
                'message' => 'Número de administrador no configurado'
            ], 400);
        }

        $mensaje = "🧪 *Mensaje de prueba*\n\n";
        $mensaje .= "¡La configuración de WhatsApp está funcionando correctamente!\n\n";
        $mensaje .= "Fecha: " . now()->format('d/m/Y H:i:s');

        $result = $this->whatsappService->enviarMensajePrueba($adminPhone, $mensaje);

        return response()->json([
            'success' => $result,
            'message' => $result ? 'Mensaje de prueba enviado exitosamente' : 'Error al enviar mensaje de prueba'
        ]);
    }
}
