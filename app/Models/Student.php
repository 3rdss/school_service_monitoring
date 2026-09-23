<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'barangay_id',
        'student_id_number',
        'course',
        'year_level',
        'full_name',
        'email',
        'contact_number',
        'student_id_photo',
        'status',
        'is_approved',
        'rejection_reason',
        'selected_bus_id',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function selectedBus(): BelongsTo
    {
        return $this->belongsTo(Bus::class, 'selected_bus_id');
    }

    public function reusableQrCredential(): HasOne
    {
        return $this->hasOne(StudentReusableQrCredential::class);
    }
}
