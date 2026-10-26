@once
    <style>
        [data-driver-license-ocr] {
            padding: .75rem;
            border: 1px solid #d7dee8;
            border-radius: .65rem;
            background: #f8fafc;
        }

        [data-driver-license-ocr].license-ocr-success {
            border-color: #9fc7af;
            background: #f3faf6;
        }

        [data-driver-license-ocr].license-ocr-warning {
            border-color: #e3c778;
            background: #fffaf0;
        }

        [data-driver-license-ocr].license-ocr-danger {
            border-color: #e4a1a8;
            background: #fff5f5;
        }
    </style>
@endonce

@once
    @vite('resources/js/driver-license-ocr.js')
@endonce

<div class="mt-2" data-driver-license-ocr hidden>
    <div class="small mb-1" data-license-document-status role="status" aria-live="polite"></div>
    <div class="small" data-license-ocr-status role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-outline-success btn-sm mt-2" data-use-detected-license-number hidden></button>
    <div class="small mt-2" data-license-expiry-ocr-status role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-outline-success btn-sm mt-2" data-use-detected-license-expiry hidden></button>
    <div class="small mt-2" data-license-name-ocr-status role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-outline-success btn-sm mt-2" data-use-detected-license-name hidden></button>
    <div class="small mt-2" data-license-address-ocr-status role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-outline-success btn-sm mt-2 text-start" data-use-detected-license-address hidden></button>
    <div class="small mt-2" data-license-upload-guidance hidden>
        <div class="fw-semibold">What to upload</div>
        The front of the Driver's LTO Driver's License (Non-Professional or Professional), as a clear landscape photo or a PDF. It shows “LAND TRANSPORTATION OFFICE”, “DRIVER'S LICENSE”, the License No. (for example A01-00-123456), and the Expiration Date. A National ID, other IDs, and a Student Permit are not Driver's Licenses.
    </div>
    <div class="form-check mt-2" data-license-document-override hidden>
        <input class="form-check-input" type="checkbox" id="licenseDocumentOverride">
        <label class="form-check-label small" for="licenseDocumentOverride">This really is the Driver's license (the scan misread it).</label>
    </div>
    <div class="small text-muted mt-1">Reading happens in this browser and only works with the front of a Driver's License. Details fill only empty fields, so check every value before saving. The scan cannot prove that a license is genuine. A clear, landscape photo reads best.</div>
</div>
