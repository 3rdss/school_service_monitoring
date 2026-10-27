<?php

use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\BoardingLog;
use App\Models\Bus;
use App\Models\Driver;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentWaitingState;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows same-Company Student activity Wait Request history and a distinct Student Trips table', function () {
    $context = adminStudentActivityContext();
    $recordedAt = now()->setSecond(0);

    AuditLog::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'action_type' => 'qr_boarding_validated',
        'description' => 'Boarding recorded.',
        'logged_at' => $recordedAt,
    ]);

    AuditLog::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $context['student']->id,
        'action_type' => 'wait_request',
        'description' => 'Student Activity Test Student asked the driver to wait.',
        'logged_at' => $recordedAt->copy()->subMinute(),
    ]);

    AuditLog::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'action_type' => 'driver_wait_response',
        'description' => 'Driver Activity Test Driver responded to the wait request: wait 5 minutes.',
        'logged_at' => $recordedAt->copy()->subMinutes(2),
    ]);

    AuditLog::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $context['student']->id,
        'action_type' => 'student_registration_approved',
        'description' => 'Activity Test Administrator approved Student Activity Test Student\'s registration.',
        'logged_at' => $recordedAt->copy()->subMinutes(3),
    ]);

    StudentWaitingState::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $context['student']->id,
        'bus_id' => $context['bus']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'trip_id' => $context['trip']->id,
        'driver_id' => $context['driver']->id,
        'action_type' => 'wait_request',
        'driver_response' => 'wait_5_minutes',
        'lifecycle_status' => 'expired',
        'requested_at' => $recordedAt->copy()->subMinutes(8),
        'driver_responded_at' => $recordedAt->copy()->subMinutes(7),
        'expires_at' => $recordedAt->copy()->subMinutes(2),
        'completed_at' => $recordedAt->copy()->subMinutes(2),
        'is_active' => false,
    ]);

    BoardingLog::create([
        'barangay_id' => $context['company']->id,
        'student_id' => $context['student']->id,
        'driver_id' => $context['driver']->id,
        'bus_id' => $context['bus']->id,
        'trip_id' => $context['trip']->id,
        'route_model_id' => $context['route']->id,
        'pickup_point_id' => $context['pickupPoint']->id,
        'boarded_at' => $recordedAt,
        'boarding_status' => 'boarded',
        'scan_source' => 'qr',
    ]);

    $this->actingAs($context['admin'])
        ->get(route('admin.students.show', $context['student']))
        ->assertOk()
        ->assertSee('Activity History')
        ->assertSee('Wait Request History')
        ->assertSee('Student Trips')
        // Bus and Driver are separate columns in the Student Trips table.
        ->assertSeeInOrder(['id="student-trips"', '<th>Trip</th>', '<th>Bus</th>', '<th>Driver</th>', '<th>Pickup Point</th>', '<th>Boarding Method</th>'], false)
        ->assertSeeInOrder(['id="student-trips"', '<td data-label="Bus">Student Activity Bus</td>', '<td data-label="Driver">Activity Test Driver</td>'], false)
        ->assertDontSee('Bus / Driver')
        ->assertSee('Performed By')
        ->assertSee('Action Taken')
        ->assertSee('Student: Activity Test Student')
        ->assertSee('Driver: Activity Test Driver')
        ->assertSee('Administrator: Activity Test Administrator')
        ->assertSee('Validated QR boarding')
        ->assertSee('Requested Driver wait')
        ->assertSee('Approved registration')
        ->assertSee('Not recorded')
        ->assertDontSee('Activity Test Administrator approved Student Activity Test Student\'s registration.')
        ->assertSee('Expired')
        ->assertSee('Dynamic QR')
        ->assertSee($recordedAt->format('M d, Y'))
        ->assertSee($recordedAt->format('g:i A'))
        ->assertSee(route('admin.trip-history.show', $context['trip']->id));
});

it('forbids a Company Admin from viewing another Company Student history', function () {
    $context = adminStudentActivityContext();
    $otherCompany = Barangay::create(['name' => 'Other Student History Company', 'is_active' => true]);
    $otherStudentUser = User::factory()->create([
        'role' => 'student',
        'barangay_id' => $otherCompany->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $otherStudent = Student::create([
        'user_id' => $otherStudentUser->id,
        'barangay_id' => $otherCompany->id,
        'student_id_number' => '2099999999',
        'full_name' => 'Other Company Student',
        'status' => 'approved',
        'is_approved' => true,
    ]);

    $this->actingAs($context['admin'])
        ->get(route('admin.students.show', $otherStudent))
        ->assertForbidden();
});

it('links every Student Management row to its focused activity page', function () {
    $context = adminStudentActivityContext();

    $this->actingAs($context['admin'])
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertSee('View Activity')
        ->assertSee(route('admin.students.show', $context['student']));
});

function adminStudentActivityContext(): array
{
    $company = Barangay::create(['name' => 'Student Activity Company', 'is_active' => true]);
    $admin = User::factory()->create([
        'role' => 'admin',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $studentUser = User::factory()->create([
        'role' => 'student',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'barangay_id' => $company->id,
        'student_id_number' => '2088888888',
        'full_name' => 'Activity Test Student',
        'course' => 'BSIT',
        'year_level' => '4th Year',
        'status' => 'approved',
        'is_approved' => true,
    ]);
    $route = RouteModel::create([
        'barangay_id' => $company->id,
        'route_name' => 'Student Activity Route',
    ]);
    $bus = Bus::create([
        'barangay_id' => $company->id,
        'route_id' => $route->id,
        'bus_name' => 'Student Activity Bus',
        'plate_number' => 'ACT-1001',
        'status' => 'available',
        'capacity' => 30,
    ]);
    $driverUser = User::factory()->create([
        'role' => 'driver',
        'barangay_id' => $company->id,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ]);
    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'barangay_id' => $company->id,
        'bus_id' => $bus->id,
        'full_name' => 'Activity Test Driver',
        'email' => 'activity-test-driver@example.test',
        'contact_number' => '09170000001',
        'license_number' => 'ACT-DL-1001',
        'is_active' => true,
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $company->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Activity Test Pickup',
    ]);
    $trip = Trip::create([
        'barangay_id' => $company->id,
        'driver_id' => $driver->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'trip_status' => 'ended',
        'trip_direction' => 'outbound',
        'started_at' => now()->subHour(),
        'ended_at' => now()->subMinutes(20),
    ]);

    return compact('company', 'admin', 'studentUser', 'student', 'route', 'bus', 'driverUser', 'driver', 'pickupPoint', 'trip');
}
