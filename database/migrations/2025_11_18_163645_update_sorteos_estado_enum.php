<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modificar el ENUM para incluir 'pendiente' y 'cancelado'
        DB::statement("ALTER TABLE sorteos MODIFY COLUMN estado ENUM('pendiente', 'activo', 'proximo', 'cerrado', 'finalizado', 'cancelado') DEFAULT 'pendiente'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revertir al ENUM original
        DB::statement("ALTER TABLE sorteos MODIFY COLUMN estado ENUM('activo', 'proximo', 'cerrado', 'finalizado') DEFAULT 'proximo'");
    }
};
