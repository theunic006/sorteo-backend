<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimonios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ganador_id')->nullable()->constrained('ganadores')->onDelete('set null');
            $table->string('nombre');
            $table->text('testimonio');
            $table->string('foto')->nullable();
            $table->integer('rating')->default(5);
            $table->boolean('mostrar_en_home')->default(true);
            $table->integer('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonios');
    }
};
