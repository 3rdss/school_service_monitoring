<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFeedbackDismissal extends Model
{
    protected $fillable = [
        'student_id',
        'student_feedback_id',
        'dismissed_status',
        'dismissed_feedback_updated_at',
        'dismissed_at',
    ];

    protected $casts = [
        'dismissed_feedback_updated_at' => 'datetime',
        'dismissed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feedback(): BelongsTo
    {
        return $this->belongsTo(StudentFeedback::class, 'student_feedback_id');
    }
}
