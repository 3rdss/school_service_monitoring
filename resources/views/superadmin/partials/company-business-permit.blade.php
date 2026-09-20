@php
    $company = $company ?? null;
    $isCompanyCreate = $company === null;
    $hasPermitDocument = filled($company?->business_permit_document);
    $hasPermitRecord = $isCompanyCreate || $hasPermitDocument || filled($company?->business_permit_number);
@endphp

<section class="company-form-section p-3 p-md-4 mb-4" aria-labelledby="company-business-permit-heading" data-business-permit-section data-has-stored-document="{{ $hasPermitDocument ? 'true' : 'false' }}">
    <div class="company-form-section-kicker mb-1">Operating authorization</div>
    <h3 class="company-form-section-title h5 mb-1" id="company-business-permit-heading">Company Business Permit</h3>
    <p class="text-muted small mb-4">
        Record the current LGU Business Permit (Mayor's Permit). Core permit details and the private document are required when creating a Company. This does not replace transport-specific requirements outside this system's confirmed scope.
    </p>

    @if (!$isCompanyCreate && !$hasPermitRecord)
        <div class="alert alert-info py-2 mb-4">No permit is recorded yet. Complete the required permit details and upload the private document when adding one.</div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="business_permit_number" class="form-label">Permit Number @if($hasPermitRecord)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
            <input type="text" name="business_permit_number" id="business_permit_number" maxlength="100"
                value="{{ old('business_permit_number', $company?->business_permit_number) }}"
                pattern="(?=.*[0-9])[A-Za-z0-9][A-Za-z0-9./-]*" autocapitalize="characters" style="text-transform: uppercase;"
                class="form-control @error('business_permit_number') is-invalid @enderror" @required($hasPermitRecord)>
            @error('business_permit_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-md-6">
            <label for="business_permit_issuing_lgu" class="form-label">Issuing City, Municipality, or LGU @if($hasPermitRecord)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
            <input type="text" name="business_permit_issuing_lgu" id="business_permit_issuing_lgu" maxlength="255"
                value="{{ old('business_permit_issuing_lgu', $company?->business_permit_issuing_lgu) }}"
                class="form-control @error('business_permit_issuing_lgu') is-invalid @enderror" @required($hasPermitRecord)>
            @error('business_permit_issuing_lgu')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-md-4">
            <label for="business_permit_issue_date" class="form-label">Issue Date <span class="text-muted fw-normal">(If shown)</span></label>
            <input type="date" name="business_permit_issue_date" id="business_permit_issue_date"
                value="{{ old('business_permit_issue_date', $company?->business_permit_issue_date?->format('Y-m-d')) }}"
                class="form-control @error('business_permit_issue_date') is-invalid @enderror">
            @error('business_permit_issue_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-md-4">
            <label for="business_permit_valid_from" class="form-label">Valid From <span class="text-muted fw-normal">(If shown)</span></label>
            <input type="date" name="business_permit_valid_from" id="business_permit_valid_from"
                value="{{ old('business_permit_valid_from', $company?->business_permit_valid_from?->format('Y-m-d')) }}"
                class="form-control @error('business_permit_valid_from') is-invalid @enderror">
            @error('business_permit_valid_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12 col-md-4">
            <label for="business_permit_expiry_date" class="form-label">Expiry Date @if($hasPermitRecord)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
            <input type="date" name="business_permit_expiry_date" id="business_permit_expiry_date"
                value="{{ old('business_permit_expiry_date', $company?->business_permit_expiry_date?->format('Y-m-d')) }}"
                class="form-control @error('business_permit_expiry_date') is-invalid @enderror" @required($hasPermitRecord)>
            @error('business_permit_expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <label for="business_permit_document" class="form-label">Private Permit Document @if($isCompanyCreate)<span class="text-danger" aria-hidden="true">*</span>@elseif($hasPermitDocument)<span class="text-muted fw-normal">(Upload only to replace)</span>@endif</label>
            <input type="file" name="business_permit_document" id="business_permit_document" accept=".jpg,.jpeg,.png,.pdf"
                class="form-control company-permit-file @error('business_permit_document') is-invalid @enderror" @required($isCompanyCreate)>
            @error('business_permit_document')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">JPG, JPEG, PNG, or PDF only; maximum 5MB. File inputs cannot be retained after validation errors.</div>@enderror
        </div>
    </div>

    @if ($company)
        <div class="border rounded-3 bg-light p-3 mt-3">
            @if ($hasPermitDocument)
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                    <span class="text-muted">A private permit document is currently stored.</span>
                    <a href="{{ route('files.company-business-permit', $company->id) }}" class="btn btn-outline-primary btn-sm">View Business Permit</a>
                </div>
            @else
                <span class="text-muted">No Business Permit document is currently stored.</span>
            @endif
        </div>
    @endif
</section>

@once
<style>
    .company-permit-file.form-control {
        min-height: 48px;
        padding-top: 0;
        padding-bottom: 0;
        line-height: 46px;
        background: #f3f4f6;
        cursor: pointer;
    }
    .company-permit-file.form-control::file-selector-button {
        height: 46px;
        margin: 0 .75rem 0 -.75rem;
        padding: 0 .9rem;
        color: #1f2937;
        background: #d1d5db;
        border: 0;
        border-right: 1px solid #9ca3af;
        cursor: pointer;
    }
    .company-permit-file.form-control:hover:not(:disabled):not([readonly])::file-selector-button,
    .company-permit-file.form-control:focus::file-selector-button {
        color: #111827;
        background: #c4c9d1;
    }
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-business-permit-section]').forEach((section) => {
        const form = section.closest('form');
        const number = section.querySelector('[name="business_permit_number"]');
        const issuer = section.querySelector('[name="business_permit_issuing_lgu"]');
        const issueDate = section.querySelector('[name="business_permit_issue_date"]');
        const validFrom = section.querySelector('[name="business_permit_valid_from"]');
        const expiry = section.querySelector('[name="business_permit_expiry_date"]');
        const documentInput = section.querySelector('[name="business_permit_document"]');
        const hasStoredDocument = section.dataset.hasStoredDocument === 'true';
        const fields = [number, issuer, issueDate, validFrom, expiry, documentInput].filter(Boolean);

        const validatePermitNumber = () => {
            number.setCustomValidity('');

            if (number.value && !/^(?=.*\d)[A-Za-z0-9][A-Za-z0-9./-]*$/.test(number.value)) {
                number.setCustomValidity('Enter a valid Permit Number with at least one digit; letters, periods, slashes, and hyphens are allowed.');
            }
        };

        const validateDocument = () => {
            const file = documentInput.files?.[0];
            documentInput.setCustomValidity('');

            if (!file) return;

            if (file.size > 5 * 1024 * 1024) {
                documentInput.setCustomValidity('The Business Permit must not exceed 5MB.');
                return;
            }

            const allowedExtension = /\.(jpe?g|png|pdf)$/i.test(file.name);
            const allowedMime = !file.type || ['image/jpeg', 'image/png', 'application/pdf'].includes(file.type);
            if (!allowedExtension || !allowedMime) {
                documentInput.setCustomValidity('Choose a JPG, JPEG, PNG, or PDF file.');
            }
        };

        const hasStartedPermit = () => hasStoredDocument || fields.some((field) => {
            if (field.type === 'file') return field.files?.length > 0;
            return field.value.trim() !== '';
        });

        const syncRequiredFields = () => {
            const required = hasStartedPermit();
            [number, issuer, expiry].forEach((field) => field.required = required);
            documentInput.required = required && !hasStoredDocument;
        };

        const clearServerError = (field) => {
            field.classList.remove('is-invalid');
            const feedback = field.parentElement?.querySelector('.invalid-feedback');
            if (feedback) feedback.classList.add('d-none');
        };

        fields.forEach((field) => {
            ['input', 'change'].forEach((eventName) => field.addEventListener(eventName, () => {
                clearServerError(field);
                syncRequiredFields();
            }));
        });

        documentInput.addEventListener('change', validateDocument);

        number?.addEventListener('input', () => {
            const start = number.selectionStart;
            const end = number.selectionEnd;
            number.value = number.value.toUpperCase();
            number.setSelectionRange(start, end);
            validatePermitNumber();
        });

        form?.addEventListener('submit', () => {
            validatePermitNumber();
            validateDocument();
            syncRequiredFields();
        }, { capture: true });
        syncRequiredFields();
    });
});
</script>
@endonce
