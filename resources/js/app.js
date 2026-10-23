import './bootstrap';
import * as bootstrap from 'bootstrap';
import '../css/app.css';

window.bootstrap = window.bootstrap || bootstrap;

const privateFilePreviewModal = (() => {
    let modalElement = null;

    return () => {
        if (modalElement) return modalElement;

        modalElement = document.createElement('div');
        modalElement.className = 'modal fade';
        modalElement.tabIndex = -1;
        modalElement.setAttribute('aria-hidden', 'true');
        modalElement.innerHTML = `
            <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
                <div class="modal-content private-file-preview-modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" data-private-file-preview-title>Selected Document Preview</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close preview"></button>
                    </div>
                    <div class="modal-body private-file-preview-body">
                        <img class="private-file-preview-image" data-private-file-preview-image alt="">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn private-file-preview-close" data-bs-dismiss="modal">Close Preview</button>
                    </div>
                </div>
            </div>`;
        document.body.appendChild(modalElement);

        modalElement.addEventListener('show.bs.modal', () => {
            document.documentElement.classList.add('private-file-preview-open');
            document.body.classList.add('private-file-preview-open');
        });

        modalElement.addEventListener('hidden.bs.modal', () => {
            const image = modalElement.querySelector('[data-private-file-preview-image]');
            image.removeAttribute('src');
            image.alt = '';
            document.documentElement.classList.remove('private-file-preview-open');
            document.body.classList.remove('private-file-preview-open');
        });

        return modalElement;
    };
})();

const initializePrivateFileControls = () => {
    document.querySelectorAll('input[type="file"][data-private-file-preview]').forEach((input) => {
        if (input.dataset.privateFileInitialized === 'true') return;
        input.dataset.privateFileInitialized = 'true';

        const documentLabel = input.dataset.privateFileLabel || 'document';
        const theme = input.dataset.privateFileTheme || 'success';
        const actions = document.createElement('div');
        const feedback = document.createElement('div');
        const previewButton = document.createElement('button');
        const clearButton = document.createElement('button');

        actions.className = 'private-file-actions';
        feedback.className = 'form-text private-file-selection-feedback';
        feedback.setAttribute('aria-live', 'polite');

        previewButton.type = 'button';
        previewButton.className = `btn btn-sm private-file-preview-button private-file-theme-${theme}`;
        previewButton.textContent = 'Preview Selected';
        previewButton.disabled = true;
        previewButton.setAttribute('aria-label', `Preview selected ${documentLabel}`);

        clearButton.type = 'button';
        clearButton.className = 'btn btn-sm btn-outline-secondary';
        clearButton.textContent = 'Clear Selection';
        clearButton.disabled = true;
        clearButton.setAttribute('aria-label', `Clear selected ${documentLabel}`);

        actions.append(previewButton, clearButton);
        input.insertAdjacentElement('afterend', actions);
        actions.insertAdjacentElement('afterend', feedback);

        const selectedFile = () => input.files?.[0] || null;
        const isPdf = (file) => file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        const isImage = (file) => file.type.startsWith('image/') || /\.(jpe?g|png)$/i.test(file.name);

        const syncControls = () => {
            const file = selectedFile();
            const previewable = Boolean(file && (isImage(file) || isPdf(file)));

            previewButton.disabled = !previewable;
            clearButton.disabled = !file;
            feedback.textContent = file ? `${file.name} is selected for upload.` : '';
        };

        previewButton.addEventListener('click', () => {
            const file = selectedFile();
            if (!file) return;

            if (isPdf(file)) {
                const objectUrl = URL.createObjectURL(file);
                const previewWindow = window.open(objectUrl, '_blank');
                if (previewWindow) previewWindow.opener = null;
                window.setTimeout(() => URL.revokeObjectURL(objectUrl), 60000);
                feedback.textContent = previewWindow
                    ? `${file.name} opened in a temporary preview tab.`
                    : 'The PDF preview was blocked. Allow pop-ups for this page and try again.';
                return;
            }

            const reader = new FileReader();
            reader.addEventListener('load', () => {
                const modalElement = privateFilePreviewModal();
                const image = modalElement.querySelector('[data-private-file-preview-image]');
                const title = modalElement.querySelector('[data-private-file-preview-title]');
                modalElement.dataset.privateFileTheme = theme;
                image.src = reader.result;
                image.alt = `Preview of ${file.name}`;
                title.textContent = file.name;
                bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }, { once: true });
            reader.readAsDataURL(file);
        });

        clearButton.addEventListener('click', () => {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
            feedback.textContent = `Selected ${documentLabel} cleared. Any current saved document is unchanged.`;
            input.focus();
        });

        input.addEventListener('change', syncControls);
        syncControls();
    });
};

