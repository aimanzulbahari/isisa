<?php
declare(strict_types=1);

require_once __DIR__ . '/IndustrialWasteModel.php';

const INDUSTRIAL_LIST_PER_PAGE = 10;
const INDUSTRIAL_MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5MB

if (!function_exists('industrialScopeUserId')) {
    /** null = Staff MBSA (Admin / Superadmin sees all). Otherwise Kontraktor sees own records only. */
    function industrialScopeUserId(): ?int
    {
        return isAdmin() ? null : currentUserId();
    }
}

if (!function_exists('industrialJenisSisaLabel')) {
    function industrialJenisSisaLabel(array $row): string
    {
        $jenis = (string) ($row['jenis_sisa'] ?? '');
        $lain  = trim((string) ($row['jenis_sisa_lain'] ?? ''));
        return ($jenis === 'Lain-lain' && $lain !== '') ? "Lain-lain ({$lain})" : $jenis;
    }
}

if (!function_exists('industrialStoreUpload')) {
    /**
     * Validate and store an uploaded PDF/image into storage/uploads/industrial-waste/.
     *
     * @return array{name:string,path:string}|null
     */
    function industrialStoreUpload(string $tmpName, string $origName, int $error, int $size): ?array
    {
        if ($error === UPLOAD_ERR_NO_FILE || $tmpName === '') {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Gagal memuat naik fail lampiran.');
        }
        if ($size > INDUSTRIAL_MAX_UPLOAD_BYTES) {
            throw new RuntimeException('Saiz fail lampiran melebihi had 5MB.');
        }

        $ext     = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            throw new RuntimeException('Format fail tidak disokong. Sila muat naik PDF atau imej (JPG/PNG).');
        }

        $dir = STORAGE_PATH . '/uploads/industrial-waste';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $safeFile = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest     = $dir . '/' . $safeFile;
        if (!move_uploaded_file($tmpName, $dest)) {
            throw new RuntimeException('Tidak dapat menyimpan fail ke pelayan.');
        }

        return [
            'name' => mb_substr(basename($origName), 0, 200),
            'path' => 'uploads/industrial-waste/' . $safeFile,
        ];
    }
}

if (!function_exists('handleIndustrialDashboard')) {
    /** @return array<string,mixed> */
    function handleIndustrialDashboard(): array
    {
        requireAuth();
        $scope = industrialScopeUserId();

        $tab  = (string) ($_GET['tab'] ?? 'kontraktor');
        if (!in_array($tab, ['kontraktor', 'industri', 'sisa'], true)) {
            $tab = 'kontraktor';
        }
        $sort = (string) ($_GET['sort'] ?? 'seksyen-asc');
        if (!in_array($sort, ['seksyen-asc', 'seksyen-desc', 'latest'], true)) {
            $sort = 'seksyen-asc';
        }

        $stats = IndustrialWasteModel::dashboardStats($scope);
        $rows  = match ($tab) {
            'industri' => IndustrialWasteModel::listIndustries($scope, $sort),
            'sisa'     => IndustrialWasteModel::listReports($scope, '', '', $sort),
            default    => IndustrialWasteModel::listContractors($scope, $sort),
        };

        return [
            'stats'   => $stats,
            'tab'     => $tab,
            'sort'    => $sort,
            'rows'    => $rows,
            'isAdmin' => isAdmin(),
            'flash'   => pullFlash(),
        ];
    }
}

