<?php

declare(strict_types=1);

/**
 * Data Rujukan: Kontraktor (sasaran KPI, akaun portal), Kenderaan, Laluan, Fasiliti dan Seksyen.
 * Semua pegawai boleh melihat; hanya ADMIN / SUPERADMIN boleh menambah, mengubah atau menyahaktif.
 * Rekod tidak dipadam supaya laporan lama kekal sah.
 */
require_once dirname(__DIR__) . '/Shared/OpkHelpers.php';
require_once dirname(__DIR__) . '/Shared/OpkMonthlyHelpers.php';
require_once __DIR__ . '/ReferenceModel.php';

const OPK_REF_PER_PAGE = 25;

/** Konfigurasi setiap tab: medan => [label, jenis (text|date|num|select|email), pilihan / wajib] */
function opkRefConfig(string $tab): array
{
    return [
        'kontraktor' => ['jadual' => 'opk_kontraktor', 'pk' => 'kontraktor_id', 'kod' => 'kod_kontraktor', 'label' => 'Kontraktor / Operator',
            'cari' => ['kod_kontraktor', 'nama_kontraktor', 'kategori', 'no_kontrak', 'seksyen_liputan'],
            'senarai' => 'SELECT x.*, u.fullname AS nama_akaun, (SELECT COUNT(*) FROM opk_kenderaan k WHERE k.kontraktor_id = x.kontraktor_id) n_ken
                FROM opk_kontraktor x LEFT JOIN users u ON u.users_id = x.users_id {where} ORDER BY x.jenis DESC, (x.users_id IS NULL), x.kategori, x.kod_kontraktor',
            'medan' => [
                'kod_kontraktor' => ['Kod', 'text', true], 'nama_kontraktor' => ['Nama', 'text', true],
                'jenis' => ['Jenis', 'select', ['Kontraktor', 'Operator MBSA']], 'kategori' => ['Kategori (JKAKS)', 'select', 'kategori'],
                'kod_zon' => ['Kod Zon', 'text', false], 'no_kontrak' => ['No. Kontrak / Tender', 'text', false],
                'jenis_perolehan' => ['Jenis Perolehan', 'select', 'perolehan'], 'no_ssm' => ['No. SSM', 'text', false],
                'skop_perkhidmatan' => ['Skop Perkhidmatan', 'text', false], 'zon_operasi' => ['Zon Operasi', 'text', false],
                'seksyen_liputan' => ['Seksyen / Kawasan Liputan', 'text', false],
                'tarikh_mula' => ['Kontrak Mula', 'date', false], 'tarikh_tamat' => ['Kontrak Tamat', 'date', false],
                'pegawai_hubungan' => ['Pegawai Dihubungi', 'text', false], 'no_telefon' => ['No. Telefon', 'text', false], 'emel' => ['Emel', 'email', false],
                'sasaran_kpi' => ['Sasaran KPI (%)', 'num', true], 'users_id' => ['Akaun Portal Kontraktor', 'select', 'akaun'],
            ]],
        'kenderaan' => ['jadual' => 'opk_kenderaan', 'pk' => 'kenderaan_id', 'kod' => 'no_plat', 'label' => 'Kenderaan',
            'cari' => ['no_plat', 'jenis'],
            'senarai' => 'SELECT x.*, t.nama_kontraktor FROM opk_kenderaan x JOIN opk_kontraktor t ON t.kontraktor_id = x.kontraktor_id {where} ORDER BY t.kod_kontraktor, x.no_plat',
            'medan' => [
                'no_plat' => ['No. Plat', 'text', true], 'kontraktor_id' => ['Kontraktor', 'select', 'ktr'],
                'jenis' => ['Jenis Kenderaan', 'select', OPK_JENIS_KENDERAAN], 'kapasiti_kg' => ['Kapasiti (kg)', 'num', true],
            ]],
        'laluan' => ['jadual' => 'opk_laluan', 'pk' => 'laluan_id', 'kod' => 'kod_laluan', 'label' => 'Laluan Kutipan',
            'cari' => ['kod_laluan', 'nama_laluan', 'jenis_sisa'],
            'senarai' => 'SELECT x.*, t.nama_kontraktor, s.nama_kawasan FROM opk_laluan x JOIN opk_kontraktor t ON t.kontraktor_id = x.kontraktor_id
                LEFT JOIN opk_seksyen s ON s.seksyen_id = x.seksyen_id {where} ORDER BY x.kod_laluan',
            'medan' => [
                'kod_laluan' => ['Kod Laluan', 'text', true], 'nama_laluan' => ['Nama Laluan', 'text', true],
                'kontraktor_id' => ['Kontraktor', 'select', 'ktr'], 'seksyen_id' => ['Seksyen', 'select', 'sek'],
                'jenis_sisa' => ['Jenis Sisa', 'select', OPK_JENIS_SISA], 'kekerapan' => ['Kekerapan', 'text', false],
            ]],
        'fasiliti' => ['jadual' => 'opk_fasiliti', 'pk' => 'fasiliti_id', 'kod' => 'kod_fasiliti', 'label' => 'Fasiliti Penerima',
            'cari' => ['kod_fasiliti', 'nama_fasiliti', 'jenis'],
            'senarai' => 'SELECT x.* FROM opk_fasiliti x {where} ORDER BY x.kod_fasiliti',
            'medan' => [
                'kod_fasiliti' => ['Kod', 'text', true], 'nama_fasiliti' => ['Nama Fasiliti', 'text', true],
                'jenis' => ['Jenis', 'select', OPK_JENIS_FASILITI],
            ]],
        'seksyen' => ['jadual' => 'opk_seksyen', 'pk' => 'seksyen_id', 'kod' => 'kod_seksyen', 'label' => 'Seksyen / Kawasan',
            'cari' => ['kod_seksyen', 'nama_kawasan', 'zon_pentadbiran'],
            'senarai' => 'SELECT x.* FROM opk_seksyen x {where} ORDER BY x.zon_pentadbiran, x.kod_seksyen',
            'medan' => [
                'kod_seksyen' => ['Kod Seksyen', 'text', true], 'nama_kawasan' => ['Nama Kawasan', 'text', true],
                'zon_pentadbiran' => ['Zon Pentadbiran', 'text', true],
            ]],
    ][$tab];
}

