<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Sorteo;
use App\Models\Participante;
use App\Services\WhatsAppService;
use Carbon\Carbon;

class EnviarRecordatoriosSorteo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sorteo:recordatorios {--horas=24 : Horas antes del sorteo para enviar recordatorio}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envía recordatorios por WhatsApp a participantes sobre sorteos próximos';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $horasAntes = (int) $this->option('horas');

        $this->info("Buscando sorteos en las próximas {$horasAntes} horas...");

        // Buscar sorteos que están a X horas de iniciar
        $fechaInicio = Carbon::now()->addHours($horasAntes)->subMinutes(30);
        $fechaFin = Carbon::now()->addHours($horasAntes)->addMinutes(30);

        $sorteos = Sorteo::where('estado', 'activo')
            ->whereBetween('fecha_sorteo', [$fechaInicio, $fechaFin])
            ->get();

        if ($sorteos->isEmpty()) {
            $this->info('No hay sorteos próximos en el rango especificado.');
            return 0;
        }

        $whatsappService = app(WhatsAppService::class);
        $totalEnviados = 0;
        $errores = 0;

        foreach ($sorteos as $sorteo) {
            $this->info("Procesando sorteo: {$sorteo->nombre}");

            // Obtener todos los participantes únicos de este sorteo
            $participantes = Participante::whereHas('tickets', function($query) use ($sorteo) {
                $query->where('sorteo_id', $sorteo->id)
                      ->where('estado', 'activo');
            })->get();

            $this->info("  - {$participantes->count()} participantes encontrados");

            foreach ($participantes as $participante) {
                try {
                    $enviado = $whatsappService->enviarRecordatorioSorteo(
                        $participante,
                        $sorteo,
                        $horasAntes
                    );

                    if ($enviado) {
                        $totalEnviados++;
                        $this->line("  ✓ Enviado a: {$participante->nombre}");
                    } else {
                        $errores++;
                        $this->warn("  ✗ Error enviando a: {$participante->nombre}");
                    }

                    // Pequeña pausa para no saturar la API
                    usleep(100000); // 0.1 segundo

                } catch (\Exception $e) {
                    $errores++;
                    $this->error("  ✗ Excepción para {$participante->nombre}: {$e->getMessage()}");
                }
            }
        }

        $this->newLine();
        $this->info("✅ Proceso completado:");
        $this->info("  - Recordatorios enviados: {$totalEnviados}");
        $this->info("  - Errores: {$errores}");

        return 0;
    }
}

