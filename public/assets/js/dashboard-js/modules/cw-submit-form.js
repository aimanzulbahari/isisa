/**
 * Hantar Laporan (Sisa Binaan, Constrution-Waste/Report/Submit/Submit.php).
 *
 * Live totals under each table, and the "Semakan Jumlah" box: tonnes by type against tonnes by
 * source, trips by type and by source against the total, and materials (when given) against
 * tonnes received. When any differ, the explanation box is shown.
 *
 * Only a help for the user: the server checks everything again (SubmitController.php).
 */

function fmt(n, digits) {
    return n.toLocaleString('ms-MY', { minimumFractionDigits: digits, maximumFractionDigits: digits });
}

function sumOf(inputs) {
    let total = 0;
    let filled = 0;
    inputs.forEach((el) => {
        const v = el.value.trim();
        if (v !== '' && !Number.isNaN(Number(v))) {
            total += Number(v);
            filled += 1;
        }
    });
    return { total, filled, all: filled === inputs.length };
}

export function initCwSubmitForm() {
    const form = document.querySelector('form[data-cw-submit]');
    if (!form) return;

    const tol = Number(form.dataset.tol) || 0.005;
    const live = form.querySelector('[data-cw-live]');
    const explain = form.querySelector('[data-cw-explain]');
    const groups = {};

    form.querySelectorAll('[data-cw-group]').forEach((table) => {
        groups[table.dataset.cwGroup] = {
            trips: [...table.querySelectorAll('[data-cw-trip]')],
            tonnes: [...table.querySelectorAll('[data-cw-tonnes]')],
            sumTrip: table.querySelector('[data-cw-sum="trip"]'),
            sumTonnes: table.querySelector('[data-cw-sum="tonnes"]'),
        };
    });

    // Tidak sepadan = amaran (boleh dihantar dengan penjelasan), bukan ralat: ikon segi tiga kuning
    function line(ok, text) {
        const p = document.createElement('p');
        p.className = 'mb-2 d-flex gap-2 ' + (ok ? 'text-success' : 'text-warning-emphasis');
        const i = document.createElement('i');
        i.className = 'bi ' + (ok ? 'bi-check-circle' : 'bi-exclamation-triangle-fill');
        i.setAttribute('aria-hidden', 'true');
        const s = document.createElement('span');
        s.textContent = text;
        p.append(i, s);
        return p;
    }

    function update() {
        const res = {};
        Object.entries(groups).forEach(([key, g]) => {
            const t = sumOf(g.trips);
            const w = sumOf(g.tonnes);
            res[key] = { t, w };
            if (g.sumTrip) g.sumTrip.textContent = t.filled ? fmt(t.total, 0) : '—';
            if (g.sumTonnes) g.sumTonnes.textContent = w.filled ? fmt(w.total, 2) : '—';
        });

        const totalEl = form.querySelector('[data-cw-total]');
        const total = totalEl.value.trim() === '' ? null : Number(totalEl.value);
        const lines = [];
        let problems = 0;
        const j = res.jenis;
        const s = res.sumber;
        const b = res.bahan;

        if (j.w.all && s.w.all) {
            const ok = Math.abs(j.w.total - s.w.total) < tol;
            problems += ok ? 0 : 1;
            lines.push(line(ok, ok ? `Berat ikut jenis sama dengan ikut sumber (${fmt(j.w.total, 2)} tan).` : `Berat ikut jenis (${fmt(j.w.total, 2)} tan) tidak sama dengan ikut sumber (${fmt(s.w.total, 2)} tan).`));
        }
        totalEl.classList.remove('is-warning');
        if (j.t.all && s.t.all && total !== null) {
            const ok = j.t.total === total && s.t.total === total;
            problems += ok ? 0 : 1;
            totalEl.classList.toggle('is-warning', !ok);
            lines.push(line(ok, ok ? `Trip ikut jenis dan ikut sumber sama dengan jumlah ${fmt(total, 0)}.` : `Trip ikut jenis (${fmt(j.t.total, 0)}) dan ikut sumber (${fmt(s.t.total, 0)}) tidak sama dengan jumlah (${fmt(total, 0)}).`));
        }
        if (b && b.w.filled && j.w.all) {
            const ok = Math.abs(b.w.total - j.w.total) < tol;
            problems += ok ? 0 : 1;
            lines.push(line(ok, ok ? 'Bahan keluar sama dengan berat diterima.' : `Bahan keluar (${fmt(b.w.total, 2)} tan) berbeza daripada berat diterima (${fmt(j.w.total, 2)} tan).`));
        }

        live.replaceChildren(...(lines.length ? lines : [document.createTextNode('Isi angka untuk melihat semakan.')]));
        if (problems) {
            explain.hidden = false;
        } else if (!explain.querySelector('textarea').value.trim() && !explain.querySelector('.is-invalid')) {
            explain.hidden = true;
        }
    }

    form.addEventListener('input', update);
    update();
}
