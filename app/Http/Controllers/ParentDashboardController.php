<?php

namespace App\Http\Controllers;

use App\Models\ParentModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParentDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $parent = ParentModel::where('user_id', $user->id)->first();

        return view('parent.dashboard', compact('parent'));
    }
}