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
        Schema::table('sorteos', function (Blueprint $table) {
            // Renombrar columna cantidad_tickets_total a tickets_disponibles
            $table->renameColumn('cantidad_tickets_total', 'tickets_disponibles');

            // Agregar columna tickets_vendidos
            $table->integer('tickets_vendidos')->default(0)->after('tickets_disponibles');

            // Agregar columna imagen
            $table->string('imagen')->nullable()->after('descripcion');

            // Modificar enum de estado para incluir 'pendiente'
            DB::statement("ALTER TABLE sorteos MODIFY estado ENUM('pendiente', 'activo', 'proximo', 'cerrado', 'finalizado') DEFAULT 'pendiente'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sorteos', function (Blueprint $table) {
            $table->renameColumn('tickets_disponibles', 'cantidad_tickets_total');
            $table->dropColumn('tickets_vendidos');
            $table->dropColumn('imagen');
            DB::statement("ALTER TABLE sorteos MODIFY estado ENUM('activo', 'proximo', 'cerrado', 'finalizado') DEFAULT 'proximo'");
        });
    }
};
