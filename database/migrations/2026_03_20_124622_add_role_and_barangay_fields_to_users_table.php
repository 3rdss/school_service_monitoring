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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('student')->after('email');
            $table->unsignedBigInteger('barangay_id')->nullable()->after('role');
            $table->string('contact_number')->nullable()->after('barangay_id');
            $table->string('approval_status')->default('pending')->after('contact_number');
            $table->boolean('is_approved')->default(false)->after('approval_status');
            $table->softDeletes();

            $table->foreign('barangay_id')->references('id')->on('barangays')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['barangay_id']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'role',
                'barangay_id',
                'contact_number',
                'approval_status',
                'is_approved',
            ]);
        });
    }
};
