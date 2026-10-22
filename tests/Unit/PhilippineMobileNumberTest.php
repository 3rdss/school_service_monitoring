<?php

use App\Support\PhilippineMobileNumber;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

it('normalizes approved Philippine mobile input formats to 09XXXXXXXXX', function (string $input) {
    expect(PhilippineMobileNumber::normalize($input))->toBe('09171234567');
})->with([
    'stored format' => '09171234567',
    'spaces' => ' 0917 123 4567 ',
    'dashes' => '0917-123-4567',
    'dots' => '0917.123.4567',
    'parentheses' => '(0917) 123-4567',
    'plus country code' => '+63 917 123 4567',
    'plus country code compact' => '+639171234567',
    'country code without plus' => '639171234567',
    'country code with dashes' => '+63-917-123-4567',
]);

it('returns null for blank contact input', function (mixed $input) {
    expect(PhilippineMobileNumber::normalize($input))->toBeNull();
})->with([null, '', '   ']);

it('leaves non-mobile values for the existing 09 rule to reject', function (string $input) {
    $normalized = PhilippineMobileNumber::normalize($input);

    expect(Validator::make(['contact_number' => $normalized], ['contact_number' => ['required', 'regex:/^09\d{9}$/']])->fails())
        ->toBeTrue();
})->with([
    'landline' => '0451234567',
    'too short' => '0917123456',
    'too long' => '091712345678',
    'letters' => '0917abc4567',
    'foreign country code' => '+1 917 123 4567',
    'country code landline' => '+63 45 123 4567',
    'country code too long' => '+63 917 123 45678',
    'double zero prefix' => '0063 917 123 4567',
]);
