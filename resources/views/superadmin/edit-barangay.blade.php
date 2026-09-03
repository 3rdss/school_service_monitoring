<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barangay</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
</head>
<body class="bg-light">

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        @if ($errors->count() === 1)
                            <div>{{ $errors->first() }}</div>
                        @else
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif

                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <div class="mb-3">
                            @include('partials.brand-logo', ['size' => 80])
                        </div>
                        <h1 class="h3 fw-bold mb-4">Edit Barangay</h1>

                        <form method="POST" action="{{ route('superadmin.barangays.update', $barangay->id) }}" data-submit-guard="true">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="name" class="form-label">Barangay Name</label>
                                <input type="text" name="name" id="name" value="{{ old('name', $barangay->name) }}" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="code" class="form-label">Code</label>
                                <input type="text" name="code" id="code" value="{{ old('code', $barangay->code) }}" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" id="contact_number" value="{{ old('contact_number', $barangay->contact_number) }}" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" name="address" id="address" value="{{ old('address', $barangay->address) }}" class="form-control">
                            </div>

                            <div class="mb-4">
                                <label for="is_active" class="form-label">Status</label>
                                <select name="is_active" id="is_active" class="form-select" required>
                                    <option value="1" {{ old('is_active', $barangay->is_active) == 1 ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ old('is_active', $barangay->is_active) == 0 ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>

                            <div class="form-check mb-4">
                                <input type="hidden" name="is_test" value="0">
                                <input class="form-check-input" type="checkbox" name="is_test" id="is_test" value="1"
                                    {{ old('is_test', $barangay->is_test) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_test">
                                    Reviewer Test Barangay
                                </label>
                                <div class="form-text">
                                    For authorized app-review testing only. Hidden from public registration and excluded from official global totals.
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Update Barangay</button>
                                <a href="{{ route('superadmin.management') }}" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @include('partials.submit-guard')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
