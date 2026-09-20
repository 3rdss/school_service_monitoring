<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Company</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        :root { --owner-navy:#0f172a; --owner-gold:#f4c542; --owner-line:#d8dee8; }
        body { min-height:100vh; padding-top:73px; background:#f8fafc; color:#111827; }
        .company-edit-wrap { max-width: 1320px; }
        .company-edit-hero,.company-edit-card { border:1px solid rgba(216,222,232,.86); border-radius:1rem; background:#fff; box-shadow:0 16px 38px rgba(15,23,42,.1); }
        .company-edit-hero { border-left:7px solid var(--owner-gold); background:linear-gradient(135deg,#fffdf4,#fff 72%); }
        .company-edit-mark { display:inline-flex; align-items:center; justify-content:center; width:46px; height:46px; border-radius:.8rem; color:var(--owner-navy); background:rgba(244,197,66,.24); }
        .company-form-shell { width:100%; max-width:1120px; margin-right:auto; margin-left:auto; }
        .company-form-section { border:1px solid var(--owner-line); border-radius:1rem; background:#fff; }
        .company-form-section-title { color:var(--owner-navy); font-weight:800; }
        .company-form-section-kicker { color:#8a6810; font-size:.76rem; font-weight:800; letter-spacing:.045em; text-transform:uppercase; }
        .company-form-shell .form-label { font-weight:700; }
        .company-form-shell .form-control,.company-form-shell .form-select { min-height:46px; border-color:#cbd5e1; border-radius:.7rem; }
        .company-form-shell .form-control:focus,.company-form-shell .form-select:focus { border-color:#9a7412; box-shadow:0 0 0 .22rem rgba(244,197,66,.2); }
        .company-form-classification { border-left:4px solid rgba(244,197,66,.85); background:#fffdf5; }
        .company-form-actions { display:flex; flex-wrap:wrap; gap:.65rem; padding-top:1.25rem; border-top:1px solid var(--owner-line); }
        .company-form-actions .btn { display:inline-flex; align-items:center; justify-content:center; text-align:center; }
        .company-primary-action { min-height:46px; color:#fff; background:var(--owner-navy); border-color:var(--owner-navy); font-weight:700; }
        .company-primary-action:hover,.company-primary-action:focus-visible { color:#fff; background:#1e293b; border-color:#1e293b; box-shadow:0 0 0 .22rem rgba(244,197,66,.28); }
        @media (max-width:767.98px) { .company-edit-wrap{padding:1rem .75rem 1.5rem!important}.company-edit-hero,.company-edit-card{padding:1rem!important}.company-form-section{padding:1rem!important}.company-form-actions{display:grid;grid-template-columns:1fr}.company-form-actions .btn{min-height:44px} }
        @media (prefers-reduced-motion:reduce) { .company-form-shell .btn,.company-form-shell .form-control,.company-form-shell .form-select{transition:none!important} }
    </style>
</head>
<body>
    @include('superadmin.partials.navigation', ['active' => 'companies'])

    <main class="container company-edit-wrap py-4 py-md-5">
        <section class="company-edit-hero p-3 p-md-4 mb-4" aria-labelledby="edit-company-title">
            <div class="d-flex align-items-start gap-3">
                <span class="company-edit-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M6 21V7l6-4 6 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-3h4v3"/></svg>
                </span>
                <div>
                    <div class="company-form-section-kicker mb-1">Company Management</div>
                    <h1 class="h3 fw-bold mb-1" id="edit-company-title">Edit Company</h1>
                    <p class="text-muted mb-0">Update <span class="fw-semibold text-dark">{{ $barangay->name }}</span> and save only the details that need changing.</p>
                </div>
            </div>
        </section>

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

                <section class="company-edit-card p-3 p-md-4">
                        <form method="POST" action="{{ route('superadmin.barangays.update', $barangay->id) }}" class="company-form-shell" data-submit-guard="true" data-registration-form enctype="multipart/form-data" novalidate>
                            @csrf
                            @method('PUT')

                            <section class="company-form-section p-3 p-md-4 mb-4" aria-labelledby="company-basic-heading">
                                <div class="company-form-section-kicker mb-1">Company details</div>
                                <h2 class="company-form-section-title h5 mb-1" id="company-basic-heading">Basic Company Information</h2>
                                <p class="text-muted small mb-4">Keep the provider identity and primary contact details current.</p>
                                <div class="row g-3">
                                    <div class="col-12"><label for="name" class="form-label">Company Name <span class="text-danger" aria-hidden="true">*</span></label><input type="text" name="name" id="name" value="{{ old('name', $barangay->name) }}" class="form-control @error('name') is-invalid @enderror" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                    <div class="col-12 col-md-5"><label for="code" class="form-label">Code <span class="text-muted fw-normal">(Optional)</span></label><input type="text" name="code" id="code" value="{{ old('code', $barangay->code) }}" class="form-control @error('code') is-invalid @enderror">@error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                    <div class="col-12 col-md-7"><label for="contact_number" class="form-label">Contact Number <span class="text-muted fw-normal">(Optional)</span></label><input type="text" name="contact_number" id="contact_number" value="{{ old('contact_number', $barangay->contact_number) }}" class="form-control @error('contact_number') is-invalid @enderror" placeholder="Example: 09XXXXXXXXX" inputmode="numeric" maxlength="11" autocomplete="tel">@error('contact_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                </div>
                            </section>

                            @include('superadmin.partials.company-geographic-address', ['company' => $barangay])

                            @include('superadmin.partials.company-business-permit', ['company' => $barangay])

                            <section class="company-form-section company-form-classification p-3 p-md-4 mb-4" aria-labelledby="company-status-heading">
                                <div class="company-form-section-kicker mb-1">Classification and status</div>
                                <h2 class="company-form-section-title h5 mb-4" id="company-status-heading">Availability and reviewer use</h2>
                                <div class="mb-4"><label for="is_active" class="form-label">Status</label><select name="is_active" id="is_active" class="form-select @error('is_active') is-invalid @enderror" required><option value="1" {{ old('is_active', $barangay->is_active) == 1 ? 'selected' : '' }}>Active</option><option value="0" {{ old('is_active', $barangay->is_active) == 0 ? 'selected' : '' }}>Inactive</option></select>@error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="form-check">
                                <input type="hidden" name="is_test" value="0">
                                <input class="form-check-input" type="checkbox" name="is_test" id="is_test" value="1"
                                    {{ old('is_test', $barangay->is_test) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_test">
                                    Reviewer Test Company
                                </label>
                                <div class="form-text">
                                    For authorized app-review testing only. Hidden from public registration and excluded from official global totals.
                                </div>
                            </div>
                            </section>

                            <div class="company-form-actions">
                                <button type="submit" class="btn company-primary-action rounded-pill px-4" data-submitting-text="Updating Company...">Update Company</button>
                                <a href="{{ route('superadmin.management.companies') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                            </div>
                        </form>
                </section>
    </main>

    @include('partials.submit-guard')
    @include('partials.registration-client-validation')
    @include('partials.toast-notifications')
    @include('partials.fcm-init')
</body>
</html>
