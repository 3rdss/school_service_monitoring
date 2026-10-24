<style>
    [data-registration-form] input.password-validation-control.is-invalid {
        background-image: none;
    }

    /* Page themes (for example .company-form-shell) restyle borders; keep the red/green validation states visible. */
    [data-registration-form] .form-control.is-valid,
    [data-registration-form] .form-control.is-valid:focus {
        border-color: var(--bs-form-valid-border-color);
    }

    [data-registration-form] .form-control.is-invalid,
    [data-registration-form] .form-control.is-invalid:focus {
        border-color: var(--bs-form-invalid-border-color);
    }

    [data-registration-form] .form-control.is-valid:focus {
        box-shadow: 0 0 0 .25rem rgba(var(--bs-success-rgb), .25);
    }

    [data-registration-form] .form-control.is-invalid:focus {
        box-shadow: 0 0 0 .25rem rgba(var(--bs-danger-rgb), .25);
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
        // Account forms name the field contact_number; other mobile fields (such as the welcome contact form) opt in.
        var contactInputs = Array.from(form.querySelectorAll('input[name="contact_number"], input[data-mobile-number]'));
        var contactNumberMessage = 'Must start with 09 and be exactly 11 digits.';
        // Forms that create or change an account tag their email with the server rule to mirror.
        var emailAvailabilityScope = emailInput?.dataset.emailAvailabilityScope || '';
        var emailAvailabilityUrl = @json(route('account.email-availability'));
        var currentEmail = (emailInput?.dataset.currentEmail || '').trim().toLowerCase();
        var csrfToken = form.querySelector('input[name="_token"]')?.value || '';
        var emailTakenMessage = 'An account with this email address already exists.';
        // email => true (free), false (taken) or null (could not check; the server still decides on Save).
        var emailAvailability = {};
        var emailCheckPending = null;
        var emailCheckTimer = null;

        // Keep only digits, turn a typed or pasted +63 9XX… into 09XX…, and never allow more than 11 digits.
        // Laravel repeats this normalization with App\Support\PhilippineMobileNumber before validation.
        function normalizeContactNumber(input) {
            var digits = input.value.replace(/\D/g, '');

            if (/^639/.test(digits)) {
                digits = '0' + digits.slice(2);
            }

            var nextValue = digits.slice(0, 11);

            if (nextValue !== input.value) {
                input.value = nextValue;
            }
        }

        function hideFieldError(field) {
            field.classList.remove('is-invalid');
            document.getElementById(field.id + 'ClientError')?.classList.add('d-none');
        }

        // Red as soon as the number cannot start with 09, or once an unfinished number is left;
        // green only for a complete 09XXXXXXXXX. An empty optional field stays neutral.
        function validateContactNumber(input, finished) {
            var value = input.value;
            var isComplete = /^09\d{9}$/.test(value);
            var hasWrongStart = value.length > 0 && !/^0(9|$)/.test(value);

            input.setCustomValidity(value.length > 0 && !isComplete ? contactNumberMessage : '');

            if (finished && value.length > 0 && !isComplete) {
                input.dataset.contactChecked = 'true';
            }

            if (hasWrongStart || input.dataset.contactChecked === 'true' || input.dataset.validationAttempted === 'true') {
                renderFieldError(input);
            } else {
                hideFieldError(input);
            }

            input.classList.toggle('is-valid', isComplete);
        }

        contactInputs.forEach(function (input) {
            input.addEventListener('input', function () {
                normalizeContactNumber(input);
                // The server's message is replaced by the live one once the number is edited.
                Array.from(input.parentElement.querySelectorAll(':scope > .invalid-feedback')).forEach(function (feedback) {
                    feedback.classList.add('d-none');
                });
                validateContactNumber(input, false);
            });
            input.addEventListener('blur', function () {
                normalizeContactNumber(input);
                validateContactNumber(input, true);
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

            if (contactInputs.indexOf(field) !== -1 && field.validity.customError) {
                return field.validationMessage;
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
                successIcon.dataset.emailStatusIcon = '';
                successIcon.textContent = '\u2713';

                var successText = document.createElement('span');
                successText.dataset.emailStatusText = '';
                successText.textContent = 'Email format is valid.';

                success.append(successIcon, successText);
                errorContainer(emailInput)?.insertAdjacentElement('afterend', success);
            }

            return success;
        }

        // kind: 'hidden', 'checking', 'valid' (format only) or 'available' (format and not taken).
        function showEmailStatus(kind) {
            var status = emailSuccessMessage();

            if (!status) {
                return;
            }

            var isVisible = kind !== 'hidden';
            status.classList.toggle('d-none', !isVisible);
            status.classList.toggle('d-flex', isVisible);
            status.classList.toggle('text-success', kind !== 'checking');
            status.classList.toggle('text-muted', kind === 'checking');
            status.querySelector('[data-email-status-icon]')?.classList.toggle('d-none', kind === 'checking');

            var text = status.querySelector('[data-email-status-text]');

            if (text) {
                text.textContent = kind === 'checking'
                    ? 'Checking whether this email is already used\u2026'
                    : (kind === 'available' ? 'This email is available.' : 'Email format is valid.');
            }
        }

        function checkEmailAvailability(email) {
            if (emailCheckPending === email) {
                return;
            }

            emailCheckPending = email;

            fetch(emailAvailabilityUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new URLSearchParams({ email: email, scope: emailAvailabilityScope }),
            })
                .then(function (response) {
                    return response.ok ? response.json() : null;
                })
                .catch(function () {
                    return null;
                })
                .then(function (result) {
                    emailAvailability[email] = typeof result?.available === 'boolean' ? result.available : null;

                    if (emailCheckPending === email) {
                        emailCheckPending = null;
                    }

                    // Only update the field if it still holds the email that was checked.
                    if (emailInput.value.trim().toLowerCase() === email) {
                        normalizeAndValidateEmail(true, false);
                    }
                });
        }

        function normalizeAndValidateEmail(showFeedback, allowAvailabilityCheck) {
            if (!emailInput) {
                return;
            }

            emailInput.value = emailInput.value.trim().toLowerCase();
            var email = emailInput.value;
            var hasCompleteDomain = /^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/.test(email);
            // A person's own current email is never reported as taken.
            var checksAvailability = hasCompleteDomain && emailAvailabilityScope !== '' && email !== currentEmail;
            emailInput.setCustomValidity(
                email.length > 0 && !hasCompleteDomain
                    ? 'Enter a valid email address, such as name@example.com.'
                    : (checksAvailability && emailAvailability[email] === false ? emailTakenMessage : '')
            );

            if (emailHasServerError && !emailEditedAfterServerError) {
                emailInput.classList.remove('is-valid');
                showEmailStatus('hidden');
                return;
            }

            if (checksAvailability && allowAvailabilityCheck && !(email in emailAvailability)) {
                checkEmailAvailability(email);
            }

            if (showFeedback) {
                emailInput.dataset.validationAttempted = 'true';
                renderFieldError(emailInput);
            }

            var isValidFormat = email.length > 0 && emailInput.validity.valid;
            var isChecking = checksAvailability && !(email in emailAvailability);
            emailInput.classList.toggle('is-valid', showFeedback && isValidFormat && !isChecking);

            if (!(showFeedback && isValidFormat)) {
                showEmailStatus('hidden');
            } else if (isChecking) {
                showEmailStatus('checking');
            } else {
                showEmailStatus(checksAvailability && emailAvailability[email] === true ? 'available' : 'valid');
            }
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
            window.clearTimeout(emailCheckTimer);
            normalizeAndValidateEmail(true, true);
        });

        // Check a taken email after a short pause in typing, without waiting for Save.
        emailInput?.addEventListener('input', function () {
            if (!emailAvailabilityScope) {
                return;
            }

            window.clearTimeout(emailCheckTimer);
            emailCheckTimer = window.setTimeout(function () {
                normalizeAndValidateEmail(true, true);
            }, 700);
        });

        form.addEventListener('submit', function (event) {
            contactInputs.forEach(function (input) {
                normalizeContactNumber(input);
                validateContactNumber(input, true);
            });
            normalizeAndValidateEmail(true, false);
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
