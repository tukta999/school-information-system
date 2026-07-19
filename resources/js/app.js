import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import './awards.js';
import './class-group-picker.js';
import './student-award-attachments.js';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-password]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const input = document.getElementById(toggle.getAttribute('data-toggle-password'));
            if (!input) {
                return;
            }

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            const icon = toggle.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !isHidden);
                icon.classList.toggle('bi-eye-slash', isHidden);
            }
        });
    });

    document.querySelectorAll('[data-sidebar-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            document.querySelector('.app-sidebar')?.classList.toggle('show');
        });
    });

    document.querySelectorAll('[data-flash-toast]').forEach((toastEl) => {
        bootstrap.Toast.getOrCreateInstance(toastEl).show();
    });

    const confirmModalEl = document.getElementById('confirmModal');
    if (confirmModalEl) {
        const confirmModal = bootstrap.Modal.getOrCreateInstance(confirmModalEl);
        const confirmForm = document.getElementById('confirmModalForm');
        const confirmTitle = document.getElementById('confirmModalTitle');
        const confirmMessage = document.getElementById('confirmModalMessage');
        const confirmMethod = document.getElementById('confirmModalMethod');

        document.querySelectorAll('[data-confirm-modal]').forEach((trigger) => {
            trigger.addEventListener('click', () => {
                confirmForm.action = trigger.getAttribute('data-confirm-action') || '';
                confirmTitle.textContent = trigger.getAttribute('data-confirm-title') || 'ยืนยันการทำรายการ';
                confirmMessage.textContent = trigger.getAttribute('data-confirm-message') || 'ต้องการดำเนินการนี้หรือไม่';
                confirmMethod.value = trigger.getAttribute('data-confirm-method') || 'POST';
                confirmModal.show();
            });
        });
    }
});
