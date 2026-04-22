<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barangay extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'contact_number',
        'address',
        'is_active',
        'overspeed_limit_kmh',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'overspeed_limit_kmh' => 'decimal:2',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
