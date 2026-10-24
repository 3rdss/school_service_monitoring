<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Lets account forms warn about a taken email while the user types. Each scope checks exactly the
 * tables of that form's own unique rules, so it answers what Save would answer and reveals nothing more.
 */
class EmailAvailabilityController extends Controller
{
    private const SCOPE_TABLES = [
        'account' => ['users'],
        'driver' => ['users', 'drivers'],
        'student' => ['users', 'students'],
        'parent' => ['users', 'parents'],
        'reviewer' => ['users', 'students', 'parents'],
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'scope' => ['required', 'string', Rule::in(array_keys(self::SCOPE_TABLES))],
        ]);

        $email = mb_strtolower(trim($validated['email']));

        // Like the unique rules, archived (soft-deleted) rows still count as taken.
        $taken = collect(self::SCOPE_TABLES[$validated['scope']])
            ->contains(fn (string $table) => DB::table($table)->where('email', $email)->exists());

        return response()->json(['available' => !$taken]);
    }
}
