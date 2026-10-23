<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use App\Models\Bus;
use App\Models\ContactRequest;
use App\Models\Driver;
use App\Models\ParentModel;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MobileSuperAdminDashboardController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'super_admin') {
            abort(403, 'Only super admin accounts can access this mobile endpoint.');
        }

        $unreadContactRequests = ContactRequest::where('status', 'unread')->count();

        $officialBarangayIds = Barangay::official()->pluck('id');

        $totalBarangays = Barangay::official()->count();
        $activeBarangays = Barangay::official()->where('is_active', true)->count();
        $inactiveBarangays = Barangay::official()->where('is_active', false)->count();
        $totalBarangayAdmins = User::where('role', 'admin')->whereIn('barangay_id', $officialBarangayIds)->count();
        $activeBarangayAdmins = User::where('role', 'admin')
            ->whereIn('barangay_id', $officialBarangayIds)
            ->where('is_active', true)
            ->count();
        $inactiveBarangayAdmins = User::where('role', 'admin')
            ->whereIn('barangay_id', $officialBarangayIds)
            ->where('is_active', false)
            ->count();
        $totalStudents = Student::whereIn('barangay_id', $officialBarangayIds)->visibleToCompany()->count();
        $totalParents = ParentModel::whereIn('barangay_id', $officialBarangayIds)->visibleToCompany()->count();
        $totalDrivers = Driver::whereIn('barangay_id', $officialBarangayIds)->count();
        $totalBuses = Bus::whereIn('barangay_id', $officialBarangayIds)->count();
        $totalRoutes = RouteModel::whereIn('barangay_id', $officialBarangayIds)->count();
        $activeTrips = Trip::whereIn('barangay_id', $officialBarangayIds)->where('trip_status', 'active')->count();

        $barangayCounts = [
            'admins' => User::where('role', 'admin')
                ->whereNotNull('barangay_id')
                ->select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'active_admins' => User::where('role', 'admin')
                ->where('is_active', true)
                ->whereNotNull('barangay_id')
                ->select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'inactive_admins' => User::where('role', 'admin')
                ->where('is_active', false)
                ->whereNotNull('barangay_id')
                ->select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'students' => Student::select('barangay_id', DB::raw('COUNT(*) as total'))
                ->visibleToCompany()
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'parents' => ParentModel::select('barangay_id', DB::raw('COUNT(*) as total'))
                ->visibleToCompany()
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'drivers' => Driver::select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'buses' => Bus::select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'routes' => RouteModel::select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'available_buses' => Bus::where('status', 'available')
                ->select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'maintenance_buses' => Bus::where('status', 'maintenance')
                ->select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'not_available_buses' => Bus::where('status', 'not_available')
                ->select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'active_trips' => Trip::where('trip_status', 'active')
                ->select('barangay_id', DB::raw('COUNT(*) as total'))
                ->groupBy('barangay_id')
                ->pluck('total', 'barangay_id'),
            'latest_activity' => Trip::select('barangay_id', DB::raw('MAX(updated_at) as latest_activity'))
                ->groupBy('barangay_id')
                ->pluck('latest_activity', 'barangay_id'),
        ];

        $barangays = Barangay::orderBy('name')
            ->get(['id', 'name', 'is_active', 'is_test'])
            ->map(function (Barangay $barangay) use ($barangayCounts): array {
                $lastActivity = $barangayCounts['latest_activity'][$barangay->id] ?? null;

                return [
                    'id' => $barangay->id,
                    'name' => $barangay->name,
                    'is_active' => $barangay->is_active,
                    'is_test' => $barangay->is_test,
                    'admins_total' => (int) ($barangayCounts['admins'][$barangay->id] ?? 0),
                    'admins_active' => (int) ($barangayCounts['active_admins'][$barangay->id] ?? 0),
                    'admins_inactive' => (int) ($barangayCounts['inactive_admins'][$barangay->id] ?? 0),
                    'students' => (int) ($barangayCounts['students'][$barangay->id] ?? 0),
                    'parents' => (int) ($barangayCounts['parents'][$barangay->id] ?? 0),
                    'drivers' => (int) ($barangayCounts['drivers'][$barangay->id] ?? 0),
                    'buses' => (int) ($barangayCounts['buses'][$barangay->id] ?? 0),
                    'routes' => (int) ($barangayCounts['routes'][$barangay->id] ?? 0),
                    'available_buses' => (int) ($barangayCounts['available_buses'][$barangay->id] ?? 0),
                    'maintenance_buses' => (int) ($barangayCounts['maintenance_buses'][$barangay->id] ?? 0),
                    'not_available_buses' => (int) ($barangayCounts['not_available_buses'][$barangay->id] ?? 0),
                    'active_trips' => (int) ($barangayCounts['active_trips'][$barangay->id] ?? 0),
                    'last_activity_at' => $lastActivity ? Carbon::parse($lastActivity)->toIso8601String() : null,
                    'last_activity_label' => $lastActivity
                        ? Carbon::parse($lastActivity)->format('M d, Y h:i A')
                        : 'No trip activity',
                    'summary_url' => route('superadmin.barangays.summary', $barangay->id),
                ];
            })
            ->values();

        return response()->json([
            'dashboard' => [
                'role' => 'super_admin',
                'can_view' => true,
                'current_status' => 'System Owner Console',
                'status_message' => 'Super admin mobile dashboard data is available.',
            ],
            'summary' => [
                'unread_contact_requests' => $unreadContactRequests,
                'total_barangays' => $totalBarangays,
                'active_barangays' => $activeBarangays,
                'inactive_barangays' => $inactiveBarangays,
                'total_barangay_admins' => $totalBarangayAdmins,
                'active_barangay_admins' => $activeBarangayAdmins,
                'inactive_barangay_admins' => $inactiveBarangayAdmins,
                'total_students' => $totalStudents,
                'total_parents' => $totalParents,
                'total_drivers' => $totalDrivers,
                'total_buses' => $totalBuses,
                'total_routes' => $totalRoutes,
                'active_trips' => $activeTrips,
            ],
            'web_urls' => [
                'dashboard' => route('superadmin.dashboard'),
                'management' => route('superadmin.management'),
                'contact_requests' => route('superadmin.contact-requests.index'),
            ],
            'barangays' => $barangays,
        ]);
    }
}
