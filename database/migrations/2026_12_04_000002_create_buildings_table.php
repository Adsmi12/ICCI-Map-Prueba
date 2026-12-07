<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('place_type_id')->constrained('place_types')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 20)->unique();
            $table->text('description')->nullable();

            // Contorno como [[lat, lng], ...] (orden de Leaflet, NO de GeoJSON).
            $table->json('polygon')->nullable();
            $table->decimal('center_lat', 10, 7)->nullable();
            $table->decimal('center_lng', 10, 7)->nullable();

            $table->boolean('has_interior')->default(false);
            $table->string('detail_level', 20)->default('basic'); // basic | full

            // Nodo del grafo exterior donde termina la ruta hacia este edificio.
            // La FK se agrega en otra migración porque `nodes` se crea después.
            $table->unsignedBigInteger('entrance_node_id')->nullable();

            $table->string('search_text')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buildings');
    }
};
