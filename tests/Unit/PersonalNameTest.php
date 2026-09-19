<?php

use App\Support\PersonalName;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

it('composes normal and formal names in the canonical order', function () {
    $name = PersonalName::from('Juan', 'Santos', 'Dela Cruz', 'Jr.');

    expect($name->normal())->toBe('Juan Santos Dela Cruz Jr.')
        ->and($name->formal())->toBe('Dela Cruz, Juan Santos Jr.');
});

it('keeps optional middle name and suffix out of composed names when blank', function () {
    $name = PersonalName::from('Ana', '   ', 'De la Peña', null);

    expect($name->middleName)->toBeNull()
        ->and($name->suffix)->toBeNull()
        ->and($name->normal())->toBe('Ana De la Peña')
        ->and($name->formal())->toBe('De la Peña, Ana');
});

it('collapses surrounding and repeated whitespace without changing capitalization', function () {
    $name = PersonalName::from('  Mary   Jane ', ' van   Buren ', ' McDonald ', ' III ');

    expect($name->firstName)->toBe('Mary Jane')
        ->and($name->middleName)->toBe('van Buren')
        ->and($name->lastName)->toBe('McDonald')
        ->and($name->normal())->toBe('Mary Jane van Buren McDonald III');
});

it('accepts unicode letters spaces hyphens apostrophes curly apostrophes and periods', function (array $input) {
    $validator = Validator::make($input, PersonalName::validationRules());

    expect($validator->passes())->toBeTrue();
})->with([
    'multi-word surname' => [[
        'first_name' => 'Juan', 'middle_name' => null, 'last_name' => 'Dela Cruz', 'suffix' => 'Jr.',
    ]],
    'hyphen and straight apostrophe' => [[
        'first_name' => 'Anne-Marie', 'middle_name' => null, 'last_name' => "O'Neill", 'suffix' => null,
    ]],
    'unicode and curly apostrophe' => [[
        'first_name' => 'José', 'middle_name' => 'María', 'last_name' => 'O’Connor', 'suffix' => null,
    ]],
    'periods' => [[
        'first_name' => 'J.P.', 'middle_name' => 'S.', 'last_name' => 'Reyes', 'suffix' => 'Sr.',
    ]],
]);

it('requires first and last names while allowing optional components', function () {
    $missingRequired = Validator::make([
        'first_name' => '', 'middle_name' => null, 'last_name' => '', 'suffix' => null,
    ], PersonalName::validationRules());

    $onlyRequired = Validator::make([
        'first_name' => 'Lia', 'last_name' => 'Santos',
    ], PersonalName::validationRules());

    expect($missingRequired->errors()->has('first_name'))->toBeTrue()
        ->and($missingRequired->errors()->has('last_name'))->toBeTrue()
        ->and($onlyRequired->passes())->toBeTrue();
});

it('rejects digits symbols markup and punctuation-only components', function (string $field, string $value) {
    $input = [
        'first_name' => 'Juan',
        'middle_name' => null,
        'last_name' => 'Dela Cruz',
        'suffix' => null,
    ];
    $input[$field] = $value;

    expect(Validator::make($input, PersonalName::validationRules())->fails())->toBeTrue();
})->with([
    ['first_name', 'Juan2'],
    ['last_name', '<b>Cruz</b>'],
    ['middle_name', '---'],
    ['suffix', '@@@'],
]);
