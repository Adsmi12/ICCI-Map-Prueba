<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('node_a_id')->constrained('nodes')->cascadeOnDelete();
            $table->foreignId('node_b_id')->constrained('nodes')->cascadeOnDelete();
            $table->decimal('distance', 10, 2)->default(0);
            $table->string('type')->default('walkway');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_accessible')->default(true)->index();
            $table->timestamps();

            $table->unique(['node_a_id', 'node_b_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edges');
    }
};
