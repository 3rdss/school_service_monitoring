<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
    <!-- Toasts will be injected here by JS -->
</div>

<template id="toast-template">
    <div class="toast" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="10000">
        <div class="toast-header" style="background-color: #1a4d2e; color: white;">
            <strong class="me-auto toast-title">Notification</strong>
            <small class="toast-time">Just now</small>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">
            <!-- Content -->
        </div>
    </div>
</template>

<script>
    /**
     * Reusable helper to show Bootstrap Toasts
     * @param {string} title
     * @param {string} body
     * @param {string} type - optional type for styling
     */
    window.showAppNotification = function(title, body, type = 'info') {
        const container = document.querySelector('.toast-container');
        const template = document.getElementById('toast-template');
        
        if (!container || !template) return;

        const toastEl = template.content.cloneNode(true).querySelector('.toast');
        toastEl.querySelector('.toast-title').textContent = title;
        toastEl.querySelector('.toast-body').textContent = body;

        if (type === 'superadmin-contact-request') {
            const toastHeader = toastEl.querySelector('.toast-header');
            toastHeader.style.backgroundColor = '#0d6efd';
            toastHeader.style.color = '#ffffff';
        }
        
        container.appendChild(toastEl);

        if (window.bootstrap && typeof window.bootstrap.Toast === 'function') {
            const bsToast = new window.bootstrap.Toast(toastEl);
            bsToast.show();
        } else {
            toastEl.classList.add('show');
            toastEl.style.display = 'block';
            setTimeout(function () {
                toastEl.classList.remove('show');
                toastEl.remove();
            }, 10000);
        }

        // Auto-remove from DOM after hidden to keep layout clean
        toastEl.addEventListener('hidden.bs.toast', () => {
            toastEl.remove();
        });
    };
</script>
