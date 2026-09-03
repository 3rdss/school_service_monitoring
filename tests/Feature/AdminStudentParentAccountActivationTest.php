<?php

use App\Mail\ParentStatusMail;
use App\Mail\StudentStatusMail;
use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\Bus;
use App\Models\FcmToken;
use App\Models\ParentModel;
use App\Models\PickupPoint;
use App\Models\RouteModel;
use App\Models\Student;
use App\Models\StudentQrToken;
use App\Models\StudentReusableQrCredential;
use Illuminate\Support\Facades\Crypt;
use App\Models\StudentWaitingState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('lets a same-barangay admin deactivate and reactivate an approved student account', function () {
    Mail::fake();

    $barangay = accountActivationBarangay('Student');
    $admin = accountActivationUser('admin', $barangay->id, 'admin-student');
    $studentUser = accountActivationUser('student', $barangay->id, 'student');
    $student = accountActivationStudent($studentUser, $barangay);

    $studentUser->createToken('student-phone', ['mobile:student']);
    FcmToken::create(['user_id' => $studentUser->id, 'token' => 'student-device-token']);
    $qrToken = StudentQrToken::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'token' => hash('sha256', 'student-active-qr'),
        'expires_at' => now()->addMinutes(10),
        'is_active' => true,
    ]);
    $reusableQr = StudentReusableQrCredential::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'token_hash' => hash('sha256', 'student-reusable-qr'),
        'encrypted_token' => Crypt::encryptString(str_repeat('r', 64)),
        'revoked_at' => null,
    ]);
    $route = RouteModel::create([
        'barangay_id' => $barangay->id,
        'route_name' => 'Student Deactivation Route',
    ]);
    $bus = Bus::create([
        'barangay_id' => $barangay->id,
        'route_id' => $route->id,
        'bus_name' => 'Student Deactivation Bus',
        'plate_number' => 'TST'.fake()->unique()->numberBetween(1000, 9999),
        'status' => 'available',
    ]);
    $pickupPoint = PickupPoint::create([
        'barangay_id' => $barangay->id,
        'route_model_id' => $route->id,
        'pickup_point_name' => 'Student Deactivation Pickup',
    ]);
    $waitingState = StudentWaitingState::create([
        'barangay_id' => $barangay->id,
        'student_id' => $student->id,
        'bus_id' => $bus->id,
        'route_model_id' => $route->id,
        'pickup_point_id' => $pickupPoint->id,
        'action_type' => 'wait_request',
        'requested_at' => now(),
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.students.deactivate', $student))
        ->assertRedirect(route('admin.students.index'));

    expect($studentUser->fresh()->is_active)->toBeFalse()
        ->and($student->fresh()->status)->toBe('approved')
        ->and($student->fresh()->is_approved)->toBeTrue()
        ->and($studentUser->tokens()->count())->toBe(0)
        ->and(FcmToken::where('user_id', $studentUser->id)->exists())->toBeFalse()
        ->and($qrToken->fresh()->is_active)->toBeFalse()
        ->and($reusableQr->fresh()->revoked_at)->not->toBeNull()
        ->and($waitingState->fresh()->is_active)->toBeFalse()
        ->and($waitingState->fresh()->completed_at)->not->toBeNull()
        ->and($bus->fresh()->status)->toBe('available');

    $this->assertDatabaseHas('audit_logs', [
        'student_id' => $student->id,
        'action_type' => 'student_account_deactivated',
        'description' => $admin->name.' deactivated Student '.$student->full_name.'\'s account. Dynamic and reusable QR credentials and current waiting actions were closed.',
    ]);
    Mail::assertSent(StudentStatusMail::class, fn (StudentStatusMail $mail) => $mail->statusText === 'deactivated');

    $this->actingAs($admin)
        ->post(route('admin.students.reactivate', $student))
        ->assertRedirect(route('admin.students.index'));

    expect($studentUser->fresh()->is_active)->toBeTrue()
        ->and($qrToken->fresh()->is_active)->toBeFalse()
        ->and($reusableQr->fresh()->revoked_at)->not->toBeNull();

    $this->assertDatabaseHas('audit_logs', [
        'student_id' => $student->id,
        'action_type' => 'student_account_reactivated',
    ]);
    Mail::assertSent(StudentStatusMail::class, fn (StudentStatusMail $mail) => $mail->statusText === 'reactivated');
});

