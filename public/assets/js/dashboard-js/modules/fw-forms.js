/**
 * Borang modul Sisa Makanan: semakan pelayar sebelum dihantar.
 * Penggunaan: <form ... novalidate data-fw-validate>. Pelayan tetap menyemak semula
 * (NewController.php bagi setiap halaman dalam MyModules/Waste-Management/Food-Waste).
 * Kumpulan radio: letak <div class="invalid-feedback" data-group-feedback="nama_radio"> selepas kumpulan.
 * Medan "Lain-lain" dikendalikan oleh modules/other-option.js.
 */
import { initFwFormGuard } from './fw-form-guard.js';
import { initFwListReturn } from './fw-list-return.js';
import { initFwOldDate } from './fw-old-date.js';

export function initFwForms() {
    if (location.pathname.includes('/Waste-Management/Food-Waste/')) {
        initFwFormGuard();
        initFwListReturn();
        initFwOldDate();
    }

    document.querySelectorAll('form[data-fw-validate]').forEach(form => {
        // Bootstrap hanya memaparkan .invalid-feedback yang bersebelahan input; kumpulan radio diurus di sini
        const groupFeedback = () => {
            form.querySelectorAll('[data-group-feedback]').forEach(msg => {
                const chosen = form.querySelector(`input[name="${msg.dataset.groupFeedback}"]:checked`);
                msg.classList.toggle('d-block', form.classList.contains('was-validated') && !chosen);
            });
        };

        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                form.classList.add('was-validated');
                groupFeedback();
                form.querySelector(':invalid')?.focus();
            }
        });
        form.addEventListener('change', groupFeedback);
        form.addEventListener('reset', () => setTimeout(() => {
            form.classList.remove('was-validated');
            groupFeedback();
        }));
    });
}
