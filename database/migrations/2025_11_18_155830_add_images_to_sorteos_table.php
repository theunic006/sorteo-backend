<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sorteos', function (Blueprint $table) {
            $table->string('imagen_card')->nullable()->after('imagen');
            $table->string('imagen_slider')->nullable()->after('imagen_card');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sorteos', function (Blueprint $table) {
            $table->dropColumn(['imagen_card', 'imagen_slider']);
        });
    }
};
