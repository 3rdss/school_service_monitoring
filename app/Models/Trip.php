<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    protected $fillable = [
        'barangay_id',
        'driver_id',
        'bus_id',
        'route_model_id',
        'trip_status',
        'trip_direction',
        'started_at',
        'last_location_at',
        'ended_at',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'last_location_at' => 'datetime',
        'ended_at' => 'datetime',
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

    public function route(): BelongsTo
    {
        return $this->belongsTo(RouteModel::class, 'route_model_id');
    }

    public function boardingLogs(): HasMany
    {
        return $this->hasMany(BoardingLog::class);
    }

    public function overspeedEvents(): HasMany
    {
        return $this->hasMany(OverspeedEvent::class);
    }
}