it('lets a same-barangay admin deactivate and reactivate an approved parent account', function () {
    Mail::fake();

    $barangay = accountActivationBarangay('Parent');
    $admin = accountActivationUser('admin', $barangay->id, 'admin-parent');
    $parentUser = accountActivationUser('parent', $barangay->id, 'parent');
    $parent = accountActivationParent($parentUser, $barangay);

    $parentUser->createToken('parent-phone', ['mobile:parent']);
    FcmToken::create(['user_id' => $parentUser->id, 'token' => 'parent-device-token']);

    $this->actingAs($admin)
        ->post(route('admin.parents.deactivate', $parent))
        ->assertRedirect(route('admin.parents.index'));

    expect($parentUser->fresh()->is_active)->toBeFalse()
        ->and($parent->fresh()->status)->toBe('approved')
        ->and($parent->fresh()->is_approved)->toBeTrue()
        ->and($parentUser->tokens()->count())->toBe(0)
        ->and(FcmToken::where('user_id', $parentUser->id)->exists())->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $barangay->id,
        'action_type' => 'parent_account_deactivated',
    ]);
    Mail::assertSent(ParentStatusMail::class, fn (ParentStatusMail $mail) => $mail->statusText === 'deactivated');

    $this->actingAs($admin)
        ->post(route('admin.parents.reactivate', $parent))
        ->assertRedirect(route('admin.parents.index'));

    expect($parentUser->fresh()->is_active)->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'barangay_id' => $barangay->id,
        'action_type' => 'parent_account_reactivated',
    ]);
    Mail::assertSent(ParentStatusMail::class, fn (ParentStatusMail $mail) => $mail->statusText === 'reactivated');
});

