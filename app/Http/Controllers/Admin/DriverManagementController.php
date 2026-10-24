<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AccountVerificationMail;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\User;
use App\Support\AccountEmailVerification;
use App\Support\PersonalName;
use App\Support\PhilippineMobileNumber;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class DriverManagementController extends Controller
{
    public function index(): View
    {
        $admin = Auth::user();

        $drivers = Driver::with(['user', 'bus'])
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        $deletedDrivers = Driver::onlyTrashed()
            ->with(['user', 'bus'])
            ->where('barangay_id', $admin->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.drivers.index', compact('drivers', 'deletedDrivers'));
    }

    public function create(): View
    {
        $admin = Auth::user();

        // The current Driver lets the form grey out buses that are already taken.
        $buses = Bus::with(['route', 'driver'])
            ->where('barangay_id', $admin->barangay_id)
            ->orderBy('bus_name')
            ->get();

        return view('admin.drivers.create', compact('buses'));
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = Auth::user();
        $request->merge([
            'license_number' => $this->normalizeLicenseNumber($request->input('license_number')),
        ]);
        $this->normalizePersonalNameInput($request);

        $validated = $request->validate([
            ...PersonalName::validationRules(),
            'email' => 'required|email|regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/|max:255|unique:users,email|unique:drivers,email',
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'license_number' => ['required', 'regex:/^[A-Z]\d{2}-\d{2}-\d{6}$/'],
            'license_expiry_date' => ['required', 'date_format:Y-m-d', $this->currentLicenseExpiryRule()],
            'address' => ['required', 'string', 'max:255'],
            'license_document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'bus_id' => [
                'nullable',
                Rule::exists('buses', 'id')->where(fn ($query) => $query
                    ->where('barangay_id', $admin->barangay_id)
                    ->whereNull('deleted_at')),
            ],
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
            'license_number.required' => 'License number is required.',
            'license_number.regex' => 'License number must follow this format: A01-00-123456',
            'license_expiry_date.required' => 'License expiry date is required.',
            'license_expiry_date.date_format' => 'Enter a valid license expiry date.',
            'address.required' => 'Address is required.',
            'address.max' => 'Address must not exceed 255 characters.',
            'license_document.required' => 'A Driver license image or PDF is required.',
            'license_document.mimes' => 'The Driver license must be a JPG, JPEG, PNG, or PDF file.',
            'license_document.max' => 'The Driver license must not exceed 10MB.',
            'bus_id.exists' => 'The selected Bus is not available for your Company.',
        ]);

        $busId = null;

        if (!empty($validated['bus_id'])) {
            $bus = Bus::where('id', $validated['bus_id'])
                ->where('barangay_id', $admin->barangay_id)
                ->firstOrFail();

            if ($this->busHasActiveTrip($bus->id)) {
                return back()
                    ->withErrors([
                        'bus_id' => 'That bus is currently being used by an active trip. End the trip before assigning it to another driver.',
                    ])
                    ->withInput();
            }

            $existingAssignedDriver = Driver::where('bus_id', $bus->id)
                ->whereNull('deleted_at')
                ->exists();

            if ($existingAssignedDriver) {
                return back()
                    ->withErrors([
                        'bus_id' => 'That bus is already assigned to another driver.',
                    ])
                    ->withInput();
            }

            $busId = $bus->id;
        }

        $personalName = PersonalName::from(
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'],
            $validated['suffix'] ?? null,
        );
        $fullName = $personalName->normal();
        $licenseDocumentPath = $request->file('license_document')->store('driver_license_documents', 'local');

        try {
            $createdUser = DB::transaction(function () use ($validated, $admin, $busId, $personalName, $fullName, $licenseDocumentPath): User {
                $user = User::create([
                    'name' => $fullName,
                    'first_name' => $personalName->firstName,
                    'middle_name' => $personalName->middleName,
                    'last_name' => $personalName->lastName,
                    'suffix' => $personalName->suffix,
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                    'role' => 'driver',
                    'barangay_id' => $admin->barangay_id,
                    'contact_number' => $validated['contact_number'],
                    'approval_status' => 'approved',
                    'is_approved' => true,
                    'is_active' => $validated['is_active'],
                ]);

                Driver::create([
                    'user_id' => $user->id,
                    'barangay_id' => $admin->barangay_id,
                    'bus_id' => $busId,
                    'full_name' => $fullName,
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'],
                    'license_number' => $validated['license_number'],
                    'license_document' => $licenseDocumentPath,
                    'license_expiry_date' => $validated['license_expiry_date'],
                    'address' => $validated['address'],
                    'notes' => $validated['notes'] ?? null,
                    'is_active' => $validated['is_active'],
                ]);

                return $user;
            });
        } catch (Throwable $exception) {
            if (Storage::disk('local')->exists($licenseDocumentPath)) {
                Storage::disk('local')->delete($licenseDocumentPath);
            }

            throw $exception;
        }

        // Like Company Admins, a new Driver confirms their email before the first login.
        if (!AccountEmailVerification::send($createdUser, AccountVerificationMail::PURPOSE_DRIVER_CREATED)) {
            return redirect()
                ->route('admin.drivers.index')
                ->with('warning', 'Driver account created successfully, but the confirmation email could not be delivered. The Driver cannot log in until the email is confirmed; use Resend confirmation once email delivery works.');
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver account created successfully. A confirmation email was sent; the Driver must click Confirm Email before the first login.');
    }

    public function edit(Driver $driver): View
    {
        $admin = Auth::user();

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        // The current Driver lets the form grey out buses that are already taken.
        $buses = Bus::with(['route', 'driver'])
            ->where('barangay_id', $admin->barangay_id)
            ->orderBy('bus_name')
            ->get();

        return view('admin.drivers.edit', compact('driver', 'buses'));
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $admin = Auth::user();

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $request->merge([
            'license_number' => $this->normalizeLicenseNumber($request->input('license_number')),
        ]);
        $this->normalizePersonalNameInput($request);

        // Optional for older Drivers; a new or changed date, or a newly uploaded license, must be current.
        $licenseExpiryRules = ['nullable', 'date_format:Y-m-d'];
        if ($request->hasFile('license_document')
            || $request->input('license_expiry_date') !== $driver->license_expiry_date?->format('Y-m-d')) {
            $licenseExpiryRules[] = $this->currentLicenseExpiryRule();
        }

        $validated = $request->validate([
            ...PersonalName::validationRules(),
            'email' => 'required|email|regex:/^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/|max:255|unique:users,email,' . $driver->user_id . '|unique:drivers,email,' . $driver->id,
            'password' => ['nullable', 'string', Password::defaults(), 'confirmed'],
            'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            'license_number' => ['required', 'regex:/^[A-Z]\d{2}-\d{2}-\d{6}$/'],
            'license_expiry_date' => $licenseExpiryRules,
            'address' => ['nullable', 'string', 'max:255'],
            'license_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'bus_id' => [
                'nullable',
                Rule::exists('buses', 'id')->where(fn ($query) => $query
                    ->where('barangay_id', $admin->barangay_id)
                    ->whereNull('deleted_at')),
            ],
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ], [
            'email.unique' => 'An account with this email address already exists.',
            'email.regex' => 'Enter a valid email address, such as name@example.com.',
            'contact_number.required' => 'Contact number is required.',
            'contact_number.regex' => 'Contact number must start with 09 and be exactly 11 digits.',
            'license_number.required' => 'License number is required.',
            'license_number.regex' => 'License number must follow this format: A01-00-123456',
            'license_expiry_date.required' => 'License expiry date is required.',
            'license_expiry_date.date_format' => 'Enter a valid license expiry date.',
            'address.required' => 'Address is required.',
            'address.max' => 'Address must not exceed 255 characters.',
            'license_document.mimes' => 'The Driver license must be a JPG, JPEG, PNG, or PDF file.',
            'license_document.max' => 'The Driver license must not exceed 10MB.',
            'bus_id.exists' => 'The selected Bus is not available for your Company.',
        ]);

        $activeTrip = $this->activeTripForDriver($driver);
        $emailChanged = $validated['email'] !== mb_strtolower((string) $driver->user?->email);

        if ($emailChanged && $activeTrip) {
            return back()
                ->withErrors(['email' => "This Driver has an active trip. End the trip before changing the Driver's email, because the new email must be confirmed before the next login."])
                ->withInput();
        }
        $requestedBusId = !empty($validated['bus_id']) ? (int) $validated['bus_id'] : null;

        if ($activeTrip && $requestedBusId !== (int) $activeTrip->bus_id) {
            return back()
                ->withErrors([
                    'bus_id' => 'This driver has an active trip. Keep the active trip bus assigned until the trip is ended.',
                ])
                ->withInput();
        }

        $busId = null;

        if (!empty($validated['bus_id'])) {
            $bus = Bus::where('id', $validated['bus_id'])
                ->where('barangay_id', $admin->barangay_id)
                ->firstOrFail();

            if ($this->busHasActiveTrip($bus->id, $driver->id)) {
                return back()
                    ->withErrors([
                        'bus_id' => 'That bus is currently being used by another active trip. End that trip before reassigning the bus.',
                    ])
                    ->withInput();
            }

            $existingAssignedDriver = Driver::where('bus_id', $bus->id)
                ->where('id', '!=', $driver->id)
                ->whereNull('deleted_at')
                ->exists();

            if ($existingAssignedDriver) {
                return back()
                    ->withErrors([
                        'bus_id' => 'That bus is already assigned to another driver.',
                    ])
                    ->withInput();
            }

            $busId = $bus->id;
        }

        $personalName = PersonalName::from(
            $validated['first_name'],
            $validated['middle_name'] ?? null,
            $validated['last_name'],
            $validated['suffix'] ?? null,
        );
        $fullName = $personalName->normal();
        $previousLicenseDocumentPath = $driver->license_document;
        $licenseDocumentPath = $previousLicenseDocumentPath;
        $newLicenseDocumentPath = null;

        if ($request->hasFile('license_document')) {
            $newLicenseDocumentPath = $request->file('license_document')->store('driver_license_documents', 'local');
            $licenseDocumentPath = $newLicenseDocumentPath;
        }

        try {
            DB::transaction(function () use ($request, $driver, $validated, $admin, $busId, $personalName, $fullName, $licenseDocumentPath, $emailChanged): void {
                $userUpdates = [
                    'name' => $fullName,
                    'first_name' => $personalName->firstName,
                    'middle_name' => $personalName->middleName,
                    'last_name' => $personalName->lastName,
                    'suffix' => $personalName->suffix,
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'],
                    'is_active' => $validated['is_active'],
                    'barangay_id' => $admin->barangay_id,
                ];

                if (!empty($validated['password'])) {
                    $userUpdates['password'] = Hash::make($validated['password']);
                }

                $driver->user->update($userUpdates);

                if ($emailChanged) {
                    $driver->user->forceFill(['email_verified_at' => null])->save();
                }

                $driver->update([
                    'bus_id' => $busId,
                    'full_name' => $fullName,
                    'email' => $validated['email'],
                    'contact_number' => $validated['contact_number'],
                    'license_number' => $validated['license_number'],
                    'license_document' => $licenseDocumentPath,
                    // A request without the field (older page or client) keeps the stored date.
                    'license_expiry_date' => $request->exists('license_expiry_date') ? ($validated['license_expiry_date'] ?? null) : $driver->license_expiry_date,
                    'address' => $request->exists('address') ? ($validated['address'] ?? null) : $driver->address,
                    'notes' => $validated['notes'] ?? null,
                    'is_active' => $validated['is_active'],
                ]);
            });
        } catch (Throwable $exception) {
            if ($newLicenseDocumentPath && Storage::disk('local')->exists($newLicenseDocumentPath)) {
                Storage::disk('local')->delete($newLicenseDocumentPath);
            }

            throw $exception;
        }

        if ($newLicenseDocumentPath
            && $previousLicenseDocumentPath
            && Storage::disk('local')->exists($previousLicenseDocumentPath)) {
            Storage::disk('local')->delete($previousLicenseDocumentPath);
        }

        if (!$validated['is_active'] && !$this->driverHasActiveTrip($driver)) {
            $driver->user->tokens()->delete();
        }

        if ($emailChanged) {
            $driver->user->tokens()->delete();

            return AccountEmailVerification::send($driver->user->fresh(), AccountVerificationMail::PURPOSE_EMAIL_CHANGED)
                ? redirect()->route('admin.drivers.index')
                    ->with('success', 'Driver account updated successfully. A confirmation email was sent to the new address; the Driver must confirm it before logging in again.')
                : redirect()->route('admin.drivers.index')
                    ->with('warning', 'Driver account updated successfully, but the confirmation email could not be delivered to the new address. Use Resend confirmation once email delivery works.');
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver account updated successfully.');
    }

    public function resendVerification(Driver $driver): RedirectResponse
    {
        if ($driver->barangay_id !== Auth::user()->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $user = $driver->user;
        abort_unless($user && $user->role === 'driver', 404);

        if ($user->hasVerifiedEmail()) {
            return redirect()
                ->route('admin.drivers.index')
                ->with('success', 'This Driver has already confirmed their email address.');
        }

        return AccountEmailVerification::send($user)
            ? redirect()->route('admin.drivers.index')->with('success', 'A new confirmation email was sent to ' . $user->email . '.')
            : redirect()->route('admin.drivers.index')->with('warning', 'The confirmation email could not be delivered. Please check the mail settings and try again.');
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $admin = Auth::user();

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($this->driverHasActiveTrip($driver)) {
            return back()->withErrors([
                'driver' => 'This driver has an active trip. End the trip before archiving the driver.',
            ]);
        }

        $driver->delete();

        if ($driver->user) {
            $driver->user->update([
                'is_active' => false,
            ]);

            $driver->user->tokens()->delete();
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver archived successfully.');
    }

    public function toggleStatus(Driver $driver): RedirectResponse
    {
        $admin = Auth::user();

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $user = $driver->user;

        if (!$user) {
            return back()->withErrors([
                'driver' => 'This Driver account is incomplete and its status could not be changed.',
            ]);
        }

        $isActive = !(bool) $user->is_active;

        DB::transaction(function () use ($driver, $user, $isActive): void {
            $user->update(['is_active' => $isActive]);
            $driver->update(['is_active' => $isActive]);
        });

        if (!$isActive && !$this->driverHasActiveTrip($driver)) {
            $user->tokens()->delete();
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', $isActive
                ? 'Driver account activated successfully.'
                : 'Driver account deactivated successfully.');
    }

    public function restore(int $driverId): RedirectResponse
    {
        $admin = Auth::user();

        $driver = Driver::onlyTrashed()->findOrFail($driverId);

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $driver->restore();

        if ($driver->user) {
            $driver->user->update([
                'is_active' => $driver->is_active,
            ]);
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver restored successfully.');
    }

    public function forceDelete(int $driverId): RedirectResponse
    {
        $admin = Auth::user();

        $driver = Driver::onlyTrashed()->findOrFail($driverId);

        if ($driver->barangay_id !== $admin->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($this->driverHasActiveTrip($driver)) {
            return back()->withErrors([
                'driver' => 'This driver still has an active trip. End the trip before permanently deleting the driver.',
            ]);
        }

        $user = $driver->user;
        $licenseDocumentPath = $driver->license_document;

        $driver->forceDelete();

        if ($user) {
            $user->tokens()->delete();
            $user->forceDelete();
        }

        if ($licenseDocumentPath && Storage::disk('local')->exists($licenseDocumentPath)) {
            Storage::disk('local')->delete($licenseDocumentPath);
        }

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', 'Driver permanently deleted successfully.');
    }

    private function driverHasActiveTrip(Driver $driver): bool
    {
        return $this->activeTripForDriver($driver) !== null;
    }

    private function activeTripForDriver(Driver $driver): ?Trip
    {
        return Trip::where('driver_id', $driver->id)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->latest('id')
            ->first();
    }

    private function busHasActiveTrip(int $busId, ?int $exceptDriverId = null): bool
    {
        return Trip::where('bus_id', $busId)
            ->where('trip_status', 'active')
            ->whereNull('ended_at')
            ->when(
                $exceptDriverId !== null,
                fn ($query) => $query->where('driver_id', '!=', $exceptDriverId)
            )
            ->exists();
    }

    private function normalizeLicenseNumber(?string $licenseNumber): ?string
    {
        if ($licenseNumber === null) {
            return null;
        }

        $normalized = strtoupper(trim($licenseNumber));
        $normalized = preg_replace('/\s+/', '', $normalized);
        $normalized = preg_replace('/-+/', '-', $normalized);

        return $normalized;
    }

    private function currentLicenseExpiryRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            try {
                $expiryDate = Carbon::parse((string) $value)->startOfDay();
            } catch (Throwable) {
                return; // The `date_format` rule reports an unreadable value.
            }

            if ($expiryDate->lt(today())) {
                $fail('The Driver license is expired. Expired licenses cannot be registered in the system.');
            }
        };
    }

    private function normalizePersonalNameInput(Request $request): void
    {
        $request->merge([
            'first_name' => PersonalName::normalizeInput($request->input('first_name')),
            'middle_name' => PersonalName::normalizeInput($request->input('middle_name')),
            'last_name' => PersonalName::normalizeInput($request->input('last_name')),
            'suffix' => PersonalName::normalizeInput($request->input('suffix')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'contact_number' => PhilippineMobileNumber::normalize($request->input('contact_number')),
        ]);

        // Only tidy an address that was sent, so an older page without the field keeps the stored one.
        if ($request->exists('address')) {
            $request->merge([
                'address' => preg_replace('/\s+/u', ' ', trim((string) $request->input('address'))) ?: null,
            ]);
        }
    }
}