document.addEventListener('DOMContentLoaded', initializePrivateFileControls);
const synchronizePrivateFileControls = () => {
    document.querySelectorAll('input[type="file"][data-private-file-preview][data-private-file-initialized="true"]')
        .forEach((input) => input.dispatchEvent(new Event('change', { bubbles: true })));
};
window.addEventListener('pageshow', synchronizePrivateFileControls);
window.addEventListener('focus', synchronizePrivateFileControls);
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') synchronizePrivateFileControls();
});

const dashboardOffcanvasSelector = [
    '.student-menu-offcanvas',
    '.parent-menu-offcanvas',
    '.admin-menu-offcanvas',
    '.owner-menu-offcanvas',
    '#ownerManagementMobileMenu',
    '#ownerContactMobileMenu',
    '#ownerArchivedContactMobileMenu',
    '#driverMobileSidebar',
].join(', ');
const dashboardOffcanvasBodySelector = [
    '.student-menu-offcanvas .offcanvas-body',
    '.parent-menu-offcanvas .offcanvas-body',
    '.admin-menu-offcanvas .offcanvas-body',
    '.owner-menu-offcanvas .offcanvas-body',
    '#ownerManagementMobileMenu .offcanvas-body',
    '#ownerContactMobileMenu .offcanvas-body',
    '#ownerArchivedContactMobileMenu .offcanvas-body',
    '#driverMobileSidebar .offcanvas-body',
].join(', ');

let dashboardOffcanvasScrollY = 0;
let dashboardOffcanvasLocked = false;
let dashboardScrollAnimationFrame = null;
let dashboardTouchMoveController = null;
let dashboardOriginalHtmlOverflow = '';
let dashboardOriginalBodyOverflow = '';

const getDashboardScrollY = () => window.scrollY || document.documentElement.scrollTop || 0;

const getDashboardBootstrap = () => (
    window.bootstrap && window.bootstrap.Offcanvas
        ? window.bootstrap
        : bootstrap
);

const easeDashboardScroll = (progress) => (
    1 - Math.pow(1 - progress, 3)
);

const animateDashboardScrollTo = (targetTop) => {
    if (dashboardScrollAnimationFrame !== null) {
        window.cancelAnimationFrame(dashboardScrollAnimationFrame);
    }

    const startTop = getDashboardScrollY();
    const endTop = Math.max(Math.round(targetTop), 0);
    const distance = Math.abs(endTop - startTop);
    const duration = Math.min(500, Math.max(400, distance * 0.35));
    const startedAt = performance.now();

    if (distance < 2) {
        window.scrollTo(0, endTop);
        dashboardScrollAnimationFrame = null;
        return;
    }

    const step = (now) => {
        const progress = Math.min((now - startedAt) / duration, 1);
        const eased = easeDashboardScroll(progress);
        const nextTop = startTop + ((endTop - startTop) * eased);

        window.scrollTo(0, nextTop);

        if (progress < 1) {
            dashboardScrollAnimationFrame = window.requestAnimationFrame(step);
            return;
        }

        window.scrollTo(0, endTop);
        dashboardScrollAnimationFrame = null;
    };

    dashboardScrollAnimationFrame = window.requestAnimationFrame(step);
};

