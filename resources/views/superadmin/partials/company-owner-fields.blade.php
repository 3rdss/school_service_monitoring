@php($company = $company ?? null)
<fieldset class="company-owner-fields border-top border-bottom py-3 my-3">
    <legend class="float-none w-auto fs-6 fw-bold mb-1">Owner Information</legend>
    <p class="text-muted small mb-3">Enter the full name of the Company owner as shown on official records.</p>
    <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-3">
            <label for="owner_first_name" class="form-label">First Name <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="owner_first_name" id="owner_first_name" class="form-control @error('owner_first_name') is-invalid @enderror" value="{{ old('owner_first_name', $company?->owner_first_name) }}" autocomplete="off" required>
            @error('owner_first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <label for="owner_middle_name" class="form-label">Middle Name <span class="text-muted fw-normal">(Optional)</span></label>
            <input type="text" name="owner_middle_name" id="owner_middle_name" class="form-control @error('owner_middle_name') is-invalid @enderror" value="{{ old('owner_middle_name', $company?->owner_middle_name) }}" autocomplete="off">
            @error('owner_middle_name')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">Full middle name or initial, for example C.</div>@enderror
        </div>
        <div class="col-12 col-md-8 col-xl-4">
            <label for="owner_last_name" class="form-label">Last Name <span class="text-danger" aria-hidden="true">*</span></label>
            <input type="text" name="owner_last_name" id="owner_last_name" class="form-control @error('owner_last_name') is-invalid @enderror" value="{{ old('owner_last_name', $company?->owner_last_name) }}" autocomplete="off" required>
            @error('owner_last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-4 col-xl-2">
            <label for="owner_suffix" class="form-label">Suffix <span class="text-muted fw-normal">(Optional)</span></label>
            <input type="text" name="owner_suffix" id="owner_suffix" class="form-control @error('owner_suffix') is-invalid @enderror" value="{{ old('owner_suffix', $company?->owner_suffix) }}" placeholder="Jr., Sr., III" autocomplete="off">
            @error('owner_suffix')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
</fieldset>
