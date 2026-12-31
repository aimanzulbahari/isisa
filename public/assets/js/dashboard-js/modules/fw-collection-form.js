/**
 * Borang Rekod Kutipan dan Sunting Kutipan (Sisa Makanan, URS C2 dan D3):
 *  - kontraktor, kenderaan dan pusat kompos diisi daripada premis yang dipilih;
 *  - panel "Semakan Berat" dikemas kini semasa borang diisi (seperti mockup modul):
 *    berat luar biasa, rekod berganda, kapasiti kenderaan, rekod lewat, penerimaan yang sudah direkod.
 * Data rujukan dalam <script type="application/json" id="fwCollectionData">.
 * Pelayan tetap menyemak semula (Collection/New/NewController.php).
 */
import { limitOn } from './fw-limits.js';
import { initPremiseSearch } from './fw-premise-search.js';

export function initFwCollectionForm() {
    const form = document.getElementById('fwCollectionForm');
    const dataEl = document.getElementById('fwCollectionData');
    if (!form || !dataEl) return;

    const ref = JSON.parse(dataEl.textContent);
    const E = form.elements;
    const contractorBox = document.getElementById('collectionContractor');
    const panel = document.getElementById('collectionCheck');
    // Skrin kecil: panel di bawah butang Hantar, jadi sebab amaran berat diulang di bawah kotak berat
    const weightNote = document.getElementById('collectionWeightNote');
    const setWeightNote = (tone, text) => {
        if (!weightNote) return;
        weightNote.className = `small mt-1 d-lg-none ${tone ? 'text-' + tone : ''}`;
        weightNote.innerHTML = text ? `<i class="bi ${tone === 'danger' ? 'bi-exclamation-circle' : 'bi-exclamation-triangle-fill'}" aria-hidden="true"></i> ${text}` : '';
    };

    const fmt = (n, d = 2) => Number(n).toLocaleString('en-MY', { minimumFractionDigits: d, maximumFractionDigits: d });
    const signed = n => { const r = Number(n.toFixed(1)); return (r > 0 ? '+' : r < 0 ? '\u2212' : '') + fmt(Math.abs(n), 1); };   // sama seperti fwPct() dalam Record/Format.php
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const alertBox = (kind, html) => `<div class="alert alert-${kind} small py-2 px-3 mb-2">${html}</div>`;
    const optionText = (select, value) => [...select.options].find(o => o.value === value)?.textContent ?? value;
    const daysBetween = (a, b) => Math.round((Date.parse(b) - Date.parse(a)) / 86400000);

    // Senarai kenderaan: hanya kenderaan kontraktor premis ini
    function filterVehicles(premise, pickFirst) {
        let first = '';
        [...E.kenderaan.options].forEach(o => {
            if (!o.value) return;
            const ok = !premise || o.dataset.contractor === premise.contractor;
            o.hidden = !ok;
            o.disabled = !ok;
            if (ok && !first) first = o.value;
        });
        if (E.kenderaan.selectedOptions[0]?.disabled) E.kenderaan.value = '';
        if (pickFirst && !E.kenderaan.value) E.kenderaan.value = first;
    }

    function update() {
        const p = ref.premises[E.premis.value];
        contractorBox.value = p ? p.contractor_name : '';
        E.berat.setCustomValidity('');
        E.berat.classList.remove('is-warning');
        E.catatan.required = false;
        setWeightNote('', '');
        if (!p) {
            panel.innerHTML = '<p class="small text-muted mb-0">Pilih premis untuk melihat berat yang biasa dikutip.</p>';
            return;
        }

        const w = E.berat.value === '' ? null : parseFloat(E.berat.value);
        const hasW = w !== null && !Number.isNaN(w) && w > 0;
        const band = p.band;
        let html = '<dl class="row small mb-3">' +
            `<dt class="col-6 fw-normal text-muted">Premis</dt><dd class="col-6 mb-1">${esc(p.name)}</dd>` +
            `<dt class="col-6 fw-normal text-muted">Biasanya</dt><dd class="col-6 mb-1">${band ? fmt(band.median) + ' kg (' + band.count + ' kutipan)' : 'belum cukup data'}</dd>` +
            (hasW ? `<dt class="col-6 fw-normal text-muted">Berat dimasukkan</dt><dd class="col-6 mb-1">${fmt(w, 2)} kg</dd>` : '') +
            '</dl>';

        // Berat luar biasa: catatan wajib (D4)
        if (band && hasW && (w > band.high || w < band.low)) {
            E.catatan.required = true;
            E.berat.classList.add('is-warning'); // ikon amaran kuning, bukan tanda sah hijau
            html += alertBox('warning', `<strong>Berat luar biasa.</strong> ${fmt(w, 2)} kg, sedangkan premis ini biasanya sekitar ${fmt(band.median)} kg. Semak salah taip; jika betul, nyatakan sebab dalam Catatan.`);
            setWeightNote('warning-emphasis', `Luar biasa: premis ini biasanya sekitar ${fmt(band.median)} kg. Semak salah taip; jika betul, tulis sebab dalam Catatan.`);
        } else if (band && hasW) {
            html += alertBox('success', 'Berat munasabah untuk premis ini.');
        }

        // Kapasiti kenderaan
        const v = ref.vehicles[E.kenderaan.value];
        if (v && hasW && w > v.capacity_kg) {
            E.berat.setCustomValidity('Melebihi kapasiti kenderaan');
            html += alertBox('danger', `<strong>Melebihi kapasiti kenderaan.</strong> ${esc(E.kenderaan.value)} (${esc(v.type)}) membawa sehingga ${fmt(v.capacity_kg, 0)} kg.`);
            setWeightNote('danger', `Melebihi kapasiti ${esc(E.kenderaan.value)} (${fmt(v.capacity_kg, 0)} kg).`);
        }

        // Tarikh lebih awal daripada data dalam halaman: semakan berganda dibuat semasa disimpan
        const older = ref.since && E.tarikh_kutipan.value && E.tarikh_kutipan.value < ref.since;
        if (older) {
            html += alertBox('info', `Tarikh sebelum ${esc(ref.sinceText)}: semakan rekod berganda dibuat semasa disimpan.`);
        }

        // Rekod berganda: amaran sahaja
        const dup = older ? null : ref.sameDay[E.premis.value + '|' + E.tarikh_kutipan.value];
        if (dup) {
            html += alertBox('warning', `<strong>Mungkin rekod berganda.</strong> ${esc(dup[0])} (${fmt(dup[1], 2)} kg) sudah direkod untuk premis ini pada tarikh yang sama.`);
        }

        // Pusat sudah merekod penerimaan: kutipan ini mengubah bezanya
        const trm = older ? null : ref.receipts[`${E.tarikh_kutipan.value}|${E.pusat_kompos.value}|${p.contractor}`];
        if (trm) {
            const total = trm.collected + (hasW ? w : 0);
            const pct = total > 0 ? (trm.received - total) / total * 100 : 0;
            const limit = limitOn(ref.diffPct, E.tarikh_kutipan.value);
            const over = hasW && Math.abs(pct) > limit;
            html += alertBox(over ? 'warning' : 'info', `<strong>Penerimaan sudah direkod.</strong> ${esc(trm.no)} (${fmt(trm.received, 2)} kg)${trm.verified ? ', sudah disahkan' : ''}.` +
                (hasW ? ` Dengan kutipan ini, bezanya menjadi ${signed(pct)}%${over ? `, melebihi had ${limit}%. Semak tarikh, premis dan pusat` : ''}.` : ' Kutipan ini akan mengubah bezanya.'));
        }

        // Rekod lewat (D22)
        if (E.tarikh_kutipan.value) {
            const late = daysBetween(E.tarikh_kutipan.value, ref.today) - limitOn(ref.deadlineDays, E.tarikh_kutipan.value);
            if (late > 0) html += alertBox('info', `Rekod ini akan ditanda <strong>lewat</strong> (${late} hari selepas tarikh akhir).`);
        }

        if (form.querySelector('input[name="cara_berat"]:checked')?.value === 'ESTIMATED') {
            html += alertBox('info', 'Rekod ini akan ditanda <strong>Anggaran</strong>.');
        }
        if (E.pusat_kompos.value && E.pusat_kompos.value !== p.centre) {
            html += alertBox('info', `Premis ini biasanya dihantar ke ${esc(optionText(E.pusat_kompos, p.centre))}.`);
        }

        panel.innerHTML = html;
    }

    // Premis berubah: isi kenderaan dan pusat daripada rekod premis
    E.premis.addEventListener('change', () => {
        const p = ref.premises[E.premis.value];
        filterVehicles(p, true);
        if (p) E.pusat_kompos.value = p.centre;
        update();
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('reset', () => setTimeout(() => {
        filterVehicles(null, false);
        update();
    }));

    initPremiseSearch(E.premis);

    // Mula: kekalkan nilai yang ditaip sebelum ini (selepas simpan ditolak)
    filterVehicles(ref.premises[E.premis.value], false);
    update();
}
