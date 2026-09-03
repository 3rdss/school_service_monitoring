<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barangay Admin</title>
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
                        <h1 class="h3 fw-bold mb-4">Edit Barangay Admin</h1>

                        <form method="POST" action="{{ route('superadmin.admins.update', $admin->id) }}" data-submit-guard="true">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" name="name" id="name" value="{{ old('name', $admin->name) }}" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" name="email" id="email" value="{{ old('email', $admin->email) }}" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" id="contact_number" value="{{ old('contact_number', $admin->contact_number) }}" class="form-control">
                            </div>

                            <div class="mb-3">
                                <label for="barangay_id" class="form-label">Assigned Barangay</label>
                                <select name="barangay_id" id="barangay_id" class="form-select" required>
                                    @foreach ($barangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id', $admin->barangay_id) == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="is_active" class="form-label">Status</label>
                                <select name="is_active" id="is_active" class="form-select" required>
                                    <option value="1" {{ old('is_active', $admin->is_active) == 1 ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ old('is_active', $admin->is_active) == 0 ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Update Barangay Admin</button>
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
