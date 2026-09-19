<?php

namespace App\Support;

final class PersonalName
{
    private const COMPONENT_PATTERN = "/^(?=.*[\\p{L}\\p{M}])[\\p{L}\\p{M} .'\\x{2019}-]+$/u";

    public function __construct(
        public readonly string $firstName,
        public readonly ?string $middleName,
        public readonly string $lastName,
        public readonly ?string $suffix,
    ) {}

    public static function from(
        string $firstName,
        ?string $middleName,
        string $lastName,
        ?string $suffix,
    ): self {
        return new self(
            self::normalizeRequired($firstName),
            self::normalizeOptional($middleName),
            self::normalizeRequired($lastName),
            self::normalizeOptional($suffix),
        );
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function validationRules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100', 'regex:' . self::COMPONENT_PATTERN],
            'middle_name' => ['nullable', 'string', 'max:100', 'regex:' . self::COMPONENT_PATTERN],
            'last_name' => ['required', 'string', 'max:100', 'regex:' . self::COMPONENT_PATTERN],
            'suffix' => ['nullable', 'string', 'max:30', 'regex:' . self::COMPONENT_PATTERN],
        ];
    }

    public static function normalizeInput(?string $value): ?string
    {
        return self::normalizeOptional($value);
    }

    public function normal(): string
    {
        return implode(' ', array_filter([
            $this->firstName,
            $this->middleName,
            $this->lastName,
            $this->suffix,
        ], fn (?string $part): bool => $part !== null && $part !== ''));
    }

    public function formal(): string
    {
        $givenNames = implode(' ', array_filter([
            $this->firstName,
            $this->middleName,
        ], fn (?string $part): bool => $part !== null && $part !== ''));

        $remainder = implode(' ', array_filter([
            $givenNames,
            $this->suffix,
        ], fn (?string $part): bool => $part !== null && $part !== ''));

        return $this->lastName . ', ' . $remainder;
    }

    private static function normalizeRequired(string $value): string
    {
        return self::collapseWhitespace($value);
    }

    private static function normalizeOptional(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = self::collapseWhitespace($value);

        return $normalized === '' ? null : $normalized;
    }

    private static function collapseWhitespace(string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
    }
}
