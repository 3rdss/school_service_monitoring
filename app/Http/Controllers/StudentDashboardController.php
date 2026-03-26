<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $student = Student::where('user_id', $user->id)->first();

        return view('student.dashboard', compact('student'));
    }
}