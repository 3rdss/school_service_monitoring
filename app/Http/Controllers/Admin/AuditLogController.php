<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $admin = Auth::user();

        $query = AuditLog::with([
            'student',
            'driver',
            'bus',
            'route',
            'pickupPoint',
        ])
            ->where('barangay_id', $admin->barangay_id)
            ->latest('logged_at')
            ->latest('id');

        if ($request->filled('action_type')) {
            $query->where('action_type', $request->string('action_type')->toString());
        }

        if ($request->filled('logged_date')) {
            $query->whereDate('logged_at', $request->string('logged_date')->toString());
        }

        $auditLogs = $query->paginate(20)->withQueryString();

        $availableActionTypes = AuditLog::where('barangay_id', $admin->barangay_id)
            ->select('action_type')
            ->distinct()
            ->orderBy('action_type')
            ->pluck('action_type');

        return view('admin.audit-logs.index', compact(
            'auditLogs',
            'availableActionTypes'
        ));
    }
}