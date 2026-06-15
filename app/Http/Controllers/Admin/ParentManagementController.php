<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ParentStatusMail;
use App\Models\FcmToken;
use App\Models\ParentModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ParentManagementController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $parents = ParentModel::where('barangay_id', $user->barangay_id)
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
}
