<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('floor_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('thumbnail_path')->nullable();
            $table->string('original_name')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        DB::statement(
            'ALTER TABLE `photos` ADD CONSTRAINT `chk_photos_one_owner` '
            .'CHECK ((`building_id` IS NOT NULL) + (`floor_id` IS NOT NULL) + (`room_id` IS NOT NULL) = 1)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
