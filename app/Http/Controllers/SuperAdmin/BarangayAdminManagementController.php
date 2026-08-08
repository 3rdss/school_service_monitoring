<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class BarangayAdminManagementController extends Controller
{
    public function index(): View
    {
        $barangays = Barangay::orderBy('name')->get();
        $deletedBarangays = Barangay::onlyTrashed()->orderBy('name')->get();

        $admins = User::with('barangay')
            ->where('role', 'admin')
            ->orderBy('name')
            ->get();

        $deletedAdmins = User::with('barangay')
            ->where('role', 'admin')
            ->onlyTrashed()
            ->orderBy('name')
            ->get();

        $activeBarangays = Barangay::where('is_active', true)->orderBy('name')->get();

        return view('superadmin.management', compact(
            'barangays',
            'deletedBarangays',
            'admins',
            'deletedAdmins',
            'activeBarangays'
        ));
    }

    public function storeBarangay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:barangays,name',
            'code' => 'nullable|string|max:255|unique:barangays,code',
            'contact_number' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
        ]);

        Barangay::create([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'contact_number' => $validated['contact_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay created successfully.');
    }

    public function editBarangay(Barangay $barangay): View
    {
        return view('superadmin.edit-barangay', compact('barangay'));
    }

    public function updateBarangay(Request $request, Barangay $barangay): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:barangays,name,' . $barangay->id,
            'code' => 'nullable|string|max:255|unique:barangays,code,' . $barangay->id,
            'contact_number' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
        ]);

        $barangay->update([
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'contact_number' => $validated['contact_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay updated successfully.');
    }

    public function destroyBarangay(Barangay $barangay): RedirectResponse
    {
        $linkedAdminsCount = User::where('role', 'admin')
            ->where('barangay_id', $barangay->id)
            ->count();

        if ($linkedAdminsCount > 0) {
            return redirect()
                ->route('superadmin.management')
                ->with('error', 'Cannot archive barangay because it still has linked admin accounts.');
        }

        $barangay->delete();

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay archived successfully.');
    }

    public function restoreBarangay(int $id): RedirectResponse
    {
        $barangay = Barangay::onlyTrashed()->findOrFail($id);
        $barangay->restore();

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay restored successfully.');
    }

    public function forceDeleteBarangay(int $id): RedirectResponse
    {
        $barangay = Barangay::onlyTrashed()->findOrFail($id);
        $barangay->forceDelete();

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay permanently deleted successfully.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'barangay_id' => 'required|exists:barangays,id',
            'contact_number' => 'nullable|string|max:255',
        ]);

        $barangay = Barangay::findOrFail($validated['barangay_id']);

        if (!$barangay->is_active) {
            return redirect()
                ->route('superadmin.management')
                ->with('error', 'Cannot assign an admin to an inactive barangay.');
        }

        User::create([
            'name' => $validated['name'],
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
            ->route('superadmin.management')
            ->with('success', 'Barangay admin created successfully.');
    }

    public function editAdmin(User $admin): View
    {
        $barangays = Barangay::where('is_active', true)->orderBy('name')->get();

        return view('superadmin.edit-admin', compact('admin', 'barangays'));
    }

    public function updateAdmin(Request $request, User $admin): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $admin->id,
            'barangay_id' => 'required|exists:barangays,id',
            'contact_number' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
        ]);

        $barangay = Barangay::findOrFail($validated['barangay_id']);

        if (!$barangay->is_active) {
            return redirect()
                ->route('superadmin.management')
                ->with('error', 'Cannot assign an admin to an inactive barangay.');
        }

        $admin->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'barangay_id' => $validated['barangay_id'],
            'contact_number' => $validated['contact_number'] ?? null,
            'is_active' => $validated['is_active'],
        ]);

        if (!$validated['is_active']) {
            $admin->tokens()->delete();
        }

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay admin updated successfully.');
    }

    public function destroyAdmin(User $admin): RedirectResponse
    {
        if (!$admin->barangay_id) {
            return redirect()
                ->route('superadmin.management')
                ->with('error', 'This admin has no assigned barangay.');
        }

        $remainingAdminsInBarangay = User::where('role', 'admin')
            ->where('barangay_id', $admin->barangay_id)
            ->where('id', '!=', $admin->id)
            ->count();

        if ($remainingAdminsInBarangay < 1) {
            return redirect()
                ->route('superadmin.management')
                ->with('error', 'Cannot archive this admin because each barangay must have at least one admin.');
        }

        $admin->delete();
        $admin->tokens()->delete();

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay admin archived successfully.');
    }

    public function restoreAdmin(int $id): RedirectResponse
    {
        $admin = User::onlyTrashed()
            ->where('role', 'admin')
            ->findOrFail($id);

        $admin->restore();

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay admin restored successfully.');
    }

    public function forceDeleteAdmin(int $id): RedirectResponse
    {
        $admin = User::onlyTrashed()
            ->where('role', 'admin')
            ->findOrFail($id);

        $admin->tokens()->delete();
        $admin->forceDelete();

        return redirect()
            ->route('superadmin.management')
            ->with('success', 'Barangay admin permanently deleted successfully.');
    }
}
