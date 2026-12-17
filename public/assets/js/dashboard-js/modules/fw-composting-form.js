/**
 * Borang Rekod Pengkomposan (Sisa Makanan, URS C4):
 *  - pusat dipilih menapis senarai mesin dan penerimaan yang menunggu (kumpulan pusat lain
 *    disembunyikan dan dinyahdayakan supaya tidak dihantar);
 *  - "Sisa Makanan Dimasukkan" = jumlah berat bersih penerimaan yang ditanda (tidak ditaip);
 *  - semakan semasa diisi: sekurang-kurangnya satu penerimaan, tarikh mula tidak sebelum
 *    tarikh penerimaan, kompos keluar tidak melebihi sisa dimasukkan, tarikh siap;
 *  - amaran (bukan ralat) jika mesin masih berisi kelompok lain pada tempoh yang sama;
 *  - panel "Kadar Hasil" dengan julat rujukan (peringatan sahaja, bukan ralat).
 * Data rujukan dalam <script type="application/json" id="fwCompostingData">.
 * Pelayan tetap menyemak semula (Composting/New/NewController.php).
 */
import { limitOn } from './fw-limits.js';

export function initFwCompostingForm() {
    const form = document.getElementById('fwCompostingForm');
    const dataEl = document.getElementById('fwCompostingData');
    if (!form || !dataEl) return;

    const ref = JSON.parse(dataEl.textContent);
    const E = form.elements;
    const groups = [...form.querySelectorAll('[data-receipt-group]')];
    const noReceipt = document.getElementById('compostingNoReceipt');
    const receiptFeedback = document.getElementById('compostingReceiptFeedback');
    const startFeedback = document.getElementById('compostingStartFeedback');
    const endFeedback = document.getElementById('compostingEndFeedback');
    const inputBox = document.getElementById('compostingInput');
    const panel = document.getElementById('compostingYield');
    const machineBusy = document.getElementById('compostingMachineBusy');

    const fmt = (n, d = 2) => Number(n).toLocaleString('en-MY', { minimumFractionDigits: d, maximumFractionDigits: d });
    const MONTHS = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogos', 'Sep', 'Okt', 'Nov', 'Dis'];   // sama seperti fwDate() dalam Record/Format.php
    const day = iso => { const [y, m, d] = iso.split('-'); return `${d} ${MONTHS[Number(m) - 1]} ${y}`; };
    const addDay = iso => { const d = new Date(iso + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() + 1); return d.toISOString().slice(0, 10); };
    const alertBox = (kind, html) => `<div class="alert alert-${kind} small py-2 px-3 mt-3 mb-0">${html}</div>`;

    // Hanya kumpulan titik semak pusat dipilih dipaparkan; tajuk pusat tidak perlu lagi
    groups.forEach(g => g.querySelector('[data-group-title]')?.classList.add('d-none'));

    // Mesin pusat dipilih sahaja; jika satu mesin, terus dipilih
    function syncMachines() {
        const list = ref.machines[E.pusat_kompos.value] || [];
        const keep = list.includes(E.mesin.value) ? E.mesin.value : (list.length === 1 ? list[0] : '');
        E.mesin.replaceChildren(new Option('Pilih mesin', ''), ...list.map(m => new Option('Mesin ' + m, m)));
        E.mesin.value = keep;
    }

    function syncGroups() {
        const centre = E.pusat_kompos.value;
        let shown = false;
        groups.forEach(g => {
            const on = g.dataset.receiptGroup === centre;
            g.hidden = !on;
            g.querySelectorAll('input').forEach(i => { i.disabled = !on; });
            shown ||= on;
        });
        noReceipt.textContent = centre ? 'Tiada penerimaan menunggu di pusat ini. Rekod penerimaan dahulu.' : 'Pilih pusat kompos untuk melihat penerimaan yang menunggu.';
        noReceipt.classList.toggle('d-none', shown);
    }

    // Mesin masih berisi kelompok lain? Sama seperti machineClash() dalam CompostingSampleData.php
    function checkMachine() {
        const start = E.tarikh_mula.value;
        const end = E.tarikh_siap.value;
        const clashes = start ? (ref.batches[E.mesin.value] || []).filter(b => (!end || b.start < end) && (!b.end || start < b.end)) : [];
        const other = clashes.find(b => !b.end) || clashes[0];
        const text = !other ? ''
            : !other.end ? `Mesin ini masih berisi ${other.no} sejak ${day(other.start)}. Boleh diteruskan, tetapi semak mesin dahulu.`
                : `Mesin ini juga digunakan untuk ${other.no} (${day(other.start)} hingga ${day(other.end)}). Semak mesin dan tarikh.`;
        if (machineBusy.textContent !== text) machineBusy.textContent = text;
        E.mesin.classList.toggle('is-warning', !!other);
    }

    function update() {
        checkMachine();
        const boxes = groups.filter(g => !g.hidden).flatMap(g => [...g.querySelectorAll('input[type="checkbox"]')]);
        const ticked = boxes.filter(b => b.checked).map(b => ref.receipts[b.value]).filter(Boolean);
        const input = Math.round(ticked.reduce((a, r) => a + r.net, 0) * 100) / 100;
        inputBox.value = ticked.length ? input.toFixed(2) : '';
        const validated = form.classList.contains('was-validated');

        // Sekurang-kurangnya satu penerimaan
        boxes.forEach((b, i) => b.setCustomValidity(i === 0 && !ticked.length ? 'pilih' : ''));
        receiptFeedback.classList.toggle('d-block', validated && !ticked.length);

        // Tarikh mula tidak sebelum tarikh penerimaan yang dipilih
        const start = E.tarikh_mula.value;
        const latest = ticked.reduce((a, r) => (r.date > a ? r.date : a), '');
        const tooEarly = start && latest && start < latest;
        E.tarikh_mula.setCustomValidity(tooEarly ? 'awal' : '');
        startFeedback.textContent = tooEarly
            ? `Tarikh mula tidak boleh sebelum tarikh penerimaan yang dipilih (${day(latest)}).`
            : 'Sila pilih tarikh (bukan tarikh akan datang).';

        // Kompos keluar dan tarikh siap
        const outText = E.berat_keluar.value;
        const output = outText === '' ? null : parseFloat(outText);
        const over = output !== null && ticked.length && output > input;
        E.berat_keluar.setCustomValidity(over ? 'lebih' : '');
        E.berat_keluar.classList.remove('is-warning');

        const end = E.tarikh_siap.value;
        let endMsg = '';
        if (output === null && end) endMsg = 'Isi berat kompos keluar, atau kosongkan tarikh siap.';
        else if (output !== null && !end) endMsg = 'Sila pilih tarikh siap kerana berat kompos keluar diisi.';
        else if (end && start && end < start) endMsg = 'Tarikh siap tidak boleh sebelum tarikh mula.';
        E.tarikh_siap.required = output !== null;
        E.tarikh_siap.setCustomValidity(endMsg ? 'siap' : '');
        endFeedback.textContent = endMsg || 'Sila pilih tarikh siap (bukan tarikh akan datang).';

        // Panel Kadar Hasil
        if (!ticked.length) {
            panel.innerHTML = '<p class="small text-muted mb-0">Pilih penerimaan dan isi berat kompos keluar.</p>';
            return;
        }
        let html = '<dl class="row small mb-0">' +
            `<dt class="col-7 fw-normal text-muted">Daripada</dt><dd class="col-5 mb-1">${ticked.length} penerimaan</dd>` +
            `<dt class="col-7 fw-normal text-muted">Sisa dimasukkan</dt><dd class="col-5 mb-1">${fmt(input)} kg</dd>`;
        if (output === null || Number.isNaN(output)) {
            html += '</dl>' + `<p class="small text-muted mt-2 mb-0">Masih dalam mesin${start ? `; dijangka siap kira-kira ${day(addDay(start))}` : ''}. Kadar hasil dikira selepas kompos keluar direkod.</p>`;
            panel.innerHTML = html;
            return;
        }
        const pct = input > 0 ? output / input * 100 : 0;
        const yieldMin = limitOn(ref.yieldMin, start);
        const yieldMax = limitOn(ref.yieldMax, start);
        const top = Math.max(50, Math.ceil(yieldMax / 10) * 10); // hujung skala: julat rujukan boleh ditetapkan lebih tinggi
        const mark = Math.min(top, Math.max(0, pct)) / top * 100;
        html += `<dt class="col-7 fw-normal text-muted">Kompos keluar</dt><dd class="col-5 mb-1">${fmt(output)} kg</dd></dl>` +
            `<div class="stat-value tabular-nums mt-2">${fmt(pct, 1)}%</div>` +
            '<div class="position-relative rounded-pill bg-body-secondary mt-2" style="height: 8px;" aria-hidden="true">' +
            `<span class="position-absolute top-0 h-100 rounded-pill" style="left: ${yieldMin / top * 100}%; width: ${(yieldMax - yieldMin) / top * 100}%; background: rgba(106, 153, 78, 0.45);"></span>` +
            `<span class="position-absolute rounded" style="left: calc(${mark}% - 2px); top: -4px; width: 4px; height: 16px; background: #1f2a22;"></span></div>` +
            `<div class="d-flex justify-content-between small text-muted mt-1" aria-hidden="true"><span>0%</span><span>${top / 2}%</span><span>${top}%</span></div>`;
        if (over) {
            html += alertBox('danger', `<strong>Melebihi sisa dimasukkan.</strong> Kompos keluar tidak boleh lebih daripada ${fmt(input)} kg.`);
        } else if (pct < yieldMin || pct > yieldMax) {
            E.berat_keluar.classList.add('is-warning'); // ikon amaran kuning: di luar julat, boleh disimpan dengan catatan
            html += alertBox('warning', `<strong>Di luar julat rujukan ${yieldMin}–${yieldMax}%.</strong> Semak berat; jika betul, nyatakan sebab dalam Catatan.`);
        } else {
            html += alertBox('success', `Dalam julat rujukan ${yieldMin}–${yieldMax}%.`);
        }
        panel.innerHTML = html;
    }

    E.pusat_kompos.addEventListener('change', () => { syncMachines(); syncGroups(); });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('submit', () => setTimeout(update));   // shows the receipt message after "Simpan"
    form.addEventListener('reset', () => setTimeout(() => { syncMachines(); syncGroups(); update(); }));

    syncMachines();
    syncGroups();
    update();
}
