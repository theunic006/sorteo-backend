<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sorteos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->date('fecha_sorteo');
            $table->time('hora_sorteo');
            $table->integer('cantidad_premios')->default(5);
            $table->integer('cantidad_tickets_total');
            $table->decimal('precio_ticket', 10, 2);
            $table->text('descripcion_adicional')->nullable();
            $table->enum('estado', ['activo', 'proximo', 'cerrado', 'finalizado'])->default('proximo');
            $table->string('enlace_facebook_live')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sorteos');
    }
};
