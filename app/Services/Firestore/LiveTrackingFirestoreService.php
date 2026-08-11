<?php

namespace App\Services\Firestore;

use App\Models\Bus;
use App\Models\Driver;
use App\Models\RouteModel;
use App\Models\Trip;
use DateTimeInterface;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class LiveTrackingFirestoreService
{
    public function isConfigured(): bool
    {
        $projectId = config('firebase.project_id');
        $credentialsPath = config('firebase.credentials_path');

        return !empty($projectId)
            && !empty($credentialsPath)
            && file_exists($credentialsPath);
    }

    public function syncTripStarted(Trip $trip): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Firebase Firestore is not configured correctly.');
        }

        $bus = Bus::findOrFail($trip->bus_id);
        $driver = Driver::findOrFail($trip->driver_id);
        $route = RouteModel::find($trip->route_model_id);

        $liveBusPayload = [
            'barangay_id' => $trip->barangay_id,
            'bus_id' => $trip->bus_id,
            'trip_id' => $trip->id,
            'driver_id' => $trip->driver_id,
            'route_model_id' => $trip->route_model_id,
            'bus_name' => $bus->bus_name,
            'plate_number' => $bus->plate_number,
            'bus_status' => $bus->status,
            'driver_name' => $driver->full_name,
            'route_name' => $route?->route_name,
            'trip_direction' => $trip->trip_direction,
            'is_trip_active' => true,
            'trip_status' => 'active',
            'operational_status' => $trip->trip_direction === 'return' ? 'arrived' : 'on_the_way',
            'operational_status_context' => $trip->trip_direction === 'return' ? 'School' : null,
            'current_latitude' => null,
            'current_longitude' => null,
            'current_speed_kmh' => null,
            'last_location_at' => null,
            'started_at' => $trip->started_at,
            'ended_at' => null,
            'waiting_summary' => [],
            'source' => 'laravel_backend',
            'last_synced_at' => now(),
        ];

        $activeTripPayload = [
            'barangay_id' => $trip->barangay_id,
            'trip_id' => $trip->id,
            'bus_id' => $trip->bus_id,
            'driver_id' => $trip->driver_id,
            'route_model_id' => $trip->route_model_id,
            'bus_name' => $bus->bus_name,
            'driver_name' => $driver->full_name,
            'route_name' => $route?->route_name,
            'trip_direction' => $trip->trip_direction,
            'is_active' => true,
            'trip_status' => 'active',
            'operational_status' => $trip->trip_direction === 'return' ? 'arrived' : 'on_the_way',
            'operational_status_context' => $trip->trip_direction === 'return' ? 'School' : null,
            'current_latitude' => null,
            'current_longitude' => null,
            'current_speed_kmh' => null,
            'last_location_at' => null,
            'started_at' => $trip->started_at,
            'ended_at' => null,
            'source' => 'laravel_backend',
            'last_synced_at' => now(),
        ];

        $this->patchDocument(
            "barangays/{$trip->barangay_id}/live_buses/{$trip->bus_id}",
            $liveBusPayload
        );

        $this->patchDocument(
            "barangays/{$trip->barangay_id}/active_trips/{$trip->id}",
            $activeTripPayload
        );
    }

    public function syncTripEnded(Trip $trip): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Firebase Firestore is not configured correctly.');
        }

        $bus = Bus::findOrFail($trip->bus_id);
        $driver = Driver::findOrFail($trip->driver_id);
        $route = RouteModel::find($trip->route_model_id);

        $liveBusPayload = [
            'barangay_id' => $trip->barangay_id,
            'bus_id' => $trip->bus_id,
            'trip_id' => $trip->id,
            'driver_id' => $trip->driver_id,
            'route_model_id' => $trip->route_model_id,
            'bus_name' => $bus->bus_name,
            'plate_number' => $bus->plate_number,
            'bus_status' => $bus->status,
            'driver_name' => $driver->full_name,
            'route_name' => $route?->route_name,
            'is_trip_active' => false,
            'trip_status' => 'ended',
            'operational_status' => 'ended',
            'operational_status_context' => null,
            'current_latitude' => null,
            'current_longitude' => null,
            'current_speed_kmh' => null,
            'last_location_at' => null,
            'started_at' => $trip->started_at,
            'ended_at' => $trip->ended_at,
            'waiting_summary' => [],
            'source' => 'laravel_backend',
            'last_synced_at' => now(),
        ];

        $activeTripPayload = [
            'barangay_id' => $trip->barangay_id,
            'trip_id' => $trip->id,
            'bus_id' => $trip->bus_id,
            'driver_id' => $trip->driver_id,
            'route_model_id' => $trip->route_model_id,
            'bus_name' => $bus->bus_name,
            'driver_name' => $driver->full_name,
            'route_name' => $route?->route_name,
            'is_active' => false,
            'trip_status' => 'ended',
            'operational_status' => 'ended',
            'operational_status_context' => null,
            'current_latitude' => null,
            'current_longitude' => null,
            'current_speed_kmh' => null,
            'last_location_at' => null,
            'started_at' => $trip->started_at,
            'ended_at' => $trip->ended_at,
            'source' => 'laravel_backend',
            'last_synced_at' => now(),
        ];

        $this->patchDocument(
            "barangays/{$trip->barangay_id}/live_buses/{$trip->bus_id}",
            $liveBusPayload
        );

        $this->patchDocument(
            "barangays/{$trip->barangay_id}/active_trips/{$trip->id}",
            $activeTripPayload
        );
    }

    public function syncDriverLocation(
        Trip $trip,
        float $latitude,
        float $longitude,
        ?float $speedKmh = null,
        string $operationalStatus = 'on_the_way',
        ?string $operationalStatusContext = null
    ): void {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Firebase Firestore is not configured correctly.');
        }

        $timestamp = now();

        $liveBusPayload = [
            'trip_id' => $trip->id,
            'route_model_id' => $trip->route_model_id,
            'trip_direction' => $trip->trip_direction,
            'is_trip_active' => true,
            'trip_status' => 'active',
            'operational_status' => $operationalStatus,
            'operational_status_context' => $operationalStatusContext,
            'current_latitude' => $latitude,
            'current_longitude' => $longitude,
            'current_speed_kmh' => $speedKmh,
            'last_location_at' => $timestamp,
            'last_synced_at' => $timestamp,
        ];

        $activeTripPayload = [
            'is_active' => true,
            'trip_status' => 'active',
            'operational_status' => $operationalStatus,
            'operational_status_context' => $operationalStatusContext,
            'trip_direction' => $trip->trip_direction ?? 'outbound',
            'current_latitude' => $latitude,
            'current_longitude' => $longitude,
            'current_speed_kmh' => $speedKmh,
            'last_location_at' => $timestamp,
            'last_synced_at' => $timestamp,
        ];

        $this->patchDocument(
            "barangays/{$trip->barangay_id}/live_buses/{$trip->bus_id}",
            $liveBusPayload
        );

        $this->patchDocument(
            "barangays/{$trip->barangay_id}/active_trips/{$trip->id}",
            $activeTripPayload
        );
    }

    public function syncTripDirectionCorrected(Trip $trip): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Firebase Firestore is not configured correctly.');
        }

        $payload = [
            'trip_direction' => $trip->trip_direction,
            'trip_status' => 'active',
            'operational_status' => $trip->trip_direction === 'return' ? 'arrived' : 'on_the_way',
            'operational_status_context' => $trip->trip_direction === 'return' ? 'School' : null,
            'is_trip_active' => true,
            'last_synced_at' => now(),
        ];

        $activeTripPayload = [
            'trip_direction' => $trip->trip_direction,
            'trip_status' => 'active',
            'operational_status' => $trip->trip_direction === 'return' ? 'arrived' : 'on_the_way',
            'operational_status_context' => $trip->trip_direction === 'return' ? 'School' : null,
            'is_active' => true,
            'last_synced_at' => now(),
        ];

        $this->patchDocument(
            "barangays/{$trip->barangay_id}/live_buses/{$trip->bus_id}",
            $payload
        );

        $this->patchDocument(
            "barangays/{$trip->barangay_id}/active_trips/{$trip->id}",
            $activeTripPayload
        );
    }

    public function syncTripDeparted(Trip $trip): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Firebase Firestore is not configured correctly.');
        }

        $timestamp = now();

        $this->patchDocument("barangays/{$trip->barangay_id}/live_buses/{$trip->bus_id}", [
            'trip_status' => 'active',
            'operational_status' => 'departed',
            'operational_status_context' => $trip->trip_direction === 'return' ? 'School' : null,
            'is_trip_active' => true,
            'last_synced_at' => $timestamp,
        ]);

        $this->patchDocument("barangays/{$trip->barangay_id}/active_trips/{$trip->id}", [
            'trip_status' => 'active',
            'operational_status' => 'departed',
            'operational_status_context' => $trip->trip_direction === 'return' ? 'School' : null,
            'is_active' => true,
            'last_synced_at' => $timestamp,
        ]);
    }

    private function patchDocument(string $documentPath, array $payload): void
    {
        $accessToken = $this->getAccessToken();

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->patch($this->documentUrl($documentPath), [
                'fields' => $this->toFirestoreFields($payload),
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Firestore sync failed: ' . $response->status() . ' - ' . $response->body()
            );
        }
    }

    private function documentUrl(string $documentPath): string
    {
        $projectId = config('firebase.project_id');
        $database = config('firebase.firestore_database');

        return "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/{$database}/documents/{$documentPath}";
    }

    private function getAccessToken(): string
    {
        $credentials = new ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/datastore'],
            config('firebase.credentials_path')
        );

        $tokenData = $credentials->fetchAuthToken();

        if (!isset($tokenData['access_token'])) {
            throw new RuntimeException('Unable to fetch Firebase access token.');
        }

        return $tokenData['access_token'];
    }

    private function toFirestoreFields(array $payload): array
    {
        $fields = [];

        foreach ($payload as $key => $value) {
            $fields[$key] = $this->convertValue($value);
        }

        return $fields;
    }

    private function convertValue(mixed $value): array
    {
        if ($value instanceof DateTimeInterface) {
            return [
                'timestampValue' => $value->format('Y-m-d\TH:i:s.u\Z'),
            ];
        }

        if (is_null($value)) {
            return [
                'nullValue' => null,
            ];
        }

        if (is_bool($value)) {
            return [
                'booleanValue' => $value,
            ];
        }

        if (is_int($value)) {
            return [
                'integerValue' => (string) $value,
            ];
        }

        if (is_float($value)) {
            return [
                'doubleValue' => $value,
            ];
        }

        if (is_string($value)) {
            return [
                'stringValue' => $value,
            ];
        }

        if (is_array($value)) {
            if ($this->isAssociativeArray($value)) {
                $fields = [];

                foreach ($value as $nestedKey => $nestedValue) {
                    $fields[$nestedKey] = $this->convertValue($nestedValue);
                }

                return [
                    'mapValue' => [
                        'fields' => $fields,
                    ],
                ];
            }

            $values = [];

            foreach ($value as $item) {
                $values[] = $this->convertValue($item);
            }

            return [
                'arrayValue' => [
                    'values' => $values,
                ],
            ];
        }

        return [
            'stringValue' => (string) $value,
        ];
    }

    private function isAssociativeArray(array $array): bool
    {
        if ($array === []) {
            return false;
        }

        return array_keys($array) !== range(0, count($array) - 1);
    }
}
