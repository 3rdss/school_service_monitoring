<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StudentFeedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentFeedbackManagementController extends Controller
{
    public function index(Request $request): View
    {
        $admin = Auth::user();

        $feedbacks = StudentFeedback::with('student')
            ->where('barangay_id', $admin->barangay_id)
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->where('category', $request->category);
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->status);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);

                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery->where('subject', 'like', '%' . $search . '%')
                        ->orWhere('message', 'like', '%' . $search . '%');
                });
            })
            ->latest('submitted_at')
            ->latest('id')
            ->get();

        $deletedFeedbacks = StudentFeedback::onlyTrashed()
            ->with('student')
            ->where('barangay_id', $admin->barangay_id)
            ->latest('deleted_at')
            ->latest('id')
            ->get();

        return view('admin.feedback.index', compact('feedbacks', 'deletedFeedbacks'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $admin = Auth::user();

        $validated = $request->validate([
            'status' => 'required|in:submitted,in_progress,resolved,dismissed',
        ]);

        $feedback = StudentFeedback::where('barangay_id', $admin->barangay_id)
            ->findOrFail($id);

        $feedback->update([
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback status updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $admin = Auth::user();

        $feedback = StudentFeedback::where('barangay_id', $admin->barangay_id)
            ->findOrFail($id);

        $feedback->delete();

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback moved to trash successfully.');
    }

    public function restore(int $id): RedirectResponse
    {
        $admin = Auth::user();

        $feedback = StudentFeedback::onlyTrashed()
            ->where('barangay_id', $admin->barangay_id)
            ->findOrFail($id);

        $feedback->restore();

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback restored successfully.');
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $admin = Auth::user();

        $feedback = StudentFeedback::onlyTrashed()
            ->where('barangay_id', $admin->barangay_id)
            ->findOrFail($id);

        $feedback->forceDelete();

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', 'Feedback permanently deleted successfully.');
    }
}