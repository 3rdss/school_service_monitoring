<?php

namespace App\Support;

final class PhilippineMobileNumber
{
    /**
     * Convert common Philippine mobile input formats to the stored 09XXXXXXXXX format.
     *
     * Accepts 09171234567, 0917 123 4567, 0917-123-4567, (0917) 123-4567,
     * +63 917 123 4567, and 639171234567. Any other value is returned without
     * separators so the existing `regex:/^09\d{9}$/` rule can reject it.
     */
    public static function normalize(mixed $value): ?string
    {
        $compact = preg_replace('/[\s().\/-]+/u', '', trim((string) $value));

        if ($compact === null || $compact === '') {
            return null;
        }

        if (preg_match('/^\+?63(9\d{9})$/', $compact, $matches) === 1) {
            return '0' . $matches[1];
        }

        return $compact;
    }
}
