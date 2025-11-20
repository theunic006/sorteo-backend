<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compras')->onDelete('cascade');
            $table->foreignId('sorteo_id')->constrained('sorteos')->onDelete('cascade');
            $table->foreignId('participante_id')->constrained('participantes')->onDelete('cascade');
            $table->string('numero_ticket', 6); // Número de 6 dígitos
            $table->boolean('es_ganador')->default(false);
            $table->integer('posicion_ganadora')->nullable(); // 1, 2, 3, 4, 5
            $table->timestamps();

            $table->unique(['sorteo_id', 'numero_ticket']);
            $table->index('numero_ticket');
            $table->index(['sorteo_id', 'es_ganador']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
