/**
 * Hantar Laporan (Sisa Binaan, Constrution-Waste/Report/Submit/Submit.php).
 *
 * The figures come from the trip file, worked out by the server. This script only:
 *   - adds up "Bahan Keluar dari MRF" while typing and compares it with the weight received
 *     (a difference needs an explanation; the server checks it again when the report is sent);
 *   - stops a second click while a trip file is being read.
 */

function fmt(n, digits) {
    return n.toLocaleString('ms-MY', { minimumFractionDigits: digits, maximumFractionDigits: digits });
}

/**
 * Server error or warning (Constrution-Waste/Shared/FlashAlert.php): move the box next to the form the page
 * was sent back to (#anchor), mark the named fields, open a closed <details> that holds them, then focus the box.
 */
function cwPlaceNear(wrap, target) {
    const table = target?.closest('table');
    if (table) {
        (table.closest('.table-responsive') ?? table).before(wrap); // satu baris jadual: kotak di atas jadual
    } else if (target && !target.contains(wrap)) {
        if (/^H[1-6]$/.test(target.tagName)) {
            target.after(wrap);
        } else {
            const heading = target.querySelector('h2, h3, h4, legend');
            if (heading) heading.after(wrap);
            else target.prepend(wrap);
        }
    }
}

/** Fokus selepas halaman siap dimuat: lompatan ke #anchor oleh pelayar tidak lagi mengalihkan fokus. */
function cwFocusLater(box) {
    const go = () => setTimeout(() => box.focus(), 0);
    if (document.readyState === 'complete') go();
    else window.addEventListener('load', go, { once: true });
}

function initCwFlashAlert() {
    if (!location.pathname.includes('/Construction-Waste')) return;
    const wrap = document.getElementById('cwFlashAlerts');
    const alert = document.getElementById('cwFlashAlert');
    const target = location.hash.length > 1 ? document.getElementById(decodeURIComponent(location.hash.slice(1))) : null;

    // Berjaya (tiada ralat): mesej di sebelah bahagian yang dituju, difokus supaya dibaca (contoh: no. rujukan maklum balas)
    const done = document.getElementById('cwFlashDone');
    if (done && !alert) {
        cwPlaceNear(done, target);
        const box = document.getElementById('cwDoneAlert');
        if (box) cwFocusLater(box);
    }
    if (!wrap || !alert) return;

    cwPlaceNear(wrap, target);

    const scope = target ?? document.querySelector('main') ?? document;
    // Setiap token: nama medan, atau "#id" bagi kotak tertentu (contoh: borang Tambah dalam Senarai Rujukan)
    (wrap.dataset.cwField || '').split(' ').filter(Boolean).forEach((name) => {
        if (name.startsWith('#')) {
            markField(document.getElementById(name.slice(1)), alert);
            return;
        }
        const byForm = target?.tagName === 'FORM' && target.id ? document.querySelector(`[form="${CSS.escape(target.id)}"][name="${CSS.escape(name)}"]`) : null;
        markField(byForm ?? scope.querySelector(`[name="${CSS.escape(name)}"]`) ?? document.querySelector(`main [name="${CSS.escape(name)}"]`), alert);
    });

    // Pautan dalam ringkasan ralat: fokus terus ke kotak (pautan biasa hanya menatal)
    wrap.querySelectorAll('a[data-cw-goto]').forEach((link) => link.addEventListener('click', (e) => {
        const field = document.getElementById(link.getAttribute('href').slice(1));
        if (!field) return;
        e.preventDefault();
        field.closest('details')?.setAttribute('open', '');
        field.focus();
        field.scrollIntoView({ block: 'center' });
    }));

    cwFocusLater(alert);
}

/**
 * Semakan pelayar bagi borang modul (<form novalidate data-cw-validate>); pelayan tetap menyemak semula.
 * Pesanan ralat dibaca bersama medan (WCAG 3.3.1): aria-describedby dan aria-invalid hanya semasa medan tidak sah.
 */
let cwFeedbackSeq = 0;

