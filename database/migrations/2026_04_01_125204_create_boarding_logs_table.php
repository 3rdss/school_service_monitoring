<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boarding_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barangay_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_model_id')->nullable()->constrained('route_models')->nullOnDelete();
            $table->foreignId('pickup_point_id')->nullable()->constrained('pickup_points')->nullOnDelete();

            $table->timestamp('boarded_at');
            $table->string('boarding_status')->default('boarded');
            $table->string('scan_source')->default('manual_groundwork');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boarding_logs');
    }
};