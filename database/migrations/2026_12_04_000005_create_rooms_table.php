<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Salas y oficinas. No tienen nodo del grafo: se ubican sobre el plano
     * de su piso con plan_x / plan_y (porcentaje del ancho y del alto).
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            // restrict: no se puede borrar un piso con salas (HU-11 CA3).
            $table->foreignId('floor_id')->constrained('floors')->restrictOnDelete();
            $table->foreignId('place_type_id')->constrained('place_types')->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('textual_location')->nullable(); // "al fondo, junto a la escalera"
            $table->decimal('plan_x', 5, 2)->nullable();    // posición en el plano, 0 a 100
            $table->decimal('plan_y', 5, 2)->nullable();
            $table->string('search_text')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
