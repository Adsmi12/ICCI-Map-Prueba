<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });

        DB::statement(
            'ALTER TABLE `schedules` ADD CONSTRAINT `chk_schedules_one_owner` '
            .'CHECK ((`building_id` IS NOT NULL) + (`room_id` IS NOT NULL) = 1)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
