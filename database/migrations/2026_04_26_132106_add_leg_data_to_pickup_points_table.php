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
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->integer('distance_from_previous_meters')->nullable()->after('longitude');
            $table->integer('duration_from_previous_seconds')->nullable()->after('distance_from_previous_meters');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->dropColumn(['distance_from_previous_meters', 'duration_from_previous_seconds']);
        });
    }
};
