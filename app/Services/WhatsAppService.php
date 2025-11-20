<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    private $apiUrl;
    private $apiKey;
    private $session;

    public function __construct()
    {
        // URL de la API local de WhatsApp (puerto 3000 - WAHA)
        $this->apiUrl = env('WHATSAPP_API_URL', 'http://localhost:3000');
        $this->apiKey = env('WAHA_API_KEY');
        $this->session = env('WHATSAPP_SESSION', 'default');
    }

    /**
     * Verificar estado de la conexión de WhatsApp
     */
    public function verificarEstado(): array
    {
        try {
            $response = Http::timeout(5)->get("{$this->apiUrl}/whatsapp/status");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'message' => 'No se pudo verificar el estado de WhatsApp'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error de conexión con el servicio de WhatsApp: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener código QR para conectar WhatsApp
     */
    public function obtenerQR(): array
    {
        try {
            $response = Http::timeout(10)->get("{$this->apiUrl}/whatsapp/qr");

            if ($response->successful()) {
                return $response->json();
            }

            return [
                'success' => false,
                'message' => 'No se pudo obtener información del código QR'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }    /**
     * Enviar mensaje de texto usando la API de WhatsApp (WAHA)
     */
    private function enviarMensaje(string $numeroDestino, string $mensaje): bool
    {
        try {
            $chatId = $this->formatearNumero($numeroDestino);

            Log::info('WhatsApp - Intentando enviar mensaje', [
                'numero_original' => $numeroDestino,
                'chatId_formateado' => $chatId,
                'url' => "{$this->apiUrl}/api/sendText",
                'session' => $this->session
            ]);

            $response = Http::timeout(15)
                ->withHeaders([
                    'X-Api-Key' => $this->apiKey,
                    'Content-Type' => 'application/json'
                ])
                ->post("{$this->apiUrl}/api/sendText", [
                    'session' => $this->session,
                    'chatId' => $chatId,
                    'text' => $mensaje
                ]);

            Log::info('WhatsApp - Respuesta recibida', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            if ($response->successful()) {
                Log::info('WhatsApp mensaje enviado exitosamente', [
                    'destino' => $numeroDestino,
                    'chatId' => $chatId,
                    'response' => $response->json()
                ]);
                return true;
            }

            Log::error('Error al enviar mensaje de WhatsApp', [
                'destino' => $numeroDestino,
                'chatId' => $chatId,
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return false;

        } catch (\Exception $e) {
            Log::error('Excepción en WhatsApp Service', [
                'error' => $e->getMessage(),
                'destino' => $numeroDestino,
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Enviar imagen con caption usando la API de WhatsApp (WAHA)
     */
    private function enviarImagen(string $numeroDestino, string $rutaImagen, string $caption = ''): bool
    {
        try {
            $chatId = $this->formatearNumero($numeroDestino);

            // Obtener la URL completa de la imagen
            $imageUrl = url('storage/' . $rutaImagen);

            Log::info('WhatsApp - Intentando enviar imagen', [
                'numero_original' => $numeroDestino,
                'chatId_formateado' => $chatId,
                'image_url' => $imageUrl,
                'url' => "{$this->apiUrl}/api/sendImage",
                'session' => $this->session
            ]);

            $response = Http::timeout(30)
                ->withHeaders([
                    'X-Api-Key' => $this->apiKey,
                    'Content-Type' => 'application/json'
                ])
                ->post("{$this->apiUrl}/api/sendImage", [
                    'session' => $this->session,
                    'chatId' => $chatId,
                    'url' => $imageUrl,
                    'caption' => $caption
                ]);

            Log::info('WhatsApp - Respuesta recibida (imagen)', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            if ($response->successful()) {
                Log::info('WhatsApp imagen enviada exitosamente', [
                    'destino' => $numeroDestino,
                    'chatId' => $chatId,
                    'response' => $response->json()
                ]);
                return true;
            }

            Log::error('Error al enviar imagen de WhatsApp', [
                'destino' => $numeroDestino,
                'chatId' => $chatId,
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return false;

        } catch (\Exception $e) {
            Log::error('Excepción al enviar imagen WhatsApp', [
                'error' => $e->getMessage(),
                'destino' => $numeroDestino,
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }

    /**
     * Formatear número de teléfono al formato de WAHA (número@c.us)
     */
    private function formatearNumero(string $numero): string
    {
        // Remover espacios, guiones, paréntesis y sufijo @c.us si ya existe
        $numero = preg_replace('/[^0-9]/', '', $numero);

        // Si no empieza con 51, agregarlo (código de Perú)
        if (!str_starts_with($numero, '51')) {
            $numero = '51' . $numero;
        }

        // Agregar sufijo @c.us requerido por WAHA
        return $numero . '@c.us';
    }

    /**
     * Enviar mensaje de prueba (método público para testing)
     */
    public function enviarMensajePrueba(string $numeroDestino, string $mensaje): bool
    {
        return $this->enviarMensaje($numeroDestino, $mensaje);
    }

    /**
     * Notificar compra de tickets
     */
    public function notificarCompra($participante, $tickets, $sorteo): bool
    {
        // Manejar diferentes formatos de $tickets
        if (is_array($tickets) && !empty($tickets)) {
            // Si es un array de arrays con estructura ['numero' => xxx, 'id' => yyy]
            if (isset($tickets[0]['numero'])) {
                $numerosTickets = implode(', ', array_column($tickets, 'numero'));
                $totalTickets = count($tickets);
            } else {
                // Si es un array simple de números
                $numerosTickets = implode(', ', $tickets);
                $totalTickets = count($tickets);
            }
        } elseif (is_object($tickets)) {
            // Si es una colección de objetos Ticket
            $numerosTickets = $tickets->pluck('numero_ticket')->implode(', ');
            $totalTickets = $tickets->count();
        } else {
            // Fallback
            $numerosTickets = '';
            $totalTickets = 0;
        }

        $montoTotal = $sorteo->precio_ticket * $totalTickets;

        // Formatear fecha del sorteo de manera segura
        $fechaSorteo = date('d/m/Y', strtotime($sorteo->fecha_sorteo));
        if (!empty($sorteo->hora_sorteo)) {
            $fechaSorteo .= ' ' . $sorteo->hora_sorteo;
        }

        $mensaje = "🎉 *¡Compra registrada exitosamente!*\n\n";
        $mensaje .= "Hola {$participante->nombre_completo},\n\n";
        $mensaje .= "Tu participación en el sorteo *{$sorteo->nombre}* ha sido registrada.\n\n";
        $mensaje .= "📋 *Detalles:*\n";
        $mensaje .= "• Tickets: {$totalTickets}\n";
        $mensaje .= "• Números: {$numerosTickets}\n";
        $mensaje .= "• Monto: S/ " . number_format($montoTotal, 2) . "\n";
        $mensaje .= "• Fecha sorteo: " . $fechaSorteo . "\n\n";
        $mensaje .= "🎉🎉 *Estado:* Confirmado\n\n";
        $mensaje .= "Tu compra será verificada por el Administrador.\n\n";
        $mensaje .= "¡Mucha suerte! 🍀";

        return $this->enviarMensaje($participante->celular, $mensaje);
    }

    /**
     * Notificar verificación de compra
     */
    public function notificarVerificacion($participante, $tickets, $sorteo): bool
    {
        $numerosTickets = $tickets->pluck('numero')->implode(', ');
        $totalTickets = $tickets->count();

        $mensaje = "✅ *¡Compra verificada!*\n\n";
        $mensaje .= "Hola {$participante->nombre},\n\n";
        $mensaje .= "Tu compra ha sido verificada exitosamente.\n\n";
        $mensaje .= "🎟️ *Tus tickets activos:*\n";
        $mensaje .= "{$numerosTickets}\n\n";
        $mensaje .= "📅 *Fecha del sorteo:*\n";
        $mensaje .= $sorteo->fecha_sorteo->format('d/m/Y H:i') . "\n\n";
        $mensaje .= "🎁 *Premios en juego:*\n";
        foreach ($sorteo->premios->take(3) as $index => $premio) {
            $posicion = $index + 1;
            $mensaje .= "{$posicion}° Premio: {$premio->descripcion}\n";
        }
        $mensaje .= "\n¡Estás participando oficialmente! 🎉\n\n";
        $mensaje .= "Te notificaremos cuando se realice el sorteo.\n\n";
        $mensaje .= "¡Mucha suerte! 🍀";

        return $this->enviarMensaje($participante->celular, $mensaje);
    }

    /**
     * Notificar ganador
     */
    public function notificarGanador($ganador): bool
    {
        $participante = $ganador->ticket->participante;
        $sorteo = $ganador->ticket->sorteo;
        $premio = $ganador->premio;

        $mensaje = "🏆 *¡FELICIDADES, ERES GANADOR!* 🏆\n\n";
        $mensaje .= "Hola {$participante->nombre},\n\n";
        $mensaje .= "¡Tenemos excelentes noticias! Has ganado en el sorteo:\n";
        $mensaje .= "*{$sorteo->nombre}*\n\n";
        $mensaje .= "🎁 *Tu premio:*\n";
        $mensaje .= "{$premio->posicion}° Lugar: {$premio->descripcion}\n";
        if ($premio->valor_monetario) {
            $mensaje .= "Valor: S/ " . number_format($premio->valor_monetario, 2) . "\n";
        }
        $mensaje .= "\n🎟️ *Ticket ganador:* {$ganador->ticket->numero}\n\n";
        $mensaje .= "📞 *Próximos pasos:*\n";
        $mensaje .= "Nos pondremos en contacto contigo para coordinar la entrega de tu premio.\n\n";
        $mensaje .= "Por favor, conserva este mensaje y ten a la mano tu DNI.\n\n";
        $mensaje .= "¡Felicitaciones nuevamente! 🎊🎉";

        return $this->enviarMensaje($participante->celular, $mensaje);
    }

    /**
     * Notificar rechazo de compra
     */
    public function notificarRechazo($participante, $compra, $motivo = null): bool
    {
        $mensaje = "❌ *Compra no verificada*\n\n";
        $mensaje .= "Hola {$participante->nombre},\n\n";
        $mensaje .= "Lamentablemente no pudimos verificar tu compra por el siguiente motivo:\n\n";
        $mensaje .= $motivo ?: "El comprobante de pago no pudo ser validado.";
        $mensaje .= "\n\nPor favor, contáctanos para resolver esta situación.\n\n";
        $mensaje .= "📞 Estamos disponibles para ayudarte.";

        return $this->enviarMensaje($participante->celular, $mensaje);
    }

    /**
     * Notificar al admin sobre nueva compra
     */
    public function notificarAdminCompra($compra, $participante): bool
    {
        $adminPhone = env('WHATSAPP_ADMIN_PHONE');

        if (!$adminPhone) {
            Log::warning('WHATSAPP_ADMIN_PHONE no configurado en .env');
            return false;
        }

        $mensaje = "🔔 *¡NUEVO PARTICIPANTE REGISTRADO!*\n\n";
        $mensaje .= "👤 *Datos del Cliente:*\n";
        $mensaje .= "• Nombre: {$participante->nombre_completo}\n";
        $mensaje .= "• DNI: {$participante->dni}\n";
        $mensaje .= "• Celular: {$participante->celular}\n";
        $mensaje .= "• Email: {$participante->email}\n";
        $mensaje .= "• Departamento: {$participante->departamento}\n\n";
        $mensaje .= "🎟️ *Compra:*\n";
        $mensaje .= "• Cantidad de tickets: {$compra->cantidad_tickets}\n";
        $mensaje .= "• Monto total: S/ " . number_format($compra->monto_total, 2) . "\n";
        $mensaje .= "• Sorteo: {$compra->sorteo->nombre}\n\n";

        // Si hay comprobante, incluir el enlace directo a la imagen
        if (!empty($compra->comprobante_pago)) {
            $imageUrl = url('storage/' . $compra->comprobante_pago);
            $mensaje .= "📸 *Ver Comprobante:*\n{$imageUrl}\n\n";
        }

        $mensaje .= "⏳ *Estado:* Pendiente de verificación\n";
        $mensaje .= "📌 Haz clic en el enlace para ver el comprobante.";

        // Solo enviar mensaje de texto (la versión gratuita de WAHA no soporta imágenes adjuntas)
        return $this->enviarMensaje($adminPhone, $mensaje);
    }

    /**
     * Enviar recordatorio de sorteo
     */
    public function enviarRecordatorioSorteo($participante, $sorteo, $horasAntes = 24): bool
    {
        $mensaje = "⏰ *Recordatorio de sorteo*\n\n";
        $mensaje .= "Hola {$participante->nombre},\n\n";
        $mensaje .= "Te recordamos que en {$horasAntes} horas se realizará el sorteo:\n";
        $mensaje .= "*{$sorteo->nombre}*\n\n";
        $mensaje .= "📅 Fecha: " . $sorteo->fecha_sorteo->format('d/m/Y H:i') . "\n";

        if ($sorteo->url_transmision) {
            $mensaje .= "📺 Transmisión en vivo:\n{$sorteo->url_transmision}\n\n";
        }

        $mensaje .= "\n¡No te lo pierdas! 🎉\n";
        $mensaje .= "Podrás ver el sorteo en tiempo real.\n\n";
        $mensaje .= "¡Mucha suerte! 🍀";

        return $this->enviarMensaje($participante->celular, $mensaje);
    }
}
