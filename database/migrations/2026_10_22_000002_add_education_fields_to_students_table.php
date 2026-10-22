<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            // Null on existing rows means a legacy College registration (Course + Year Level).
            $table->string('education_level', 20)->nullable()->after('year_level');
            $table->string('grade_level', 50)->nullable()->after('education_level');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table): void {
            $table->dropColumn(['education_level', 'grade_level']);
        });
    }
};
