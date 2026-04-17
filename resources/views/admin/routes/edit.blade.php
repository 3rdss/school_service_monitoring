@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="mb-3">
        <h1 class="mb-1">Edit Route</h1>
        <p class="text-muted mb-0">Update route details for your barangay.</p>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.routes.update', $route) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-12">
                        <label for="route_name" class="form-label">Route Name</label>
                        <input
                            type="text"
                            name="route_name"
                            id="route_name"
                            class="form-control @error('route_name') is-invalid @enderror"
                            value="{{ old('route_name', $route->route_name) }}"
                            required
                        >
                        @error('route_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="route_description" class="form-label">Route Description</label>
                        <textarea
                            name="route_description"
                            id="route_description"
                            rows="5"
                            class="form-control @error('route_description') is-invalid @enderror"
                        >{{ old('route_description', $route->route_description) }}</textarea>
                        @error('route_description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="start_latitude" class="form-label">Start Latitude</label>
                        <input
                            type="number"
                            step="0.0000001"
                            name="start_latitude"
                            id="start_latitude"
                            class="form-control @error('start_latitude') is-invalid @enderror"
                            value="{{ old('start_latitude', $route->start_latitude) }}"
                            placeholder="Example: 15.1234567"
                        >
                        @error('start_latitude')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="start_longitude" class="form-label">Start Longitude</label>
                        <input
                            type="number"
                            step="0.0000001"
                            name="start_longitude"
                            id="start_longitude"
                            class="form-control @error('start_longitude') is-invalid @enderror"
                            value="{{ old('start_longitude', $route->start_longitude) }}"
                            placeholder="Example: 120.1234567"
                        >
                        @error('start_longitude')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="end_latitude" class="form-label">End Latitude</label>
                        <input
                            type="number"
                            step="0.0000001"
                            name="end_latitude"
                            id="end_latitude"
                            class="form-control @error('end_latitude') is-invalid @enderror"
                            value="{{ old('end_latitude', $route->end_latitude) }}"
                            placeholder="Example: 15.1234567"
                        >
                        @error('end_latitude')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="end_longitude" class="form-label">End Longitude</label>
                        <input
                            type="number"
                            step="0.0000001"
                            name="end_longitude"
                            id="end_longitude"
                            class="form-control @error('end_longitude') is-invalid @enderror"
                            value="{{ old('end_longitude', $route->end_longitude) }}"
                            placeholder="Example: 120.1234567"
                        >
                        @error('end_longitude')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="setStartPointButton">
                                Set Start Point
                            </button>
                            <button type="button" class="btn btn-outline-success btn-sm" id="setEndPointButton">
                                Set End Point
                            </button>
                        </div>

                        <div class="alert alert-secondary small mb-3" id="routeMapPickerStatus">
                            Click “Set Start Point” or “Set End Point”, then click on the map.
                        </div>

                        <div id="routeMapPicker" class="border rounded" style="height: 420px; width: 100%;"></div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success">Update Route</button>
                    <a href="{{ route('admin.routes.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const googleMapsApiKey = @json(config('services.google_maps.api_key'));
    const mapContainer = document.getElementById('routeMapPicker');
    const statusBox = document.getElementById('routeMapPickerStatus');

    const startLatitudeInput = document.getElementById('start_latitude');
    const startLongitudeInput = document.getElementById('start_longitude');
    const endLatitudeInput = document.getElementById('end_latitude');
    const endLongitudeInput = document.getElementById('end_longitude');

    const setStartPointButton = document.getElementById('setStartPointButton');
    const setEndPointButton = document.getElementById('setEndPointButton');

    let map = null;
    let startMarker = null;
    let endMarker = null;
    let routePreviewLine = null;
    let currentPickMode = null;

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
            script.src = `https://maps.googleapis.com/maps/api/js?key=${apiKey}`;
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

    function updateRoutePreviewLine(googleMaps) {
        const hasStart =
            startLatitudeInput.value !== '' &&
            startLongitudeInput.value !== '';

        const hasEnd =
            endLatitudeInput.value !== '' &&
            endLongitudeInput.value !== '';

        if (routePreviewLine) {
            routePreviewLine.setMap(null);
            routePreviewLine = null;
        }

        if (!hasStart || !hasEnd) {
            return;
        }

        const startPosition = {
            lat: Number(startLatitudeInput.value),
            lng: Number(startLongitudeInput.value),
        };

        const endPosition = {
            lat: Number(endLatitudeInput.value),
            lng: Number(endLongitudeInput.value),
        };

        routePreviewLine = new googleMaps.Polyline({
            path: [startPosition, endPosition],
            geodesic: true,
            strokeColor: '#0d6efd',
            strokeOpacity: 0.9,
            strokeWeight: 4,
            map: map,
        });

        const bounds = new googleMaps.LatLngBounds();
        bounds.extend(startPosition);
        bounds.extend(endPosition);
        map.fitBounds(bounds);

        if (startPosition.lat === endPosition.lat && startPosition.lng === endPosition.lng) {
            map.setZoom(16);
        }
    }

    loadGoogleMapsApi(googleMapsApiKey)
        .then(function (googleMaps) {
            const defaultCenter = { lat: 15.0, lng: 120.0 };
            const existingStart =
                startLatitudeInput.value && startLongitudeInput.value
                    ? {
                        lat: Number(startLatitudeInput.value),
                        lng: Number(startLongitudeInput.value)
                    }
                    : null;

            const existingEnd =
                endLatitudeInput.value && endLongitudeInput.value
                    ? {
                        lat: Number(endLatitudeInput.value),
                        lng: Number(endLongitudeInput.value)
                    }
                    : null;

            map = new googleMaps.Map(mapContainer, {
                center: existingStart || existingEnd || defaultCenter,
                zoom: 13,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: true
            });

            if (existingStart) {
                startMarker = createLabeledMarker(
                    googleMaps,
                    existingStart,
                    'Route Start',
                    'S',
                    '#0d6efd'
                );
            }

            if (existingEnd) {
                endMarker = createLabeledMarker(
                    googleMaps,
                    existingEnd,
                    'Route End',
                    'E',
                    '#198754'
                );
            }

            updateRoutePreviewLine(googleMaps);

            setStartPointButton.addEventListener('click', function () {
                currentPickMode = 'start';
                setStatus('Start point mode active. Click on the map to set the route start point.', 'info');
            });

            setEndPointButton.addEventListener('click', function () {
                currentPickMode = 'end';
                setStatus('End point mode active. Click on the map to set the route end point.', 'info');
            });

            map.addListener('click', function (event) {
                if (!currentPickMode) {
                    setStatus('Choose start or end point mode first before clicking the map.', 'warning');
                    return;
                }

                const latitude = Number(event.latLng.lat().toFixed(7));
                const longitude = Number(event.latLng.lng().toFixed(7));
                const position = { lat: latitude, lng: longitude };

                if (currentPickMode === 'start') {
                    startLatitudeInput.value = latitude;
                    startLongitudeInput.value = longitude;

                    if (!startMarker) {
                        startMarker = createLabeledMarker(
                            googleMaps,
                            position,
                            'Route Start',
                            'S',
                            '#0d6efd'
                        );
                    } else {
                        startMarker.setPosition(position);
                    }

                    setStatus('Route start point updated successfully.', 'success');
                }

                if (currentPickMode === 'end') {
                    endLatitudeInput.value = latitude;
                    endLongitudeInput.value = longitude;

                    if (!endMarker) {
                        endMarker = createLabeledMarker(
                            googleMaps,
                            position,
                            'Route End',
                            'E',
                            '#198754'
                        );
                    } else {
                        endMarker.setPosition(position);
                    }

                    setStatus('Route end point updated successfully.', 'success');
                }

                updateRoutePreviewLine(googleMaps);
                currentPickMode = null;
            });

            startLatitudeInput.addEventListener('input', function () {
                updateRoutePreviewLine(googleMaps);
            });

            startLongitudeInput.addEventListener('input', function () {
                updateRoutePreviewLine(googleMaps);
            });

            endLatitudeInput.addEventListener('input', function () {
                updateRoutePreviewLine(googleMaps);
            });

            endLongitudeInput.addEventListener('input', function () {
                updateRoutePreviewLine(googleMaps);
            });
        })
        .catch(function (error) {
            setStatus(error.message, 'danger');
        });
});
</script>
@endsection