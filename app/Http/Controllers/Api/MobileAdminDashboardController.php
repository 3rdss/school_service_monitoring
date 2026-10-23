<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Barangay;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\OverspeedEvent;
use App\Models\PickupPoint;
use App\Models\ParentModel;
use App\Models\RouteModel;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentFeedback;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileAdminDashboardController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            abort(403, 'Only Company Admin accounts can access this mobile endpoint.');
        }

        $barangayId = $user->barangay_id;
        if (!$barangayId) {
            abort(403, 'Company Admin accounts must belong to a Company.');
        }

        $barangay = Barangay::find($barangayId);
        if (!$barangay) {
            abort(404, 'Barangay record not found.');
        }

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
        $activeWaitingRequests = StudentWaitingState::where('barangay_id', $barangayId)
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
            ->values();

        $recentAnnouncements = Announcement::where('barangay_id', $barangayId)
            ->where('is_active', true)
            ->latest('published_at')
            ->latest('created_at')
            ->limit(3)
            ->get()
            ->map(function (Announcement $announcement): array {
                return [
                    'title' => $announcement->title,
                    'body' => $announcement->message,
                    'date' => optional($announcement->published_at ?? $announcement->created_at)->format('M d, Y h:i A'),
                ];
            });

        $recentFeedback = StudentFeedback::with('student')
            ->where('barangay_id', $barangayId)
            ->latest('submitted_at')
            ->latest('created_at')
            ->limit(3)
            ->get()
            ->map(function (StudentFeedback $feedback): array {
                return [
                    'subject' => $feedback->subject,
                    'student_name' => $feedback->student?->full_name ?? 'Student',
                    'category' => $feedback->category,
                    'status' => $feedback->status,
                    'date' => optional($feedback->submitted_at ?? $feedback->created_at)->format('M d, Y h:i A'),
                ];
            });

        return response()->json([
            'dashboard' => [
                'role' => 'admin',
                'can_view' => true,
                'current_status' => 'Company Admin Control Center',
                'status_message' => 'Company Admin mobile dashboard data is available.',
                'barangay' => [
                    'id' => $barangay->id,
                    'name' => $barangay->name,
                    'business_permit_expiry_date' => $barangay->business_permit_expiry_date?->toDateString(),
                    'business_permit_expired' => $barangay->hasExpiredBusinessPermit(),
                ],
            ],
            'summary' => [
                'total_students' => $totalStudents,
                'total_parents' => $totalParents,
                'total_drivers' => $totalDrivers,
                'total_buses' => $totalBuses,
                'total_routes' => $totalRoutes,
                'total_schedules' => $totalSchedules,
                'total_pickup_points' => $totalPickupPoints,
                'active_trips' => $activeTrips,
                'available_buses' => $availableBuses,
                'active_waiting_requests' => $activeWaitingRequests,
                'active_announcements' => $activeAnnouncements,
                'submitted_feedback' => $submittedFeedback,
                'overspeed_events' => $overspeedEvents,
            ],
            'web_urls' => [
                'dashboard' => route('admin.dashboard'),
                'management' => route('admin.students.index'),
                'students' => route('admin.students.index'),
                'parents' => route('admin.parents.index'),
                'drivers' => route('admin.drivers.index'),
                'buses' => route('admin.buses.index'),
                'routes' => route('admin.routes.index'),
                'schedules' => route('admin.schedules.index'),
                'pickup_points' => route('admin.pickup-points.index'),
                'announcements' => route('admin.announcements.index'),
                'audit_logs' => route('admin.audit-logs.index'),
                'analytics' => route('admin.analytics.index'),
                'overspeed' => route('admin.overspeed.index'),
                'live_monitoring' => route('admin.live-monitoring.index'),
                'feedback' => route('admin.feedback.index'),
                'trip_history' => route('admin.trip-history.index'),
            ],
            'recent_activities' => $recentActivities,
            'recent_announcements' => $recentAnnouncements,
            'recent_feedback' => $recentFeedback,
        ]);
    }
}