/** Medan pilihan yang tidak wajib */
const OPK_REF_OPTIONAL_SELECT = ['seksyen_id', 'kategori', 'jenis_perolehan', 'users_id'];

function handleOpkReference(): array
{
    $tabs = ['kontraktor' => 'Kontraktor & Sasaran KPI', 'kenderaan' => 'Kenderaan', 'laluan' => 'Laluan Kutipan', 'fasiliti' => 'Fasiliti Penerima', 'seksyen' => 'Seksyen'];
    $tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'kontraktor';
    $T = opkRefConfig($tab);
    $edit = toInt($_GET['edit'] ?? 0);
    $search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60);
    $canManage = opkCanManageReference();
    $back = routeUrl('waste-contractor-reference', ['tab' => $tab]);

    $accounts = $tab === 'kontraktor' ? opkRefContractorAccounts() : [];
    $options = function ($p) use ($accounts) {
        return match ($p) {
            'ktr'       => array_map(fn ($r) => $r['kod_kontraktor'] . ' - ' . $r['nama_kontraktor'], opkContractors()),
            'sek'       => array_map(fn ($r) => $r['kod_seksyen'] . ' - ' . $r['nama_kawasan'], opkSections()),
            'kategori'  => array_combine(OPK_KATEGORI_KONTRAKTOR, OPK_KATEGORI_KONTRAKTOR),
            'perolehan' => array_combine(OPK_JENIS_PEROLEHAN, OPK_JENIS_PEROLEHAN),
            'akaun'     => array_map(fn ($r) => $r['fullname'] . ' (' . $r['email'] . ')', $accounts),
            default     => array_combine($p, $p),
        };
    };

    $errors = [];
    $row = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        opkRequire($canManage, $back, 'Hanya pentadbir boleh menambah atau mengubah data rujukan.');
        $id = toInt($_POST['id'] ?? 0);

        if (isset($_POST['togol'])) {
            $old = $id ? opkRefFind($T, $id) : null;
            if ($old === null) {
                setFlash('error', 'Rekod tidak dijumpai.');
                redirect($back, 303);
            }
            $new = opkRefToggle($T, $id);
            audit('STATUS_CHANGED', $T['jadual'], $id, ['ref_status_id' => $old['ref_status_id']], ['ref_status_id' => $new]);
            setFlash('success', $T['label'] . ' ' . $old[$T['kod']] . ($new === config('app.status')['ACTIVE'] ? ' diaktifkan semula.' : ' dinyahaktifkan.'));
            redirect($back, 303);
        }

        $values = [];
        foreach ($T['medan'] as $m => [$lbl, $type, $opt]) {
            $v = trim((string) ($_POST[$m] ?? ''));
            if ($m === $T['kod']) {
                $v = mb_strtoupper($v);
            }
            $required = $opt === true || ($type === 'select' && !in_array($m, OPK_REF_OPTIONAL_SELECT, true));
            if ($v === '') {
                if ($required) {
                    $errors[$m] = $lbl . ' wajib diisi.';
                }
                $values[$m] = null;
                continue;
            }
            if ($type === 'text') {
                $v = mb_substr($v, 0, in_array($m, ['seksyen_liputan'], true) ? 200 : 150);
            }
            if ($type === 'select' && !isset($options($opt)[$v])) {
                $errors[$m] = $lbl . ' tidak sah.';
            }
            if ($type === 'date' && !opkValidDate($v)) {
                $errors[$m] = $lbl . ' tidak sah.';
            }
            if ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $errors[$m] = 'Format emel tidak sah.';
            }
            if ($type === 'num') {
                $n = opkNumber($v);
                if ($n === null || $n <= 0) {
                    $errors[$m] = $lbl . ' mesti nombor positif.';
                } elseif ($m === 'sasaran_kpi' && $n > 100) {
                    $errors[$m] = 'Sasaran KPI mesti antara 1 dan 100.';
                }
                $v = $n;
            }
            $values[$m] = $v;
        }
        if (!isset($errors[$T['kod']]) && $values[$T['kod']] !== null && opkRefCodeTaken($T, $values[$T['kod']], $id)) {
            $errors[$T['kod']] = 'Kod / nombor ini telah digunakan.';
        }
        if ($tab === 'kontraktor' && !$errors) {
            if ($values['tarikh_mula'] && $values['tarikh_tamat'] && $values['tarikh_tamat'] < $values['tarikh_mula']) {
                $errors['tarikh_tamat'] = 'Tarikh tamat kontrak sebelum tarikh mula.';
            }
            if ($values['users_id'] && ($other = opkRefAccountLinked((int) $values['users_id'], $id)) !== null) {
                $errors['users_id'] = 'Akaun ini sudah dipautkan kepada ' . $other . '.';
            }
        }

        if (!$errors) {
            if ($id) {
                $old = opkRefFind($T, $id);
                opkRefUpdate($T, $id, $values);
                audit('UPDATED', $T['jadual'], $id, $old ? array_intersect_key($old, $values) : null, $values);
            } else {
                $id = opkRefInsert($T, $values);
                audit('CREATED', $T['jadual'], $id, null, $values);
            }
            setFlash('success', $T['label'] . ' ' . $values[$T['kod']] . ' berjaya disimpan.');
            redirect($back, 303);
        }
        $edit = $id;
        $row = array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $_POST);
    }

    $total = opkRefCount($T, $search);
    $pg = paginate($total, currentPage(), OPK_REF_PER_PAGE);
    if ($edit && !$row) {
        $row = opkRefFind($T, $edit) ?? [];
        if (!$row) {
            $edit = 0;
        }
    }

    return [
        'tabs'      => $tabs,
        'tab'       => $tab,
        'T'         => $T,
        'rows'      => opkRefRows($T, $search, $pg['per_page'], $pg['offset']),
        'pg'        => $pg,
        'search'    => $search,
        'edit'      => $edit,
        'row'       => $row,
        'errors'    => $errors,
        'canManage' => $canManage,
        'options'   => $options,
    ];
}
