<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Barangay;
use App\Notifications\ResetPasswordNotification;
use App\Support\PersonalName;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'email',
        'password',
        'role',
        'barangay_id',
        'contact_number',
        'approval_status',
        'is_approved',
        'is_active',
        'privacy_terms_accepted_at',
        'privacy_terms_version',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_approved' => 'boolean',
            'is_active' => 'boolean',
            'privacy_terms_accepted_at' => 'datetime',
        ];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function driver(): HasOne
    {
        return $this->hasOne(Driver::class);
    }

    public function hasAcceptedCurrentPrivacyTerms(): bool
    {
        return $this->privacy_terms_accepted_at !== null
            && $this->privacy_terms_version === config('privacy.terms_version');
    }

    public function personalName(): ?PersonalName
    {
        if (!$this->first_name || !$this->last_name) {
            return null;
        }

        return PersonalName::from(
            $this->first_name,
            $this->middle_name,
            $this->last_name,
            $this->suffix,
        );
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->personalName()?->normal() ?? $this->name;
    }

    public function getFormalNameAttribute(): string
    {
        return $this->personalName()?->formal() ?? $this->name;
    }

    /**
     * Override the password reset notification to use our branded email template.
     * Token generation, URL building, and expiry behavior are handled by the framework.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function mobilePrivacyTermsPayload(): array
    {
        return [
            'accepted' => $this->hasAcceptedCurrentPrivacyTerms(),
            'current_version' => config('privacy.terms_version'),
            'accepted_version' => $this->privacy_terms_version,
            'accepted_at' => $this->privacy_terms_accepted_at?->toIso8601String(),
        ];
    }
}
