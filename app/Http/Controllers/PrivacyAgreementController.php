<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrivacyAgreementController extends Controller
{
    public function show(): View
    {
        return view('privacy.agreement', [
            'termsVersion' => config('privacy.terms_version'),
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
