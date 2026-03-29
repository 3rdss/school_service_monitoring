<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function redirect(): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();

        if (!$user) {
            return redirect('/login');
        }

        if ($user->role === 'super_admin') {
            return redirect()->route('superadmin.dashboard');
        }

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->role === 'student') {
            return redirect()->route('student.dashboard');
        }

        if ($user->role === 'parent') {
            return redirect()->route('parent.dashboard');
        }

        if ($user->role === 'driver') {
            return redirect()->route('driver.dashboard');
        }

        return redirect()->route('general.dashboard');
    }

    public function superAdminDashboard(): View
    {
        return view('dashboards.super-admin');
    }

    public function adminDashboard(): View
    {
        $user = Auth::user();

        return view('dashboards.admin', compact('user'));
    }

    public function generalDashboard(): View
    {
        return view('dashboards.general');
    }
}