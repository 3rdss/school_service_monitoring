<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PickupPoint extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'barangay_id',
        'route_model_id',
        'stop_order',
        'pickup_point_name',
        'pickup_point_description',
        'latitude',
        'longitude',
        'radius_meters',
        'distance_from_previous_meters',
        'duration_from_previous_seconds',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(RouteModel::class, 'route_model_id');
    }
}
