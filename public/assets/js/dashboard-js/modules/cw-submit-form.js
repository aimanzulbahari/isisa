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

export function initCwSubmitForm() {
    // Muat naik: satu klik sahaja semasa fail dibaca
    const upload = document.querySelector('form[data-cw-upload]');
    if (upload) {
        upload.addEventListener('submit', (e) => {
            const file = document.querySelector('input[name="fail_trip"][form="cwUploadForm"]');
            if (!file || !file.files.length) {
                e.preventDefault();
                file?.focus();
                if (window.toastr) window.toastr.error('Pilih fail trip (Excel atau CSV) dahulu.');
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

    inputs.forEach((el) => el.addEventListener('input', update));
    update();
}
