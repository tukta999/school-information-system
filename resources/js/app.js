import * as bootstrap from 'bootstrap';
import './awards.js';
import './class-group-picker.js';
import './student-award-attachments.js';
import './dashboard.js';
import { initBEDatepickers } from './be-datepicker.js';
import { initPersonnelForms } from './personnel-form.js';
import { initPersonnelIndexes } from './personnel-index.js';

/* ================================================================
   Theme (Dark / Light Mode)
   ================================================================ */
function getTheme() {
    return localStorage.getItem('theme') || 'light';
}

function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('theme', theme);

    const icon = document.getElementById('themeIcon');
    if (!icon) return;
    if (theme === 'dark') {
        icon.classList.replace('bi-moon-fill', 'bi-sun-fill');
    } else {
        icon.classList.replace('bi-sun-fill', 'bi-moon-fill');
    }
}

/* ================================================================
   Sidebar Collapse (Desktop)
   ================================================================ */
function getSidebarCollapsed() {
    return localStorage.getItem('sidebar-collapsed') === '1';
}

function applySidebarCollapsed(collapsed) {
    const shell = document.getElementById('appShell');
    if (!shell) return;
    shell.classList.toggle('sidebar-collapsed', collapsed);
    localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');
}

/* ================================================================
   DOMContentLoaded — Wire up all UI interactions
   ================================================================ */
document.addEventListener('DOMContentLoaded', () => {

    /* ---- BE Datepickers ---- */
    initBEDatepickers();

    /* ---- Personnel create and edit ---- */
    initPersonnelForms();

    /* ---- Personnel index search ---- */
    initPersonnelIndexes();

    /* ---- Theme init ---- */
    applyTheme(getTheme());

    document.getElementById('themeToggleBtn')?.addEventListener('click', () => {
        applyTheme(getTheme() === 'dark' ? 'light' : 'dark');
    });

    /* ---- Sidebar collapse (desktop) — two triggers ---- */
    const handleCollapseToggle = () => applySidebarCollapsed(!getSidebarCollapsed());
    document.getElementById('sidebarCollapseBtn')?.addEventListener('click', handleCollapseToggle);
    document.getElementById('sidebarCollapseDesktop')?.addEventListener('click', handleCollapseToggle);

    /* Apply saved collapsed state on load */
    applySidebarCollapsed(getSidebarCollapsed());

    /* ---- Sidebar open / close (mobile) ---- */
    const sidebar   = document.getElementById('appSidebar');
    const backdrop  = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        sidebar?.classList.add('show');
        backdrop?.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            sidebar?.classList.contains('show') ? closeSidebar() : openSidebar();
        });
    });

    backdrop?.addEventListener('click', closeSidebar);

    /* Close sidebar on resize to desktop */
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) closeSidebar();
    });

    /* ---- Password toggle ---- */
    document.querySelectorAll('[data-toggle-password]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const input = document.getElementById(toggle.getAttribute('data-toggle-password'));
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            const icon = toggle.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye',       !isHidden);
                icon.classList.toggle('bi-eye-slash',  isHidden);
            }
        });
    });

    /* ---- Flash toasts ---- */
    document.querySelectorAll('[data-flash-toast]').forEach((toastEl) => {
        bootstrap.Toast.getOrCreateInstance(toastEl).show();
    });

    document.querySelectorAll('[data-modal-show-on-load]').forEach((modalEl) => {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    });

    /* ---- Confirm modal ---- */
    const confirmModalEl = document.getElementById('confirmModal');
    if (confirmModalEl) {
        const confirmModal   = bootstrap.Modal.getOrCreateInstance(confirmModalEl);
        const confirmForm    = document.getElementById('confirmModalForm');
        const confirmTitle   = document.getElementById('confirmModalTitle');
        const confirmMessage = document.getElementById('confirmModalMessage');
        const confirmMethod  = document.getElementById('confirmModalMethod');
        const confirmReasonWrap = document.getElementById('confirmModalReasonWrap');
        const confirmReason = document.getElementById('confirmModalReason');

        document.addEventListener('click', (event) => {
            const trigger = event.target instanceof Element
                ? event.target.closest('[data-confirm-modal]')
                : null;

            if (!trigger) return;

            event.preventDefault();
            confirmForm.action = trigger.getAttribute('data-confirm-action') || '';
            confirmTitle.textContent = trigger.getAttribute('data-confirm-title') || 'ยืนยันการทำรายการ';
            confirmMessage.textContent = trigger.getAttribute('data-confirm-message') || 'ต้องการดำเนินการนี้หรือไม่';
            confirmMethod.value = trigger.getAttribute('data-confirm-method') || 'POST';
            const reasonRequired = trigger.getAttribute('data-confirm-reason-required') === 'true';
            confirmReasonWrap?.classList.toggle('d-none', !reasonRequired);
            if (confirmReason) {
                confirmReason.required = reasonRequired;
                confirmReason.value = '';
            }
            confirmModal.show();
        });
    }
});
