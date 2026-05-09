<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Schedule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'barangay_id',
        'route_model_id',
        'schedule_name',
        'trip_direction',
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday',
        'departure_time',
        'arrival_time',
        'notes',
    ];

    protected $casts = [
        'monday' => 'boolean',
        'tuesday' => 'boolean',
        'wednesday' => 'boolean',
        'thursday' => 'boolean',
        'friday' => 'boolean',
        'saturday' => 'boolean',
        'sunday' => 'boolean',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(RouteModel::class, 'route_model_id');
    }

    public function activeDaysText(): string
    {
        $days = [];

        if ($this->monday) $days[] = 'Mon';
        if ($this->tuesday) $days[] = 'Tue';
        if ($this->wednesday) $days[] = 'Wed';
        if ($this->thursday) $days[] = 'Thu';
        if ($this->friday) $days[] = 'Fri';
        if ($this->saturday) $days[] = 'Sat';
        if ($this->sunday) $days[] = 'Sun';

        return empty($days) ? '—' : implode(', ', $days);
    }

    public function tripDirectionLabel(): string
    {
        return match ($this->trip_direction) {
            'outbound' => 'Morning - Barangay Pickup to School',
            'return' => 'Afternoon - School to Barangay',
            default => 'Not specified',
        };
    }
}
