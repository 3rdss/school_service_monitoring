<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentWaitingState extends Model
{
    protected $fillable = [
        'barangay_id',
        'student_id',
        'bus_id',
        'route_model_id',
        'pickup_point_id',
        'action_type',
        'driver_response',
        'requested_at',
        'driver_responded_at',
        'completed_at',
        'is_active',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'driver_responded_at' => 'datetime',
        'completed_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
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
        return $this->belongsTo(PickupPoint::class, 'pickup_point_id');
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }
}