<script>
    document.addEventListener('DOMContentLoaded', function () {
        const licenseNumberInput = document.getElementById('license_number');

        // Contact Number formatting is handled by partials.registration-client-validation.
        const licenseExpiryInput = document.querySelector('[data-license-expiry]');
        const licenseDocumentInput = document.getElementById('license_document');

        // Mirrors the server rule: a new or changed date, or a newly selected license file, must not be expired.
        if (licenseExpiryInput) {
            const expiredMessage = 'The Driver license is expired. Expired licenses cannot be registered in the system.';
            const syncLicenseExpiryValidity = function () {
                const value = licenseExpiryInput.value;
                const checksExpiry = value !== (licenseExpiryInput.dataset.storedExpiry || '') || Boolean(licenseDocumentInput?.files?.length);
                licenseExpiryInput.setCustomValidity(checksExpiry && value && value < licenseExpiryInput.dataset.today ? expiredMessage : '');
            };

            licenseExpiryInput.addEventListener('input', syncLicenseExpiryValidity);
            licenseExpiryInput.addEventListener('change', syncLicenseExpiryValidity);
            licenseDocumentInput?.addEventListener('change', syncLicenseExpiryValidity);
            syncLicenseExpiryValidity();
        }

        if (licenseNumberInput) {
            licenseNumberInput.addEventListener('input', function () {
                this.value = this.value.toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 13);
            });
            licenseNumberInput.addEventListener('paste', function (event) {
                event.preventDefault();
                const pastedText = (event.clipboardData || window.clipboardData).getData('text');
                this.value = pastedText.toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 13);
            });
        }

        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            const input = document.getElementById(button.getAttribute('data-password-toggle'));
            if (!input) return;

            button.addEventListener('click', function () {
                const showPassword = input.type === 'password';
                input.type = showPassword ? 'text' : 'password';
                button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
                button.classList.toggle('is-visible', showPassword);
            });
        });
    });
</script>
