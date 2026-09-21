<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrivacyAgreementController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $useStudentShell = $user?->role === 'student' && $request->query('source') !== 'mobile';
        $useDriverShell = $user?->role === 'driver' && $request->query('source') !== 'mobile';
        $useParentShell = $user?->role === 'parent' && $request->query('source') !== 'mobile';
        $useCompanyAdminShell = $user?->role === 'admin' && $request->query('source') !== 'mobile';
        $useSuperAdminShell = $user?->role === 'super_admin' && $request->query('source') !== 'mobile';

        return view('privacy.agreement', [
            'termsVersion' => config('privacy.terms_version'),
            'useStudentShell' => $useStudentShell,
            'useDriverShell' => $useDriverShell,
            'useParentShell' => $useParentShell,
            'useCompanyAdminShell' => $useCompanyAdminShell,
            'useSuperAdminShell' => $useSuperAdminShell,
            'student' => $useStudentShell
                ? Student::where('user_id', $user->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->first()
                : null,
            'driver' => $useDriverShell
                ? Driver::where('user_id', $user->id)
                    ->where('barangay_id', $user->barangay_id)
                    ->first()
                : null,
            'parent' => $useParentShell
                ? ParentModel::where('user_id', $user->id)->where('barangay_id', $user->barangay_id)->first()
                : null,
        ]);
    }

    public function accept(): View
    {
        return view('privacy.accept', [
            'termsVersion' => config('privacy.terms_version'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->update([
            'privacy_terms_accepted_at' => now(),
            'privacy_terms_version' => config('privacy.terms_version'),
        ]);

        return redirect()->route('dashboard');
    }
}
