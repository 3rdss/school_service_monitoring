<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentWaitingStateMessage extends Model
{
    protected $fillable = [
        'student_waiting_state_id',
        'sender_user_id',
        'sender_role',
        'message',
        'sent_at',
        'read_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public function waitingState(): BelongsTo
    {
        return $this->belongsTo(StudentWaitingState::class, 'student_waiting_state_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}
