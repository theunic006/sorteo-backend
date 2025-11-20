<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ganadores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sorteo_id')->constrained('sorteos')->onDelete('cascade');
            $table->foreignId('participante_id')->constrained('participantes')->onDelete('cascade');
            $table->foreignId('ticket_id')->constrained('tickets')->onDelete('cascade');
            $table->foreignId('premio_id')->constrained('premios')->onDelete('cascade');
            $table->integer('posicion'); // 1, 2, 3, 4, 5
            $table->string('numero_ticket', 6);
            $table->enum('estado_notificacion', ['pendiente', 'notificado', 'contactado'])->default('pendiente');
            $table->enum('estado_reclamo', ['pendiente', 'en_proceso', 'entregado'])->default('pendiente');
            $table->string('foto_ganador')->nullable();
            $table->string('video_sorteo')->nullable();
            $table->timestamp('fecha_notificacion')->nullable();
            $table->timestamp('fecha_entrega')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->unique(['sorteo_id', 'posicion']);
            $table->index(['sorteo_id', 'participante_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ganadores');
    }
};
