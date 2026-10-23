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
    </style>
@endonce

@once
    @vite('resources/js/driver-license-ocr.js')
@endonce

<div class="mt-2" data-driver-license-ocr hidden>
    <div class="small" data-license-ocr-status role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-outline-success btn-sm mt-2" data-use-detected-license-number hidden></button>
    <div class="small mt-2" data-license-expiry-ocr-status role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-outline-success btn-sm mt-2" data-use-detected-license-expiry hidden></button>
    <div class="small mt-2" data-license-name-ocr-status role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-outline-success btn-sm mt-2" data-use-detected-license-name hidden></button>
    <div class="small mt-2" data-license-address-ocr-status role="status" aria-live="polite"></div>
    <button type="button" class="btn btn-outline-success btn-sm mt-2 text-start" data-use-detected-license-address hidden></button>
    <div class="small text-muted mt-1">Reading happens in this browser. The result is only a suggestion; names and the address are never filled until you choose to use them. A clear, landscape photo of the front of the license reads best.</div>
</div>
