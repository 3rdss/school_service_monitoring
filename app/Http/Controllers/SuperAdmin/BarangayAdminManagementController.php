<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Mail\CompanyAdminCreatedMail;
use App\Mail\CompanyAdminVerificationMail;
use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\PsgcPlace;
use App\Models\User;
use App\Support\AccountEmailVerification;
use App\Support\CompanyGeographicAddress;
use App\Support\PersonalName;
use App\Support\PhilippineMobileNumber;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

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
            // Newest first, so a Company appears at the top right after it is created.
            'barangays' => Barangay::orderByDesc('created_at')->orderByDesc('id')->get(),
        ]);
    }

    public function createCompany(): View
    {
        return view('superadmin.management', [
            'activePage' => 'company-create',
            'regions' => $this->regions(),
        ]);
    }

    public function admins(): View
    {
        // Newest first, so a Company Admin appears at the top right after it is created.
        $admins = User::with('barangay')
            ->where('role', 'admin')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('superadmin.management', [
            'activePage' => 'admins',
            'admins' => $admins,
        ]);
    }

    public function createAdmin(): View
    {
        return view('superadmin.management', [
            'activePage' => 'admin-create',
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
        $this->normalizeCompanyDetailsInput($request);
        $this->normalizeBusinessPermitInput($request);
        $permitRules = $this->businessPermitRules(requireCompletePermit: true);
        $permitRules['business_permit_expiry_date'][] = $this->currentPermitExpiryRule();
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:barangays,name',
            ...$this->companyDetailsRules(),
            'is_test' => 'nullable|boolean',
            ...$permitRules,
        ], [...$this->companyDetailsMessages(), ...$this->businessPermitMessages()]);
        $geography = CompanyGeographicAddress::validate($request);

        if ($request->boolean('is_test') && $this->activeReviewerTestBarangayExists()) {
            return back()
                ->withErrors(['is_test' => 'An active Reviewer Test Company already exists.'])
                ->withInput();
        }

        $permitDocumentPath = $request->hasFile('business_permit_document')
            ? $request->file('business_permit_document')->store('company_business_permits', 'local')
            : null;

        try {
            $barangay = DB::transaction(function () use ($validated, $geography, $request, $permitDocumentPath): Barangay {
                $barangay = Barangay::create([
                    'name' => $validated['name'],
                    ...$this->companyOwnerValues($validated),
                    'contact_number' => $validated['contact_number'],
                    'address' => $geography['address'],
                    'psgc_region_code' => $geography['psgc_region_code'],
                    'psgc_province_code' => $geography['psgc_province_code'] ?? null,
                    'psgc_city_municipality_code' => $geography['psgc_city_municipality_code'],
                    'psgc_barangay_code' => $geography['psgc_barangay_code'],
                    'is_active' => true,
                    'is_test' => $request->boolean('is_test'),
                    ...$this->businessPermitValues($validated, $permitDocumentPath),
                ]);

                if ($this->hasBusinessPermitInput($validated, $permitDocumentPath)) {
                    $this->recordCompanyAudit($request, $barangay, 'company_business_permit_added', 'added the Company Business Permit record');
                }

                return $barangay;
            });
        } catch (Throwable $exception) {
            if ($permitDocumentPath && Storage::disk('local')->exists($permitDocumentPath)) {
                Storage::disk('local')->delete($permitDocumentPath);
            }

            throw $exception;
        }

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
        $this->normalizeCompanyDetailsInput($request);
        $this->normalizeBusinessPermitInput($request);
        $permitRules = $this->businessPermitRules();
        // An unchanged historical expiry stays editable; a new date or new document must be current.
        if ($request->hasFile('business_permit_document')
            || $request->input('business_permit_expiry_date') !== $barangay->business_permit_expiry_date?->format('Y-m-d')) {
            $permitRules['business_permit_expiry_date'][] = $this->currentPermitExpiryRule();
        }
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:barangays,name,' . $barangay->id,
            ...$this->companyDetailsRules(),
            'is_active' => 'required|boolean',
            'is_test' => 'nullable|boolean',
            ...$permitRules,
        ], [...$this->companyDetailsMessages(), ...$this->businessPermitMessages()]);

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
            ...$this->companyOwnerValues($validated),
            'contact_number' => $validated['contact_number'],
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
        $previousPermitDocumentPath = $barangay->business_permit_document;
        $newPermitDocumentPath = null;
        $permitDocumentPath = $previousPermitDocumentPath;

        if ($request->hasFile('business_permit_document')) {
            $newPermitDocumentPath = $request->file('business_permit_document')->store('company_business_permits', 'local');
            $permitDocumentPath = $newPermitDocumentPath;
        }

        $permitChanged = $this->businessPermitChanged($barangay, $validated, $permitDocumentPath);

        try {
            DB::transaction(function () use ($barangay, $updates, $validated, $permitDocumentPath, $permitChanged, $request): void {
                $barangay->update([
                    ...$updates,
                    ...$this->businessPermitValues($validated, $permitDocumentPath),
                ]);

                if ($permitChanged) {
                    $this->recordCompanyAudit($request, $barangay, 'company_business_permit_updated', 'updated the Company Business Permit record');
                }
            });
        } catch (Throwable $exception) {
            if ($newPermitDocumentPath && Storage::disk('local')->exists($newPermitDocumentPath)) {
                Storage::disk('local')->delete($newPermitDocumentPath);
            }

            throw $exception;
        }

        if ($newPermitDocumentPath
            && $previousPermitDocumentPath
            && Storage::disk('local')->exists($previousPermitDocumentPath)) {
            Storage::disk('local')->delete($previousPermitDocumentPath);
        }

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
        $permitDocumentPath = $barangay->business_permit_document;
        $barangay->forceDelete();

        if ($permitDocumentPath && Storage::disk('local')->exists($permitDocumentPath)) {
            Storage::disk('local')->delete($permitDocumentPath);
        }

        return redirect()
            ->route('superadmin.management.archives')
            ->with('success', 'Company permanently deleted successfully.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $this->normalizeAdminInput($request);
        $validated = $request->validate([
            ...PersonalName::validationRules(),
            'email' => 'required|string|email|regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/|max:255|unique:users,email',
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'barangay_id' => 'required|exists:barangays,id',
            'contact_number' => ['nullable', 'regex:/^09\d{9}$/'],
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
        ]);

        $personalName = PersonalName::from($validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name'], $validated['suffix'] ?? null);

        $barangay = Barangay::findOrFail($validated['barangay_id']);

        if (!$barangay->is_active) {
            return redirect()
                ->route('superadmin.management.admins')
                ->with('error', 'Cannot assign an admin to an inactive Company.');
        }

        $admin = DB::transaction(fn (): User => User::create([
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
        ]));

        try {
            Mail::to($admin->email)->send(new CompanyAdminCreatedMail(
                recipientName: $admin->display_name,
                companyName: $barangay->name,
                signInUrl: route('login'),
                verificationUrl: AccountEmailVerification::url($admin),
            ));
        } catch (Throwable $exception) {
            Log::warning('Company Admin account-created email could not be sent after account creation.', [
                'company_admin_id' => $admin->id,
                'company_id' => $barangay->id,
                'exception_class' => $exception::class,
            ]);

            return redirect()
                ->route('superadmin.management.admins')
                ->with('warning', 'Company Admin created successfully, but the confirmation email could not be delivered. The admin cannot log in until the email is confirmed; use Resend confirmation once email delivery works.');
        }

        return redirect()
            ->route('superadmin.management.admins')
            ->with('success', 'Company Admin created successfully. A confirmation email was sent; the admin must click Confirm Email before the first login.');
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
            'email' => 'required|string|email|regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/|max:255|unique:users,email,' . $admin->id,
            'barangay_id' => 'required|exists:barangays,id',
            'contact_number' => ['nullable', 'regex:/^09\d{9}$/'],
            'is_active' => 'required|boolean',
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
        ]);

        $personalName = PersonalName::from($validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name'], $validated['suffix'] ?? null);

        $barangay = Barangay::findOrFail($validated['barangay_id']);

        if (!$barangay->is_active) {
            return redirect()
                ->route('superadmin.management.admins')
                ->with('error', 'Cannot assign an admin to an inactive Company.');
        }

        // Case-only differences (older mixed-case records) are the same mailbox.
        $emailChanged = $validated['email'] !== mb_strtolower((string) $admin->email);

        $admin->fill([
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

        // A new address must be confirmed again before the next login.
        if ($emailChanged) {
            $admin->email_verified_at = null;
        }

        $admin->save();

        if (!$validated['is_active'] || $emailChanged) {
            $admin->tokens()->delete();
        }

        if ($emailChanged) {
            return $this->sendAdminVerificationMail($admin)
                ? redirect()->route('superadmin.management.admins')
                    ->with('success', 'Company Admin updated successfully. A confirmation email was sent to the new address; the admin must confirm it before logging in again.')
                : redirect()->route('superadmin.management.admins')
                    ->with('warning', 'Company Admin updated successfully, but the confirmation email could not be delivered to the new address. Use Resend confirmation once email delivery works.');
        }

        return redirect()
            ->route('superadmin.management.admins')
            ->with('success', 'Company Admin updated successfully.');
    }

    public function resendAdminVerification(User $admin): RedirectResponse
    {
        abort_unless($admin->role === 'admin', 404);

        if ($admin->hasVerifiedEmail()) {
            return redirect()
                ->route('superadmin.management.admins')
                ->with('success', 'This Company Admin has already confirmed their email address.');
        }

        return $this->sendAdminVerificationMail($admin)
            ? redirect()->route('superadmin.management.admins')
                ->with('success', 'A new confirmation email was sent to ' . $admin->email . '.')
            : redirect()->route('superadmin.management.admins')
                ->with('warning', 'The confirmation email could not be delivered. Please check the mail settings and try again.');
    }

    private function sendAdminVerificationMail(User $admin): bool
    {
        try {
            Mail::to($admin->email)->send(new CompanyAdminVerificationMail(
                recipientName: $admin->display_name,
                companyName: $admin->barangay?->name ?? 'your Company',
                verificationUrl: AccountEmailVerification::url($admin),
                signInUrl: route('login'),
            ));

            return true;
        } catch (Throwable $exception) {
            Log::warning('Company Admin confirmation email could not be sent.', [
                'company_admin_id' => $admin->id,
                'company_id' => $admin->barangay_id,
                'exception_class' => $exception::class,
            ]);

            return false;
        }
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

    private function businessPermitRules(bool $requireCompletePermit = false): array
    {
        $requiredCore = $requireCompletePermit
            ? ['required']
            : ['nullable', 'required_with:business_permit_document,business_permit_issuing_lgu,business_permit_number,business_permit_issue_date,business_permit_valid_from,business_permit_expiry_date'];

        return [
            'business_permit_number' => [...$requiredCore, 'string', 'max:100', 'regex:/^(?=.*\d)[A-Za-z0-9][A-Za-z0-9.\/-]*$/'],
            'business_permit_issuing_lgu' => [...$requiredCore, 'string', 'max:255'],
            'business_permit_issue_date' => ['nullable', 'date'],
            'business_permit_valid_from' => ['nullable', 'date'],
            'business_permit_expiry_date' => [...$requiredCore, 'date', 'after_or_equal:business_permit_issue_date', 'after_or_equal:business_permit_valid_from'],
            'business_permit_document' => [$requireCompletePermit ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ];
    }

    private function businessPermitMessages(): array
    {
        return [
            'business_permit_number.required' => 'Enter the Business Permit number.',
            'business_permit_number.required_with' => 'Enter the Business Permit number to complete this permit record.',
            'business_permit_number.regex' => 'Enter a valid Permit Number with at least one digit; letters, periods, slashes, and hyphens are allowed.',
            'business_permit_issuing_lgu.required' => 'Enter the City, Municipality, or LGU that issued the Business Permit.',
            'business_permit_issuing_lgu.required_with' => 'Enter the issuing City, Municipality, or LGU to complete this permit record.',
            'business_permit_expiry_date.required' => 'Enter the Business Permit expiry date.',
            'business_permit_expiry_date.required_with' => 'Enter the Business Permit expiry date to complete this permit record.',
            'business_permit_expiry_date.after_or_equal' => 'The expiry date must not be earlier than the recorded issue or validity date.',
            'business_permit_document.required' => 'Upload the private Business Permit document.',
            'business_permit_document.mimes' => 'The Business Permit must be a JPG, JPEG, PNG, or PDF file.',
            'business_permit_document.max' => 'The Business Permit must not exceed 10MB.',
        ];
    }

    private function currentPermitExpiryRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            try {
                $expiryDate = Carbon::parse((string) $value)->startOfDay();
            } catch (Throwable) {
                return; // The existing `date` rule reports an unreadable value.
            }

            if ($expiryDate->lt(today())) {
                $fail('The Business Permit is expired. Expired permits cannot be registered in the system.');
            }
        };
    }

    private function companyDetailsRules(): array
    {
        $ownerRules = [];
        foreach (PersonalName::validationRules() as $field => $rules) {
            $ownerRules["owner_{$field}"] = $rules;
        }

        return [
            ...$ownerRules,
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
        ];
    }

    private function companyDetailsMessages(): array
    {
        $nameFormat = 'may contain letters, spaces, periods, apostrophes, and hyphens only.';

        return [
            'owner_first_name.required' => "Enter the Company owner's first name.",
            'owner_last_name.required' => "Enter the Company owner's last name.",
            'owner_first_name.regex' => "The owner's first name {$nameFormat}",
            'owner_middle_name.regex' => "The owner's middle name {$nameFormat}",
            'owner_last_name.regex' => "The owner's last name {$nameFormat}",
            'owner_suffix.regex' => "The owner's suffix {$nameFormat}",
            'contact_number.required' => 'Enter the Company contact number.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
        ];
    }

    private function companyOwnerValues(array $validated): array
    {
        $owner = PersonalName::from(
            $validated['owner_first_name'],
            $validated['owner_middle_name'] ?? null,
            $validated['owner_last_name'],
            $validated['owner_suffix'] ?? null,
        );

        return [
            'owner_first_name' => $owner->firstName,
            'owner_middle_name' => $owner->middleName,
            'owner_last_name' => $owner->lastName,
            'owner_suffix' => $owner->suffix,
        ];
    }

    private function normalizeCompanyDetailsInput(Request $request): void
    {
        $request->merge([
            'owner_first_name' => PersonalName::normalizeInput($request->input('owner_first_name')),
            'owner_middle_name' => PersonalName::normalizeInput($request->input('owner_middle_name')),
            'owner_last_name' => PersonalName::normalizeInput($request->input('owner_last_name')),
            'owner_suffix' => PersonalName::normalizeInput($request->input('owner_suffix')),
            'contact_number' => PhilippineMobileNumber::normalize($request->input('contact_number')),
        ]);
    }

    private function businessPermitValues(array $validated, ?string $documentPath): array
    {
        return [
            'business_permit_number' => $this->nullableTrimmed($validated['business_permit_number'] ?? null),
            'business_permit_issuing_lgu' => $this->nullableTrimmed($validated['business_permit_issuing_lgu'] ?? null),
            'business_permit_issue_date' => $validated['business_permit_issue_date'] ?? null,
            'business_permit_valid_from' => $validated['business_permit_valid_from'] ?? null,
            'business_permit_expiry_date' => $validated['business_permit_expiry_date'] ?? null,
            'business_permit_status' => $documentPath
                && filled($validated['business_permit_number'] ?? null)
                && filled($validated['business_permit_issuing_lgu'] ?? null)
                && filled($validated['business_permit_expiry_date'] ?? null)
                    ? 'recorded'
                    : null,
            'business_permit_document' => $documentPath,
        ];
    }

    private function hasBusinessPermitInput(array $validated, ?string $documentPath): bool
    {
        return $documentPath !== null || collect($this->businessPermitValues($validated, null))->except('business_permit_document')->filter()->isNotEmpty();
    }

    private function businessPermitChanged(Barangay $barangay, array $validated, ?string $documentPath): bool
    {
        foreach ($this->businessPermitValues($validated, $documentPath) as $field => $value) {
            $current = $barangay->{$field};
            if ($current instanceof \DateTimeInterface) {
                $current = $current->format('Y-m-d');
            }
            if (($current ?: null) !== ($value ?: null)) {
                return true;
            }
        }

        return false;
    }

    private function nullableTrimmed(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeBusinessPermitInput(Request $request): void
    {
        $permitNumber = $this->nullableTrimmed($request->input('business_permit_number'));
        $request->merge([
            'business_permit_number' => $permitNumber === null ? null : mb_strtoupper($permitNumber),
            'business_permit_issuing_lgu' => $this->nullableTrimmed($request->input('business_permit_issuing_lgu')),
        ]);
    }

    private function recordCompanyAudit(Request $request, Barangay $barangay, string $actionType, string $action): void
    {
        $actor = $request->user()?->name ?: 'A Super Admin';

        AuditLog::create([
            'barangay_id' => $barangay->id,
            'action_type' => $actionType,
            'description' => "{$actor} {$action} for {$barangay->name}.",
            'logged_at' => now(),
        ]);
    }

    private function regions()
    {
        return PsgcPlace::query()->where('geographic_level', 'region')
            ->where('is_active', true)->orderBy('name')->get(['code', 'name']);
    }

    private function normalizeAdminInput(Request $request): void
    {
        $request->merge([
            'first_name' => PersonalName::normalizeInput($request->input('first_name')),
            'middle_name' => PersonalName::normalizeInput($request->input('middle_name')),
            'last_name' => PersonalName::normalizeInput($request->input('last_name')),
            'suffix' => PersonalName::normalizeInput($request->input('suffix')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'contact_number' => PhilippineMobileNumber::normalize($request->input('contact_number')),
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
