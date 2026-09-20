<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangays', function (Blueprint $table): void {
            $table->string('business_permit_number')->nullable()->after('contact_number');
            $table->string('business_permit_issuing_lgu')->nullable()->after('business_permit_number');
            $table->date('business_permit_issue_date')->nullable()->after('business_permit_issuing_lgu');
            $table->date('business_permit_valid_from')->nullable()->after('business_permit_issue_date');
            $table->date('business_permit_expiry_date')->nullable()->after('business_permit_valid_from');
            $table->string('business_permit_status', 20)->nullable()->after('business_permit_expiry_date');
            $table->string('business_permit_document')->nullable()->after('business_permit_status');
        });
    }

    public function down(): void
    {
        Schema::table('barangays', function (Blueprint $table): void {
            $table->dropColumn([
                'business_permit_number',
                'business_permit_issuing_lgu',
                'business_permit_issue_date',
                'business_permit_valid_from',
                'business_permit_expiry_date',
                'business_permit_status',
                'business_permit_document',
            ]);
        });
    }
};
