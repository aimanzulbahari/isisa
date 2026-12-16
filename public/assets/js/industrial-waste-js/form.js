(() => {
  const esc = (v) =>
    String(v ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");

  // ==================== UNIFIED FORM PAGE ====================
  const boot = window.PAKSI_FORM_BOOT;
  if (boot) {
    const contractorPick = document.getElementById("contractorPick");
    const industryPick = document.getElementById("industryPick");
    const plateContainer = document.getElementById("plateSlotsContainer");
    const addPlateBtn = document.getElementById("addPlateBtn");
    const receiptContainer = document.getElementById("receiptSlotsContainer");
    const addReceiptBtn = document.getElementById("addReceiptBtn");
    const sJenisSisa = document.getElementById("sJenisSisa");
    const sJenisSisaLainWrap = document.getElementById("sJenisSisaLainWrap");
    const sJenisSisaLain = document.getElementById("sJenisSisaLain");

    const contractorsById = {};
    (boot.contractors || []).forEach((c) => (contractorsById[String(c.id)] = c));
    const industries = boot.industries || [];

    function renderPlates(plates) {
      const list = plates && plates.length ? plates : [""];
      plateContainer.innerHTML = "";
      list.forEach((val, idx) => {
        const col = document.createElement("div");
        col.className = "col-md-4";
        col.innerHTML = `
          <div class="input-group input-group-sm">
            <input type="text" name="no_plat_lori[]" class="form-control text-uppercase fw-semibold" placeholder="cth: WXY ${1234 + idx}" value="${esc(val)}" required>
            ${list.length > 1 ? `<button type="button" class="btn btn-outline-danger" data-rm-plate="${idx}">&times;</button>` : ""}
          </div>
        `;
        plateContainer.appendChild(col);
      });
    }

    function readCurrentPlates() {
      return Array.from(plateContainer.querySelectorAll('input[name="no_plat_lori[]"]')).map((i) => i.value);
    }

    function addReceiptRow(rc = { no_resit: "", tarikh_resit: boot.today, file_nama: "", file_path: "" }) {
      const row = document.createElement("div");
      row.className = "row g-2 align-items-end p-2 rounded border bg-body receipt-row";
      row.innerHTML = `
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">No. Resit <span class="text-danger">*</span></label>
          <input type="text" name="receipt_no[]" class="form-control form-control-sm" value="${esc(rc.no_resit)}" placeholder="cth: RST-2026-0091" required>
        </div>
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Tarikh Resit <span class="text-danger">*</span></label>
          <input type="date" name="receipt_date[]" class="form-control form-control-sm" value="${esc(rc.tarikh_resit || boot.today)}" required>
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-semibold mb-1">Lampiran Resit (Pilihan)</label>
          <input type="file" name="receipt_file[]" class="form-control form-control-sm" accept=".pdf,image/*">
          <input type="hidden" name="receipt_existing_name[]" value="${esc(rc.file_nama || "")}">
          <input type="hidden" name="receipt_existing_path[]" value="${esc(rc.file_path || "")}">
          ${rc.file_nama ? `<div class="form-text mt-0">Fail semasa: ${esc(rc.file_nama)}</div>` : ""}
        </div>
        <div class="col-md-1 d-grid">
          <button type="button" class="btn btn-outline-danger btn-sm btn-rm-receipt" title="Buang resit">&times;</button>
        </div>
      `;
      receiptContainer.appendChild(row);
      refreshRemoveButtons();
    }

    function refreshRemoveButtons() {
      const rows = receiptContainer.querySelectorAll(".receipt-row");
      rows.forEach((r) => {
        const btn = r.querySelector(".btn-rm-receipt");
        if (btn) btn.classList.toggle("d-none", rows.length <= 1);
      });
    }

    function fillContractor(c) {
      document.getElementById("kNama").value = c ? c.nama_kontraktor : "";
      document.getElementById("kSeksyen").value = c ? c.seksyen : "";
      document.getElementById("kAlamat").value = c ? c.alamat : "";
      document.getElementById("kTarikhLantikan").value = c ? c.tarikh_lantikan_paksi : boot.today;
      document.getElementById("existingSijilNama").value = c ? c.sijil_nama || "" : "";
      document.getElementById("existingSijilPath").value = c ? c.sijil_path || "" : "";
      document.getElementById("kSijilHint").textContent =
        c && c.sijil_nama ? `Fail semasa: ${c.sijil_nama}` : "Tiada fail dilampirkan (pilihan, had 5MB).";
      document.getElementById("kNoFail").value = c ? c.no_pendaftaran_fail : "";
      document.getElementById("kNoLesenIndustri").value = c ? c.no_lesen_industri : "";
      document.getElementById("kNoLesenSampah").value = c ? c.no_lesen_buang_sampah : "";
      document.getElementById("kNoSSM").value = c ? c.no_ssm : "";
      document.getElementById("kBilLori").value = c ? c.bil_lori : 1;
      document.getElementById("kBilKilang").value = c ? c.bil_kilang : 0;
      document.getElementById("kPegawai").value = c ? c.nama_pegawai : "";
      document.getElementById("kTelefon").value = c ? c.no_telefon_pegawai : "";
      renderPlates(c && Array.isArray(c.no_plat_lori) && c.no_plat_lori.length ? c.no_plat_lori : [""]);
    }

    function populateIndustries(contractorId, preselectId = 0) {
      const cid = String(contractorId || "0");
      const filtered = cid !== "0" ? industries.filter((i) => String(i.contractor_id) === cid) : [];
      industryPick.innerHTML =
        '<option value="0">+ Daftar Industri Baharu</option>' +
        filtered
          .map((i) => `<option value="${esc(i.id)}">${esc(i.nama_industri)} (${esc(i.seksyen)})</option>`)
          .join("");
      if (preselectId && filtered.some((i) => String(i.id) === String(preselectId))) {
        industryPick.value = String(preselectId);
      } else {
        industryPick.value = "0";
      }
    }

    function fillIndustry(ind) {
      document.getElementById("iNama").value = ind ? ind.nama_industri : "";
      document.getElementById("iSeksyen").value = ind ? ind.seksyen : "";
      document.getElementById("iAlamat").value = ind ? ind.alamat : "";
      document.getElementById("iTarikhPelaporan").value = ind ? ind.tarikh_pelaporan : boot.today;
      document.getElementById("iJenisPerniagaan").value = ind ? ind.jenis_perniagaan : "";
    }

    contractorPick.addEventListener("change", () => {
      const val = contractorPick.value;
      fillContractor(val === "0" ? null : contractorsById[val] || null);
      populateIndustries(val, 0);
      fillIndustry(null);
    });

    industryPick.addEventListener("change", () => {
      const val = industryPick.value;
      const found = industries.find((i) => String(i.id) === val) || null;
      fillIndustry(val === "0" ? null : found);
    });

    addPlateBtn.addEventListener("click", () => {
      const cur = readCurrentPlates();
      cur.push("");
      renderPlates(cur);
    });

    plateContainer.addEventListener("click", (e) => {
      const btn = e.target.closest("button[data-rm-plate]");
      if (!btn) return;
      const cur = readCurrentPlates();
      cur.splice(parseInt(btn.dataset.rmPlate, 10), 1);
      renderPlates(cur);
    });

    addReceiptBtn.addEventListener("click", () => addReceiptRow());

    receiptContainer.addEventListener("click", (e) => {
      const btn = e.target.closest(".btn-rm-receipt");
      if (!btn) return;
      btn.closest(".receipt-row")?.remove();
      refreshRemoveButtons();
    });

    function syncLainLain() {
      const isOther = sJenisSisa.value === "Lain-lain";
      sJenisSisaLainWrap.classList.toggle("d-none", !isOther);
      sJenisSisaLain.required = isOther;
      if (!isOther) sJenisSisaLain.value = "";
    }
    sJenisSisa.addEventListener("change", syncLainLain);

    // Boot initial state
    renderPlates(boot.initialPlates || [""]);
    populateIndustries(boot.selectedCId || 0, boot.selectedIId || 0);
    (boot.initialReceipts || [{}]).forEach((rc) => addReceiptRow(rc));
    syncLainLain();
  }

  // ==================== RECORDS PAGE (MULTI-RECEIPT & DELETE) ====================
  const selectAll = document.getElementById("selectAllReceipts");
  const multiBtn = document.getElementById("multiReceiptBtn");
  const selectedCountEl = document.getElementById("selectedCount");

  function updateSelectedState() {
    const checks = Array.from(document.querySelectorAll(".row-receipt-check"));
    const checked = checks.filter((c) => c.checked).length;
    if (selectedCountEl) selectedCountEl.textContent = String(checked);
    if (multiBtn) multiBtn.disabled = checked === 0;
    if (selectAll) selectAll.checked = checks.length > 0 && checked === checks.length;
  }

  if (selectAll) {
    selectAll.addEventListener("change", () => {
      document.querySelectorAll(".row-receipt-check").forEach((c) => (c.checked = selectAll.checked));
      updateSelectedState();
    });
  }

  document.addEventListener("change", (e) => {
    if (e.target.classList && e.target.classList.contains("row-receipt-check")) {
      updateSelectedState();
    }
  });

  document.addEventListener("click", (e) => {
    const delBtn = e.target.closest(".btn-delete-report");
    if (!delBtn) return;
    const id = delBtn.dataset.deleteId;
    const ref = delBtn.dataset.deleteRef || id;
    if (confirm(`Adakah anda pasti mahu memadam rekod laporan ${ref}?`)) {
      document.getElementById("deleteReportId").value = id;
      document.getElementById("deleteReportForm").submit();
    }
  });
})();
