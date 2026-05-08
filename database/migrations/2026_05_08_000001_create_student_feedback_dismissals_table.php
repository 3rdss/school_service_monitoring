<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_feedback_dismissals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('student_feedback_id')->constrained('student_feedback')->cascadeOnDelete();
            $table->string('dismissed_status', 50);
            $table->timestamp('dismissed_feedback_updated_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'student_feedback_id'], 'student_feedback_dismissals_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_feedback_dismissals');
    }
};