const getDashboardTargetTop = (targetElement, headerSelector, headerGap) => {
    const headerElement = headerSelector ? document.querySelector(headerSelector) : null;
    const headerOffset = headerElement && window.getComputedStyle(headerElement).display !== 'none'
        ? headerElement.getBoundingClientRect().height + headerGap
        : 0;

    return targetElement.getBoundingClientRect().top + getDashboardScrollY() - headerOffset;
};

const lockDashboardPageScroll = (offcanvasElement) => {
    dashboardOriginalHtmlOverflow = document.documentElement.style.overflow;
    dashboardOriginalBodyOverflow = document.body.style.overflow;

    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';

    dashboardTouchMoveController = new AbortController();

    document.addEventListener('touchmove', (event) => {
        if (!dashboardOffcanvasLocked) {
            return;
        }

        const scrollArea = event.target.closest(dashboardOffcanvasBodySelector);

        if (!scrollArea || !offcanvasElement.contains(scrollArea)) {
            event.preventDefault();
        }
    }, {
        passive: false,
        signal: dashboardTouchMoveController.signal,
    });
};

const unlockDashboardPageScroll = () => {
    if (dashboardTouchMoveController) {
        dashboardTouchMoveController.abort();
        dashboardTouchMoveController = null;
    }

    document.documentElement.style.overflow = dashboardOriginalHtmlOverflow;
    document.body.style.overflow = dashboardOriginalBodyOverflow;
};

document.addEventListener('show.bs.offcanvas', (event) => {
    if (!event.target.matches(dashboardOffcanvasSelector) || dashboardOffcanvasLocked) {
        return;
    }

    if (dashboardScrollAnimationFrame !== null) {
        window.cancelAnimationFrame(dashboardScrollAnimationFrame);
        dashboardScrollAnimationFrame = null;
    }

    dashboardOffcanvasScrollY = getDashboardScrollY();
    dashboardOffcanvasLocked = true;
    lockDashboardPageScroll(event.target);
});

document.addEventListener('hidden.bs.offcanvas', (event) => {
    if (!event.target.matches(dashboardOffcanvasSelector) || !dashboardOffcanvasLocked) {
        return;
    }

    const targetSelector = event.target.dataset.dashboardScrollTarget || '';
    const targetElement = targetSelector ? document.querySelector(targetSelector) : null;
    const topTarget = event.target.dataset.dashboardScrollTopTarget || '';
    const headerSelector = event.target.dataset.dashboardScrollHeader || '';
    const headerGap = Number.parseInt(event.target.dataset.dashboardScrollHeaderGap || '16', 10);
    const previousScrollY = dashboardOffcanvasScrollY;
    const shouldScrollToTarget = Boolean(targetElement);

    unlockDashboardPageScroll();

    delete event.target.dataset.dashboardScrollTarget;
    delete event.target.dataset.dashboardScrollTopTarget;
    delete event.target.dataset.dashboardScrollHeader;
    delete event.target.dataset.dashboardScrollHeaderGap;

    dashboardOffcanvasLocked = false;
    dashboardOffcanvasScrollY = 0;

    if (!shouldScrollToTarget) {
        window.scrollTo(0, previousScrollY);
        return;
    }

    if (targetElement) {
        const targetTop = targetSelector === topTarget
            ? 0
            : getDashboardTargetTop(targetElement, headerSelector, headerGap);

        animateDashboardScrollTo(targetTop);
    }
});

