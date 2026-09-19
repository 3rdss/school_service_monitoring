<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoardingLog extends Model
{
    protected $fillable = [
        'barangay_id',
        'student_id',
        'driver_id',
        'bus_id',
        'trip_id',
        'route_model_id',
        'pickup_point_id',
        'boarded_at',
        'boarding_status',
        'scan_source',
    ];

    protected $casts = [
        'boarded_at' => 'datetime',
    ];

    public function getScanSourceLabelAttribute(): string
    {
        return match (strtolower((string) $this->scan_source)) {
            'qr_reusable' => 'Reusable QR',
            'qr' => 'Dynamic QR',
            'manual' => 'Manual Confirmation',
            default => 'Other',
        };
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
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

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