function cwFeedbackFor(el) {
    // Pesanan selepas medan dalam bekas yang sama (seperti peraturan Bootstrap: input ~ .invalid-feedback)
    for (let s = el.nextElementSibling; s; s = s.nextElementSibling) {
        if (s.matches('input, select, textarea')) break;
        if (s.matches('.invalid-feedback')) return s;
    }
    for (let p = el.parentElement, i = 0; p && p.tagName !== 'FORM' && i < 3; p = p.parentElement, i++) {
        const msg = p.querySelector(':scope > .invalid-feedback');
        if (!msg) continue;
        const others = [...p.querySelectorAll('input:not([type="hidden"]), select, textarea')].filter((c) => c.name !== el.name);
        return others.length ? null : msg;
    }
    return null;
}

function cwSyncInvalid(form) {
    const checked = form.classList.contains('was-validated');
    form.querySelectorAll('input, select, textarea').forEach((el) => {
        if (el.type === 'hidden' || !el.willValidate) return;
        const msg = cwFeedbackFor(el);
        if (!msg) return;
        msg.id ||= `cwFeedback${++cwFeedbackSeq}`;
        const bad = checked && !el.validity.valid;
        const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== msg.id);
        if (bad) ids.unshift(msg.id);
        if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
        else el.removeAttribute('aria-describedby');
        if (bad) el.setAttribute('aria-invalid', 'true');
        else el.removeAttribute('aria-invalid');
    });
}

/**
 * Jadual lebar (.table-responsive) yang melimpah: boleh difokus dan ditatal dengan papan kekunci (WCAG 2.1.1),
 * dinamakan mengikut tajuk bahagian. Jadual yang muat tidak ditambah ke urutan Tab.
 */
function initCwScrollRegions() {
    if (!location.pathname.includes('/Construction-Waste')) return;
    const boxes = [...document.querySelectorAll('main .table-responsive')].filter((box) => !box.hasAttribute('data-cw-static') && !box.matches('[tabindex]:not([data-cw-region])'));
    if (!boxes.length) return;
    const nameOf = (box) => {
        if (box.dataset.cwLabel) return box.dataset.cwLabel;
        const caption = box.querySelector('caption');
        if (caption?.textContent.trim()) return caption.textContent.trim();
        const section = box.closest('section, [role="region"]:not(.table-responsive), .isisa-card');
        const heading = section?.querySelector('h2, h3, h4');
        return heading ? `Jadual ${heading.textContent.trim()}` : 'Jadual';
    };
    const sync = () => boxes.forEach((box) => {
        const overflow = box.scrollWidth > box.clientWidth + 1 || box.scrollHeight > box.clientHeight + 1;
        if (overflow && !box.hasAttribute('data-cw-region')) {
            box.setAttribute('data-cw-region', '');
            box.setAttribute('tabindex', '0');
            box.setAttribute('role', 'region');
            if (!box.hasAttribute('aria-label')) {
                box.setAttribute('aria-label', nameOf(box));
                box.setAttribute('data-cw-named', '');
            }
        } else if (!overflow && box.hasAttribute('data-cw-region')) {
            box.removeAttribute('data-cw-region');
            box.removeAttribute('tabindex');
            box.removeAttribute('role');
            if (box.hasAttribute('data-cw-named')) box.removeAttribute('aria-label');
            box.removeAttribute('data-cw-named');
        }
    });
    sync();
    new ResizeObserver(sync).observe(document.querySelector('main') ?? document.body);
}

function initCwValidate() {
    document.querySelectorAll('form[data-cw-validate]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                form.classList.add('was-validated');
                cwSyncInvalid(form);
                form.querySelector(':invalid')?.focus();
            }
        });
        form.addEventListener('input', () => cwSyncInvalid(form));
        form.addEventListener('change', () => cwSyncInvalid(form));
    });
}

/** Tanda satu medan tidak sah dan kaitkan dengan kotak pesanan (id box); dibuang apabila pengguna menaip. */
function markField(field, box) {
    if (!field) return;
    field.classList.add('is-invalid');
    field.setAttribute('aria-invalid', 'true');
    const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== box.id);
    field.setAttribute('aria-describedby', [box.id, ...ids].join(' '));
    const details = field.closest('details');
    if (details) details.open = true;
    const clear = () => { field.classList.remove('is-invalid'); field.removeAttribute('aria-invalid'); };
    field.addEventListener('input', clear, { once: true });
    field.addEventListener('change', clear, { once: true });
}

