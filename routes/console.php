<?php

use App\Models\RouteModel;
use App\Models\PickupPoint;
use App\Services\Maps\GoogleRoutesService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Log;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('routes:backfill-polylines {routeId? : Regenerate one specific route ID only} {--force : Regenerate even if route_polyline already exists}', function (GoogleRoutesService $googleRoutesService) {
    $routeId = $this->argument('routeId');
    $force = (bool) $this->option('force');

    $routesQuery = RouteModel::query()
        ->whereNotNull('start_latitude')
        ->whereNotNull('start_longitude')
        ->whereNotNull('end_latitude')
        ->whereNotNull('end_longitude');

    if ($routeId !== null) {
        $routesQuery->where('id', (int) $routeId);
    }

    if (!$force) {
        $routesQuery->whereNull('route_polyline');
    }

    $routes = $routesQuery
        ->orderBy('id')
        ->get();

    if ($routes->isEmpty()) {
        if ($routeId !== null && $force) {
            $this->info('No eligible route was found for the selected route ID.');
        } elseif ($routeId !== null) {
            $this->info('The selected route either does not exist, lacks complete coordinates, or already has a saved polyline.');
        } elseif ($force) {
            $this->info('No eligible routes with complete coordinates were found for forced polyline regeneration.');
        } else {
            $this->info('No eligible routes were found for polyline backfill.');
        }

        return;
    }

    $successCount = 0;
    $failedCount = 0;

    if ($routeId !== null && $force) {
        $this->info("Found {$routes->count()} eligible route(s) for forced polyline regeneration.");
    } elseif ($routeId !== null) {
        $this->info("Found {$routes->count()} eligible route(s) for targeted polyline backfill.");
    } elseif ($force) {
        $this->info("Found {$routes->count()} eligible route(s) for forced polyline regeneration.");
    } else {
        $this->info("Found {$routes->count()} eligible route(s) for polyline backfill.");
    }

    foreach ($routes as $route) {
        try {
            $intermediateWaypoints = PickupPoint::where('route_model_id', $route->id)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('stop_order')
                ->orderBy('pickup_point_name')
                ->get(['latitude', 'longitude'])
                ->map(function (PickupPoint $pickupPoint) {
                    return [
                        'latitude' => (float) $pickupPoint->latitude,
                        'longitude' => (float) $pickupPoint->longitude,
                    ];
                })
                ->values()
                ->toArray();

            $route->update([
                'route_polyline' => $googleRoutesService->computeEncodedPolyline(
                    (float) $route->start_latitude,
                    (float) $route->start_longitude,
                    (float) $route->end_latitude,
                    (float) $route->end_longitude,
                    $intermediateWaypoints
                ),
            ]);

            $successCount++;
            $this->info("Route {$route->id} backfilled successfully.");
        } catch (\Throwable $exception) {
            $failedCount++;

            Log::warning('Route polyline backfill failed.', [
                'route_id' => $route->id,
                'message' => $exception->getMessage(),
            ]);

            $this->warn("Route {$route->id} failed to backfill. Existing straight-line fallback remains active.");
        }
    }

    $this->newLine();
    $this->info("Route polyline sync complete. Success: {$successCount}. Failed: {$failedCount}.");
})->purpose('Backfill missing road-following polylines for saved routes with valid coordinates');

Schedule::command('notifications:send-bus-delayed')
    ->everyFiveMinutes()
    ->withoutOverlapping();