it('records future student approval and rejection decisions with the acting admin and reason', function () {
    Mail::fake();

    $barangay = accountActivationBarangay('Student Decisions');
    $admin = accountActivationUser('admin', $barangay->id, 'student-decision-admin');
    $approvedUser = accountActivationUser('student', $barangay->id, 'student-to-approve', [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $rejectedUser = accountActivationUser('student', $barangay->id, 'student-to-reject', [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $approvedStudent = accountActivationStudent($approvedUser, $barangay, [
        'status' => 'pending',
        'is_approved' => false,
    ]);
    $rejectedStudent = accountActivationStudent($rejectedUser, $barangay, [
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.students.approve', $approvedStudent))
        ->assertRedirect(route('admin.students.index'));

    $reason = 'Student ID details need correction.';
    $this->actingAs($admin)
        ->post(route('admin.students.reject', $rejectedStudent), ['rejection_reason' => $reason])
        ->assertRedirect(route('admin.students.index'));

    $this->assertDatabaseHas('audit_logs', [
        'student_id' => $approvedStudent->id,
        'action_type' => 'student_registration_approved',
        'description' => $admin->name.' approved Student '.$approvedStudent->full_name.'\'s registration.',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'student_id' => $rejectedStudent->id,
        'action_type' => 'student_registration_rejected',
        'description' => $admin->name.' rejected Student '.$rejectedStudent->full_name.'\'s registration. Reason: '.$reason,
    ]);
    Mail::assertSent(StudentStatusMail::class, 2);
});

it('records future parent approval and rejection decisions with the acting admin and reason', function () {
    Mail::fake();

    $barangay = accountActivationBarangay('Parent Decisions');
    $admin = accountActivationUser('admin', $barangay->id, 'parent-decision-admin');
    $approvedUser = accountActivationUser('parent', $barangay->id, 'parent-to-approve', [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $rejectedUser = accountActivationUser('parent', $barangay->id, 'parent-to-reject', [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $approvedParent = accountActivationParent($approvedUser, $barangay);
    $approvedParent->update(['status' => 'pending', 'is_approved' => false]);
    $rejectedParent = accountActivationParent($rejectedUser, $barangay);
    $rejectedParent->update(['status' => 'pending', 'is_approved' => false]);

    $this->actingAs($admin)
        ->post(route('admin.parents.approve', $approvedParent))
        ->assertRedirect(route('admin.parents.index'));

    $reason = 'Relationship document needs correction.';
    $this->actingAs($admin)
        ->post(route('admin.parents.reject', $rejectedParent), ['rejection_reason' => $reason])
        ->assertRedirect(route('admin.parents.index'));

    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'parent_registration_approved',
        'description' => $admin->name.' approved Parent '.$approvedParent->full_name.'\'s registration.',
    ]);
    $this->assertDatabaseHas('audit_logs', [
        'action_type' => 'parent_registration_rejected',
        'description' => $admin->name.' rejected Parent '.$rejectedParent->full_name.'\'s registration. Reason: '.$reason,
    ]);
    Mail::assertSent(ParentStatusMail::class, 2);
});

it('forbids an admin from managing student or parent accounts in another barangay', function () {
    $adminBarangay = accountActivationBarangay('Admin Scope');
    $otherBarangay = accountActivationBarangay('Other Scope');
    $admin = accountActivationUser('admin', $adminBarangay->id, 'scope-admin');
    $studentUser = accountActivationUser('student', $otherBarangay->id, 'scope-student');
    $parentUser = accountActivationUser('parent', $otherBarangay->id, 'scope-parent');

    $student = accountActivationStudent($studentUser, $otherBarangay);
    $parent = accountActivationParent($parentUser, $otherBarangay);

    $this->actingAs($admin)
        ->post(route('admin.students.deactivate', $student))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('admin.parents.deactivate', $parent))
        ->assertForbidden();

    expect($studentUser->fresh()->is_active)->toBeTrue()
        ->and($parentUser->fresh()->is_active)->toBeTrue()
        ->and(AuditLog::count())->toBe(0);
});

it('does not expose activation controls for pending registrations', function () {
    $barangay = accountActivationBarangay('Pending');
    $admin = accountActivationUser('admin', $barangay->id, 'pending-admin');
    $studentUser = accountActivationUser('student', $barangay->id, 'pending-student', [
        'approval_status' => 'pending',
        'is_approved' => false,
    ]);
    $student = accountActivationStudent($studentUser, $barangay, [
        'status' => 'pending',
        'is_approved' => false,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertDontSee(route('admin.students.deactivate', $student), false)
        ->assertDontSee(route('admin.students.reactivate', $student), false);

    $this->actingAs($admin)
        ->post(route('admin.students.deactivate', $student))
        ->assertUnprocessable();

    expect($studentUser->fresh()->is_active)->toBeTrue();
});

function accountActivationBarangay(string $label): Barangay
{
    return Barangay::create([
        'name' => $label.' Barangay '.fake()->unique()->numberBetween(1000, 9999),
        'code' => 'AA'.fake()->unique()->numberBetween(1000, 9999),
        'is_active' => true,
    ]);
}

function accountActivationUser(string $role, int $barangayId, string $label, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => ucwords(str_replace('-', ' ', $label)),
        'email' => $label.'-'.fake()->unique()->numberBetween(10000, 99999).'@example.test',
        'password' => 'password',
        'role' => $role,
        'barangay_id' => $barangayId,
        'approval_status' => 'approved',
        'is_approved' => true,
        'is_active' => true,
    ], $overrides));
}

function accountActivationStudent(User $user, Barangay $barangay, array $overrides = []): Student
{
    return Student::create(array_merge([
        'user_id' => $user->id,
        'barangay_id' => $barangay->id,
        'student_id_number' => 'STU'.fake()->unique()->numberBetween(100000, 999999),
        'full_name' => $user->name,
        'email' => $user->email,
        'status' => 'approved',
        'is_approved' => true,
    ], $overrides));
}

function accountActivationParent(User $user, Barangay $barangay): ParentModel
{
    return ParentModel::create([
        'user_id' => $user->id,
        'barangay_id' => $barangay->id,
        'full_name' => $user->name,
        'email' => $user->email,
        'student_id_number' => 'LINK'.fake()->unique()->numberBetween(100000, 999999),
        'relationship' => 'Parent',
        'status' => 'approved',
        'is_approved' => true,
    ]);
}