/**
 * Panel "Semakan dan Hantar" melekat di sisi hanya apabila ia muat dalam skrin. Jika lebih tinggi, ia ditatal
 * bersama halaman supaya kotak akuan dan butang Hantar tidak tersembunyi dalam kawasan tatal kedua.
 */
function initCwSendPanel() {
    const panel = document.querySelector('.cw-send-panel');
    if (!panel) return;
    const fit = () => {
        const header = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--isisa-header-height')) || 64;
        panel.classList.toggle('cw-send-panel--sticky', panel.offsetHeight <= window.innerHeight - header - 32);
    };
    fit();
    window.addEventListener('resize', fit);
    if ('ResizeObserver' in window) new ResizeObserver(fit).observe(panel);
}

export function initCwSubmitForm() {
    initCwFlashAlert();
    initCwValidate();
    initCwScrollRegions();
    initCwSendPanel();

    // Muat naik: satu klik sahaja semasa fail dibaca
    const upload = document.querySelector('form[data-cw-upload]');
    if (upload) {
        upload.addEventListener('submit', (e) => {
            const file = document.querySelector('input[name="fail_trip"][form="cwUploadForm"]');
            const err = document.getElementById('cwTripFileError');
            if (!file || !file.files.length) {
                e.preventDefault();
                if (file && err) {
                    err.hidden = false;
                    file.classList.add('is-invalid');
                    file.setAttribute('aria-invalid', 'true');
                    const ids = (file.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== err.id);
                    file.setAttribute('aria-describedby', [err.id, ...ids].join(' '));
                    file.addEventListener('change', () => {
                        err.hidden = true;
                        file.classList.remove('is-invalid');
                        file.removeAttribute('aria-invalid');
                        file.setAttribute('aria-describedby', (file.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== err.id).join(' '));
                    }, { once: true });
                }
                file?.focus();
                return;
            }
            document.querySelectorAll('button[form="cwUploadForm"]').forEach((b) => {
                b.disabled = true;
                const label = b.querySelector('span');
                if (label) label.textContent = 'Membaca fail...';
            });
        });
    }

    // Bahan keluar: jumlah dan beza dengan berat diterima
    const form = document.querySelector('form[data-cw-submit]');
    const table = document.querySelector('[data-cw-group="bahan"]');
    if (!form || !table || form.dataset.received === '') return;

    const received = Number(form.dataset.received);
    const tol = Number(form.dataset.tol) || 0.005;
    const inputs = [...table.querySelectorAll('[data-cw-tonnes]')];
    const sum = table.querySelector('[data-cw-sum="tonnes"]');
    const note = table.querySelector('[data-cw-mat-note]');

    function update() {
        let total = 0;
        let filled = 0;
        inputs.forEach((el) => {
            const v = el.value.trim();
            if (v !== '' && !Number.isNaN(Number(v))) {
                total += Number(v);
                filled += 1;
            }
        });
        sum.textContent = filled ? fmt(total, 2) : '-';
        if (!filled) {
            note.textContent = '';
            note.className = 'fw-normal text-muted small';
            return;
        }
        const diff = total - received;
        const same = Math.abs(diff) < tol;
        note.textContent = same
            ? `sama dengan berat diterima (${fmt(received, 2)} tan)`
            : `beza ${diff > 0 ? '+' : '−'}${fmt(Math.abs(diff), 2)} tan daripada berat diterima (${fmt(received, 2)} tan): perlu penjelasan`;
        note.className = 'fw-normal small ' + (same ? 'text-success' : 'text-warning-emphasis');
    }

    // Jumlah dikemas kini selepas berhenti menaip: nota "perlu penjelasan" dibaca sekali oleh pembaca skrin (role="status")
    let timer;
    inputs.forEach((el) => el.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(update, 400);
    }));
    update();
}
