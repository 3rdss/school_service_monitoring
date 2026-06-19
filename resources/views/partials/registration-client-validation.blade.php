<script>
    document.querySelectorAll('[data-registration-form]').forEach(function (form) {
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

            return field.closest('.input-group') || field;
        }

        function renderFieldError(field) {
            if (!field.id || field.type === 'hidden' || field.disabled
                || field.id === 'password' || field.id === 'password_confirmation') {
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

        form.addEventListener('submit', function (event) {
            if (typeof validateMatchingPasswords === 'function') {
                validateMatchingPasswords();
            }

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
        });

        form.addEventListener('input', function (event) {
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
