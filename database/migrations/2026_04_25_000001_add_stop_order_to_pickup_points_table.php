<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->unsignedInteger('stop_order')->default(0)->after('route_model_id');
            $table->index(['route_model_id', 'stop_order']);
        });
    }

    public function down(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->dropIndex(['route_model_id', 'stop_order']);
            $table->dropColumn('stop_order');
        });
    }
};
