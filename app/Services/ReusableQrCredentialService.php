<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentReusableQrCredential;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ReusableQrCredentialService
{
    public function activeFor(Student $student): ?StudentReusableQrCredential
    {
        return StudentReusableQrCredential::where('student_id', $student->id)
            ->whereNull('revoked_at')
            ->first();
    }

    public function generate(Student $student, bool $replace = false): StudentReusableQrCredential
    {
        return DB::transaction(function () use ($student, $replace): StudentReusableQrCredential {
            Student::whereKey($student->id)->lockForUpdate()->firstOrFail();

            $credential = StudentReusableQrCredential::where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($credential && $credential->revoked_at === null && ! $replace) {
                return $credential;
            }

            $token = bin2hex(random_bytes(32));
            $values = [
                'barangay_id' => $student->barangay_id,
                'token_hash' => StudentReusableQrCredential::hashToken($token),
                'encrypted_token' => Crypt::encryptString($token),
                'revoked_at' => null,
            ];

            if ($credential) {
                $credential->update($values);

                return $credential->fresh();
            }

            return StudentReusableQrCredential::create($values + [
                'student_id' => $student->id,
            ]);
        }, 3);
    }

    public function payload(?StudentReusableQrCredential $credential): ?array
    {
        if (! $credential || $credential->revoked_at !== null) {
            return null;
        }

        return [
            'id' => $credential->id,
            'token' => $credential->token(),
            'is_active' => true,
            'generated_at' => $credential->updated_at?->toIso8601String(),
        ];
    }
}
