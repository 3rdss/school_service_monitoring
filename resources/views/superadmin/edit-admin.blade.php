<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Company Admin</title>
    @include('partials.brand-head')
    @vite('resources/js/app.js')
    <style>
        :root{--owner-navy:#0f172a;--owner-gold:#f4c542;--owner-line:#d8dee8} body{min-height:100vh;padding-top:73px;background:#f8fafc;color:#111827}.admin-edit-wrap{max-width:1320px}.admin-edit-hero,.admin-edit-card{border:1px solid rgba(216,222,232,.86);border-radius:1rem;background:#fff;box-shadow:0 16px 38px rgba(15,23,42,.1)}.admin-edit-hero{border-left:7px solid var(--owner-gold);background:linear-gradient(135deg,#fffdf4,#fff 72%)}.admin-edit-mark{display:inline-flex;align-items:center;justify-content:center;width:46px;height:46px;flex:0 0 46px;border-radius:.8rem;color:var(--owner-navy);background:rgba(244,197,66,.24)}.company-form-shell{width:100%;max-width:1120px;margin-right:auto;margin-left:auto}.company-form-section{border:1px solid var(--owner-line);border-radius:1rem;background:#fff}.company-form-section-title{color:var(--owner-navy);font-weight:800}.company-form-section-kicker{color:#8a6810;font-size:.76rem;font-weight:800;letter-spacing:.045em;text-transform:uppercase}.company-form-shell .form-label{font-weight:700}.company-form-shell .form-control,.company-form-shell .form-select{min-height:46px;border-color:#cbd5e1;border-radius:.7rem}.company-form-shell .form-control:focus,.company-form-shell .form-select:focus{border-color:#9a7412;box-shadow:0 0 0 .22rem rgba(244,197,66,.2)}.company-form-classification{border-left:4px solid rgba(244,197,66,.85);background:#fffdf5}.company-form-actions{display:flex;flex-wrap:wrap;gap:.65rem;padding-top:1.25rem;border-top:1px solid var(--owner-line)}.company-form-actions .btn{display:inline-flex;align-items:center;justify-content:center;text-align:center}.company-primary-action{min-height:46px;color:#fff;background:var(--owner-navy);border-color:var(--owner-navy);font-weight:700}.company-primary-action:hover,.company-primary-action:focus-visible{color:#fff;background:#1e293b;border-color:#1e293b;box-shadow:0 0 0 .22rem rgba(244,197,66,.28)}
        @media(max-width:767.98px){.admin-edit-wrap{padding:1rem .75rem 1.5rem!important}.admin-edit-hero,.admin-edit-card,.company-form-section{padding:1rem!important}.company-form-actions{display:grid;grid-template-columns:1fr}.company-form-actions .btn{min-height:44px}}@media(prefers-reduced-motion:reduce){.company-form-shell .btn,.company-form-shell .form-control,.company-form-shell .form-select{transition:none!important}}
    </style>
</head>
<body>
    @include('superadmin.partials.navigation', ['active' => 'admins'])

    <main class="container admin-edit-wrap py-4 py-md-5">
        <section class="admin-edit-hero p-3 p-md-4 mb-4" aria-labelledby="edit-admin-title"><div class="d-flex align-items-start gap-3"><span class="admin-edit-mark" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg></span><div><div class="company-form-section-kicker mb-1">Company Administrator</div><h1 class="h3 fw-bold mb-1" id="edit-admin-title">Edit Company Admin</h1><p class="text-muted mb-0">Update <span class="fw-semibold text-dark">{{ $admin->display_name }}</span> and the assigned Company.</p></div></div></section>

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

                <section class="admin-edit-card p-3 p-md-4">
                        <form method="POST" action="{{ route('superadmin.admins.update', $admin->id) }}" class="company-form-shell" data-submit-guard="true" data-registration-form novalidate>
                            @csrf
                            @method('PUT')

                            @if (!$admin->first_name || !$admin->last_name)
                                <div class="alert alert-info">Current legacy name: <strong>{{ $admin->name }}</strong>. Enter the structured name below to save changes; it will not be split automatically.</div>
                            @endif

                            <section class="company-form-section p-3 p-md-4 mb-4" aria-labelledby="admin-personal-heading"><div class="company-form-section-kicker mb-1">Administrator details</div><h2 class="company-form-section-title h5 mb-1" id="admin-personal-heading">Personal Information</h2><p class="text-muted small mb-4">Keep the Administrator's structured name accurate.</p><div class="row g-3">
                                <div class="col-12 col-md-6 col-xl-4"><label for="first_name" class="form-label">First Name</label><input type="text" name="first_name" id="first_name" value="{{ old('first_name', $admin->first_name) }}" class="form-control @error('first_name') is-invalid @enderror" autocomplete="given-name" required>@error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                <div class="col-12 col-md-6 col-xl-3"><label for="middle_name" class="form-label">Middle Name <span class="text-muted">(Optional)</span></label><input type="text" name="middle_name" id="middle_name" value="{{ old('middle_name', $admin->middle_name) }}" class="form-control @error('middle_name') is-invalid @enderror" autocomplete="additional-name">@error('middle_name')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">Full middle name or initial, for example C.</div></div>
                                <div class="col-12 col-md-8 col-xl-3"><label for="last_name" class="form-label">Last Name</label><input type="text" name="last_name" id="last_name" value="{{ old('last_name', $admin->last_name) }}" class="form-control @error('last_name') is-invalid @enderror" autocomplete="family-name" required>@error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                                <div class="col-12 col-md-4 col-xl-2"><label for="suffix" class="form-label">Suffix <span class="text-muted">(Optional)</span></label><input type="text" name="suffix" id="suffix" value="{{ old('suffix', $admin->suffix) }}" class="form-control @error('suffix') is-invalid @enderror" placeholder="Jr., Sr., II, III" autocomplete="honorific-suffix">@error('suffix')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            </div></section>

                            <section class="company-form-section p-3 p-md-4 mb-4" aria-labelledby="admin-assignment-heading"><div class="company-form-section-kicker mb-1">Assignment</div><h2 class="company-form-section-title h5 mb-1" id="admin-assignment-heading">Contact and Company Assignment</h2><p class="text-muted small mb-4">Update contact details and authorized Company.</p><div class="row g-3"><div class="col-12 col-md-7">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" name="email" id="email" value="{{ old('email', $admin->email) }}" data-email-availability-scope="account" data-current-email="{{ $admin->email }}" class="form-control @error('email') is-invalid @enderror" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="form-text">Changing the email sends a confirmation link to the new address. The admin must confirm it before logging in again.@unless ($admin->hasVerifiedEmail()) <span class="text-warning-emphasis fw-semibold">This email is not confirmed yet.</span>@endunless</div>
                            </div>

                            <div class="col-12 col-md-5">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" name="contact_number" id="contact_number" value="{{ old('contact_number', $admin->contact_number) }}" class="form-control @error('contact_number') is-invalid @enderror" inputmode="tel" maxlength="20" placeholder="Example: 09XXXXXXXXX">@error('contact_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label for="barangay_id" class="form-label">Assigned Company</label>
                                <select name="barangay_id" id="barangay_id" class="form-select @error('barangay_id') is-invalid @enderror" required>
                                    @foreach ($barangays as $barangay)
                                        <option value="{{ $barangay->id }}" {{ old('barangay_id', $admin->barangay_id) == $barangay->id ? 'selected' : '' }}>
                                            {{ $barangay->name }}
                                        </option>
                                    @endforeach
                                </select>@error('barangay_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div></div></section>

                            <section class="company-form-section company-form-classification p-3 p-md-4 mb-4" aria-labelledby="admin-account-heading"><div class="company-form-section-kicker mb-1">Account</div><h2 class="company-form-section-title h5 mb-4" id="admin-account-heading">Account Status</h2><div>
                                <label for="is_active" class="form-label">Status</label>
                                <select name="is_active" id="is_active" class="form-select @error('is_active') is-invalid @enderror" required>
                                    <option value="1" {{ old('is_active', $admin->is_active) == 1 ? 'selected' : '' }}>Active</option>
                                    <option value="0" {{ old('is_active', $admin->is_active) == 0 ? 'selected' : '' }}>Inactive</option>
                                </select>@error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div></section>

                            <div class="company-form-actions">
                                <button type="submit" class="btn company-primary-action rounded-pill px-4" data-submitting-text="Updating Company Admin...">Update Company Admin</button>
                                <a href="{{ route('superadmin.management.admins') }}" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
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
