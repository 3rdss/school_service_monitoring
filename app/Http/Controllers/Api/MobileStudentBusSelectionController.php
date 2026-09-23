<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileStudentBusSelectionController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->role === 'student', 403, 'Only student accounts can select a bus.');

        $student = Student::where('user_id', $user->id)->firstOrFail();
        abort_unless(
            $student->status === 'approved' && $student->is_approved && $user->is_approved,
            403,
            'Student approval is required.'
        );

        $validated = $request->validate([
            'bus_id' => ['nullable', 'integer'],
        ]);

        $busId = $validated['bus_id'] ?? null;
        if ($busId !== null) {
            Bus::query()
                ->whereKey($busId)
                ->where('barangay_id', $user->barangay_id)
                ->where('status', 'available')
                ->firstOrFail();
        }

        $student->forceFill(['selected_bus_id' => $busId])->save();

        return response()->json([
            'message' => $busId === null ? 'Bus selection cleared.' : 'Bus selection updated.',
            'selected_bus_id' => $busId,
        ]);
    }
}
