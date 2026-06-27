import './bootstrap';
import * as bootstrap from 'bootstrap';
import '../css/app.css';

window.bootstrap = window.bootstrap || bootstrap;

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
let dashboardOriginalBodyWidth = '';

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
    dashboardOriginalBodyWidth = document.body.style.width;

    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';
    document.body.style.width = '100%';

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
    document.body.style.width = dashboardOriginalBodyWidth;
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
        if (!sectionItems.length) {
            return;
        }

        const headerElement = options.headerSelector ? document.querySelector(options.headerSelector) : null;
        const headerOffset = headerElement && window.getComputedStyle(headerElement).display !== 'none'
            ? headerElement.getBoundingClientRect().height + (options.headerGap || 16)
            : 0;
        const markerTop = getDashboardScrollY() + headerOffset + 24;
        let activeItem = sectionItems[0];

        sectionItems.forEach((item) => {
            const itemTop = item.targetElement.getBoundingClientRect().top + getDashboardScrollY();

            if (itemTop <= markerTop) {
                activeItem = item;
            }
        });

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
