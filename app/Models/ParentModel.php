<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentModel extends Model
{
    use SoftDeletes;

    protected $table = 'parents';

    protected $fillable = [
        'user_id',
        'barangay_id',
        'full_name',
        'email',
        'contact_number',
        'student_id_number',
        'relationship',
        'proof_document',
        'status',
        'is_approved',
        'rejection_reason',
    ];

    protected $casts = [
        'is_approved' => 'boolean',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /** A pending registration stays hidden from the Company until the registrant confirms their email. */
    public function scopeVisibleToCompany(Builder $query): Builder
    {
        return $query->where(fn (Builder $visible) => $visible
            ->where('status', '!=', 'pending')
            ->orWhereDoesntHave('user', fn (Builder $user) => $user->whereNull('email_verified_at')));
    }

    public function isAwaitingEmailConfirmation(): bool
    {
        return $this->status === 'pending' && $this->user !== null && !$this->user->hasVerifiedEmail();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}