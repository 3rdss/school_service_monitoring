<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Barangay extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'contact_number',
        'business_permit_number',
        'business_permit_issuing_lgu',
        'business_permit_issue_date',
        'business_permit_valid_from',
        'business_permit_expiry_date',
        'business_permit_status',
        'business_permit_document',
        'address',
        'psgc_region_code',
        'psgc_province_code',
        'psgc_city_municipality_code',
        'psgc_barangay_code',
        'is_active',
        'is_test',
        'overspeed_limit_kmh',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_test' => 'boolean',
        'overspeed_limit_kmh' => 'decimal:2',
        'business_permit_issue_date' => 'date',
        'business_permit_valid_from' => 'date',
        'business_permit_expiry_date' => 'date',
    ];

    public function scopeOfficial(Builder $query): Builder
    {
        return $query->where('is_test', false);
    }

    public function scopePubliclyRegistrable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_test', false);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
