<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OverspeedEvent extends Model
{
    public const SPEED_LIMIT_KMH = 40.00;
    public const COOLDOWN_SECONDS = 120;
    public const MAX_LOCATION_ACCURACY_METERS = 50.00;
    public const REQUIRED_CONSECUTIVE_SAMPLES = 2;
    public const CONFIRMATION_WINDOW_SECONDS = 30;

    protected $fillable = [
        'barangay_id',
        'driver_id',
        'bus_id',
        'trip_id',
        'route_model_id',
        'detected_speed_kmh',
        'speed_limit_kmh',
        'latitude',
        'longitude',
        'detected_at',
    ];

    protected $casts = [
        'detected_speed_kmh' => 'decimal:2',
        'speed_limit_kmh' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'detected_at' => 'datetime',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function bus(): BelongsTo
    {
        return $this->belongsTo(Bus::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(RouteModel::class, 'route_model_id');
    }
}
