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
            'trip',
            'boardingLog',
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

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($innerQuery) use ($search) {
                $innerQuery->where('description', 'like', '%' . $search . '%')
                    ->orWhereHas('student', function ($studentQuery) use ($search) {
                        $studentQuery->where('full_name', 'like', '%' . $search . '%')
                            ->orWhere('student_id_number', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('driver', function ($driverQuery) use ($search) {
                        $driverQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('bus', function ($busQuery) use ($search) {
                        $busQuery->where('bus_name', 'like', '%' . $search . '%')
                            ->orWhere('plate_number', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('route', function ($routeQuery) use ($search) {
                        $routeQuery->where('route_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('pickupPoint', function ($pickupPointQuery) use ($search) {
                        $pickupPointQuery->where('pickup_point_name', 'like', '%' . $search . '%');
                    });
            });
        }

        $auditLogs = $query->paginate(20)->withQueryString();

        $availableActionTypes = AuditLog::where('barangay_id', $admin->barangay_id)
            ->select('action_type')
            ->distinct()
            ->orderBy('action_type')
            ->pluck('action_type')
            ->map(fn (string $actionType): array => [
                'value' => $actionType,
                'label' => AuditLog::labelForActionType($actionType),
            ]);

        return view('admin.audit-logs.index', compact(
            'auditLogs',
            'availableActionTypes'
        ));
    }
}
