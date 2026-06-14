<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OverspeedEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminOverspeedController extends Controller
{
    public function index(Request $request): View
    {
        $admin = Auth::user();
        $barangay = $admin->barangay()->firstOrFail();

        $preset = $request->query('preset', 'all');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');
        $search = trim((string) $request->query('search', ''));

        $overspeedSummaryQuery = OverspeedEvent::where('barangay_id', $barangay->id);
        $eventsToday = (clone $overspeedSummaryQuery)
            ->whereDate('detected_at', now()->toDateString())
            ->count();
        $affectedDrivers = (clone $overspeedSummaryQuery)
            ->distinct('driver_id')
            ->count('driver_id');
        $highestDetectedSpeed = (float) ((clone $overspeedSummaryQuery)->max('detected_speed_kmh') ?? 0);

        $overspeedEventsQuery = OverspeedEvent::with(['driver', 'bus', 'trip'])
            ->where('barangay_id', $barangay->id);

        if ($preset === 'today') {
            $overspeedEventsQuery->whereDate('detected_at', now()->toDateString());
        } elseif ($preset === 'this_week') {
            $overspeedEventsQuery->whereBetween('detected_at', [
                now()->startOfWeek(),
                now()->endOfWeek(),
            ]);
        } elseif ($preset === 'this_month') {
            $overspeedEventsQuery->whereYear('detected_at', now()->year)
                ->whereMonth('detected_at', now()->month);
        }

        if (!empty($fromDate)) {
            $overspeedEventsQuery->whereDate('detected_at', '>=', $fromDate);
        }

        if (!empty($toDate)) {
            $overspeedEventsQuery->whereDate('detected_at', '<=', $toDate);
        }

        if ($search !== '') {
            $overspeedEventsQuery->where(function ($query) use ($search) {
                $query->whereHas('driver', function ($driverQuery) use ($search) {
                    $driverQuery->where('full_name', 'like', '%' . $search . '%');
                })->orWhereHas('bus', function ($busQuery) use ($search) {
                    $busQuery->where('bus_name', 'like', '%' . $search . '%');
                });
            });
        }

        $overspeedEvents = $overspeedEventsQuery
            ->latest('detected_at')
            ->latest('id')
            ->paginate(20)
            ->appends($request->query());

        return view('admin.overspeed.index', compact(
            'barangay',
            'overspeedEvents',
            'preset',
            'fromDate',
            'toDate',
            'search',
            'eventsToday',
            'affectedDrivers',
            'highestDetectedSpeed'
        ));
    }

    public function updateSpeedLimit(Request $request): RedirectResponse
    {
        $admin = Auth::user();
        $barangay = $admin->barangay()->firstOrFail();

        $validated = $request->validate([
            'overspeed_limit_kmh' => 'required|integer|min:1|max:300',
        ]);

        $barangay->update([
            'overspeed_limit_kmh' => (int) $validated['overspeed_limit_kmh'],
        ]);

        return redirect()
            ->route('admin.overspeed.index')
            ->with('success', 'Overspeed speed limit updated successfully.');
    }
}
