<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nodos del grafo peatonal EXTERIOR: esquinas, cruces, hitos y la puerta
     * de entrada de cada edificio (buildings.entrance_node_id).
     *
     * El interior de los edificios NO se modela como grafo, porque sería
     * inexacto: se muestra con un plano en la ficha de cada piso.
     */
    public function up(): void
    {
        Schema::create('nodes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();      // N01, N02... (clave del importador)
            $table->string('name');                    // "Puerta principal DICI"
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('type', 20)->default('punto');
            $table->boolean('is_reference')->default(false); // punto reconocible ("Estoy en...")
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nodes');
    }
};
