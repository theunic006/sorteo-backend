<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_id')->constrained('participantes')->onDelete('cascade');
            $table->foreignId('sorteo_id')->constrained('sorteos')->onDelete('cascade');
            $table->integer('cantidad_tickets');
            $table->decimal('monto_total', 10, 2);
            $table->string('comprobante_pago')->nullable(); // Ruta de la imagen
            $table->enum('estado', ['pendiente', 'verificado', 'rechazado'])->default('pendiente');
            $table->string('codigo_referencia', 50)->unique();
            $table->timestamp('fecha_verificacion')->nullable();
            $table->foreignId('verificado_por')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notas_admin')->nullable();
            $table->boolean('notificacion_enviada')->default(false);
            $table->timestamps();

            $table->index(['participante_id', 'sorteo_id']);
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
