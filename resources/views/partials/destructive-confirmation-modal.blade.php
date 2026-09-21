@once
<!-- destructive-confirmation:start -->
<div class="modal fade destructive-confirmation-modal" id="destructiveConfirmationModal" tabindex="-1" aria-labelledby="destructiveConfirmationTitle" aria-describedby="destructiveConfirmationDescription" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="small text-uppercase fw-bold text-danger mb-1">Confirmation required</div>
                    <h2 class="modal-title h5 fw-bold mb-0" id="destructiveConfirmationTitle">Confirm action</h2>
                </div>
                <button type="button" class="btn-close" data-destructive-confirmation-close data-bs-dismiss="modal" aria-label="Cancel and close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3" id="destructiveConfirmationDescription"></p>
                <div class="border rounded-3 bg-light p-3 d-none" data-destructive-confirmation-record-wrap>
                    <div class="small text-muted" data-destructive-confirmation-record-label>Record</div>
                    <div class="fw-semibold text-break" data-destructive-confirmation-record></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-destructive-confirmation-cancel data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" data-destructive-confirmation-confirm>Confirm</button>
            </div>
        </div>
    </div>
</div>

<noscript>
    <div class="container py-2">
        <div class="alert alert-warning mb-0" role="alert">JavaScript is required to confirm destructive actions safely.</div>
    </div>
</noscript>

<style>
    html.destructive-confirmation-open,
    body.modal-open {
        overflow: hidden !important;
        overscroll-behavior: none;
    }

    .destructive-confirmation-modal .modal-dialog { max-width: 600px; }
    .destructive-confirmation-modal .modal-body { overscroll-behavior: contain; }
    .destructive-confirmation-modal [data-destructive-confirmation-record] { overflow-wrap: anywhere; }

    @media (max-width: 575.98px) {
        .destructive-confirmation-modal .modal-footer {
            display: grid;
            grid-template-columns: 1fr;
            gap: .75rem;
        }

        .destructive-confirmation-modal .modal-footer .btn {
            width: 100%;
            min-height: 44px;
            margin: 0;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalElement = document.getElementById('destructiveConfirmationModal');

        if (!modalElement || !window.bootstrap?.Modal) {
            return;
        }

        const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
        const title = document.getElementById('destructiveConfirmationTitle');
        const description = document.getElementById('destructiveConfirmationDescription');
        const recordWrap = modalElement.querySelector('[data-destructive-confirmation-record-wrap]');
        const recordLabel = modalElement.querySelector('[data-destructive-confirmation-record-label]');
        const record = modalElement.querySelector('[data-destructive-confirmation-record]');
        const cancelButton = modalElement.querySelector('[data-destructive-confirmation-cancel]');
        const closeButton = modalElement.querySelector('[data-destructive-confirmation-close]');
        const confirmButton = modalElement.querySelector('[data-destructive-confirmation-confirm]');
        let activeForm = null;
        let activeTrigger = null;
        let confirmationInProgress = false;

        document.querySelectorAll('[data-destructive-confirmation]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                const form = trigger.closest('form');

                if (!form || confirmationInProgress || form.dataset.submitting === 'true') {
                    return;
                }

                const recordSource = form.querySelector('[data-confirm-record-name]');
                const recordName = recordSource?.textContent.trim() || '';

                activeForm = form;
                activeTrigger = trigger;
                title.textContent = trigger.dataset.confirmTitle || 'Confirm action';
                description.textContent = trigger.dataset.confirmDescription || 'Please confirm this action.';
                recordLabel.textContent = trigger.dataset.confirmRecordLabel || 'Record';
                record.textContent = recordName;
                recordWrap.classList.toggle('d-none', recordName === '');
                confirmButton.textContent = trigger.dataset.confirmLabel || 'Confirm';
                confirmButton.classList.toggle('btn-danger', trigger.dataset.confirmVariant !== 'warning');
                confirmButton.classList.toggle('btn-warning', trigger.dataset.confirmVariant === 'warning');
                modal.show(trigger);
            });
        });

        modalElement.addEventListener('show.bs.modal', function () {
            document.documentElement.classList.add('destructive-confirmation-open');
        });

        modalElement.addEventListener('hide.bs.modal', function (event) {
            if (confirmationInProgress) {
                event.preventDefault();
            }
        });

        confirmButton.addEventListener('click', function () {
            if (!activeForm || confirmationInProgress || activeForm.dataset.submitting === 'true') {
                return;
            }

            confirmationInProgress = true;
            confirmButton.disabled = true;
            confirmButton.setAttribute('aria-disabled', 'true');
            confirmButton.textContent = activeTrigger?.dataset.confirmSubmittingText || 'Processing...';
            cancelButton.disabled = true;
            cancelButton.setAttribute('aria-disabled', 'true');
            closeButton.disabled = true;
            closeButton.setAttribute('aria-disabled', 'true');

            const originalSubmit = activeForm.querySelector('[data-confirm-original-submit]');
            activeForm.requestSubmit(originalSubmit || undefined);
        });

        modalElement.addEventListener('hidden.bs.modal', function () {
            document.documentElement.classList.remove('destructive-confirmation-open');

            if (!confirmationInProgress) {
                activeTrigger?.focus();
            }

            activeForm = null;
            activeTrigger = null;
            record.textContent = '';
            recordWrap.classList.add('d-none');
        });
    });
</script>
<!-- destructive-confirmation:end -->
@endonce
