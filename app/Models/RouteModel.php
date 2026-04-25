<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RouteModel extends Model
{
    use SoftDeletes;

    protected $table = 'route_models';

    protected $fillable = [
        'barangay_id',
        'route_name',
        'route_description',
        'start_latitude',
        'start_longitude',
        'end_latitude',
        'end_longitude',
        'route_polyline',
    ];

    public function hasCompleteCoordinates(): bool
    {
        return !is_null($this->start_latitude) &&
            !is_null($this->start_longitude) &&
            !is_null($this->end_latitude) &&
            !is_null($this->end_longitude);
    }

    public function hasSavedRoutePolyline(): bool
    {
        return is_string($this->route_polyline) && trim($this->route_polyline) !== '';
    }

    public function routePathStatus(): string
    {
        if ($this->hasSavedRoutePolyline()) {
            return 'road_following_ready';
        }

        if ($this->hasCompleteCoordinates()) {
            return 'straight_fallback_only';
        }

        return 'missing_coordinates';
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }
}
