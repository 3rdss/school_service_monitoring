<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $admin = Auth::user();

        $query = $this->filteredQuery($request, (int) $admin->barangay_id)
            ->with([
            'student',
            'driver',
            'bus',
            'route',
            'pickupPoint',
            'trip',
            'boardingLog',
        ])
            ->latest('logged_at')
            ->latest('id');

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

    public function print(Request $request): View
    {
        $admin = Auth::user()->loadMissing('barangay');
        $barangayId = (int) $admin->barangay_id;

        $summaryRows = $this->filteredQuery($request, $barangayId)
            ->selectRaw('action_type, COUNT(*) as total')
            ->groupBy('action_type')
            ->orderByDesc('total')
            ->orderBy('action_type')
            ->get()
            ->map(fn (AuditLog $row): array => [
                'label' => AuditLog::labelForActionType($row->action_type),
                'total' => (int) $row->total,
            ]);

        $auditLogs = $this->filteredQuery($request, $barangayId)
            ->with([
                'student',
                'driver',
                'bus',
                'route',
                'pickupPoint',
                'trip',
                'boardingLog',
            ])
            ->latest('logged_at')
            ->latest('id')
            ->get();

        $selectedActionType = $request->string('action_type')->toString();
        $selectedActionLabel = $selectedActionType !== ''
            ? AuditLog::labelForActionType($selectedActionType)
            : 'All Action Types';

        return view('admin.audit-logs.print', [
            'admin' => $admin,
            'barangayName' => $admin->barangay?->name ?? 'Assigned Barangay',
            'auditLogs' => $auditLogs,
            'summaryRows' => $summaryRows,
            'totalMatchingRecords' => $auditLogs->count(),
            'selectedActionLabel' => $selectedActionLabel,
            'selectedLoggedDate' => $request->string('logged_date')->toString(),
            'selectedSearch' => trim($request->string('search')->toString()),
            'generatedAt' => now('Asia/Manila'),
        ]);
    }

    private function filteredQuery(Request $request, int $barangayId): Builder
    {
        $query = AuditLog::query()->where('barangay_id', $barangayId);

        if ($request->filled('action_type')) {
            $query->where('action_type', $request->string('action_type')->toString());
        }

        if ($request->filled('logged_date')) {
            $query->whereDate('logged_at', $request->string('logged_date')->toString());
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function (Builder $innerQuery) use ($search) {
                $innerQuery->where('description', 'like', '%' . $search . '%')
                    ->orWhereHas('student', function (Builder $studentQuery) use ($search) {
                        $studentQuery->where('full_name', 'like', '%' . $search . '%')
                            ->orWhere('student_id_number', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('driver', function (Builder $driverQuery) use ($search) {
                        $driverQuery->where('full_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('bus', function (Builder $busQuery) use ($search) {
                        $busQuery->where('bus_name', 'like', '%' . $search . '%')
                            ->orWhere('plate_number', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('route', function (Builder $routeQuery) use ($search) {
                        $routeQuery->where('route_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('pickupPoint', function (Builder $pickupPointQuery) use ($search) {
                        $pickupPointQuery->where('pickup_point_name', 'like', '%' . $search . '%');
                    });
            });
        }

        return $query;
    }
}
