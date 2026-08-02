<script>
    document.addEventListener('DOMContentLoaded', function () {
        const contactNumberInput = document.getElementById('contact_number');
        const licenseNumberInput = document.getElementById('license_number');

        if (contactNumberInput) {
            contactNumberInput.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 11);
            });
            contactNumberInput.addEventListener('paste', function (event) {
                event.preventDefault();
                const pastedText = (event.clipboardData || window.clipboardData).getData('text');
                this.value = pastedText.replace(/\D/g, '').slice(0, 11);
            });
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