if (!function_exists('handleIndustrialForm')) {
    /** @return array<string,mixed> */
    function handleIndustrialForm(): array
    {
        requireAuth();
        $scope  = industrialScopeUserId();
        $userId = (int) currentUserId();
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                $contractorId = (int) ($_POST['contractor_pick'] ?? 0);
                $industryId   = (int) ($_POST['industry_pick'] ?? 0);
                $editReportId = (int) ($_POST['edit_report_id'] ?? 0);

                // Validate Contractor fields
                $kNama      = trim((string) ($_POST['k_nama'] ?? ''));
                $kSeksyen   = trim((string) ($_POST['k_seksyen'] ?? ''));
                $kAlamat    = trim((string) ($_POST['k_alamat'] ?? ''));
                $kTarikh    = trim((string) ($_POST['k_tarikh_lantikan'] ?? ''));
                $kNoFail    = trim((string) ($_POST['k_no_fail'] ?? ''));
                $kNoLi      = trim((string) ($_POST['k_no_lesen_industri'] ?? ''));
                $kNoLbs     = trim((string) ($_POST['k_no_lesen_sampah'] ?? ''));
                $kNoSsm     = trim((string) ($_POST['k_no_ssm'] ?? ''));
                $kBilLori   = max(1, (int) ($_POST['k_bil_lori'] ?? 1));
                $kBilKilang = max(0, (int) ($_POST['k_bil_kilang'] ?? 0));
                $kPegawai   = trim((string) ($_POST['k_pegawai'] ?? ''));
                $kTelefon   = trim((string) ($_POST['k_telefon'] ?? ''));

                $rawPlates = $_POST['no_plat_lori'] ?? [];
                $plates    = [];
                if (is_array($rawPlates)) {
                    foreach ($rawPlates as $p) {
                        $clean = strtoupper(trim((string) $p));
                        if ($clean !== '') {
                            $plates[] = $clean;
                        }
                    }
                }

                // Validate Industry fields
                $iNama    = trim((string) ($_POST['i_nama'] ?? ''));
                $iSeksyen = trim((string) ($_POST['i_seksyen'] ?? ''));
                $iAlamat  = trim((string) ($_POST['i_alamat'] ?? ''));
                $iTarikh  = trim((string) ($_POST['i_tarikh_pelaporan'] ?? ''));
                $iJenis   = trim((string) ($_POST['i_jenis_perniagaan'] ?? ''));

                // Validate Waste Report fields
                $sJenis       = trim((string) ($_POST['s_jenis_sisa'] ?? ''));
                $sJenisLain   = $sJenis === 'Lain-lain' ? trim((string) ($_POST['s_jenis_sisa_lain'] ?? '')) : '';
                $sKuantiti    = (float) ($_POST['s_kuantiti_tan'] ?? 0);
                $sKekerapan   = trim((string) ($_POST['s_kekerapan_kutipan'] ?? ''));
                $sNamaTapak   = trim((string) ($_POST['s_nama_tapak'] ?? ''));
                $sAlamatTapak = trim((string) ($_POST['s_alamat_tapak'] ?? ''));
                $sCatatan     = trim((string) ($_POST['s_catatan'] ?? ''));

                if ($kNama === '' || $kSeksyen === '' || $kAlamat === '' || $kTarikh === '' || $kNoFail === '' || $kNoLi === '' || $kNoLbs === '' || $kNoSsm === '' || $kPegawai === '' || $kTelefon === '') {
                    $errors[] = 'Sila lengkapkan semua medan wajib di Bahagian 1 (Maklumat Kontraktor).';
                }
                if ($plates === []) {
                    $errors[] = 'Sila masukkan sekurang-kurangnya satu No. Plat Lori.';
                }
                if ($iNama === '' || $iSeksyen === '' || $iAlamat === '' || $iTarikh === '' || $iJenis === '') {
                    $errors[] = 'Sila lengkapkan semua medan wajib di Bahagian 2 (Maklumat Industri).';
                }
                if ($sJenis === '' || ($sJenis === 'Lain-lain' && $sJenisLain === '') || $sKuantiti <= 0 || $sKekerapan === '' || $sNamaTapak === '' || $sAlamatTapak === '') {
                    $errors[] = 'Sila lengkapkan semua medan wajib di Bahagian 3 (Jenis & Kuantiti Sisa Industri).';
                }

                // Receipts
                $rcNos      = $_POST['receipt_no'] ?? [];
                $rcDates    = $_POST['receipt_date'] ?? [];
                $rcOldNames = $_POST['receipt_existing_name'] ?? [];
                $rcOldPaths = $_POST['receipt_existing_path'] ?? [];
                $rcFiles    = $_FILES['receipt_file'] ?? null;

                $receipts = [];
                if (is_array($rcNos)) {
                    foreach ($rcNos as $idx => $no) {
                        $noClean   = trim((string) $no);
                        $dateClean = trim((string) ($rcDates[$idx] ?? ''));
                        if ($noClean === '' || $dateClean === '') {
                            continue;
                        }

                        $fName = trim((string) ($rcOldNames[$idx] ?? ''));
                        $fPath = trim((string) ($rcOldPaths[$idx] ?? ''));

                        if (is_array($rcFiles) && isset($rcFiles['tmp_name'][$idx]) && (int) ($rcFiles['error'][$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                            $uploaded = industrialStoreUpload(
                                (string) $rcFiles['tmp_name'][$idx],
                                (string) $rcFiles['name'][$idx],
                                (int) $rcFiles['error'][$idx],
                                (int) $rcFiles['size'][$idx]
                            );
                            if ($uploaded !== null) {
                                $fName = $uploaded['name'];
                                $fPath = $uploaded['path'];
                            }
                        }

                        $receipts[] = [
                            'no_resit'     => $noClean,
                            'tarikh_resit' => $dateClean,
                            'file_nama'    => $fName,
                            'file_path'    => $fPath,
                        ];
                    }
                }
                if ($receipts === []) {
                    $errors[] = 'Sila masukkan sekurang-kurangnya satu No. Resit dan Tarikh Resit.';
                }

                // Sijil Lantikan PAKSI upload
                $sijilName = trim((string) ($_POST['existing_sijil_nama'] ?? ''));
                $sijilPath = trim((string) ($_POST['existing_sijil_path'] ?? ''));
                if (isset($_FILES['k_sijil_file']) && (int) ($_FILES['k_sijil_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $upSijil = industrialStoreUpload(
                        (string) $_FILES['k_sijil_file']['tmp_name'],
                        (string) $_FILES['k_sijil_file']['name'],
                        (int) $_FILES['k_sijil_file']['error'],
                        (int) $_FILES['k_sijil_file']['size']
                    );
                    if ($upSijil !== null) {
                        $sijilName = $upSijil['name'];
                        $sijilPath = $upSijil['path'];
                    }
                }

                if ($errors === []) {
                    $saved = IndustrialWasteModel::saveUnifiedReport(
                        [
                            'id'                    => $contractorId,
                            'nama_kontraktor'       => $kNama,
                            'alamat'                => $kAlamat,
                            'seksyen'               => $kSeksyen,
                            'tarikh_lantikan_paksi' => $kTarikh,
                            'sijil_nama'            => $sijilName,
                            'sijil_path'            => $sijilPath,
                            'no_pendaftaran_fail'   => $kNoFail,
                            'no_lesen_industri'     => $kNoLi,
                            'no_lesen_buang_sampah' => $kNoLbs,
                            'no_ssm'                => $kNoSsm,
                            'bil_lori'              => $kBilLori,
                            'no_plat_lori'          => $plates,
                            'nama_pegawai'          => $kPegawai,
                            'no_telefon_pegawai'    => $kTelefon,
                            'bil_kilang'            => $kBilKilang,
                        ],
                        [
                            'id'               => $industryId,
                            'nama_industri'    => $iNama,
                            'alamat'           => $iAlamat,
                            'seksyen'          => $iSeksyen,
                            'tarikh_pelaporan' => $iTarikh,
                            'jenis_perniagaan' => $iJenis,
                        ],
                        [
                            'id'                     => $editReportId,
                            'jenis_sisa'             => $sJenis,
                            'jenis_sisa_lain'        => $sJenisLain,
                            'kuantiti_tan'           => $sKuantiti,
                            'kekerapan_kutipan'      => $sKekerapan,
                            'nama_tapak_pelupusan'   => $sNamaTapak,
                            'alamat_tapak_pelupusan' => $sAlamatTapak,
                            'catatan'                => $sCatatan,
                        ],
                        $receipts,
                        $userId,
                        $scope
                    );

                    setFlash(
                        'success',
                        $editReportId > 0
                            ? "Rekod {$saved['ref_code']} berjaya dikemas kini."
                            : "Pelaporan sisa industri {$saved['ref_code']} berjaya disimpan."
                    );
                    redirect(routeUrl('waste-industrial-records'));
                }
            } catch (Throwable $e) {
                $errors[] = 'Ralat semasa menyimpan: ' . $e->getMessage();
            }
        }

        // Load existing data for dropdowns & optional edit / prefill
        $contractors = IndustrialWasteModel::listContractors($scope, 'seksyen-asc');
        $industries  = IndustrialWasteModel::listIndustries($scope, 'seksyen-asc');

        $editReport = null;
        $editId     = (int) ($_GET['edit'] ?? 0);
        if ($editId > 0) {
            $editReport = IndustrialWasteModel::findReport($editId, $scope);
            if ($editReport === null) {
                setFlash('error', 'Rekod tidak dijumpai atau anda tiada kebenaran untuk menyuntingnya.');
                redirect(routeUrl('waste-industrial-records'));
            }
        }

        $prefillContractorId = $editReport ? (int) $editReport['contractor_id'] : (int) ($_GET['contractor_id'] ?? 0);
        $prefillIndustryId   = $editReport ? (int) $editReport['industry_id'] : (int) ($_GET['industry_id'] ?? 0);

        if ($prefillIndustryId > 0 && $prefillContractorId === 0) {
            $ind = IndustrialWasteModel::findIndustry($prefillIndustryId, $scope);
            if ($ind) {
                $prefillContractorId = (int) $ind['contractor_id'];
            }
        }

        return [
            'contractors'         => $contractors,
            'industries'          => $industries,
            'editReport'          => $editReport,
            'prefillContractorId' => $prefillContractorId,
            'prefillIndustryId'   => $prefillIndustryId,
            'seksyenList'         => IndustrialWasteModel::seksyenList(),
            'jenisPerniagaanList' => IndustrialWasteModel::jenisPerniagaanList(),
            'jenisSisaList'       => IndustrialWasteModel::jenisSisaList(),
            'kekerapanList'       => IndustrialWasteModel::kekerapanList(),
            'errors'              => $errors,
            'flash'               => pullFlash(),
        ];
    }
}

if (!function_exists('handleIndustrialRecords')) {
    /** @return array<string,mixed> */
    function handleIndustrialRecords(): array
    {
        requireAuth();
        $scope = industrialScopeUserId();

        // Handle POST delete
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
            $delId = (int) ($_POST['report_id'] ?? 0);
            if ($delId > 0 && IndustrialWasteModel::deleteReport($delId, $scope)) {
                setFlash('success', 'Rekod laporan sisa industri berjaya dipadam.');
            } else {
                setFlash('error', 'Gagal memadam rekod atau anda tiada kebenaran.');
            }
            redirect(routeUrl('waste-industrial-records'));
        }

        $q       = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $seksyen = trim((string) ($_GET['seksyen'] ?? ''));
        $sort    = (string) ($_GET['sort'] ?? 'seksyen-asc');
        if (!in_array($sort, ['seksyen-asc', 'seksyen-desc', 'tarikh-desc', 'kuantiti-desc'], true)) {
            $sort = 'seksyen-asc';
        }

        $total = IndustrialWasteModel::countReports($scope, $q, $seksyen);
        $page  = paginate($total, currentPage(), INDUSTRIAL_LIST_PER_PAGE);
        $rows  = IndustrialWasteModel::listReports($scope, $q, $seksyen, $sort, $page['per_page'], $page['offset']);

        return [
            'rows'        => $rows,
            'page'        => $page,
            'q'           => $q,
            'seksyen'     => $seksyen,
            'sort'        => $sort,
            'seksyenList' => IndustrialWasteModel::seksyenList(),
            'isAdmin'     => isAdmin(),
            'flash'       => pullFlash(),
        ];
    }
}

