<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParentManagementController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $parents = ParentModel::where('barangay_id', $user->barangay_id)
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderBy('full_name')
            ->get();

        return view('admin.parents.index', compact('parents'));
    }

    public function approve(ParentModel $parent): RedirectResponse
    {
        $user = Auth::user();

        if ($parent->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized access to this parent record.');
        }

        $parent->update([
            'status' => 'approved',
            'is_approved' => true,
        ]);

        return redirect()
            ->route('admin.parents.index')
            ->with('success', 'Parent approved successfully.');
    }

    public function reject(ParentModel $parent): RedirectResponse
    {
        $user = Auth::user();

        if ($parent->barangay_id !== $user->barangay_id) {
            abort(403, 'Unauthorized access to this parent record.');
        }

        $parent->update([
            'status' => 'rejected',
            'is_approved' => false,
        ]);

        return redirect()
            ->route('admin.parents.index')
            ->with('success', 'Parent rejected successfully.');
    }
}