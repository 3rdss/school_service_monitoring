<style>
    #registrationPrivacyModal .privacy-section {
        padding: 1rem 0;
        border-bottom: 1px solid #e2e8e5;
    }

    #registrationPrivacyModal .privacy-section:last-child {
        border-bottom: 0;
    }

    #registrationPrivacyModal .privacy-section-icon {
        width: 2rem;
        height: 2rem;
        flex: 0 0 2rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: #ffffff;
        background: #198754;
        font-weight: 700;
    }

    #registrationPrivacyModal .privacy-section h2 {
        font-size: 1.05rem;
    }

    #registrationPrivacyModal .privacy-section p,
    #registrationPrivacyModal .privacy-section li {
        color: #526159;
        line-height: 1.65;
    }

    #registrationPrivacyModal .privacy-section a {
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    @media (max-width: 575.98px) {
        #registrationPrivacyModal .privacy-section > .d-flex {
            display: grid !important;
            grid-template-columns: 2rem minmax(0, 1fr);
            align-items: center;
            gap: .75rem !important;
        }

        #registrationPrivacyModal .privacy-section > .d-flex > div {
            display: contents;
        }

        #registrationPrivacyModal .privacy-section h2 {
            grid-column: 2;
            line-height: 1.35;
            margin-bottom: 0 !important;
        }

        #registrationPrivacyModal .privacy-section p,
        #registrationPrivacyModal .privacy-section ul {
            grid-column: 1 / -1;
            margin-top: 0;
        }
    }
</style>

<div
    class="modal fade"
    id="registrationPrivacyModal"
    tabindex="-1"
    aria-labelledby="registrationPrivacyModalLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header px-4 py-3">
                <div>
                    <h2 class="modal-title h5 fw-bold mb-1" id="registrationPrivacyModalLabel">
                        Privacy Policy & User Agreement
                    </h2>
                    <div class="small text-muted">Version {{ config('privacy.terms_version') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4 py-2">
                @include('privacy.partials.agreement-content')
            </div>
            <div class="modal-footer px-4 py-3">
                <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal">
                    Return to Registration
                </button>
            </div>
        </div>
    </div>
</div>