window.registerDashboardMobileMenuNavigation = function registerDashboardMobileMenuNavigation(options) {
    const offcanvasElement = document.querySelector(options.menuSelector);
    const sectionLinks = offcanvasElement
        ? offcanvasElement.querySelectorAll(options.linkSelector || 'a[href^="#"]')
        : [];

    const bootstrapRuntime = getDashboardBootstrap();

    if (!offcanvasElement || !bootstrapRuntime?.Offcanvas) {
        return;
    }

    if (offcanvasElement.dataset.dashboardMobileMenuRegistered === 'true') {
        return;
    }

    offcanvasElement.dataset.dashboardMobileMenuRegistered = 'true';

    const activeClass = options.activeClass || 'section-active';
    const sectionItems = Array.from(sectionLinks)
        .map((link) => {
            const targetId = link.getAttribute('href');
            const targetElement = targetId && targetId.startsWith('#')
                ? document.querySelector(targetId)
                : null;

            return targetElement ? { link, targetId, targetElement } : null;
        })
        .filter(Boolean);

    const setActiveSectionLink = (activeLink) => {
        sectionItems.forEach(({ link }) => {
            const isActive = link === activeLink;

            link.classList.toggle(activeClass, isActive);

            if (isActive) {
                link.setAttribute('aria-current', 'location');
                return;
            }

            if (link.getAttribute('aria-current') === 'location') {
                link.removeAttribute('aria-current');
            }
        });
    };

    const updateActiveSectionLink = () => {
        const visibleSectionItems = sectionItems.filter(({ link }) => link.getClientRects().length > 0);

        if (!visibleSectionItems.length) {
            return;
        }

        const headerElement = options.headerSelector ? document.querySelector(options.headerSelector) : null;
        const headerOffset = headerElement && window.getComputedStyle(headerElement).display !== 'none'
            ? headerElement.getBoundingClientRect().height + (options.headerGap || 16)
            : 0;
        const markerTop = getDashboardScrollY() + headerOffset + 24;
        let activeItem = visibleSectionItems[0];

        visibleSectionItems.forEach((item) => {
            const itemTop = item.targetElement.getBoundingClientRect().top + getDashboardScrollY();

            if (itemTop <= markerTop) {
                activeItem = item;
            }
        });

        // A short last section can never scroll up to the marker, so at the very bottom of the
        // page the lowest section on screen wins instead of the one above it.
        if (getDashboardScrollY() > 0 && window.innerHeight + getDashboardScrollY() >= document.documentElement.scrollHeight - 2) {
            let lowestTop = -Infinity;

            visibleSectionItems.forEach((item) => {
                if (!item.targetElement.getClientRects().length) {
                    return;
                }

                const itemViewportTop = item.targetElement.getBoundingClientRect().top;

                if (itemViewportTop < window.innerHeight && itemViewportTop > lowestTop) {
                    lowestTop = itemViewportTop;
                    activeItem = item;
                }
            });
        }

        setActiveSectionLink(activeItem.link);
    };

    const scrollToSection = (targetId) => {
        const targetElement = document.querySelector(targetId);

        if (!targetElement) {
            return;
        }

        if (targetId === options.topTarget) {
            animateDashboardScrollTo(0);
            return;
        }

        animateDashboardScrollTo(getDashboardTargetTop(targetElement, options.headerSelector || '', options.headerGap || 16));
    };

    sectionLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            const targetId = link.getAttribute('href');

            if (!targetId || !targetId.startsWith('#') || !document.querySelector(targetId)) {
                return;
            }

            event.preventDefault();
            setActiveSectionLink(link);

            if (!offcanvasElement.classList.contains('show')) {
                scrollToSection(targetId);
                return;
            }

            offcanvasElement.dataset.dashboardScrollTarget = targetId;
            offcanvasElement.dataset.dashboardScrollTopTarget = options.topTarget || '';
            offcanvasElement.dataset.dashboardScrollHeader = options.headerSelector || '';
            offcanvasElement.dataset.dashboardScrollHeaderGap = String(options.headerGap || 16);
            getDashboardBootstrap().Offcanvas.getOrCreateInstance(offcanvasElement).hide();
        });
    });

    updateActiveSectionLink();
    window.addEventListener('scroll', updateActiveSectionLink, { passive: true });
    window.addEventListener('resize', updateActiveSectionLink);
};
