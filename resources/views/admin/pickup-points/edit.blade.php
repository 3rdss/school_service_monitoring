@extends('layouts.app')

@section('content')
@include('partials.admin-pickup-management-styles')
<div class="pickup-management container py-4 py-lg-5">
    <div class="pickup-management-header card mb-4"><div class="card-body p-4"><div class="d-flex align-items-start gap-3">
        <div class="pickup-management-icon" aria-hidden="true">@include('partials.admin-dashboard-icon',['name'=>'pickup'])</div>
        <div><div class="text-uppercase small fw-bold text-success mb-1">Route Stop</div><h1 class="h3 fw-bold mb-2">Edit {{ $pickupPoint->pickup_point_name }}</h1><p class="text-muted mb-0">Update its route order, pickup location, and geofence radius.</p></div>
    </div></div></div>

    <div class="pickup-management-panel card">
        <div class="card-body p-4">
            <form action="{{ route('admin.pickup-points.update', $pickupPoint) }}" method="POST" data-submit-guard="true">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="pickup_point_name" class="form-label">Pickup Point Name</label>
                        <input
                            type="text"
                            name="pickup_point_name"
                            id="pickup_point_name"
                            class="form-control @error('pickup_point_name') is-invalid @enderror"
                            value="{{ old('pickup_point_name', $pickupPoint->pickup_point_name) }}"
                            required
                        >
                        @error('pickup_point_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="route_model_id" class="form-label">Route</label>
                        <select
                            name="route_model_id"
                            id="route_model_id"
                            class="form-select @error('route_model_id') is-invalid @enderror"
                            required
                        >
                            <option value="">Select Route</option>
                            @foreach ($routes as $route)
                                <option
                                    value="{{ $route->id }}"
                                    data-route-name="{{ $route->route_name }}"
                                    data-start-lat="{{ $route->start_latitude }}"
                                    data-start-lng="{{ $route->start_longitude }}"
                                    data-end-lat="{{ $route->end_latitude }}"
                                    data-end-lng="{{ $route->end_longitude }}"
                                    data-polyline="{{ $route->route_polyline }}"
                                    {{ old('route_model_id', $pickupPoint->route_model_id) == $route->id ? 'selected' : '' }}
                                >
                                    {{ $route->route_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('route_model_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="stop_order" class="form-label">Stop Order</label>
                        <input
                            type="number"
                            name="stop_order"
                            id="stop_order"
                            class="form-control @error('stop_order') is-invalid @enderror"
                            value="{{ old('stop_order', $pickupPoint->stop_order) }}"
                            min="0"
                            max="999"
                            required
                        >
                        @error('stop_order')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Lower number comes first. Use a unique number per route.</div>
                    </div>

                    <div class="col-md-3">
                        <label for="latitude" class="form-label">Latitude</label>
                        <input
                            type="number"
                            step="0.0000001"
                            name="latitude"
                            id="latitude"
                            class="form-control @error('latitude') is-invalid @enderror"
                            value="{{ old('latitude', $pickupPoint->latitude) }}"
                            placeholder="Example: 15.1234567"
                        >
                        @error('latitude')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="longitude" class="form-label">Longitude</label>
                        <input
                            type="number"
                            step="0.0000001"
                            name="longitude"
                            id="longitude"
                            class="form-control @error('longitude') is-invalid @enderror"
                            value="{{ old('longitude', $pickupPoint->longitude) }}"
                            placeholder="Example: 120.1234567"
                        >
                        @error('longitude')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="radius_meters" class="form-label">Radius (Meters)</label>
                        <input
                            type="number"
                            name="radius_meters"
                            id="radius_meters"
                            class="form-control @error('radius_meters') is-invalid @enderror"
                            value="{{ old('radius_meters', $pickupPoint->radius_meters) }}"
                            min="1"
                            max="3000"
                            required
                        >
                        @error('radius_meters')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Example: 100</div>
                    </div>

                    <div class="col-12">
                        <label for="pickup_point_description" class="form-label">Pickup Point Description</label>
                        <textarea
                            name="pickup_point_description"
                            id="pickup_point_description"
                            rows="4"
                            class="form-control @error('pickup_point_description') is-invalid @enderror"
                        >{{ old('pickup_point_description', $pickupPoint->pickup_point_description) }}</textarea>
                        @error('pickup_point_description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="alert alert-secondary small mb-3" id="pickupPointMapStatus">
                            Select a route first. Then click on the map or inside the pickup radius to update the pickup point.
                        </div>

                        <div id="pickupPointMapPicker" class="border rounded" style="height: 460px; width: 100%;"></div>
                    </div>
                </div>

                <div class="mt-4 d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-success" data-submitting-text="Updating Pickup Point...">Update Pickup Point</button>
                    <a href="{{ route('admin.pickup-points.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const googleMapsApiKey = @json(config('services.google_maps.api_key'));
    const contextPickupPoints = @json($contextPickupPoints ?? []);
    const editingPointId = @json($pickupPoint->id);

    const mapContainer = document.getElementById('pickupPointMapPicker');
    const statusBox = document.getElementById('pickupPointMapStatus');

    const routeSelect = document.getElementById('route_model_id');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const radiusInput = document.getElementById('radius_meters');

    let map = null;
    let routeStartMarker = null;
    let routeEndMarker = null;
    let routePathLine = null;
    let contextOverlays = [];
    let pickupPointMarker = null;
    let pickupRadiusCircle = null;

    function setStatus(message, type = 'secondary') {
        statusBox.className = `alert alert-${type} small mb-3`;
        statusBox.textContent = message;
    }

    function loadGoogleMapsApi(apiKey) {
        return new Promise(function (resolve, reject) {
            if (window.google && window.google.maps) {
                resolve(window.google.maps);
                return;
            }

            if (!apiKey) {
                reject(new Error('Google Maps API key is missing.'));
                return;
            }

            const script = document.createElement('script');
            script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}&libraries=geometry`;
            script.async = true;
            script.defer = true;

            script.onload = function () {
                if (window.google && window.google.maps) {
                    resolve(window.google.maps);
                } else {
                    reject(new Error('Google Maps failed to initialize.'));
                }
            };

            script.onerror = function () {
                reject(new Error('Google Maps failed to load.'));
            };

            document.head.appendChild(script);
        });
    }

    function createLabeledMarker(googleMaps, position, title, letter, fillColor) {
        return new googleMaps.Marker({
            position: position,
            map: map,
            title: title,
            icon: {
                path: googleMaps.SymbolPath.CIRCLE,
                scale: 12,
                fillColor: fillColor,
                fillOpacity: 1,
                strokeColor: '#ffffff',
                strokeWeight: 2,
            },
            label: {
                text: letter,
                color: '#ffffff',
                fontSize: '12px',
                fontWeight: '700',
            },
            zIndex: 20,
        });
    }

    function clearRouteMarkers() {
        if (routeStartMarker) {
            routeStartMarker.setMap(null);
            routeStartMarker = null;
        }

        if (routeEndMarker) {
            routeEndMarker.setMap(null);
            routeEndMarker = null;
        }

        if (routePathLine) {
            routePathLine.setMap(null);
            routePathLine = null;
        }

        contextOverlays.forEach(overlay => overlay.setMap(null));
        contextOverlays = [];
    }

    function movePickupPointTo(googleMaps, latitude, longitude) {
        const numericLatitude = Number(latitude);
        const numericLongitude = Number(longitude);

        latitudeInput.value = numericLatitude.toFixed(7);
        longitudeInput.value = numericLongitude.toFixed(7);

        const position = {
            lat: numericLatitude,
            lng: numericLongitude,
        };

        if (!pickupPointMarker) {
            pickupPointMarker = createLabeledMarker(
                googleMaps,
                position,
                'Pickup Point',
                'P',
                '#dc3545'
            );
        } else {
            pickupPointMarker.setPosition(position);
        }

        updatePickupRadiusCircle(googleMaps);
    }

    function updatePickupRadiusCircle(googleMaps) {
        if (!pickupPointMarker) {
            return;
        }

        const radiusMeters = Number(radiusInput.value || 0);
        const position = pickupPointMarker.getPosition();

        if (!pickupRadiusCircle) {
            pickupRadiusCircle = new googleMaps.Circle({
                strokeColor: '#dc3545',
                strokeOpacity: 0.8,
                strokeWeight: 1,
                fillColor: '#dc3545',
                fillOpacity: 0.12,
                map: map,
                center: position,
                radius: radiusMeters,
                clickable: true,
            });

            pickupRadiusCircle.addListener('click', function (event) {
                movePickupPointTo(googleMaps, event.latLng.lat(), event.latLng.lng());
                setStatus('Pickup point location updated inside the radius successfully.', 'success');
            });
        } else {
            pickupRadiusCircle.setCenter(position);
            pickupRadiusCircle.setRadius(radiusMeters);
        }
    }

    function updateMapForSelectedRoute(googleMaps) {
        clearRouteMarkers();

        const selectedOption = routeSelect.options[routeSelect.selectedIndex];

        if (!selectedOption || !selectedOption.value) {
            setStatus('Select a route first. Then click on the map or inside the pickup radius to update the pickup point.', 'secondary');
            return;
        }

        const startLat = selectedOption.dataset.startLat;
        const startLng = selectedOption.dataset.startLng;
        const endLat = selectedOption.dataset.endLat;
        const endLng = selectedOption.dataset.endLng;
        const encodedPolyline = selectedOption.dataset.polyline;

        const bounds = new googleMaps.LatLngBounds();
        let hasRoutePoint = false;

        // Render Context Overlays (Other Stops on the same route)
        contextPickupPoints.forEach(p => {
            if (p.route_model_id == selectedOption.value && p.id != editingPointId) {
                const pos = { lat: Number(p.latitude), lng: Number(p.longitude) };
                
                const cMarker = createLabeledMarker(googleMaps, pos, p.pickup_point_name, 'P', '#6c757d');
                cMarker.setZIndex(10);
                contextOverlays.push(cMarker);

                const cCircle = new googleMaps.Circle({
                    strokeColor: '#343a40',
                    strokeOpacity: 0.6,
                    strokeWeight: 2,
                    fillColor: '#343a40',
                    fillOpacity: 0.1,
                    map: map,
                    center: pos,
                    radius: Number(p.radius_meters || 50),
                    clickable: false
                });
                contextOverlays.push(cCircle);
            }
        });

        // Render Route Path Guideline
        if (encodedPolyline && googleMaps.geometry && googleMaps.geometry.encoding) {
            const decodedPath = googleMaps.geometry.encoding.decodePath(encodedPolyline);
            routePathLine = new googleMaps.Polyline({
                path: decodedPath,
                geodesic: true,
                strokeColor: '#0d6efd',
                strokeOpacity: 0.4, // Translucent as it is just a guide
                strokeWeight: 3,
                map: map,
                clickable: false
            });
            decodedPath.forEach(point => bounds.extend(point));
            hasRoutePoint = true;
        }

        if (startLat && startLng) {
            const startPosition = {
                lat: Number(startLat),
                lng: Number(startLng),
            };

            routeStartMarker = createLabeledMarker(
                googleMaps,
                startPosition,
                'Route Start',
                'S',
                '#0d6efd'
            );

            bounds.extend(startPosition);
            hasRoutePoint = true;
        }

        if (endLat && endLng) {
            const endPosition = {
                lat: Number(endLat),
                lng: Number(endLng),
            };

            routeEndMarker = createLabeledMarker(
                googleMaps,
                endPosition,
                'Route End',
                'E',
                '#198754'
            );

            bounds.extend(endPosition);
            hasRoutePoint = true;
        }

        if (pickupPointMarker) {
            bounds.extend(pickupPointMarker.getPosition());
            hasRoutePoint = true;
        }

        if (hasRoutePoint) {
            map.fitBounds(bounds);
            setStatus('Route context loaded. Click on the map or inside the radius to update the pickup point.', 'info');
        } else {
            setStatus('This route does not yet have complete start/end map coordinates. You can still place a pickup point manually.', 'warning');
        }
    }

    loadGoogleMapsApi(googleMapsApiKey)
        .then(function (googleMaps) {
            map = new googleMaps.Map(mapContainer, {
                center: { lat: 15.0, lng: 120.0 },
                zoom: 13,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: true,
            });

            routeSelect.addEventListener('change', function () {
                updateMapForSelectedRoute(googleMaps);
            });

            radiusInput.addEventListener('input', function () {
                updatePickupRadiusCircle(googleMaps);
            });

            map.addListener('click', function (event) {
                const selectedRouteId = routeSelect.value;

                if (!selectedRouteId) {
                    setStatus('Select a route first before placing a pickup point on the map.', 'warning');
                    return;
                }

                movePickupPointTo(googleMaps, event.latLng.lat(), event.latLng.lng());
                setStatus('Pickup point location updated successfully.', 'success');
            });

            if (latitudeInput.value && longitudeInput.value) {
                movePickupPointTo(googleMaps, latitudeInput.value, longitudeInput.value);
            }

            updateMapForSelectedRoute(googleMaps);
        })
        .catch(function (error) {
            setStatus(error.message, 'danger');
        });
});
</script>
@endsection
