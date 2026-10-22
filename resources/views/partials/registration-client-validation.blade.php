<style>
    [data-registration-form] input.password-validation-control.is-invalid {
        background-image: none;
    }

    [data-registration-form] .input-group input.password-validation-control,
    [data-registration-form] .owner-password-field input.password-validation-control,
    [data-registration-form] .driver-password-field input.password-validation-control,
    [data-registration-form] .reviewer-password-wrap input.password-validation-control {
        padding-right: 3rem;
    }
</style>
<script>
    document.querySelectorAll('[data-registration-form]').forEach(function (form) {
        var passwordInput = form.querySelector('input[name="password"]');
        var passwordConfirmationInput = form.querySelector('input[name="password_confirmation"]');
        var emailInput = form.querySelector('input[type="email"][name="email"]');
        var emailHasServerError = emailInput?.classList.contains('is-invalid') || false;
        var emailEditedAfterServerError = false;
        var passwordPolicyMessage = 'Use 12 or more characters with uppercase, lowercase, a number, and a symbol.';
        var passwordMatchMessage = 'Passwords do not match.';
        var contactInputs = Array.from(form.querySelectorAll('input[name="contact_number"]'));

        // Accept common PH formats (0917 123 4567, +63 917 123 4567) and show the stored 09XXXXXXXXX form.
        // Laravel repeats this normalization with App\Support\PhilippineMobileNumber before validation.
        function normalizeContactNumber(input) {
            var allowed = input.value.replace(/[^\d+\s().\/-]/g, '');
            var compact = allowed.trim().replace(/[\s().\/-]+/g, '');
            var international = compact.match(/^\+?63(9\d{9})$/);
            var normalized = international ? '0' + international[1] : compact;
            var nextValue = /^09\d{9}$/.test(normalized) ? normalized : allowed;

            if (nextValue !== input.value) {
                input.value = nextValue;
            }
        }

        contactInputs.forEach(function (input) {
            input.addEventListener('input', function () {
                normalizeContactNumber(input);
            });
            input.addEventListener('blur', function () {
                normalizeContactNumber(input);
            });
        });

        passwordInput?.classList.add('password-validation-control');
        passwordConfirmationInput?.classList.add('password-validation-control');

        function fieldLabel(field) {
            var label = field.id
                ? form.querySelector('label[for="' + field.id + '"]')
                : null;

            return label?.textContent.trim().replace(/\s+/g, ' ') || 'This field';
        }

        function fieldMessage(field) {
            if (field.validity.valueMissing) {
                if (field.type === 'checkbox') {
                    return 'You must agree to the Privacy Notice & User Agreement.';
                }

                return fieldLabel(field) + ' is required.';
            }

            if (field.validity.typeMismatch && field.type === 'email') {
                return 'Enter a valid email address.';
            }

            if (field.validity.patternMismatch) {
                return 'Please use the required format shown below this field.';
            }

            return field.validationMessage || 'Please check this field.';
        }

        function errorContainer(field) {
            if (field.type === 'checkbox') {
                return field.closest('.form-check');
            }

            return field.closest('.input-group, .owner-password-field, .driver-password-field, .reviewer-password-wrap') || field;
        }

        function renderFieldError(field) {
            if (!field.id || field.type === 'hidden' || field.disabled) {
                return;
            }

            var errorId = field.id + 'ClientError';
            var error = document.getElementById(errorId);

            if (!error) {
                error = document.createElement('div');
                error.id = errorId;
                error.className = 'small text-danger mt-1';
                error.setAttribute('role', 'alert');
                errorContainer(field)?.insertAdjacentElement('afterend', error);
            }

            field.classList.toggle('is-invalid', !field.validity.valid);
            error.textContent = field.validity.valid ? '' : fieldMessage(field);
            error.classList.toggle('d-none', field.validity.valid);
        }

        function emailSuccessMessage() {
            if (!emailInput?.id) {
                return null;
            }

            var successId = emailInput.id + 'FormatSuccess';
            var success = document.getElementById(successId);

            if (!success) {
                success = document.createElement('div');
                success.id = successId;
                success.className = 'small text-success mt-1 d-none align-items-center gap-1';
                success.setAttribute('role', 'status');

                var successIcon = document.createElement('span');
                successIcon.setAttribute('aria-hidden', 'true');
                successIcon.className = 'fw-bold';
                successIcon.textContent = '\u2713';

                success.append(successIcon, document.createTextNode(' Email format is valid.'));
                errorContainer(emailInput)?.insertAdjacentElement('afterend', success);
            }

            return success;
        }

        function normalizeAndValidateEmail(showFeedback) {
            if (!emailInput) {
                return;
            }

            emailInput.value = emailInput.value.trim().toLowerCase();
            var hasCompleteDomain = /^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/.test(emailInput.value);
            emailInput.setCustomValidity(
                emailInput.value.length > 0 && !hasCompleteDomain
                    ? 'Enter a valid email address, such as name@example.com.'
                    : ''
            );

            if (emailHasServerError && !emailEditedAfterServerError) {
                emailInput.classList.remove('is-valid');
                var serverErrorSuccess = emailSuccessMessage();
                serverErrorSuccess?.classList.add('d-none');
                serverErrorSuccess?.classList.remove('d-flex');
                return;
            }

            if (showFeedback) {
                emailInput.dataset.validationAttempted = 'true';
                renderFieldError(emailInput);
            }

            var isValidFormat = emailInput.value.length > 0 && emailInput.validity.valid;
            emailInput.classList.toggle('is-valid', showFeedback && isValidFormat);
            var success = emailSuccessMessage();
            success?.classList.toggle('d-none', !(showFeedback && isValidFormat));
            success?.classList.toggle('d-flex', showFeedback && isValidFormat);
        }

        function validatePasswords(showErrors) {
            if (!passwordInput) {
                return;
            }

            var password = passwordInput.value;
            var passwordIsTooWeak = password.length > 0 && !(
                password.length >= 12
                && /[a-z]/.test(password)
                && /[A-Z]/.test(password)
                && /[0-9]/.test(password)
                && /[^A-Za-z0-9]/.test(password)
            );

            passwordInput.setCustomValidity(passwordIsTooWeak ? passwordPolicyMessage : '');

            if (passwordConfirmationInput) {
                var passwordsDoNotMatch = passwordConfirmationInput.value.length > 0
                    && passwordConfirmationInput.value !== password;

                passwordConfirmationInput.setCustomValidity(
                    passwordsDoNotMatch ? passwordMatchMessage : ''
                );
            }

            if (showErrors || passwordInput.dataset.validationAttempted === 'true') {
                renderFieldError(passwordInput);
            }

            var passwordHelp = passwordInput.closest('.col-md-6, .col-12')?.querySelector('.form-text');
            passwordHelp?.classList.toggle('d-none', passwordIsTooWeak);

            if (passwordConfirmationInput
                && (showErrors || passwordConfirmationInput.dataset.validationAttempted === 'true')) {
                renderFieldError(passwordConfirmationInput);
            }
        }

        passwordInput?.addEventListener('input', function () {
            passwordInput.dataset.validationAttempted = 'true';
            validatePasswords(false);
        });

        passwordConfirmationInput?.addEventListener('input', function () {
            passwordConfirmationInput.dataset.validationAttempted = 'true';
            validatePasswords(false);
        });

        emailInput?.addEventListener('blur', function () {
            normalizeAndValidateEmail(true);
        });

        form.addEventListener('submit', function (event) {
            contactInputs.forEach(normalizeContactNumber);
            normalizeAndValidateEmail(true);
            validatePasswords(true);

            if (form.checkValidity()) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            var fields = Array.from(form.querySelectorAll('input, select, textarea'));
            fields.forEach(function (field) {
                field.dataset.validationAttempted = 'true';
                renderFieldError(field);
            });

            var firstInvalidField = form.querySelector(':invalid');
            firstInvalidField?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstInvalidField?.focus({ preventScroll: true });
        }, true);

        form.addEventListener('input', function (event) {
            if (event.target === emailInput
                && (emailInput.dataset.validationAttempted === 'true' || emailHasServerError)) {
                emailEditedAfterServerError = true;
                emailHasServerError = false;
                emailInput.classList.remove('is-invalid');
                document.getElementById('email_error')?.classList.add('d-none');
                normalizeAndValidateEmail(true);
                return;
            }

            if (event.target.dataset.validationAttempted === 'true') {
                renderFieldError(event.target);
            }
        });

        form.addEventListener('change', function (event) {
            if (event.target.dataset.validationAttempted === 'true') {
                renderFieldError(event.target);
            }
        });
    });
</script>
