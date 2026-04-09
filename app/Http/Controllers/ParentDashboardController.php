<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\ParentModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParentDashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $parent = ParentModel::where('user_id', $user->id)->first();
        $announcements = collect();

        if ($parent && $parent->status === 'approved') {
            $announcements = Announcement::where('barangay_id', $user->barangay_id)
                ->where('is_active', true)
                ->latest('published_at')
                ->latest('id')
                ->get();
        }

        return view('parent.dashboard', compact('parent', 'announcements'));
    }
}