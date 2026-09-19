<?php

namespace App\Http\Controllers;

use App\Models\ParentModel;
use App\Models\Student;
use App\Models\Driver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileAccessController extends Controller
{
    public function studentId(Student $student): BinaryFileResponse
    {
        $user = Auth::user();

        if (
            $user->role === 'super_admin' ||
            ($user->role === 'admin' && $user->barangay_id === $student->barangay_id) ||
            ($user->role === 'student' && $student->user_id === $user->id)
        ) {
            if (!$student->student_id_photo || !Storage::disk('local')->exists($student->student_id_photo)) {
                abort(404, 'Student ID file not found.');
            }

            return response()->file(
                Storage::disk('local')->path($student->student_id_photo),
                [
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => 'Fri, 01 Jan 1990 00:00:00 GMT',
                ]
            );
        }

        abort(403, 'Unauthorized access to student ID file.');
    }

    public function parentProof(ParentModel $parent): BinaryFileResponse
    {
        $user = Auth::user();

        if (
            $user->role === 'super_admin' ||
            ($user->role === 'admin' && $user->barangay_id === $parent->barangay_id) ||
            ($user->role === 'parent' && $parent->user_id === $user->id)
        ) {
            if (!$parent->proof_document || !Storage::disk('local')->exists($parent->proof_document)) {
                abort(404, 'Parent proof document not found.');
            }

            return response()->file(
                Storage::disk('local')->path($parent->proof_document),
                [
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => 'Fri, 01 Jan 1990 00:00:00 GMT',
                ]
            );
        }

        abort(403, 'Unauthorized access to parent proof document.');
    }

    public function driverLicense(Driver $driver): BinaryFileResponse
    {
        $user = Auth::user();

        if (
            $user->role === 'admin' && $user->barangay_id === $driver->barangay_id
        ) {
            if (!$driver->license_document || !Storage::disk('local')->exists($driver->license_document)) {
                abort(404, 'Driver license document not found.');
            }

            return response()->file(
                Storage::disk('local')->path($driver->license_document),
                [
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => 'Fri, 01 Jan 1990 00:00:00 GMT',
                ]
            );
        }

        abort(403, 'Unauthorized access to driver license document.');
    }
}
