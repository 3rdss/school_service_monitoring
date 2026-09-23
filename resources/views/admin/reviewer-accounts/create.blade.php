@extends('layouts.app')

@section('content')
<style>
    .reviewer-password-wrap { position: relative; }
    .reviewer-password-wrap .form-control { padding-right: 3rem; }
    .reviewer-password-toggle { position: absolute; top: 50%; right: .35rem; width: 2.5rem; height: 2.5rem; padding: 0; border: 0; color: #6c757d; background: transparent; transform: translateY(-50%); }
    .reviewer-password-toggle:hover, .reviewer-password-toggle:focus { color: #155d36; background: transparent; box-shadow: none; }
    .reviewer-password-toggle .icon-visible { display: none; }
    .reviewer-password-toggle.is-visible .icon-hidden { display: none; }
    .reviewer-password-toggle.is-visible .icon-visible { display: inline-flex; }
    .reviewer-password-icon { display: inline-flex; align-items: center; justify-content: center; }
    .reviewer-password-icon svg { width: 1.25rem; height: 1.25rem; }
</style>
<div class="container py-4" style="max-width: 920px;">
    <div class="card border-success shadow-sm rounded-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h1 class="h3 fw-bold mb-0">Reviewer Account Provisioning</h1>
                <span class="badge text-bg-warning">REVIEWER TEST TENANT</span>
            </div>
            <p class="text-muted mb-1">For authorized app-review testing only.</p>
            <p class="text-muted mb-4">Accounts are active and approved when provisioned. Privacy Policy acceptance is still required on first sign-in.</p>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ route('admin.reviewer-accounts.store') }}" data-submit-guard="true" data-registration-form novalidate>
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label for="account_type" class="form-label fw-semibold">Account type</label>
                        <select id="account_type" name="account_type" class="form-select" required>
                            <option value="student" @selected(old('account_type', 'student') === 'student')>Student</option>
                            <option value="parent" @selected(old('account_type') === 'parent')>Parent</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-xl-4">
                        <label for="first_name" class="form-label fw-semibold">First Name</label>
                        <input id="first_name" name="first_name" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="100" aria-describedby="first_name_error" required>
                        @error('first_name')<div id="first_name_error" class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6 col-xl-3">
                        <label for="middle_name" class="form-label fw-semibold">Middle Name <span class="text-muted fw-normal">(Optional)</span></label>
                        <input id="middle_name" name="middle_name" class="form-control @error('middle_name') is-invalid @enderror" value="{{ old('middle_name') }}" autocomplete="additional-name" maxlength="100" aria-describedby="middle_name_help middle_name_error">
                        @error('middle_name')<div id="middle_name_error" class="invalid-feedback">{{ $message }}</div>@enderror
                        <div id="middle_name_help" class="form-text">Full middle name or initial, for example C.</div>
                    </div>
                    <div class="col-12 col-md-8 col-xl-3">
                        <label for="last_name" class="form-label fw-semibold">Last Name</label>
                        <input id="last_name" name="last_name" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="100" aria-describedby="last_name_error" required>
                        @error('last_name')<div id="last_name_error" class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-4 col-xl-2">
                        <label for="suffix" class="form-label fw-semibold">Suffix <span class="text-muted fw-normal">(Optional)</span></label>
                        <input id="suffix" name="suffix" class="form-control @error('suffix') is-invalid @enderror" value="{{ old('suffix') }}" placeholder="Jr., Sr., II, III" autocomplete="honorific-suffix" maxlength="30" aria-describedby="suffix_error">
                        @error('suffix')<div id="suffix_error" class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label fw-semibold">Reviewer login email</label>
                        <input id="email" type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" maxlength="255" autocomplete="email" aria-describedby="email_help email_error" required>
                        @error('email')<div id="email_error" class="invalid-feedback">{{ $message }}</div>@enderror
                        <div id="email_help" class="form-text">Use an address or plus alias controlled by the system owner.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="contact_number" class="form-label fw-semibold">Test contact number</label>
                        <input id="contact_number" name="contact_number" class="form-control" value="{{ old('contact_number') }}" inputmode="numeric" pattern="09[0-9]{9}" minlength="11" maxlength="11" data-digits-only required>
                        <div class="form-text">Enter an 11-digit number beginning with 09.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="password" class="form-label fw-semibold">Password</label>
                        <div class="reviewer-password-wrap">
                            <input id="password" type="password" name="password" class="form-control" autocomplete="new-password" required>
                            <button type="button" class="btn reviewer-password-toggle" data-password-toggle="password" aria-label="Show password">
                                <span class="reviewer-password-icon icon-hidden" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></span>
                                <span class="reviewer-password-icon icon-visible" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 4.2A11 11 0 0 1 12 4c6.5 0 10 8 10 8a17 17 0 0 1-2.1 3.2M6.2 6.2C3.5 8.2 2 12 2 12s3.5 8 10 8a10 10 0 0 0 4-.8"/></svg></span>
                            </button>
                        </div>
                        <div class="form-text">Use at least 12 characters with uppercase, lowercase, number, and symbol.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="password_confirmation" class="form-label fw-semibold">Confirm password</label>
                        <div class="reviewer-password-wrap">
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                            <button type="button" class="btn reviewer-password-toggle" data-password-toggle="password_confirmation" aria-label="Show password">
                                <span class="reviewer-password-icon icon-hidden" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></span>
                                <span class="reviewer-password-icon icon-visible" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 4.2A11 11 0 0 1 12 4c6.5 0 10 8 10 8a17 17 0 0 1-2.1 3.2M6.2 6.2C3.5 8.2 2 12 2 12s3.5 8 10 8a10 10 0 0 0 4-.8"/></svg></span>
                            </button>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="student_id_number" class="form-label fw-semibold">Student ID number</label>
                        <input id="student_id_number" name="student_id_number" class="form-control" value="{{ old('student_id_number') }}" inputmode="numeric" pattern="20[0-9]{7,8}" minlength="9" maxlength="10" data-digits-only list="reviewer-students" required>
                        <datalist id="reviewer-students">@foreach ($students as $student)<option value="{{ $student->student_id_number }}">{{ $student->full_name }}</option>@endforeach</datalist>
                        <div class="form-text">Use 9 or 10 digits beginning with 20. Parents must use an approved Student ID from this reviewer tenant.</div>
                    </div>
                    <div class="col-12 col-md-6" data-student-field><label for="course" class="form-label fw-semibold">Course</label><input id="course" name="course" class="form-control" value="{{ old('course') }}" maxlength="255"></div>
                    <div class="col-12 col-md-6" data-student-field><label for="year_level" class="form-label fw-semibold">Year level</label><input id="year_level" name="year_level" class="form-control" value="{{ old('year_level') }}" maxlength="50"></div>
                    <div class="col-12" data-parent-field><label for="relationship" class="form-label fw-semibold">Relationship</label><input id="relationship" name="relationship" class="form-control" value="{{ old('relationship') }}" maxlength="255"></div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button class="btn btn-success px-4" type="submit">Create reviewer account</button>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const type = document.getElementById('account_type');
    function updateFields() {
        const isStudent = type.value === 'student';
        document.querySelectorAll('[data-student-field]').forEach((field) => { field.hidden = !isStudent; field.querySelector('input').required = isStudent; });
        document.querySelectorAll('[data-parent-field]').forEach((field) => { field.hidden = isStudent; field.querySelector('input').required = !isStudent; });
    }
    type.addEventListener('change', updateFields);
    updateFields();

    document.querySelectorAll('[data-digits-only]').forEach(function (input) {
        input.addEventListener('input', function () {
            input.value = input.value.replace(/\D/g, '').slice(0, Number(input.maxLength));
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        const input = document.getElementById(button.getAttribute('data-password-toggle'));
        if (!input) return;

        button.addEventListener('click', function () {
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            button.classList.toggle('is-visible', showPassword);
            input.focus();
        });
    });
});
</script>
@include('partials.registration-client-validation')
@endsection
