<?php

namespace App\Http\Controllers;

use App\Models\BoardingLog;
use App\Models\Announcement;
use App\Models\Bus;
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
        $barangayId = $user->barangay_id;

        $totalStudents = Student::where('barangay_id', $barangayId)->count();
        $totalParents = ParentModel::where('barangay_id', $barangayId)->count();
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
            'recentFeedback'
        ));
    }

    public function generalDashboard(): View
    {
        return view('dashboards.general');
    }
}
