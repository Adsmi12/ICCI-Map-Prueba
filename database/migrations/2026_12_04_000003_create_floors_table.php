<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pisos de un edificio. Convención: planta baja = piso 1.
     * El interior se muestra con un PLANO (imagen o SVG), no con un grafo.
     */
    public function up(): void
    {
        Schema::create('floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnDelete();
            $table->smallInteger('number');
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('plan_path')->nullable(); // plano del piso: salas y escaleras dibujadas
            $table->timestamps();

            $table->unique(['building_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('floors');
    }
};
