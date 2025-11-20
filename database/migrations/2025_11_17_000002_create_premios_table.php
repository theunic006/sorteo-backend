<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sorteo_id')->constrained('sorteos')->onDelete('cascade');
            $table->integer('posicion'); // 1, 2, 3, 4, 5
            $table->string('descripcion');
            $table->string('tipo_vehiculo')->nullable(); // Auto, Moto, etc
            $table->string('marca')->nullable();
            $table->string('modelo')->nullable();
            $table->string('anio')->nullable();
            $table->decimal('valor_estimado', 10, 2)->nullable();
            $table->string('imagen')->nullable();
            $table->text('detalles_adicionales')->nullable();
            $table->timestamps();

            $table->unique(['sorteo_id', 'posicion']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premios');
    }
};
