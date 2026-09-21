<!-- {{ $marker }}:start -->
<div class="modal fade create-review-modal" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $titleId }}" aria-describedby="{{ $descriptionId }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="small text-uppercase fw-bold text-success mb-1">Final review</div>
                    <h2 class="modal-title h5 fw-bold mb-0" id="{{ $titleId }}">{{ $title }}</h2>
                </div>
                <button type="button" class="btn-close" data-create-review-close data-bs-dismiss="modal" aria-label="Back to edit"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted" id="{{ $descriptionId }}">{{ $description }}</p>
                <dl class="row g-2 mb-0" data-create-review-summary>
                    @foreach ($rows as $row)
                        <dt class="col-sm-4">{{ $row['label'] }}</dt>
                        <dd class="col-sm-8 fw-semibold text-break" id="{{ $row['id'] }}"></dd>
                    @endforeach
                </dl>
                @isset($conditionalRow)
                    <div class="alert alert-warning py-2 mt-3 mb-0 d-none" id="{{ $conditionalRow['id'] }}" role="note">
                        {{ $conditionalRow['text'] }}
                    </div>
                @endisset
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" id="{{ $backButtonId }}" data-bs-dismiss="modal">Back to Edit</button>
                <button type="button" class="btn company-primary-action" id="{{ $confirmButtonId }}">Confirm &amp; Create</button>
            </div>
        </div>
    </div>
</div>
<!-- {{ $marker }}:end -->

@once
<style>
    html.create-review-modal-open,
    body.modal-open {
        overflow: hidden !important;
        overscroll-behavior: none;
    }

    .create-review-modal .modal-dialog { max-width: 640px; }
    .create-review-modal .modal-body { overscroll-behavior: contain; }

    @media (max-width: 575.98px) {
        .create-review-modal .modal-footer {
            display: grid;
            grid-template-columns: 1fr;
        }

        .create-review-modal .modal-footer .btn {
            width: 100%;
            min-height: 44px;
            margin: 0;
        }
    }
</style>
@endonce