if (!function_exists('handleIndustrialExportPdf')) {
    function handleIndustrialExportPdf(): void
    {
        requireAuth();
        $scope   = industrialScopeUserId();
        $q       = trim((string) ($_GET['q'] ?? ''));
        $seksyen = trim((string) ($_GET['seksyen'] ?? ''));
        $sort    = (string) ($_GET['sort'] ?? 'seksyen-asc');

        $rows     = IndustrialWasteModel::listReports($scope, $q, $seksyen, $sort);
        $totalTan = array_reduce($rows, static fn (float $s, array $r): float => $s + (float) $r['kuantiti_tan'], 0.0);

        $trs = '';
        foreach ($rows as $i => $r) {
            $rcNos = implode(', ', array_map(static fn (array $rc): string => (string) $rc['no_resit'], $r['receipts'] ?? []));
            $trs .= '<tr>'
                . '<td style="text-align:center;">' . ($i + 1) . '</td>'
                . '<td>' . e((string) $r['ref_code']) . '</td>'
                . '<td>' . e((string) $r['tarikh_laporan']) . '</td>'
                . '<td>' . e((string) $r['seksyen']) . '</td>'
                . '<td>' . e((string) $r['nama_industri']) . '</td>'
                . '<td>' . e((string) $r['nama_kontraktor']) . '</td>'
                . '<td>' . e(industrialJenisSisaLabel($r)) . '</td>'
                . '<td>' . e((string) $r['kekerapan_kutipan']) . '</td>'
                . '<td style="text-align:right;">' . number_format((float) $r['kuantiti_tan'], 2) . '</td>'
                . '<td>' . e((string) $r['nama_tapak_pelupusan']) . '</td>'
                . '<td>' . e($rcNos ?: '-') . '</td>'
                . '</tr>';
        }
        if ($trs === '') {
            $trs = '<tr><td colspan="11" style="text-align:center;padding:12px;">Tiada rekod ditemui.</td></tr>';
        }

        $html = '
        <style>
            body { font-family: sans-serif; font-size: 9pt; color: #0B1220; }
            .hdr { background: #0B2A55; color: #fff; padding: 12px 14px; border-bottom: 3px solid #4CAF3A; margin-bottom: 12px; }
            .hdr h2 { margin: 0 0 4px; font-size: 13pt; }
            .hdr p { margin: 0; font-size: 8.5pt; color: #D2E1F3; }
            table { width: 100%; border-collapse: collapse; font-size: 8pt; }
            th { background: #0B2A55; color: #fff; padding: 6px; border: 1px solid #0B2A55; text-align: left; }
            td { padding: 5px 6px; border: 1px solid #CBD5E1; vertical-align: top; }
        </style>
        <div class="hdr">
            <h2>LAPORAN REKOD SISA INDUSTRI (PAKSI) — iSi.SA MBSA</h2>
            <p>Jumlah Rekod: ' . count($rows) . ' &nbsp;|&nbsp; Jumlah Kuantiti: ' . number_format($totalTan, 2) . ' Tan Metrik &nbsp;|&nbsp; Tarikh Cetakan: ' . date('d/m/Y H:i') . '</p>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Bil</th><th>ID</th><th>Tarikh</th><th>Seksyen</th><th>Nama Industri</th>
                    <th>Kontraktor PAKSI</th><th>Jenis Sisa</th><th>Kutipan</th><th>Tan</th>
                    <th>Tapak Pelupusan</th><th>No. Resit</th>
                </tr>
            </thead>
            <tbody>' . $trs . '</tbody>
        </table>';

        generatePdf($html, 'iSiSA_Laporan_Sisa_Industri_' . date('Y-m-d') . '.pdf', 'download', ['format' => 'A4-L']);
    }
}

if (!function_exists('handleIndustrialExportCsv')) {
    function handleIndustrialExportCsv(): void
    {
        requireAuth();
        $scope   = industrialScopeUserId();
        $q       = trim((string) ($_GET['q'] ?? ''));
        $seksyen = trim((string) ($_GET['seksyen'] ?? ''));
        $sort    = (string) ($_GET['sort'] ?? 'seksyen-asc');

        $rows = IndustrialWasteModel::listReports($scope, $q, $seksyen, $sort);

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="iSiSA_Rekod_Sisa_Industri_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'ID', 'Tarikh Laporan', 'Seksyen', 'Nama Industri', 'Panel Kontraktor PAKSI',
            'Jenis Sisa', 'Kekerapan Kutipan', 'Kuantiti (Tan Metrik)', 'Nama Tapak Pelupusan',
            'Alamat Tapak Pelupusan', 'Senarai Resit',
        ]);

        foreach ($rows as $r) {
            $rcText = implode('; ', array_map(
                static fn (array $rc): string => $rc['no_resit'] . ' (' . $rc['tarikh_resit'] . ')',
                $r['receipts'] ?? []
            ));
            fputcsv($out, [
                $r['ref_code'],
                $r['tarikh_laporan'],
                $r['seksyen'],
                $r['nama_industri'],
                $r['nama_kontraktor'],
                industrialJenisSisaLabel($r),
                $r['kekerapan_kutipan'],
                $r['kuantiti_tan'],
                $r['nama_tapak_pelupusan'],
                $r['alamat_tapak_pelupusan'],
                $rcText,
            ]);
        }
        fclose($out);
        exit;
    }
}

if (!function_exists('handleIndustrialReceiptPdf')) {
    /**
     * Dynamically generate official MBSA PAKSI receipt PDF(s).
     * - GET ?id=123 : single report receipt(s)
     * - POST report_ids[] : Staff MBSA (isAdmin) multiple selected reports in one multi-page PDF
     */
    function handleIndustrialReceiptPdf(): void
    {
        requireAuth();
        $scope = industrialScopeUserId();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!isAdmin()) {
                respondError(403, 'Hanya Staff MBSA dibenarkan memuat turun pelbagai resit sekali gus.');
            }
            $ids     = is_array($_POST['report_ids'] ?? null) ? $_POST['report_ids'] : [];
            $reports = IndustrialWasteModel::findReportsByIds($ids, null);
        } else {
            $id      = (int) ($_GET['id'] ?? 0);
            $single  = $id > 0 ? IndustrialWasteModel::findReport($id, $scope) : null;
            $reports = $single ? [$single] : [];
        }

        if ($reports === []) {
            setFlash('warning', 'Tiada rekod dipilih untuk menjana resit PDF.');
            redirect(routeUrl('waste-industrial-records'));
        }

        $pages = [];
        foreach ($reports as $rep) {
            $receipts = $rep['receipts'] !== []
                ? $rep['receipts']
                : [['no_resit' => $rep['ref_code'], 'tarikh_resit' => $rep['tarikh_laporan'], 'file_nama' => '']];

            $totalRc = count($receipts);
            foreach ($receipts as $idx => $rc) {
                $pages[] = '
                <div class="rc-hdr">
                    <h2>MAJLIS BANDARAYA SHAH ALAM (MBSA)</h2>
                    <p>Jabatan Kebersihan Awam &amp; Kelestarian Sisa (JKAKS) · Sistem iSi.SA (PAKSI)</p>
                    <div class="rc-title">RESIT RASMI PELAPORAN SISA INDUSTRI</div>
                </div>
                <table class="meta-box">
                    <tr>
                        <td><span>NO. RESIT</span><strong class="green">' . e((string) $rc['no_resit']) . '</strong></td>
                        <td><span>TARIKH RESIT</span><strong>' . e((string) $rc['tarikh_resit']) . '</strong></td>
                        <td><span>ID LAPORAN</span><strong>' . e((string) $rep['ref_code']) . '</strong></td>
                    </tr>
                </table>
                <table class="info-tbl">
                    <thead><tr><th style="width:36%;">PERKARA</th><th>MAKLUMAT PELAPORAN</th></tr></thead>
                    <tbody>
                        <tr><td class="lbl">Panel Kontraktor PAKSI</td><td>' . e((string) $rep['nama_kontraktor']) . ' (SSM: ' . e((string) $rep['no_ssm']) . ')</td></tr>
                        <tr><td class="lbl">No. Lesen Industri / Sampah</td><td>' . e((string) $rep['no_lesen_industri']) . ' / ' . e((string) $rep['no_lesen_buang_sampah']) . '</td></tr>
                        <tr><td class="lbl">Pegawai Pelapor Kontraktor</td><td>' . e((string) $rep['nama_pegawai']) . ' (' . e((string) $rep['no_telefon_pegawai']) . ')</td></tr>
                        <tr><td class="lbl">Nama Industri</td><td>' . e((string) $rep['nama_industri']) . '</td></tr>
                        <tr><td class="lbl">Seksyen &amp; Alamat Industri</td><td>' . e((string) $rep['seksyen']) . ' — ' . e((string) $rep['alamat_industri']) . '</td></tr>
                        <tr><td class="lbl">Jenis Perniagaan / Aktiviti</td><td>' . e((string) $rep['jenis_perniagaan']) . '</td></tr>
                        <tr><td class="lbl">Jenis Sisa Industri</td><td>' . e(industrialJenisSisaLabel($rep)) . '</td></tr>
                        <tr><td class="lbl">Jumlah Kuantiti Sisa</td><td><strong>' . number_format((float) $rep['kuantiti_tan'], 2) . ' Tan Metrik</strong></td></tr>
                        <tr><td class="lbl">Kekerapan Kutipan</td><td>' . e((string) $rep['kekerapan_kutipan']) . '</td></tr>
                        <tr><td class="lbl">Nama Tapak Pelupusan</td><td>' . e((string) $rep['nama_tapak_pelupusan']) . '</td></tr>
                        <tr><td class="lbl">Alamat Tapak Pelupusan</td><td>' . e((string) $rep['alamat_tapak_pelupusan']) . '</td></tr>
                        <tr><td class="lbl">Lampiran Asal Direkod</td><td>' . e((string) ($rc['file_nama'] ?: 'Dijana secara digital melalui Sistem iSi.SA')) . '</td></tr>
                        <tr><td class="lbl">Catatan</td><td>' . e((string) ($rep['catatan'] ?: '-')) . '</td></tr>
                    </tbody>
                </table>
                <div class="rc-foot">
                    Resit ' . ($idx + 1) . ' daripada ' . $totalRc . ' bagi rekod ' . e((string) $rep['ref_code']) . '. Dokumen ini dijana secara automatik oleh Sistem iSi.SA (MBSA · JKAKS).<br>
                    Tarikh Cetakan: ' . date('d/m/Y H:i') . '
                </div>';
            }
        }

        $html = '
        <style>
            body { font-family: sans-serif; font-size: 9.5pt; color: #0B1220; }
            .rc-hdr { background: #0B2A55; color: #fff; padding: 14px 16px; border-bottom: 4px solid #4CAF3A; margin-bottom: 14px; }
            .rc-hdr h2 { margin: 0 0 3px; font-size: 14pt; }
            .rc-hdr p { margin: 0 0 6px; font-size: 8.5pt; color: #D2E1F3; }
            .rc-title { font-size: 10.5pt; font-weight: bold; color: #A6EC87; }
            .meta-box { width: 100%; border-collapse: collapse; margin-bottom: 14px; background: #F4F7F5; }
            .meta-box td { border: 1px solid #D5DEE7; padding: 8px 10px; width: 33.3%; }
            .meta-box span { display: block; font-size: 7.5pt; color: #566070; font-weight: bold; }
            .meta-box strong { display: block; font-size: 10.5pt; margin-top: 2px; }
            .meta-box strong.green { color: #1E7A34; }
            .info-tbl { width: 100%; border-collapse: collapse; }
            .info-tbl th { background: #0B2A55; color: #fff; text-align: left; padding: 7px 9px; border: 1px solid #0B2A55; }
            .info-tbl td { padding: 7px 9px; border: 1px solid #D5DEE7; vertical-align: top; }
            .info-tbl td.lbl { background: #F7F9F8; font-weight: bold; }
            .rc-foot { margin-top: 16px; font-size: 8pt; color: #566070; border-top: 1px solid #D5DEE7; padding-top: 8px; }
        </style>' . implode('<pagebreak />', $pages);

        $filename = count($reports) === 1
            ? 'Resit_PAKSI_' . $reports[0]['ref_code'] . '.pdf'
            : 'Resit_PAKSI_Terpilih_' . count($reports) . '_Rekod_' . date('Y-m-d') . '.pdf';

        generatePdf($html, $filename, 'download', ['format' => 'A4']);
    }
}

if (!function_exists('handleIndustrialAttachmentDownload')) {
    function handleIndustrialAttachmentDownload(): void
    {
        requireAuth();
        $scope = industrialScopeUserId();
        $type  = (string) ($_GET['type'] ?? '');
        $id    = (int) ($_GET['id'] ?? 0);

        $att = IndustrialWasteModel::findAttachment($type, $id, $scope);
        if ($att === null) {
            respondError(404, 'Fail lampiran tidak dijumpai atau anda tiada kebenaran.');
        }

        $baseDir  = realpath(STORAGE_PATH . '/uploads/industrial-waste');
        $fullPath = realpath(STORAGE_PATH . '/' . ltrim($att['path'], '/'));
        if ($baseDir === false || $fullPath === false || !str_starts_with($fullPath, $baseDir) || !is_file($fullPath)) {
            respondError(404, 'Fail lampiran tiada dalam storan pelayan.');
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $att['name'] ?: basename($fullPath));
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $safe . '"');
        header('Content-Length: ' . (string) filesize($fullPath));
        readfile($fullPath);
        exit;
    }
}
