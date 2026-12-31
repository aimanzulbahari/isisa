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

// Pesanan ralat dibaca bersama medan (WCAG 3.3.1): aria-describedby dan aria-invalid hanya semasa medan tidak sah,
// supaya pesanan yang tersembunyi tidak dibaca pada medan yang betul.
let fwFeedbackSeq = 0;

function feedbackFor(form, el) {
    if (el.type === 'radio' || el.type === 'checkbox') {
        const group = form.querySelector(`[data-group-feedback="${CSS.escape(el.name)}"]`);
        if (group) return group;
    }
    // Pesanan selepas medan dalam bekas yang sama (seperti peraturan Bootstrap: input ~ .invalid-feedback)
    for (let s = el.nextElementSibling; s; s = s.nextElementSibling) {
        if (s.matches('input, select, textarea')) break;
        if (s.matches('.invalid-feedback:not([data-group-feedback])')) return s;
    }
    for (let p = el.parentElement, i = 0; p && p !== form && i < 3; p = p.parentElement, i++) {
        const msg = p.querySelector(':scope > .invalid-feedback:not([data-group-feedback])');
        if (!msg) continue;
        // Hanya pesanan milik medan ini: bekas yang sama tidak mengandungi medan lain
        const others = [...p.querySelectorAll('input:not([type="hidden"]), select, textarea')].filter(c => c.name !== el.name);
        return others.length ? null : msg;
    }
    return null;
}

function describe(el, id, on) {
    const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter(t => t && t !== id);
    if (on) ids.unshift(id);
    if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
    else el.removeAttribute('aria-describedby');
    if (on) el.setAttribute('aria-invalid', 'true');
    else el.removeAttribute('aria-invalid');
}

function syncInvalid(form) {
    const checked = form.classList.contains('was-validated');
    form.querySelectorAll('input, select, textarea').forEach(el => {
        if (el.type === 'hidden' || !el.willValidate) return;
        const msg = feedbackFor(form, el);
        if (!msg) return;
        msg.id ||= `fwFeedback${++fwFeedbackSeq}`;
        const bad = checked && !el.validity.valid;
        describe(el, msg.id, bad);
        // Senarai carian premis (Select2): kotak yang kelihatan menerima tanda yang sama
        const box = el.classList.contains('select2-hidden-accessible') ? el.nextElementSibling?.querySelector('.select2-selection') : null;
        if (box) describe(box, msg.id, bad);
    });
}

/**
 * Panel semakan yang dikemas kini semasa menaip (data-fw-live): pembaca skrin hanya mendengar amaran dan
 * makluman dalam panel, sekali selepas pengguna berhenti menaip, dan hanya apabila ia berubah.
 * Panel itu sendiri tidak aria-live, supaya ia tidak dibaca semula pada setiap ketukan kekunci.
 */
function initFwLivePanels() {
    document.querySelectorAll('[data-fw-live]').forEach(panel => {
        const say = document.createElement('div');
        say.className = 'visually-hidden';
        say.setAttribute('role', 'status');
        panel.after(say);
        let last = '';
        let timer = 0;
        const notes = () => [...panel.querySelectorAll('.alert')].map(a => a.textContent.replace(/\s+/g, ' ').trim()).filter(Boolean).join(' ');
        last = notes(); // keadaan awal halaman tidak diumumkan
        new MutationObserver(() => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                const text = notes();
                if (text === last) return;
                last = text;
                say.textContent = text;
            }, 700);
        }).observe(panel, { childList: true, subtree: true, characterData: true });
    });
}

/**
 * Simpanan ditolak oleh pelayan (Record/FieldError.php): tandakan medan yang disebut dalam pesanan
 * (aria-invalid, sempadan merah, pesanan dibaca bersama medan) dan fokus ke situ. Tanda hilang apabila medan diubah.
 * @returns {boolean} medan ditemui dan difokus
 */
function initFwServerField() {
    const alert = document.getElementById('fwFlashAlert');
    const names = (alert?.dataset.fwField || '').split(/\s+/).filter(Boolean);
    const targets = el => [el, el.classList.contains('select2-hidden-accessible') ? el.nextElementSibling?.querySelector('.select2-selection') : null].filter(Boolean);
    // Satu kumpulan bagi setiap nama (kumpulan radio atau kotak semak = beberapa elemen)
    const groups = names.map(name => ({
        on: true,
        els: [...document.querySelectorAll(`main form [name="${CSS.escape(name)}"], main form [name="${CSS.escape(name)}[]"]`)]
            .filter(el => el.type !== 'hidden' && !el.disabled),
    })).filter(g => g.els.length);
    if (!groups.length) return false;
    const form = groups[0].els[0].form;
    const apply = g => g.els.forEach(el => targets(el).forEach(t => {
        const ids = (t.getAttribute('aria-describedby') || '').split(/\s+/).filter(x => x && x !== alert.id);
        if (g.on) ids.unshift(alert.id);
        if (ids.length) t.setAttribute('aria-describedby', ids.join(' ')); else t.removeAttribute('aria-describedby');
        if (g.on) t.setAttribute('aria-invalid', 'true');
        if (t === el && el.type !== 'radio' && el.type !== 'checkbox') el.classList.toggle('is-invalid', g.on);
    }));
    groups.forEach(apply);
    const onEdit = e => {
        const own = groups.find(g => g.on && g.els.includes(e.target));
        if (own) {
            own.on = false;
            apply(own);
            if (form) syncInvalid(form); // pesanan pelayar sendiri, jika ada
        }
        setTimeout(() => groups.filter(g => g.on).forEach(apply)); // selepas semakan pelayar (syncInvalid) mengemas kini medan lain
    };
    (form || document).addEventListener('input', onEdit);
    (form || document).addEventListener('change', onEdit);
    const firstEls = groups[0].els;
    const first = firstEls.find(el => el.checked) || firstEls[0];
    const box = targets(first)[1];
    (box || first).focus();
    return document.activeElement === (box || first);
}

export function initFwForms() {
    initFwLivePanels();
    if (location.pathname.includes('/Waste-Management/Food-Waste/')) {
        initFwFormGuard();
        initFwListReturn();
        initFwOldDate();
        // Pesanan ralat atau amaran pelayan (Record/FlashAlert.php): fokus ke medan yang salah jika diketahui,
        // jika tidak ke pesanan itu sendiri, supaya terus dibaca
        if (!initFwServerField()) document.getElementById('fwFlashAlert')?.focus();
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
                syncInvalid(form);
                form.querySelector(':invalid')?.focus();
            }
        });
        form.addEventListener('change', () => { groupFeedback(); syncInvalid(form); });
        form.addEventListener('input', () => syncInvalid(form));
        form.addEventListener('reset', () => setTimeout(() => {
            form.classList.remove('was-validated');
            groupFeedback();
            syncInvalid(form);
        }));
    });
}
