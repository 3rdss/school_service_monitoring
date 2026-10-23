<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use App\Support\AccountEmailVerification;
use App\Support\PersonalName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'student' => $user->role === 'student'
                ? Student::where('user_id', $user->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->first()
                : null,
            'driver' => $user->role === 'driver'
                ? Driver::where('user_id', $user->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->first()
                : null,
            'parent' => $user->role === 'parent'
                ? ParentModel::where('user_id', $user->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->first()
                : null,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $personalName = PersonalName::from(
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'],
            $validated['suffix'] ?? null,
        );
        $fullName = $personalName->normal();
        $emailChanged = $validated['email'] !== $user->email;

        DB::transaction(function () use ($user, $validated, $fullName): void {
            $user->fill([
                'first_name' => $validated['first_name'],
                'middle_name' => $validated['middle_name'] ?? null,
                'last_name' => $validated['last_name'],
                'suffix' => $validated['suffix'] ?? null,
                'name' => $fullName,
                'email' => $validated['email'],
            ]);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            $profileUpdates = [
                'full_name' => $fullName,
                'email' => $validated['email'],
            ];

            match ($user->role) {
                'student' => Student::where('user_id', $user->id)->update($profileUpdates),
                'parent' => ParentModel::where('user_id', $user->id)->update($profileUpdates),
                'driver' => Driver::where('user_id', $user->id)->update($profileUpdates),
                default => null,
            };
        });

        // Students, Parents, and Drivers must confirm a new email before their next login.
        if ($emailChanged && AccountEmailVerification::requiresConfirmation($user)) {
            return AccountEmailVerification::reconfirmAndSignOut($request, $user->fresh());
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
