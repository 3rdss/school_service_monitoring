<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangays', function (Blueprint $table) {
            $table->char('psgc_region_code', 10)->nullable()->after('address');
            $table->char('psgc_province_code', 10)->nullable()->after('psgc_region_code');
            $table->char('psgc_city_municipality_code', 10)->nullable()->after('psgc_province_code');
            $table->char('psgc_barangay_code', 10)->nullable()->after('psgc_city_municipality_code');

            $table->foreign('psgc_region_code')->references('code')->on('psgc_places')->restrictOnDelete();
            $table->foreign('psgc_province_code')->references('code')->on('psgc_places')->restrictOnDelete();
            $table->foreign('psgc_city_municipality_code')->references('code')->on('psgc_places')->restrictOnDelete();
            $table->foreign('psgc_barangay_code')->references('code')->on('psgc_places')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('barangays', function (Blueprint $table) {
            $table->dropForeign(['psgc_region_code']);
            $table->dropForeign(['psgc_province_code']);
            $table->dropForeign(['psgc_city_municipality_code']);
            $table->dropForeign(['psgc_barangay_code']);
            $table->dropColumn([
                'psgc_region_code',
                'psgc_province_code',
                'psgc_city_municipality_code',
                'psgc_barangay_code',
            ]);
        });
    }
};
