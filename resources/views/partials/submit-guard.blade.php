<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-submit-guard="true"]').forEach(function (form) {
            const modal = form.closest('.modal');
            const cancelLinks = Array.from(form.querySelectorAll('a')).filter(function (link) {
                return link.textContent.trim().toLowerCase() === 'cancel';
            });
            const dismissButtons = Array.from(form.querySelectorAll('button[data-bs-dismiss="modal"]'));

            cancelLinks.forEach(function (link) {
                link.addEventListener('click', function (event) {
                    if (form.dataset.submitting === 'true') {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                });
            });

            dismissButtons.forEach(function (button) {
                button.addEventListener('click', function (event) {
                    if (form.dataset.submitting === 'true') {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                });
            });

            if (modal) {
                modal.addEventListener('hide.bs.modal', function (event) {
                    if (form.dataset.submitting === 'true') {
                        event.preventDefault();
                    }
                });
            }

            function activateSubmitGuard(primaryButton) {
                form.dataset.submitting = 'true';

                const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
                const guardedPrimaryButton = primaryButton && primaryButton.matches('button[type="submit"], input[type="submit"]')
                    ? primaryButton
                    : submitButtons[0];

                submitButtons.forEach(function (button) {
                    button.disabled = true;
                    button.setAttribute('aria-disabled', 'true');
                });

                cancelLinks.forEach(function (link) {
                    link.classList.add('disabled');
                    link.setAttribute('aria-disabled', 'true');
                    link.setAttribute('tabindex', '-1');
                });

                dismissButtons.forEach(function (button) {
                    button.disabled = true;
                    button.setAttribute('aria-disabled', 'true');
                });

                if (guardedPrimaryButton) {
                    const originalText = guardedPrimaryButton.tagName === 'INPUT'
                        ? guardedPrimaryButton.value.trim()
                        : guardedPrimaryButton.textContent.trim();
                    const normalizedText = originalText.toLowerCase();
                    const hasCustomSubmittingText = Object.prototype.hasOwnProperty.call(guardedPrimaryButton.dataset, 'submittingText');
                    let submittingText = hasCustomSubmittingText ? guardedPrimaryButton.dataset.submittingText : null;

                    if (!hasCustomSubmittingText) {
                        if (normalizedText.includes('permanent delete') || normalizedText.includes('delete')) {
                            submittingText = 'Deleting...';
                        } else if (normalizedText.includes('restore')) {
                            submittingText = 'Restoring...';
                        } else if (normalizedText.includes('approve')) {
                            submittingText = 'Approving...';
                        } else if (normalizedText.includes('reject')) {
                            submittingText = 'Rejecting...';
                        } else if (normalizedText.includes('archive')) {
                            submittingText = 'Archiving...';
                        } else if (normalizedText.includes('mark as read')) {
                            submittingText = 'Marking...';
                        } else if (normalizedText.includes('update')) {
                            submittingText = 'Updating...';
                        } else if (normalizedText.includes('submit')) {
                            submittingText = 'Submitting...';
                        } else if (normalizedText.includes('post')) {
                            submittingText = 'Posting...';
                        } else if (normalizedText.includes('send')) {
                            submittingText = 'Sending...';
                        } else {
                            submittingText = 'Saving...';
                        }
                    }

                    if (submittingText !== '') {
                        if (guardedPrimaryButton.tagName === 'INPUT') {
                            guardedPrimaryButton.dataset.originalValue = guardedPrimaryButton.value;
                            guardedPrimaryButton.value = submittingText;
                        } else {
                            guardedPrimaryButton.dataset.originalText = originalText;
                            guardedPrimaryButton.textContent = submittingText;
                        }
                    }
                }
            }

            form.addEventListener('submit-guard:activate', function (event) {
                if (form.dataset.submitting !== 'true') {
                    activateSubmitGuard(event.detail?.submitter ?? null);
                }
            });

            form.addEventListener('submit', function (event) {
                if (event.defaultPrevented) {
                    return;
                }

                // Registration-style forms render their field errors in a later
                // submit listener. Do not show a false loading state first.
                if (form.matches('[data-registration-form]') && !form.checkValidity()) {
                    return;
                }

                if (form.dataset.submitting === 'true') {
                    event.preventDefault();
                    return;
                }

                activateSubmitGuard(event.submitter);
            });
        });
    });
</script>
