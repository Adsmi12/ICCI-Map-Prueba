<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** buildings.entrance_node_id -> nodes.id, ahora que `nodes` existe. */
    public function up(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->foreign('entrance_node_id')->references('id')->on('nodes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('buildings', function (Blueprint $table) {
            $table->dropForeign(['entrance_node_id']);
        });
    }
};
