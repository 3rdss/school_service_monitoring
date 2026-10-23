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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ParentManagementController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $parents = ParentModel::with('user')
            ->where('barangay_id', $user->barangay_id)
            ->visibleToCompany()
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

        // Not visible to the Company until the registrant confirms their email.
        abort_if($parent->isAwaitingEmailConfirmation(), 404);

        DB::transaction(function () use ($parent, $user): void {
            $parent->update([
                'status' => 'approved',
                'is_approved' => true,
                'rejection_reason' => null,
            ]);

            $parent->user?->update([
                'approval_status' => 'approved',
                'is_approved' => true,
            ]);

            AuditLog::create([
                'barangay_id' => $parent->barangay_id,
                'action_type' => 'parent_registration_approved',
                'description' => $user->name.' approved Parent '.$parent->full_name.'\'s registration.',
                'logged_at' => now(),
            ]);
        });

        $this->sendStatusEmail($parent->fresh(), 'approved');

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

        // Not visible to the Company until the registrant confirms their email.
        abort_if($parent->isAwaitingEmailConfirmation(), 404);

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ], [
            'rejection_reason.required' => 'Rejection reason is required.',
        ]);

        DB::transaction(function () use ($parent, $user, $validated): void {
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

            AuditLog::create([
                'barangay_id' => $parent->barangay_id,
                'action_type' => 'parent_registration_rejected',
                'description' => $user->name.' rejected Parent '.$parent->full_name.'\'s registration. Reason: '.$validated['rejection_reason'],
                'logged_at' => now(),
            ]);
        });

        $this->sendStatusEmail($parent->fresh(), 'rejected');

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

        $this->sendStatusEmail($parent->fresh(), 'deactivated');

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

        $this->sendStatusEmail($parent->fresh(), 'reactivated');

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

    private function sendStatusEmail(ParentModel $parent, string $status): void
    {
        if (! $parent->email) {
            return;
        }

        try {
            Mail::to($parent->email)->send(new ParentStatusMail($parent, $status));
        } catch (Throwable $exception) {
            Log::warning('Parent account status email could not be sent after the account change was saved.', [
                'parent_id' => $parent->id,
                'status' => $status,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
