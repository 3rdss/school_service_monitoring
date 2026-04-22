<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overspeed_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barangay_id')->constrained('barangays')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->foreignId('bus_id')->constrained('buses')->cascadeOnDelete();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->foreignId('route_model_id')->nullable()->constrained('route_models')->nullOnDelete();
            $table->decimal('detected_speed_kmh', 8, 2);
            $table->decimal('speed_limit_kmh', 8, 2);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamp('detected_at');
            $table->timestamps();

            $table->index(['barangay_id', 'detected_at']);
            $table->index(['trip_id', 'detected_at']);
            $table->index(['driver_id', 'detected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overspeed_events');
    }
};
