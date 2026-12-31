/**
 * Kemasukan Harian (Sisa Makanan, Collection/Daily/Daily.php).
 *
 * Live check of each row while typing: weight format, vehicle capacity, and a weight far from
 * the premise median (a note is then required). Enter in a weight box moves to the next row.
 * A running count and total is shown under the table.
 *
 * Only a help for the user: the server checks every row again (DailyController.php) and saves
 * nothing if any filled row is wrong.
 */

const WEIGHT = /^\d{1,4}(\.\d{1,2})?$/;
const MAX_KG = 3000;

function fmt(n, digits = 2) {
    return n.toLocaleString('ms-MY', { minimumFractionDigits: digits, maximumFractionDigits: digits });
}

function show(cell, kind, text) {
    const icon = { ok: 'bi-check-circle', bad: 'bi-exclamation-circle', note: 'bi-exclamation-triangle' }[kind];
    const tone = { ok: 'text-success', bad: 'text-danger-emphasis', note: 'text-warning-emphasis' }[kind];
    cell.replaceChildren();
    if (!kind) {
        const dash = document.createElement('span');
        dash.className = 'text-muted';
        dash.textContent = '-';
        cell.append(dash);
        return;
    }
    const span = document.createElement('span');
    span.className = tone;
    const i = document.createElement('i');
    i.className = `bi ${icon}`;
    i.setAttribute('aria-hidden', 'true');
    span.append(i, ` ${text}`);
    cell.append(span);
}

/** Checks one row. Returns 'empty', 'ok' or 'bad'. */
function checkRow(row, capacity) {
    const weightBox = row.querySelector('[data-daily-weight]');
    const note = row.querySelector('[data-daily-note]').value.trim();
    const cell = row.querySelector('[data-daily-check]');
    const raw = weightBox.value.trim().replace(',', '.');
    let state = 'ok';
    let unusual = false;

    if (raw === '') {
        show(cell, '', '');
        state = 'empty';
    } else if (!WEIGHT.test(raw) || Number(raw) <= 0 || Number(raw) > MAX_KG) {
        show(cell, 'bad', `Berat antara 0.01 dan ${MAX_KG.toLocaleString('ms-MY')} kg.`);
        state = 'bad';
    } else if (capacity && Number(raw) > capacity) {
        show(cell, 'bad', `Melebihi kapasiti kenderaan (${capacity.toLocaleString('ms-MY')} kg).`);
        state = 'bad';
    } else if (row.dataset.median && (Number(raw) > Number(row.dataset.high) || Number(raw) < Number(row.dataset.low))) {
        const median = fmt(Number(row.dataset.median));
        unusual = true;
        if (note === '') {
            show(cell, 'bad', `Luar biasa, biasanya sekitar ${median} kg: tulis sebab dalam Catatan.`);
            state = 'bad';
        } else {
            show(cell, 'note', `Luar biasa, biasanya sekitar ${median} kg; ada catatan.`);
        }
    } else {
        show(cell, 'ok', 'OK');
    }

    weightBox.setAttribute('aria-invalid', state === 'bad' ? 'true' : 'false');
    weightBox.classList.toggle('is-warning', unusual); // ikon amaran kuning: berat jauh daripada median premis
    row.classList.toggle('table-danger', state === 'bad');
    return state;
}

export function initFwDailyForm() {
    const form = document.getElementById('fwDailyForm');
    if (!form) return;
    const rows = [...form.querySelectorAll('[data-daily-row]')];
    if (!rows.length) return;

    const vehicle = form.querySelector('#dailyVehicle');
    const total = form.querySelector('[data-daily-total]');
    const capacity = () => Number(vehicle?.selectedOptions[0]?.dataset.capacity || 0);

    const totals = () => {
        let n = 0;
        let kg = 0;
        rows.forEach((row) => {
            const v = Number(row.querySelector('[data-daily-weight]').value.trim().replace(',', '.'));
            if (v > 0) { n += 1; kg += v; }
        });
        total.textContent = `${n} daripada ${rows.length} diisi · ${fmt(kg, 2)} kg`;
    };

    form.addEventListener('input', (e) => {
        const row = e.target.closest('[data-daily-row]');
        if (row) checkRow(row, capacity());
        totals();
    });
    vehicle?.addEventListener('change', () => {
        rows.forEach((row) => { if (row.querySelector('[data-daily-weight]').value.trim() !== '') checkRow(row, capacity()); });
    });

    // Enter in a weight box: next row (the last one goes to the submit button)
    form.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || !e.target.matches('[data-daily-weight]')) return;
        e.preventDefault();
        const next = rows[rows.indexOf(e.target.closest('[data-daily-row]')) + 1];
        (next ? next.querySelector('[data-daily-weight]') : form.querySelector('[data-daily-submit]')).focus();
    });

    // Tarikh terlalu lama (Record/OldDateField.php): satu tanda untuk seluruh pusingan
    const oldDate = form.querySelector('input[name="tarikh_lama"]:not(:disabled)');
    const oldDateMsg = form.querySelector('[data-group-feedback="tarikh_lama"]');
    oldDate?.addEventListener('change', () => oldDateMsg.classList.remove('d-block'));

    // Pesanan di atas butang Hantar (bukan toast yang hilang): dikaitkan dengan kotak yang difokus
    const errorBox = document.getElementById('fwDailyError');
    let errorFor = null;
    const hideError = () => {
        if (!errorBox || errorBox.hidden) return;
        errorBox.hidden = true;
        if (errorFor) {
            const ids = (errorFor.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== errorBox.id);
            if (ids.length) errorFor.setAttribute('aria-describedby', ids.join(' '));
            else errorFor.removeAttribute('aria-describedby');
        }
        errorFor = null;
    };
    const showError = (text, field) => {
        if (!errorBox) return;
        hideError();
        errorBox.querySelector('[data-daily-error-text]').textContent = text;
        errorBox.hidden = false;
        errorFor = field;
        const ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== errorBox.id);
        field.setAttribute('aria-describedby', [errorBox.id, ...ids].join(' '));
        field.focus();
    };
    form.addEventListener('input', hideError);

    form.addEventListener('submit', (e) => {
        if (oldDate && !oldDate.checked) {
            e.preventDefault();
            oldDateMsg.classList.add('d-block');
            oldDate.focus();
            return;
        }
        const states = rows.map((row) => (row.querySelector('[data-daily-weight]').value.trim() === '' ? 'empty' : checkRow(row, capacity())));
        const bad = rows.filter((_, i) => states[i] === 'bad');
        if (bad.length) {
            e.preventDefault();
            const target = bad[0].querySelector('[data-daily-weight]');
            const wantsNote = /Catatan/.test(bad[0].querySelector('[data-daily-check]').textContent);
            showError(`${bad.length} baris perlu dibetulkan. Semakan setiap baris ditunjukkan dalam jadual.`, wantsNote ? bad[0].querySelector('[data-daily-note]') : target);
        } else if (states.every((s) => s === 'empty')) {
            e.preventDefault();
            showError('Masukkan berat bagi sekurang-kurangnya satu premis.', rows[0].querySelector('[data-daily-weight]'));
        }
    });

    // Rows the server sent back: show their state again, but keep the server's own message on refused rows
    rows.forEach((row) => {
        if (row.querySelector('[data-daily-weight]').value.trim() !== '' && !row.querySelector('[data-daily-check] .text-danger-emphasis')) checkRow(row, capacity());
    });
    totals();
}
