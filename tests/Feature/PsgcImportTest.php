<?php

use App\Models\PsgcDatasetVersion;
use App\Models\PsgcPlace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('has additive PSGC schema and nullable Company compatibility columns', function () {
    expect(Schema::hasColumns('psgc_places', ['code', 'name', 'geographic_level', 'parent_code', 'dataset_version_id', 'is_active']))->toBeTrue()
        ->and(Schema::hasColumns('psgc_dataset_versions', ['version', 'as_of_date', 'source_url', 'source_sha256', 'record_count']))->toBeTrue()
        ->and(Schema::hasColumns('barangays', ['psgc_region_code', 'psgc_province_code', 'psgc_city_municipality_code', 'psgc_barangay_code']))->toBeTrue();
});

it('imports the official normalized snapshot idempotently with hierarchy integrity', function () {
    expect(Artisan::call('psgc:import'))->toBe(0)
        ->and(PsgcPlace::count())->toBe(43766)
        ->and(PsgcPlace::where('geographic_level', 'region')->count())->toBe(18)
        ->and(PsgcPlace::where('geographic_level', 'province')->count())->toBe(82)
        ->and(PsgcPlace::where('geographic_level', 'city')->count())->toBe(149)
        ->and(PsgcPlace::where('geographic_level', 'municipality')->count())->toBe(1493)
        ->and(PsgcPlace::where('geographic_level', 'submunicipality')->count())->toBe(14)
        ->and(PsgcPlace::where('geographic_level', 'barangay')->count())->toBe(42010)
        ->and(PsgcPlace::distinct('code')->count('code'))->toBe(43766);

    expect(PsgcPlace::whereNotNull('parent_code')->whereDoesntHave('parent')->count())->toBe(0);
    expect(Artisan::call('psgc:import'))->toBe(0)
        ->and(PsgcPlace::count())->toBe(43766)
        ->and(PsgcDatasetVersion::count())->toBe(1)
        ->and(PsgcDatasetVersion::first()->record_count)->toBe(43766);

    expect(PsgcPlace::find('1380601001')->parent_code)->toBe('1380601000')
        ->and(PsgcPlace::find('0990101000')->parent_code)->toBe('0900000000');
});
