<?php

namespace App\Support;

final class StudentIdNumber
{
    /** 4-30 letters, numbers, and hyphens with at least one number, after uppercase normalization. */
    public const RULE = 'regex:/^(?=.*\d)[A-Z0-9-]{4,30}$/';

    public const MESSAGE = 'Student ID number must be 4 to 30 characters using letters, numbers, and hyphens, with at least one number.';

    public static function normalize(mixed $value): ?string
    {
        $normalized = mb_strtoupper(trim((string) $value));

        return $normalized === '' ? null : $normalized;
    }
}
