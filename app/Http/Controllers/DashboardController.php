<?php

namespace App\Http\Controllers;

use App\Models\BoardingLog;
use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\Bus;
use App\Models\ContactRequest;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        $studentCounts = Student::select('barangay_id', DB::raw('COUNT(*) as total'))
            ->visibleToCompany()
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $parentCounts = ParentModel::select('barangay_id', DB::raw('COUNT(*) as total'))
            ->visibleToCompany()
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $driverCounts = Driver::select('barangay_id', DB::raw('COUNT(*) as total'))
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $busCounts = Bus::select('barangay_id', DB::raw('COUNT(*) as total'))
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $routeCounts = RouteModel::select('barangay_id', DB::raw('COUNT(*) as total'))
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $adminCounts = User::where('role', 'admin')
            ->whereNotNull('barangay_id')
            ->select('barangay_id', DB::raw('COUNT(*) as total'))
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $activeAdminCounts = User::where('role', 'admin')
            ->where('is_active', true)
            ->whereNotNull('barangay_id')
            ->select('barangay_id', DB::raw('COUNT(*) as total'))
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $inactiveAdminCounts = User::where('role', 'admin')
            ->where('is_active', false)
            ->whereNotNull('barangay_id')
            ->select('barangay_id', DB::raw('COUNT(*) as total'))
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $activeTripCounts = Trip::where('trip_status', 'active')
            ->select('barangay_id', DB::raw('COUNT(*) as total'))
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $latestTripActivity = Trip::select('barangay_id', DB::raw('MAX(updated_at) as latest_activity'))
            ->groupBy('barangay_id')
            ->pluck('latest_activity', 'barangay_id');

        $busStatusCounts = Bus::select('barangay_id', 'status', DB::raw('COUNT(*) as total'))
            ->groupBy('barangay_id', 'status')
            ->get()
            ->groupBy('barangay_id');

        $barangayFleetOverview = Barangay::orderBy('name')
            ->get(['id', 'name', 'is_active', 'is_test'])
            ->map(function (Barangay $barangay) use (
                $studentCounts,
                $parentCounts,
                $driverCounts,
                $busCounts,
                $routeCounts,
                $adminCounts,
                $activeAdminCounts,
                $inactiveAdminCounts,
                $activeTripCounts,
                $latestTripActivity,
                $busStatusCounts
            ): array {
                $busStatuses = $busStatusCounts->get($barangay->id, collect())
                    ->pluck('total', 'status');

                $lastActivity = $latestTripActivity[$barangay->id] ?? null;

                return [
                    'id' => $barangay->id,
                    'name' => $barangay->name,
                    'is_active' => $barangay->is_active,
                    'is_test' => $barangay->is_test,
                    'admins' => (int) ($adminCounts[$barangay->id] ?? 0),
                    'active_admins' => (int) ($activeAdminCounts[$barangay->id] ?? 0),
                    'inactive_admins' => (int) ($inactiveAdminCounts[$barangay->id] ?? 0),
                    'students' => (int) ($studentCounts[$barangay->id] ?? 0),
                    'parents' => (int) ($parentCounts[$barangay->id] ?? 0),
                    'drivers' => (int) ($driverCounts[$barangay->id] ?? 0),
                    'buses' => (int) ($busCounts[$barangay->id] ?? 0),
                    'routes' => (int) ($routeCounts[$barangay->id] ?? 0),
                    'available_buses' => (int) ($busStatuses['available'] ?? 0),
                    'maintenance_buses' => (int) ($busStatuses['maintenance'] ?? 0),
                    'not_available_buses' => (int) ($busStatuses['not_available'] ?? 0),
                    'active_trips' => (int) ($activeTripCounts[$barangay->id] ?? 0),
                    'last_activity' => $lastActivity
                        ? \Illuminate\Support\Carbon::parse($lastActivity)->format('M d, Y h:i A')
                        : 'No trip activity',
                ];
            });

        return view('dashboards.super-admin', compact(
            'unreadContactRequests',
            'totalBarangays',
            'activeBarangays',
            'inactiveBarangays',
            'totalBarangayAdmins',
            'activeBarangayAdmins',
            'inactiveBarangayAdmins',
            'totalStudents',
            'totalParents',
            'totalDrivers',
            'totalBuses',
            'totalRoutes',
            'activeTrips',
            'barangayFleetOverview'
        ));
    }

    public function superAdminBarangaySummary(Barangay $barangay): View
    {
        $totalStudents = Student::where('barangay_id', $barangay->id)->visibleToCompany()->count();
        $totalParents = ParentModel::where('barangay_id', $barangay->id)->visibleToCompany()->count();
        $totalDrivers = Driver::where('barangay_id', $barangay->id)->count();
        $activeDrivers = Driver::where('barangay_id', $barangay->id)
            ->where('is_active', true)
            ->count();
        $inactiveDrivers = Driver::where('barangay_id', $barangay->id)
            ->where('is_active', false)
            ->count();
        $totalBuses = Bus::where('barangay_id', $barangay->id)->count();
        $availableBuses = Bus::where('barangay_id', $barangay->id)
            ->where('status', 'available')
            ->count();
        $maintenanceBuses = Bus::where('barangay_id', $barangay->id)
            ->where('status', 'maintenance')
            ->count();
        $notAvailableBuses = Bus::where('barangay_id', $barangay->id)
            ->where('status', 'not_available')
            ->count();
        $totalRoutes = RouteModel::where('barangay_id', $barangay->id)->count();
        $activeTrips = Trip::where('barangay_id', $barangay->id)
            ->where('trip_status', 'active')
            ->count();
        $totalAdmins = User::where('role', 'admin')
            ->where('barangay_id', $barangay->id)
            ->count();
        $activeAdmins = User::where('role', 'admin')
            ->where('barangay_id', $barangay->id)
            ->where('is_active', true)
            ->count();
        $inactiveAdmins = User::where('role', 'admin')
            ->where('barangay_id', $barangay->id)
            ->where('is_active', false)
            ->count();

        $activeTripsByBus = Trip::where('barangay_id', $barangay->id)
            ->where('trip_status', 'active')
            ->whereNotNull('bus_id')
            ->select('bus_id', DB::raw('COUNT(*) as total'))
            ->groupBy('bus_id')
            ->pluck('total', 'bus_id');

        $latestTripsByBus = Trip::where('barangay_id', $barangay->id)
            ->whereNotNull('bus_id')
            ->select('bus_id', DB::raw('MAX(updated_at) as latest_activity'))
            ->groupBy('bus_id')
            ->pluck('latest_activity', 'bus_id');

        $buses = Bus::with(['driver', 'route'])
            ->where('barangay_id', $barangay->id)
            ->orderBy('bus_name')
            ->get()
            ->map(function (Bus $bus) use ($activeTripsByBus, $latestTripsByBus): array {
                $lastActivity = $latestTripsByBus[$bus->id] ?? null;

                return [
                    'name' => $bus->bus_name,
                    'plate_number' => $bus->plate_number,
                    'status' => $bus->status,
                    'route' => $bus->route?->route_name ?? 'No route assigned',
                    'driver' => $bus->driver?->full_name ?? 'No driver assigned',
                    'active_trips' => (int) ($activeTripsByBus[$bus->id] ?? 0),
                    'last_activity' => $lastActivity
                        ? \Illuminate\Support\Carbon::parse($lastActivity)->format('M d, Y h:i A')
                        : 'No trip activity',
                ];
            });

        return view('superadmin.barangay-summary', compact(
            'barangay',
            'totalStudents',
            'totalParents',
            'totalDrivers',
            'activeDrivers',
            'inactiveDrivers',
            'totalBuses',
            'availableBuses',
            'maintenanceBuses',
            'notAvailableBuses',
            'totalRoutes',
            'activeTrips',
            'totalAdmins',
            'activeAdmins',
            'inactiveAdmins',
            'buses'
        ));
    }

    public function adminDashboard(): View
    {
        $user = Auth::user();
        $barangayId = $user->barangay_id;
        $company = Barangay::find($barangayId);
        $expiredPermitDate = $company?->hasExpiredBusinessPermit()
            ? $company->business_permit_expiry_date
            : null;

        $totalStudents = Student::where('barangay_id', $barangayId)->visibleToCompany()->count();
        $totalParents = ParentModel::where('barangay_id', $barangayId)->visibleToCompany()->count();
        $totalDrivers = Driver::where('barangay_id', $barangayId)->count();
        $totalBuses = Bus::where('barangay_id', $barangayId)->count();
        $totalRoutes = RouteModel::where('barangay_id', $barangayId)->count();
        $totalSchedules = Schedule::where('barangay_id', $barangayId)->count();
        $totalPickupPoints = PickupPoint::where('barangay_id', $barangayId)->count();

        $activeTrips = Trip::where('barangay_id', $barangayId)
            ->where('trip_status', 'active')
            ->count();

        $availableBuses = Bus::where('barangay_id', $barangayId)
            ->where('status', 'available')
            ->count();

        $waitingRequests = StudentWaitingState::where('barangay_id', $barangayId)
            ->where('action_type', 'wait_request')
            ->where('is_active', true)
            ->count();

        $activeAnnouncements = Announcement::where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->count();

        $submittedFeedback = StudentFeedback::where('barangay_id', $barangayId)
            ->where('status', 'submitted')
            ->count();

        $overspeedEvents = OverspeedEvent::where('barangay_id', $barangayId)->count();

        $recentApprovedStudents = Student::where('barangay_id', $barangayId)
            ->where('status', 'approved')
            ->latest('updated_at')
            ->limit(3)
            ->get()
            ->map(function (Student $student): array {
                return [
                    'type' => 'Student Approved',
                    'details' => $student->full_name . ' was approved.',
                    'date' => optional($student->updated_at)->format('M d, Y h:i A'),
                    'sort_date' => $student->updated_at,
                ];
            });

        $recentTrips = Trip::with(['driver', 'bus'])
            ->where('barangay_id', $barangayId)
            ->latest('started_at')
            ->limit(3)
            ->get()
            ->map(function (Trip $trip): array {
                $driverName = $trip->driver?->full_name ?: 'Driver';
                $busName = $trip->bus?->bus_name ?: 'assigned bus';

                return [
                    'type' => 'Trip ' . ucfirst($trip->trip_status),
                    'details' => $driverName . ' handled ' . $busName . '.',
                    'date' => optional($trip->started_at)->format('M d, Y h:i A'),
                    'sort_date' => $trip->started_at,
                ];
            });

        $recentBoardingLogs = BoardingLog::with(['student', 'bus'])
            ->where('barangay_id', $barangayId)
            ->latest('boarded_at')
            ->limit(3)
            ->get()
            ->map(function (BoardingLog $boardingLog): array {
                $studentName = $boardingLog->student?->full_name ?: 'A student';
                $busName = $boardingLog->bus?->bus_name ?: 'the assigned bus';

                return [
                    'type' => 'Boarding Logged',
                    'details' => $studentName . ' boarded ' . $busName . '.',
                    'date' => optional($boardingLog->boarded_at)->format('M d, Y h:i A'),
                    'sort_date' => $boardingLog->boarded_at,
                ];
            });

        $recentActivities = $recentApprovedStudents
            ->concat($recentTrips)
            ->concat($recentBoardingLogs)
            ->sortByDesc('sort_date')
            ->take(6)
            ->map(function (array $activity): array {
                unset($activity['sort_date']);

                return $activity;
            })
            ->values()
            ->all();

        $recentAnnouncements = Announcement::where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->latest('published_at')
            ->latest('created_at')
            ->limit(3)
            ->get();

        $recentFeedback = StudentFeedback::with('student')
            ->where('barangay_id', $barangayId)
            ->latest('submitted_at')
            ->latest('created_at')
            ->limit(3)
            ->get();

        return view('dashboards.admin', compact(
            'user',
            'totalStudents',
            'totalParents',
            'totalDrivers',
            'totalBuses',
            'totalRoutes',
            'totalSchedules',
            'totalPickupPoints',
            'activeTrips',
            'availableBuses',
            'waitingRequests',
            'activeAnnouncements',
            'submittedFeedback',
            'overspeedEvents',
            'recentActivities',
            'recentAnnouncements',
            'recentFeedback',
            'expiredPermitDate'
        ));
    }

    public function generalDashboard(): View
    {
        return view('dashboards.general');
    }
}
