<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('privacy_terms_accepted_at')->nullable()->after('remember_token');
            $table->string('privacy_terms_version')->nullable()->after('privacy_terms_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'privacy_terms_accepted_at',
                'privacy_terms_version',
            ]);
        });
    }
};
