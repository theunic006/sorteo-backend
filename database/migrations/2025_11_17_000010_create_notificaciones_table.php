<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_id')->nullable()->constrained('participantes')->onDelete('cascade');
            $table->string('tipo'); // whatsapp, email, sms
            $table->string('destinatario'); // número o email
            $table->string('asunto')->nullable();
            $table->text('mensaje');
            $table->enum('estado', ['pendiente', 'enviado', 'fallido'])->default('pendiente');
            $table->json('respuesta_api')->nullable();
            $table->integer('intentos')->default(0);
            $table->timestamp('enviado_en')->nullable();
            $table->timestamps();

            $table->index(['tipo', 'estado']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
