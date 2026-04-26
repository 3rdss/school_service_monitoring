<?php

namespace App\Services\Maps;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleRoutesService
{
    public function computeRouteData(
        float $startLatitude,
        float $startLongitude,
        float $endLatitude,
        float $endLongitude,
        array $intermediateWaypoints = []
    ): array {
        $apiKey = config('services.google_routes.api_key');

        if (!$apiKey) {
            throw new RuntimeException('Google Routes API key is missing.');
        }

        $payload = [
            'origin' => [
                'location' => [
                    'latLng' => [
                        'latitude' => $startLatitude,
                        'longitude' => $startLongitude,
                    ],
                ],
            ],
            'destination' => [
                'location' => [
                    'latLng' => [
                        'latitude' => $endLatitude,
                        'longitude' => $endLongitude,
                    ],
                ],
            ],
            'travelMode' => 'DRIVE',
            'computeAlternativeRoutes' => false,
            'polylineQuality' => 'OVERVIEW',
        ];

        if (!empty($intermediateWaypoints)) {
            $payload['intermediates'] = collect($intermediateWaypoints)
                ->filter(function (array $waypoint) {
                    return isset($waypoint['latitude'], $waypoint['longitude']);
                })
                ->map(function (array $waypoint) {
                    return [
                        'location' => [
                            'latLng' => [
                                'latitude' => (float) $waypoint['latitude'],
                                'longitude' => (float) $waypoint['longitude'],
                            ],
                        ],
                    ];
                })
                ->values()
                ->toArray();
        }

        $response = Http::timeout(15)
            ->acceptJson()
            ->withHeaders([
                'Content-Type' => 'application/json',
                'X-Goog-Api-Key' => $apiKey,
                'X-Goog-FieldMask' => 'routes.polyline.encodedPolyline,routes.legs',
            ])
            ->post('https://routes.googleapis.com/directions/v2:computeRoutes', $payload);

        if (!$response->successful()) {
            throw new RuntimeException('Google Routes API request failed.');
        }

        $data = $response->json();
        $encodedPolyline = data_get($data, 'routes.0.polyline.encodedPolyline');
        $legs = data_get($data, 'routes.0.legs', []);

        if (!is_string($encodedPolyline) || trim($encodedPolyline) === '') {
            throw new RuntimeException('Google Routes API did not return a route polyline.');
        }

        return [
            'polyline' => $encodedPolyline,
            'legs' => $legs,
        ];
    }

    /**
     * @deprecated Use computeRouteData instead.
     */
    public function computeEncodedPolyline(
        float $startLatitude,
        float $startLongitude,
        float $endLatitude,
        float $endLongitude,
        array $intermediateWaypoints = []
    ): string {
        $result = $this->computeRouteData($startLatitude, $startLongitude, $endLatitude, $endLongitude, $intermediateWaypoints);
        return $result['polyline'];
    }
}
