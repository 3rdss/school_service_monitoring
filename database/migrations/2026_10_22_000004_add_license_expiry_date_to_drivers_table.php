<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table): void {
            // Nullable: Drivers recorded before panel Step G have no expiry until their next license update.
            $table->date('license_expiry_date')->nullable()->after('license_document');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table): void {
            $table->dropColumn('license_expiry_date');
        });
    }
};
