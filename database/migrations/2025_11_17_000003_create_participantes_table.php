<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participantes', function (Blueprint $table) {
            $table->id();
            $table->string('dni', 20)->unique();
            $table->string('nombre_completo');
            $table->string('celular', 20);
            $table->string('email')->nullable();
            $table->string('departamento');
            $table->text('direccion')->nullable();
            $table->boolean('acepta_terminos')->default(true);
            $table->timestamps();

            $table->index('dni');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participantes');
    }
};
