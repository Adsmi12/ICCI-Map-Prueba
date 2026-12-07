<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tramos del grafo. Se guardan una vez y se recorren en ambos sentidos. */
    public function up(): void
    {
        Schema::create('edges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('node_a_id')->constrained('nodes')->cascadeOnDelete();
            $table->foreignId('node_b_id')->constrained('nodes')->cascadeOnDelete();
            $table->decimal('distance', 8, 2);                  // metros
            $table->string('type', 20)->default('vereda');      // vereda|pasillo|escalera|ascensor|rampa
            $table->boolean('is_active')->default(true);        // HU-14: bloquear tramo
            $table->boolean('is_accessible')->default(true);    // HU-09: ruta sin escaleras
            $table->timestamps();

            $table->unique(['node_a_id', 'node_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edges');
    }
};
