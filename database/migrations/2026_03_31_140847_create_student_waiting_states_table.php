<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_waiting_states', function (Blueprint $table) {
            $table->id();

            $table->foreignId('barangay_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bus_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_model_id')->constrained('route_models')->cascadeOnDelete();
            $table->foreignId('pickup_point_id')->constrained('pickup_points')->cascadeOnDelete();

            $table->enum('action_type', ['wait_request', 'im_here']);
            $table->enum('driver_response', ['wait_5_minutes', 'wait_10_minutes', 'cannot_wait'])->nullable();

            $table->timestamp('requested_at')->nullable();
            $table->timestamp('driver_responded_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique('student_id', 'student_waiting_states_student_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_waiting_states');
    }
};