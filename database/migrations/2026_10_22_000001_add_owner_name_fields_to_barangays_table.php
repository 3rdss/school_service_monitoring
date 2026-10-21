<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('barangays', function (Blueprint $table): void {
            $table->string('owner_first_name', 100)->nullable()->after('name');
            $table->string('owner_middle_name', 100)->nullable()->after('owner_first_name');
            $table->string('owner_last_name', 100)->nullable()->after('owner_middle_name');
            $table->string('owner_suffix', 30)->nullable()->after('owner_last_name');
        });
    }

    public function down(): void
    {
        Schema::table('barangays', function (Blueprint $table): void {
            $table->dropColumn([
                'owner_first_name',
                'owner_middle_name',
                'owner_last_name',
                'owner_suffix',
            ]);
        });
    }
};
