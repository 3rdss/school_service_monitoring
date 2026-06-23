import './bootstrap';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import '../css/app.css';

const dashboardOffcanvasSelector = [
    '.student-menu-offcanvas',
    '.parent-menu-offcanvas',
    '.admin-menu-offcanvas',
    '.owner-menu-offcanvas',
    '#driverMobileSidebar',
].join(', ');

let dashboardOffcanvasScrollY = 0;
let dashboardOffcanvasLocked = false;

document.addEventListener('show.bs.offcanvas', (event) => {
    if (!event.target.matches(dashboardOffcanvasSelector) || dashboardOffcanvasLocked) {
        return;
    }

    dashboardOffcanvasScrollY = window.scrollY || document.documentElement.scrollTop || 0;
    dashboardOffcanvasLocked = true;

    document.body.style.position = 'fixed';
    document.body.style.top = `-${dashboardOffcanvasScrollY}px`;
    document.body.style.left = '0';
    document.body.style.right = '0';
    document.body.style.width = '100%';
});

document.addEventListener('hidden.bs.offcanvas', (event) => {
    if (!event.target.matches(dashboardOffcanvasSelector) || !dashboardOffcanvasLocked) {
        return;
    }

    document.body.style.position = '';
    document.body.style.top = '';
    document.body.style.left = '';
    document.body.style.right = '';
    document.body.style.width = '';

    window.scrollTo(0, dashboardOffcanvasScrollY);
    dashboardOffcanvasLocked = false;
    dashboardOffcanvasScrollY = 0;
});
