<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class StudentReusableQrCredential extends Model
{
    protected $fillable = [
        'barangay_id',
        'student_id',
        'token_hash',
        'encrypted_token',
        'revoked_at',
    ];

    protected $casts = [
        'revoked_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function token(): string
    {
        return Crypt::decryptString($this->encrypted_token);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
