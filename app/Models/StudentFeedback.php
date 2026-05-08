<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentFeedback extends Model
{
    use SoftDeletes;

    protected $table = 'student_feedback';

    protected $fillable = [
        'barangay_id',
        'student_id',
        'category',
        'subject',
        'message',
        'status',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function dismissals(): HasMany
    {
        return $this->hasMany(StudentFeedbackDismissal::class, 'student_feedback_id');
    }
}
