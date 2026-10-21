@php
    $company = $company ?? null;
    $isCompanyCreate = $company === null;
    $hasPermitDocument = filled($company?->business_permit_document);
    $hasPermitRecord = $isCompanyCreate || $hasPermitDocument || filled($company?->business_permit_number);
@endphp

@once
    <style>
        [data-business-permit-ocr] {
            padding: .75rem;
            border: 1px solid #d7dee8;
            border-radius: .65rem;
            background: #f8fafc;
        }

        [data-business-permit-ocr].permit-ocr-success {
            border-color: #9fc7af;
            background: #f3faf6;
        }

        [data-business-permit-ocr].permit-ocr-warning {
            border-color: #e3c778;
            background: #fffaf0;
        }
    </style>
@endonce

@once
    @vite('resources/js/business-permit-ocr.js')
@endonce

<section class="company-form-section p-3 p-md-4 mb-4" aria-labelledby="company-business-permit-heading" data-business-permit-section data-has-stored-document="{{ $hasPermitDocument ? 'true' : 'false' }}">
    <div class="company-form-section-kicker mb-1">Operating authorization</div>
    <h3 class="company-form-section-title h5 mb-1" id="company-business-permit-heading">Company Business Permit</h3>
    <p class="text-muted small mb-4">
        Record the current LGU Business Permit (Mayor's Permit). Core permit details and the private document are required when creating a Company. This does not replace transport-specific requirements outside this system's confirmed scope.
    </p>

    @if (!$isCompanyCreate && !$hasPermitRecord)
        <div class="alert alert-info py-2 mb-4">No permit is recorded yet. Complete the required permit details and upload the private document when adding one.</div>
    @endif

    @if ($company?->hasExpiredBusinessPermit())
        <div class="alert alert-danger py-2 mb-4" role="alert">The recorded Business Permit expired on {{ $company->business_permit_expiry_date->format('M d, Y') }}. Upload the renewed permit and enter its new expiry date. Other Company details can still be saved without changing the permit.</div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label for="business_permit_number" class="form-label">Permit Number @if($hasPermitRecord)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
            <input type="text" name="business_permit_number" id="business_permit_number" maxlength="100"
                value="{{ old('business_permit_number', $company?->business_permit_number) }}"
                pattern="(?=.*[0-9])[A-Za-z0-9][A-Za-z0-9./-]*" autocapitalize="characters" style="text-transform: uppercase;"
                class="form-control @error('business_permit_number') is-invalid @enderror" @required($hasPermitRecord)>
            @error('business_permit_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">You remain responsible for verifying this number before saving.</div>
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
                data-stored-expiry="{{ $company?->business_permit_expiry_date?->format('Y-m-d') }}"
                class="form-control @error('business_permit_expiry_date') is-invalid @enderror" @required($hasPermitRecord)>
            @error('business_permit_expiry_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <label for="business_permit_document" class="form-label">Private Permit Document @if($isCompanyCreate)<span class="text-danger" aria-hidden="true">*</span>@elseif($hasPermitDocument)<span class="text-muted fw-normal">(Upload only to replace)</span>@endif</label>
            <input type="file" name="business_permit_document" id="business_permit_document" accept=".jpg,.jpeg,.png,.pdf"
                class="form-control company-permit-file @error('business_permit_document') is-invalid @enderror"
                data-private-file-preview data-private-file-label="Business Permit document" data-private-file-theme="owner" @required($isCompanyCreate)>
            @error('business_permit_document')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">Allowed: <strong>JPG, JPEG, PNG, or PDF</strong> · Maximum: <strong>10MB</strong>. File inputs cannot be retained after validation errors.</div>@enderror
            <div class="permit-ocr-assistant mt-2" data-business-permit-ocr hidden>
                <div class="small" data-permit-ocr-status role="status" aria-live="polite"></div>
                <button type="button" class="btn btn-outline-primary btn-sm mt-2" data-use-detected-permit-number hidden></button>
                <div class="small mt-2" data-permit-expiry-ocr-status role="status" aria-live="polite"></div>
                <button type="button" class="btn btn-outline-primary btn-sm mt-2" data-use-detected-permit-expiry hidden></button>
                <div class="small text-muted mt-1">Reading happens in this browser. The result is only a suggestion and does not replace manual verification.</div>
            </div>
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

        // Mirrors the server rule: a new or changed expiry date, or a new document, must not be expired.
        const validateExpiry = () => {
            expiry.setCustomValidity('');
            const now = new Date();
            const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            const storedExpiry = expiry.dataset.storedExpiry || '';
            const isNewPermitValue = !storedExpiry || expiry.value !== storedExpiry || documentInput.files?.length > 0;

            if (expiry.value && expiry.value < today && isNewPermitValue) {
                expiry.setCustomValidity('The Business Permit is expired. Expired permits cannot be registered in the system.');
            }
        };

        const validateDocument = () => {
            const file = documentInput.files?.[0];
            documentInput.setCustomValidity('');

            if (!file) return;

            if (file.size > 10 * 1024 * 1024) {
                documentInput.setCustomValidity('The Business Permit must not exceed 10MB.');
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

        documentInput.addEventListener('change', () => {
            validateDocument();
            validateExpiry();
        });
        ['input', 'change'].forEach((eventName) => expiry.addEventListener(eventName, validateExpiry));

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
            validateExpiry();
            syncRequiredFields();
        }, { capture: true });
        syncRequiredFields();
        validateExpiry();
    });
});
</script>
@endonce
