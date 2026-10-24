<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use SoftDeletes;

    public const EDUCATION_LEVELS = [
        'college' => 'College',
        'high_school' => 'High School',
    ];

    public const YEAR_LEVELS = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year', '6th Year'];

    public const GRADE_LEVELS = ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12'];

    public const SENIOR_HIGH_GRADE_LEVELS = ['Grade 11', 'Grade 12'];

    public const SHS_STRANDS = ['STEM', 'ABM', 'HUMSS', 'GAS', 'TVL', 'Arts and Design', 'Sports'];

    protected $fillable = [
        'user_id',
        'barangay_id',
        'student_id_number',
        'course',
        'year_level',
        'education_level',
        'grade_level',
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

    public function isHighSchool(): bool
    {
        return $this->education_level === 'high_school';
    }

    /** Grade 7-10 as "Grade 9"; Grade 11-12 as "Grade 11 - STEM". */
    public static function composeGradeLevel(string $gradeLevel, ?string $strand): string
    {
        return in_array($gradeLevel, self::SENIOR_HIGH_GRADE_LEVELS, true) && filled($strand)
            ? "{$gradeLevel} - {$strand}"
            : $gradeLevel;
    }

    /**
     * @return array{grade: ?string, strand: ?string}
     */
    public function gradeLevelParts(): array
    {
        if (blank($this->grade_level)) {
            return ['grade' => null, 'strand' => null];
        }

        [$grade, $strand] = array_pad(explode(' - ', $this->grade_level, 2), 2, null);

        return ['grade' => $grade, 'strand' => $strand];
    }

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

    public function selectedBus(): BelongsTo
    {
        return $this->belongsTo(Bus::class, 'selected_bus_id');
    }

    public function reusableQrCredential(): HasOne
    {
        return $this->hasOne(StudentReusableQrCredential::class);
    }
}
