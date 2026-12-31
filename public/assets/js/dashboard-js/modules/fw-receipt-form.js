/**
 * Borang Rekod Penerimaan dan Sunting Penerimaan (Sisa Makanan, URS C3 dan D3):
 *  - panel "Padanan dengan Kutipan": kutipan kontraktor ke pusat ini pada tarikh yang sama,
 *    beza berat, berat bersih, senarai kutipan yang dipadankan (seperti mockup modul);
 *  - semakan semasa diisi: penerimaan berganda, tiket timbang berganda, berat ditolak
 *    melebihi diterima, sebab ditolak, penjelasan wajib jika beza melebihi had.
 * Data rujukan dalam <script type="application/json" id="fwReceiptData">.
 * Pelayan tetap menyemak semula (Receipt/New/NewController.php).
 */
import { limitOn } from './fw-limits.js';

export function initFwReceiptForm() {
    const form = document.getElementById('fwReceiptForm');
    const dataEl = document.getElementById('fwReceiptData');
    if (!form || !dataEl) return;

    const ref = JSON.parse(dataEl.textContent);
    const E = form.elements;
    const panel = document.getElementById('receiptMatch');
    const reasonBoxes = [...form.querySelectorAll('input[name="sebab[]"]')];
    const reasonFeedback = document.getElementById('receiptReasonFeedback');
    const contractorFeedback = document.getElementById('receiptContractorFeedback');
    const ticketFeedback = document.getElementById('receiptTicketFeedback');

    const fmt = (n, d = 2) => Number(n).toLocaleString('en-MY', { minimumFractionDigits: d, maximumFractionDigits: d });
    const signed = (n, d) => { const r = Number(n.toFixed(d)); return (r > 0 ? '+' : r < 0 ? '\u2212' : '') + fmt(Math.abs(n), d); };
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const alertBox = (kind, html) => `<div class="alert alert-${kind} small py-2 px-3 mb-2">${html}</div>`;
    const num = el => (el.value === '' ? null : parseFloat(el.value));

    // Kontraktor yang kutipannya masih menunggu di pusat ini pada tarikh ini (seperti mockup)
    function pickWaitingContractor() {
        if (E.kontraktor.value || !E.pusat_kompos.value || !E.tarikh_terima.value) return;
        const w = ref.waiting.find(x => x[0] === E.tarikh_terima.value && x[1] === E.pusat_kompos.value);
        if (w) E.kontraktor.value = w[2];
    }

    function update() {
        const key = `${E.tarikh_terima.value}|${E.pusat_kompos.value}|${E.kontraktor.value}`;
        const received = num(E.berat_terima);
        E.berat_terima.classList.remove('is-warning');
        const rejected = num(E.berat_tolak) ?? 0;

        // Tarikh lebih awal daripada data dalam halaman: padanan dan semakan berganda dibuat semasa disimpan
        const older = Boolean(ref.since && E.tarikh_terima.value && E.tarikh_terima.value < ref.since);

        // Penerimaan berganda: kontraktor, pusat dan tarikh yang sama
        const existing = E.kontraktor.value && !older ? ref.receipts[key] : null;
        E.kontraktor.setCustomValidity(existing ? 'berganda' : '');
        contractorFeedback.textContent = existing
            ? `Penerimaan kontraktor ini di pusat ini pada tarikh ini sudah direkod (${existing}).`
            : 'Sila pilih kontraktor.';

        // Tiket timbang berganda di pusat yang sama
        const ticket = E.no_tiket.value.trim().toLowerCase();
        const usedBy = ticket && E.pusat_kompos.value ? ref.tickets[`${E.pusat_kompos.value}|${ticket}`] : null;
        E.no_tiket.setCustomValidity(usedBy ? 'berganda' : '');
        ticketFeedback.textContent = usedBy ? `No. tiket timbang ini sudah digunakan dalam ${usedBy}.` : '';

        // Berat ditolak dan sebabnya
        E.berat_tolak.setCustomValidity(received !== null && rejected > received ? 'lebih' : '');
        const needReason = rejected > 0 && !reasonBoxes.some(b => b.checked);
        reasonBoxes[0].setCustomValidity(needReason ? 'sebab' : '');
        reasonFeedback.classList.toggle('d-block', needReason && form.classList.contains('was-validated'));

        if (!E.pusat_kompos.value || !E.tarikh_terima.value || !E.kontraktor.value) {
            E.penjelasan.required = false;
            panel.innerHTML = '<p class="small text-muted mb-0">Pilih pusat, tarikh dan kontraktor.</p>';
            return;
        }

        if (older) {
            E.penjelasan.required = false;
            panel.innerHTML = `<div class="alert alert-info small py-2 px-3 mb-2">Tarikh sebelum ${esc(ref.sinceText)}: padanan dengan kutipan dan semakan rekod berganda dibuat semasa disimpan.</div>`;
            return;
        }

        const c = ref.collections[key] || { count: 0, kg: 0, rows: [] };
        let html = '<dl class="row small mb-3">' +
            `<dt class="col-7 fw-normal text-muted">Kutipan ${esc(ref.contractors[E.kontraktor.value] || '')}</dt><dd class="col-5 mb-1">${c.count} rekod</dd>` +
            `<dt class="col-7 fw-normal text-muted">Jumlah kutipan</dt><dd class="col-5 mb-1">${fmt(c.kg)} kg</dd>`;
        let needExplain = false;
        const limit = limitOn(ref.diffPct, E.tarikh_terima.value);
        if (received !== null && !Number.isNaN(received)) {
            const diff = received - c.kg;
            const pct = c.kg ? diff / c.kg * 100 : null;
            html += `<dt class="col-7 fw-normal text-muted">Diterima</dt><dd class="col-5 mb-1">${fmt(received)} kg</dd>` +
                `<dt class="col-7 fw-normal text-muted">Beza</dt><dd class="col-5 mb-1">${signed(diff, 2)} kg${pct !== null ? ` (${signed(pct, 1)}%)` : ''}</dd>` +
                `<dt class="col-7 fw-normal text-muted">Bersih untuk dikomposkan</dt><dd class="col-5 mb-1">${fmt(received - rejected)} kg</dd></dl>`;
            if (!c.count) {
                needExplain = true;
                html += alertBox('warning', 'Tiada kutipan kontraktor ini direkod untuk pusat ini pada tarikh ini. Sisa dari mana? <strong>Penjelasan wajib.</strong>');
            } else if (Math.abs(pct) > limit) {
                needExplain = true;
                html += alertBox('warning', `<strong>Beza melebihi ${limit}%.</strong> Nyatakan penjelasan, contohnya kutipan belum direkod atau timbangan berbeza.`);
            } else {
                html += alertBox('success', `Sepadan dengan kutipan (dalam ${limit}%).`);
            }
        } else {
            html += '</dl>';
        }
        if (existing) html += alertBox('danger', `<strong>Sudah direkod.</strong> ${esc(existing)} ialah penerimaan kontraktor ini di pusat ini pada tarikh ini.`);
        if (usedBy) html += alertBox('danger', `<strong>Tiket berganda.</strong> Tiket ini digunakan dalam ${esc(usedBy)}.`);
        if (c.rows.length) {
            html += `<details class="small mt-2"><summary>Kutipan yang dipadankan (${c.rows.length})</summary><ul class="list-unstyled mt-2 mb-0">` +
                c.rows.map(k => `<li class="py-1 border-top"><span class="fw-semibold">${esc(k.reference_no)}</span> · ${esc(k.premise)} · ${fmt(k.weight_kg)} kg</li>`).join('') +
                '</ul></details>';
        }
        if (rejected > 0) html += '<p class="small text-muted mt-2 mb-0">Sisa jarang ditolak kerana proses menggunakan mikroorganisma berkesan, kecuali sisa melebihi 48 jam.</p>';

        E.penjelasan.required = needExplain;
        E.berat_terima.classList.toggle('is-warning', needExplain); // ikon amaran kuning: beza besar, boleh disimpan dengan penjelasan
        panel.innerHTML = html;
    }

    // Petugas diisi daripada rekod terakhir: kosongkan jika pusat ditukar, supaya nama yang salah tidak terhantar
    E.pusat_kompos.addEventListener('change', () => {
        const { lastCentre, lastStaff } = E.diterima_oleh.dataset;
        if (lastCentre && E.pusat_kompos.value !== lastCentre && E.diterima_oleh.value === lastStaff) E.diterima_oleh.value = '';
    });
    E.pusat_kompos.addEventListener('change', pickWaitingContractor);
    E.tarikh_terima.addEventListener('change', pickWaitingContractor);
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', () => setTimeout(update));   // shows the reason message after "Hantar"
    form.addEventListener('reset', () => setTimeout(update));

    pickWaitingContractor();
    update();
}
