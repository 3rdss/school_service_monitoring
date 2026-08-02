@extends('layouts.app')

@section('content')
@include('partials.admin-schedule-management-styles')
<div class="schedule-management container py-4 py-lg-5">
    <div class="schedule-management-header card mb-4"><div class="card-body p-4"><div class="d-flex align-items-start gap-3">
        <div class="schedule-management-icon" aria-hidden="true">@include('partials.admin-dashboard-icon',['name'=>'schedule'])</div>
        <div><div class="text-uppercase small fw-bold text-success mb-1">Timetable Record</div><h1 class="h3 fw-bold mb-2">Edit {{ $schedule->schedule_name }}</h1><p class="text-muted mb-0">Update its route, direction, service days, and expected travel time.</p></div>
    </div></div></div>

    <div class="schedule-management-panel card">
        <div class="card-body p-4">
            <form action="{{ route('admin.schedules.update', $schedule) }}" method="POST" data-submit-guard="true">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="schedule_name" class="form-label">Schedule Name</label>
                        <input
                            type="text"
                            name="schedule_name"
                            id="schedule_name"
                            class="form-control @error('schedule_name') is-invalid @enderror"
                            value="{{ old('schedule_name', $schedule->schedule_name) }}"
                            required
                        >
                        @error('schedule_name')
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
                                <option value="{{ $route->id }}" {{ old('route_model_id', $schedule->route_model_id) == $route->id ? 'selected' : '' }}>
                                    {{ $route->route_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('route_model_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="trip_direction" class="form-label">Trip Direction</label>
                        <select
                            name="trip_direction"
                            id="trip_direction"
                            class="form-select @error('trip_direction') is-invalid @enderror"
                            required
                        >
                            <option value="">Select Trip Direction</option>
                            <option value="outbound" {{ old('trip_direction', $schedule->trip_direction) === 'outbound' ? 'selected' : '' }}>
                                Morning - Barangay Pickup to School
                            </option>
                            <option value="return" {{ old('trip_direction', $schedule->trip_direction) === 'return' ? 'selected' : '' }}>
                                Afternoon - School to Barangay
                            </option>
                        </select>
                        @error('trip_direction')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label d-block">Active Days</label>

                        @if ($errors->has('days'))
                            <div class="text-danger small mb-2">{{ $errors->first('days') }}</div>
                        @endif

                        <div class="row">
                            @foreach ([
                                'monday' => 'Monday',
                                'tuesday' => 'Tuesday',
                                'wednesday' => 'Wednesday',
                                'thursday' => 'Thursday',
                                'friday' => 'Friday',
                                'saturday' => 'Saturday',
                                'sunday' => 'Sunday',
                            ] as $field => $label)
                                <div class="col-md-3 col-sm-4 col-6 mb-2">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="{{ $field }}"
                                            id="{{ $field }}"
                                            value="1"
                                            {{ old($field, $schedule->$field) ? 'checked' : '' }}
                                        >
                                        <label class="form-check-label" for="{{ $field }}">
                                            {{ $label }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="departure_time" class="form-label">Departure Time</label>
                        <input
                            type="time"
                            name="departure_time"
                            id="departure_time"
                            class="form-control @error('departure_time') is-invalid @enderror"
                            value="{{ old('departure_time', \Carbon\Carbon::createFromFormat('H:i:s', $schedule->departure_time)->format('H:i')) }}"
                            required
                        >
                        @error('departure_time')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="arrival_time" class="form-label">Arrival Time</label>
                        <input
                            type="time"
                            name="arrival_time"
                            id="arrival_time"
                            class="form-control @error('arrival_time') is-invalid @enderror"
                            value="{{ old('arrival_time', \Carbon\Carbon::createFromFormat('H:i:s', $schedule->arrival_time)->format('H:i')) }}"
                            required
                        >
                        @error('arrival_time')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea
                            name="notes"
                            id="notes"
                            rows="4"
                            class="form-control @error('notes') is-invalid @enderror"
                        >{{ old('notes', $schedule->notes) }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4 d-flex flex-column flex-sm-row gap-2">
                    <button type="submit" class="btn btn-success" data-submitting-text="Updating Schedule...">Update Schedule</button>
                    <a href="{{ route('admin.schedules.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
