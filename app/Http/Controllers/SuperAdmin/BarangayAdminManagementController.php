<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\PsgcPlace;
use App\Models\User;
use App\Support\CompanyGeographicAddress;
use App\Support\PersonalName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class BarangayAdminManagementController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('superadmin.management.companies');
    }

    public function companies(): View
    {
        return view('superadmin.management', [
            'activePage' => 'companies',
            'barangays' => Barangay::orderBy('name')->get(),
            'regions' => $this->regions(),
        ]);
    }

    public function admins(): View
    {
        $admins = User::with('barangay')
            ->where('role', 'admin')
            ->orderByRaw('CASE WHEN last_name IS NULL OR first_name IS NULL THEN 1 ELSE 0 END')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('name')
            ->get();

        return view('superadmin.management', [
            'activePage' => 'admins',
            'admins' => $admins,
            'activeBarangays' => Barangay::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function archives(): View
    {
        return view('superadmin.management', [
            'activePage' => 'archives',
            'deletedBarangays' => Barangay::onlyTrashed()->orderBy('name')->get(),
            'deletedAdmins' => User::with('barangay')
                ->where('role', 'admin')
                ->onlyTrashed()
                ->orderByRaw('CASE WHEN last_name IS NULL OR first_name IS NULL THEN 1 ELSE 0 END')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function maintenance(): View
    {
        return view('superadmin.management', ['activePage' => 'maintenance']);
    }

    public function storeBarangay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:barangays,name',
            'code' => 'nullable|string|max:255|unique:barangays,code',
            'contact_number' => 'nullable|string|max:255',
            'is_test' => 'nullable|boolean',
        ]);
        $geography = CompanyGeographicAddress::validate($request);

        if ($request->boolean('is_test') && $this->activeReviewerTestBarangayExists()) {
            return back()
                ->withErrors(['is_test' => 'An active Reviewer Test Company already exists.'])
                ->withInput();
        }

        $barangay = Barangay::create([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'contact_number' => $validated['contact_number'] ?? null,
            'address' => $geography['address'],
            'psgc_region_code' => $geography['psgc_region_code'],
            'psgc_province_code' => $geography['psgc_province_code'] ?? null,
            'psgc_city_municipality_code' => $geography['psgc_city_municipality_code'],
            'psgc_barangay_code' => $geography['psgc_barangay_code'],
            'is_active' => true,
            'is_test' => $request->boolean('is_test'),
        ]);

        if ($barangay->is_test) {
            $this->recordReviewerTestBarangayAudit(
                $request,
                $barangay,
                'reviewer_test_barangay_created',
                "classified {$barangay->name} as the active Reviewer Test Company"
            );
        }

        return redirect()
            ->route('superadmin.management.companies')
            ->with('success', 'Company created successfully.');
    }

    public function editBarangay(Barangay $barangay): View
    {
        return view('superadmin.edit-barangay', [
            'barangay' => $barangay,
            'regions' => $this->regions(),
        ]);
    }

    public function updateBarangay(Request $request, Barangay $barangay): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:barangays,name,' . $barangay->id,
            'code' => 'nullable|string|max:255|unique:barangays,code,' . $barangay->id,
            'contact_number' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
            'is_test' => 'nullable|boolean',
        ]);

        $requestedIsTest = $request->boolean('is_test');
        $requestedIsActive = (bool) $validated['is_active'];
        $hasGeographicInput = collect([
            'psgc_region_code', 'psgc_province_code',
            'psgc_city_municipality_code', 'psgc_barangay_code',
        ])->contains(fn (string $field) => $request->filled($field));
        $geography = $hasGeographicInput || $barangay->psgc_barangay_code
            ? CompanyGeographicAddress::validate($request)
            : null;

        if (
            $requestedIsTest
            && $requestedIsActive
            && $this->activeReviewerTestBarangayExists($barangay->id)
        ) {
            return back()
                ->withErrors(['is_test' => 'An active Reviewer Test Company already exists.'])
                ->withInput();
        }

        $wasTest = $barangay->is_test;
        $wasActive = $barangay->is_active;

        $updates = [
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'contact_number' => $validated['contact_number'] ?? null,
            'is_active' => $validated['is_active'],
            'is_test' => $requestedIsTest,
        ];
        if ($geography) {
            $updates = array_merge($updates, [
                'address' => $geography['address'],
                'psgc_region_code' => $geography['psgc_region_code'],
                'psgc_province_code' => $geography['psgc_province_code'] ?? null,
                'psgc_city_municipality_code' => $geography['psgc_city_municipality_code'],
                'psgc_barangay_code' => $geography['psgc_barangay_code'],
            ]);
        }
        $barangay->update($updates);

        if ($wasTest !== $requestedIsTest) {
            $action = $requestedIsTest
                ? 'reviewer_test_barangay_enabled'
                : 'reviewer_test_barangay_disabled';
            $verb = $requestedIsTest ? 'classified' : 'removed the reviewer-test classification from';

            $this->recordReviewerTestBarangayAudit(
                $request,
                $barangay,
                $action,
                "{$verb} {$barangay->name}"
            );
        } elseif ($requestedIsTest && $wasActive !== $requestedIsActive) {
            $action = $requestedIsActive
                ? 'reviewer_test_barangay_activated'
                : 'reviewer_test_barangay_deactivated';
            $verb = $requestedIsActive ? 'activated' : 'deactivated';

            $this->recordReviewerTestBarangayAudit(
                $request,
                $barangay,
                $action,
                "{$verb} the Reviewer Test Company {$barangay->name}"
            );
        }

        return redirect()
            ->route('superadmin.management.companies')
            ->with('success', 'Company updated successfully.');
    }

    public function destroyBarangay(Barangay $barangay): RedirectResponse
    {
        $linkedAdminsCount = User::where('role', 'admin')
            ->where('barangay_id', $barangay->id)
            ->count();

        if ($linkedAdminsCount > 0) {
            return redirect()
                ->route('superadmin.management.companies')
                ->with('error', 'Cannot archive Company because it still has linked admin accounts.');
        }

        $barangay->delete();

        return redirect()
            ->route('superadmin.management.companies')
            ->with('success', 'Company archived successfully.');
    }

    public function restoreBarangay(int $id): RedirectResponse
    {
        $barangay = Barangay::onlyTrashed()->findOrFail($id);
        $barangay->restore();

        return redirect()
            ->route('superadmin.management.archives')
            ->with('success', 'Company restored successfully.');
    }

    public function forceDeleteBarangay(int $id): RedirectResponse
    {
        $barangay = Barangay::onlyTrashed()->findOrFail($id);
        $barangay->forceDelete();

        return redirect()
            ->route('superadmin.management.archives')
            ->with('success', 'Company permanently deleted successfully.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $this->normalizeAdminInput($request);
        $validated = $request->validate([
            ...PersonalName::validationRules(),
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'barangay_id' => 'required|exists:barangays,id',
            'contact_number' => ['nullable', 'regex:/^09\d{9}$/'],
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
        ]);

        $personalName = PersonalName::from($validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name'], $validated['suffix'] ?? null);

        $barangay = Barangay::findOrFail($validated['barangay_id']);

        if (!$barangay->is_active) {
            return redirect()
                ->route('superadmin.management.admins')
                ->with('error', 'Cannot assign an admin to an inactive Company.');
        }

        User::create([
            'name' => $personalName->normal(),
            'first_name' => $personalName->firstName,
            'middle_name' => $personalName->middleName,
            'last_name' => $personalName->lastName,
            'suffix' => $personalName->suffix,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'barangay_id' => $validated['barangay_id'],
            'contact_number' => $validated['contact_number'] ?? null,
            'approval_status' => 'approved',
            'is_approved' => true,
            'is_active' => true,
        ]);

        return redirect()
            ->route('superadmin.management.admins')
            ->with('success', 'Company Admin created successfully.');
    }

    public function editAdmin(User $admin): View
    {
        abort_unless($admin->role === 'admin', 404);
        $barangays = Barangay::where('is_active', true)->orderBy('name')->get();

        return view('superadmin.edit-admin', compact('admin', 'barangays'));
    }

    public function updateAdmin(Request $request, User $admin): RedirectResponse
    {
        abort_unless($admin->role === 'admin', 404);
        $this->normalizeAdminInput($request);
        $validated = $request->validate([
            ...PersonalName::validationRules(),
            'email' => 'required|string|email|max:255|unique:users,email,' . $admin->id,
            'barangay_id' => 'required|exists:barangays,id',
            'contact_number' => ['nullable', 'regex:/^09\d{9}$/'],
            'is_active' => 'required|boolean',
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
        ]);

        $personalName = PersonalName::from($validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name'], $validated['suffix'] ?? null);

        $barangay = Barangay::findOrFail($validated['barangay_id']);

        if (!$barangay->is_active) {
            return redirect()
                ->route('superadmin.management.admins')
                ->with('error', 'Cannot assign an admin to an inactive Company.');
        }

        $admin->update([
            'name' => $personalName->normal(),
            'first_name' => $personalName->firstName,
            'middle_name' => $personalName->middleName,
            'last_name' => $personalName->lastName,
            'suffix' => $personalName->suffix,
            'email' => $validated['email'],
            'barangay_id' => $validated['barangay_id'],
            'contact_number' => $validated['contact_number'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        if (!$validated['is_active']) {
            $admin->tokens()->delete();
        }

        return redirect()
            ->route('superadmin.management.admins')
            ->with('success', 'Company Admin updated successfully.');
    }

    public function destroyAdmin(User $admin): RedirectResponse
    {
        if (!$admin->barangay_id) {
            return redirect()
                ->route('superadmin.management.admins')
                ->with('error', 'This admin has no assigned Company.');
        }

        $remainingAdminsInBarangay = User::where('role', 'admin')
            ->where('barangay_id', $admin->barangay_id)
            ->where('id', '!=', $admin->id)
            ->count();

        if ($remainingAdminsInBarangay < 1) {
            return redirect()
                ->route('superadmin.management.admins')
                ->with('error', 'Cannot archive this admin because each Company must have at least one admin.');
        }

        $admin->delete();
        $admin->tokens()->delete();

        return redirect()
            ->route('superadmin.management.admins')
            ->with('success', 'Company Admin archived successfully.');
    }

    public function restoreAdmin(int $id): RedirectResponse
    {
        $admin = User::onlyTrashed()
            ->where('role', 'admin')
            ->findOrFail($id);

        $admin->restore();

        return redirect()
            ->route('superadmin.management.archives')
            ->with('success', 'Company Admin restored successfully.');
    }

    public function forceDeleteAdmin(int $id): RedirectResponse
    {
        $admin = User::onlyTrashed()
            ->where('role', 'admin')
            ->findOrFail($id);

        $admin->tokens()->delete();
        $admin->forceDelete();

        return redirect()
            ->route('superadmin.management.archives')
            ->with('success', 'Company Admin permanently deleted successfully.');
    }

    private function activeReviewerTestBarangayExists(?int $exceptBarangayId = null): bool
    {
        return Barangay::query()
            ->where('is_test', true)
            ->where('is_active', true)
            ->when($exceptBarangayId, fn ($query) => $query->whereKeyNot($exceptBarangayId))
            ->exists();
    }

    private function regions()
    {
        return PsgcPlace::query()->where('geographic_level', 'region')
            ->where('is_active', true)->orderBy('name')->get(['code', 'name']);
    }

    private function normalizeAdminInput(Request $request): void
    {
        $contactNumber = preg_replace('/\D+/', '', (string) $request->input('contact_number'));
        $request->merge([
            'first_name' => PersonalName::normalizeInput($request->input('first_name')),
            'middle_name' => PersonalName::normalizeInput($request->input('middle_name')),
            'last_name' => PersonalName::normalizeInput($request->input('last_name')),
            'suffix' => PersonalName::normalizeInput($request->input('suffix')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'contact_number' => $contactNumber === '' ? null : $contactNumber,
        ]);
    }

    private function recordReviewerTestBarangayAudit(
        Request $request,
        Barangay $barangay,
        string $actionType,
        string $action
    ): void {
        $actor = $request->user()?->name ?: 'A Super Admin';

        AuditLog::create([
            'barangay_id' => $barangay->id,
            'action_type' => $actionType,
            'description' => "{$actor} {$action}.",
            'logged_at' => now(),
        ]);
    }
}
