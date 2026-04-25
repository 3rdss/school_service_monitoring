<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('route_models', function (Blueprint $table) {
            $table->longText('route_polyline')->nullable()->after('end_longitude');
        });
    }

    public function down(): void
    {
        Schema::table('route_models', function (Blueprint $table) {
            $table->dropColumn('route_polyline');
        });
    }
};
