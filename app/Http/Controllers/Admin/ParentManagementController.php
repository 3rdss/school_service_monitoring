<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ParentStatusMail;
use App\Models\AuditLog;
use App\Models\FcmToken;
use App\Models\ParentModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ParentManagementController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $parents = ParentModel::with('user')
            ->where('barangay_id', $user->barangay_id)
            ->orderByDesc('id')
            ->get();

        return view('admin.parents.index', compact('parents'));
    }

    public function approve(ParentModel $parent): RedirectResponse
    {
        $user = Auth::user();

        if ($parent->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $parent->update([
            'status' => 'approved',
            'is_approved' => true,
            'rejection_reason' => null,
        ]);

        $parent->user?->update([
            'approval_status' => 'approved',
            'is_approved' => true,
        ]);

        if ($parent->email) {
            Mail::to($parent->email)->send(new ParentStatusMail($parent, 'approved'));
        }

        return redirect()
            ->route('admin.parents.index')
            ->with('success', 'Parent approved successfully.');
    }

    public function reject(Request $request, ParentModel $parent): RedirectResponse
    {
        $user = Auth::user();

        if ($parent->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ], [
            'rejection_reason.required' => 'Rejection reason is required.',
        ]);

        $parent->update([
            'status' => 'rejected',
            'is_approved' => false,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        $parent->user?->update([
            'approval_status' => 'rejected',
            'is_approved' => false,
        ]);

        $parent->user?->tokens()->delete();
        FcmToken::where('user_id', $parent->user_id)->delete();

        if ($parent->email) {
            Mail::to($parent->email)->send(new ParentStatusMail($parent, 'rejected'));
        }

        return redirect()
            ->route('admin.parents.index')
            ->with('success', 'Parent rejected successfully.');
    }

    public function deactivate(ParentModel $parent): RedirectResponse
    {
        $admin = Auth::user();
        $this->ensureManageableApprovedAccount($parent, $admin->barangay_id);

        if (! $parent->user->is_active) {
            return redirect()->route('admin.parents.index')
                ->with('success', 'Parent account is already deactivated.');
        }

        DB::transaction(function () use ($parent, $admin): void {
            $parent->user->update(['is_active' => false]);
            $parent->user->tokens()->delete();
            FcmToken::where('user_id', $parent->user_id)->delete();

            AuditLog::create([
                'barangay_id' => $parent->barangay_id,
                'action_type' => 'parent_account_deactivated',
                'description' => $admin->name.' deactivated Parent '.$parent->full_name.'\'s account.',
                'logged_at' => now(),
            ]);
        });

        return redirect()->route('admin.parents.index')
            ->with('success', 'Parent account deactivated. Registration and historical records were preserved.');
    }

    public function reactivate(ParentModel $parent): RedirectResponse
    {
        $admin = Auth::user();
        $this->ensureManageableApprovedAccount($parent, $admin->barangay_id);

        if ($parent->user->is_active) {
            return redirect()->route('admin.parents.index')
                ->with('success', 'Parent account is already active.');
        }

        DB::transaction(function () use ($parent, $admin): void {
            $parent->user->update(['is_active' => true]);

            AuditLog::create([
                'barangay_id' => $parent->barangay_id,
                'action_type' => 'parent_account_reactivated',
                'description' => $admin->name.' reactivated Parent '.$parent->full_name.'\'s account.',
                'logged_at' => now(),
            ]);
        });

        return redirect()->route('admin.parents.index')
            ->with('success', 'Parent account reactivated. The parent can log in again.');
    }

    private function ensureManageableApprovedAccount(ParentModel $parent, int $barangayId): void
    {
        if ($parent->barangay_id !== $barangayId) {
            abort(403, 'Unauthorized action.');
        }

        if (
            $parent->status !== 'approved'
            || ! $parent->is_approved
            || ! $parent->user
            || $parent->user->role !== 'parent'
            || $parent->user->barangay_id !== $barangayId
            || $parent->user->approval_status !== 'approved'
            || ! $parent->user->is_approved
        ) {
            abort(422, 'Only linked and approved parent accounts can be managed.');
        }
    }
}
