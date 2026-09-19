<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('adds nullable structured name columns without changing the legacy name column', function () {
    expect(Schema::hasColumns('users', [
        'name',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
    ]))->toBeTrue();

    $user = User::factory()->create(['name' => 'Historical Name']);

    expect($user->first_name)->toBeNull()
        ->and($user->middle_name)->toBeNull()
        ->and($user->last_name)->toBeNull()
        ->and($user->suffix)->toBeNull()
        ->and($user->name)->toBe('Historical Name');
});

it('uses structured normal and formal displays without overriding the raw legacy name', function () {
    $user = User::factory()->create([
        'name' => 'Legacy Compatibility Name',
        'first_name' => 'Juan',
        'middle_name' => 'Santos',
        'last_name' => 'Dela Cruz',
        'suffix' => 'Jr.',
    ]);

    expect($user->name)->toBe('Legacy Compatibility Name')
        ->and($user->display_name)->toBe('Juan Santos Dela Cruz Jr.')
        ->and($user->formal_name)->toBe('Dela Cruz, Juan Santos Jr.')
        ->and($user->toArray())->toHaveKey('name', 'Legacy Compatibility Name')
        ->and($user->toArray())->not->toHaveKeys(['display_name', 'formal_name']);
});

it('falls back to the legacy name when structured fields are incomplete', function () {
    $legacyUser = User::factory()->create(['name' => 'Existing Historical Account']);
    $incompleteUser = User::factory()->create([
        'name' => 'Incomplete Structured Account',
        'first_name' => 'Ana',
        'last_name' => null,
    ]);

    expect($legacyUser->display_name)->toBe('Existing Historical Account')
        ->and($legacyUser->formal_name)->toBe('Existing Historical Account')
        ->and($incompleteUser->display_name)->toBe('Incomplete Structured Account')
        ->and($incompleteUser->formal_name)->toBe('Incomplete Structured Account');
});

it('can roll the structured name columns down and back up without touching legacy names', function () {
    $user = User::factory()->create(['name' => 'Rollback Safe Account']);
    $migration = require database_path('migrations/2026_09_17_000001_add_structured_name_fields_to_users_table.php');

    $migration->down();

    expect(Schema::hasColumn('users', 'name'))->toBeTrue()
        ->and(Schema::hasColumn('users', 'first_name'))->toBeFalse()
        ->and(User::query()->findOrFail($user->id)->name)->toBe('Rollback Safe Account');

    $migration->up();

    expect(Schema::hasColumns('users', ['first_name', 'middle_name', 'last_name', 'suffix']))->toBeTrue()
        ->and(User::query()->findOrFail($user->id)->name)->toBe('Rollback Safe Account');
});
