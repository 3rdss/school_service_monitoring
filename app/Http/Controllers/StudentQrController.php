<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentQrToken;
use App\Models\Bus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentQrController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();
        $rememberedBusId = $request->query('bus_id') ?: $request->session()->get('student.selected_bus_id');
        $studentDashboardUrl = route('student.dashboard');

        if ($rememberedBusId) {
            $rememberedBus = Bus::where('barangay_id', $user->barangay_id)
                ->where('status', 'available')
                ->where('id', $rememberedBusId)
                ->first();

            if ($rememberedBus) {
                $request->session()->put('student.selected_bus_id', $rememberedBus->id);
                $studentDashboardUrl = route('student.dashboard', ['bus_id' => $rememberedBus->id]);
            } else {
                $request->session()->forget('student.selected_bus_id');
            }
        }

        $activeQrToken = null;

        if ($student->status === 'approved' && $student->is_approved) {
            StudentQrToken::where('student_id', $student->id)
                ->where(function ($query) {
                    $query->where('expires_at', '<', now())
                        ->orWhere('is_active', false);
                })
                ->update([
                    'is_active' => false,
                ]);

            $activeQrToken = StudentQrToken::where('student_id', $student->id)
                ->where('is_active', true)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->first();
        }

        return view('student.qr.index', compact('student', 'activeQrToken', 'studentDashboardUrl'));
    }

    public function refresh(): RedirectResponse
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('user_id', $user->id)->firstOrFail();

        if ($student->status !== 'approved' || !$student->is_approved) {
            return redirect()
                ->route('student.qr.index')
                ->with('error', 'Only approved students can generate QR tokens.');
        }

        StudentQrToken::where('student_id', $student->id)
            ->where('is_active', true)
            ->update([
                'is_active' => false,
            ]);

        StudentQrToken::create([
            'barangay_id' => $student->barangay_id,
            'student_id' => $student->id,
            'token' => hash('sha256', $student->id . '|' . Str::uuid() . '|' . now()->timestamp),
            'expires_at' => now()->addMinutes(2),
            'used_at' => null,
            'is_active' => true,
        ]);

        return redirect()
            ->route('student.qr.index')
            ->with('success', 'QR token refreshed successfully.');
    }
}
