<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psgc_dataset_versions', function (Blueprint $table) {
            $table->id();
            $table->string('version', 32)->unique();
            $table->date('as_of_date');
            $table->string('source_url', 500);
            $table->char('source_sha256', 64);
            $table->unsignedInteger('record_count');
            $table->timestamp('imported_at');
            $table->timestamps();
        });

        Schema::create('psgc_places', function (Blueprint $table) {
            $table->char('code', 10)->primary();
            $table->string('name');
            $table->string('geographic_level', 24)->index();
            $table->char('parent_code', 10)->nullable()->index();
            $table->string('city_class', 8)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('dataset_version_id')->constrained('psgc_dataset_versions')->restrictOnDelete();
            $table->timestamps();

            $table->foreign('parent_code')->references('code')->on('psgc_places')->restrictOnDelete();
            $table->index(['parent_code', 'geographic_level', 'is_active'], 'psgc_places_parent_level_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psgc_places');
        Schema::dropIfExists('psgc_dataset_versions');
    }
};
