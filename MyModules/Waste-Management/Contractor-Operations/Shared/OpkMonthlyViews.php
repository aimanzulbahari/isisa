<?php

declare(strict_types=1);

/**
 * Komponen paparan dikongsi bagi halaman Laporan Bulanan JKAKS.
 * Setiap fungsi memulangkan HTML yang sudah di-escape.
 */
require_once __DIR__ . '/OpkMonthlyHelpers.php';

/** Tab bahagian laporan bulanan + pilihan bulan + butang cetak */
function opkMonthNav(string $ym, string $active, string $extra = ''): string
{
    $routeName = (string) currentRoute();
    $options = '';
    foreach (opkDataMonths($ym) as $b) {
        $options .= '<option value="' . e($b) . '"' . ($b === $ym ? ' selected' : '') . '>' . e(opkMonthLabelFull($b)) . '</option>';
    }
    $hidden = '';
    foreach ($_GET as $k => $v) {
        if (!in_array($k, ['bulan', 'edit', 'page'], true) && !is_array($v)) {
            $hidden .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
        }
    }
    $status = opkAllApprovalStatus($ym);
    $tabs = '<li class="nav-item"><a class="nav-link' . ($active === 'ringkasan' ? ' active' : '') . '" href="' . e(routeUrl('waste-contractor-monthly')) . '"'
        . ($active === 'ringkasan' ? ' aria-current="page"' : '') . '>Ringkasan</a></li>';
    foreach (OPK_BAHAGIAN_BULANAN as $k => [$label]) {
        $s = $status[$k] ?? 'Draf';
        $dot = ['Disahkan' => 'success', 'Menunggu Pengesahan' => 'warning', 'Perlu Pembetulan' => 'danger'][$s] ?? 'neutral';
        $tabs .= '<li class="nav-item"><a class="nav-link' . ($active === $k ? ' active' : '') . '" href="' . e(opkSectionUrl($k)) . '"'
            . ($active === $k ? ' aria-current="page"' : '') . ' title="' . e($s) . '"><span class="opk-dot opk-dot-' . $dot . '" aria-hidden="true"></span>' . e($label) . '</a></li>';
    }

    return '<div class="page-tabs-wrapper mb-3 opk-no-print animate-in"><ul class="nav page-tabs opk-tabs" aria-label="Bahagian laporan bulanan">' . $tabs . '</ul></div>'
        . '<section class="isisa-card p-3 mb-4 opk-no-print animate-in delay-1"><form method="get" action="' . e(routeUrl($routeName)) . '" class="table-toolbar flex-wrap">'
        . $hidden
        . '<label for="opkBulan" class="small fw-semibold mb-0">Bulan laporan</label>'
        . '<select id="opkBulan" name="bulan" class="form-select toolbar-ctl toolbar-select" data-opk-autosubmit>' . $options . '</select>'
        . '<label for="opkBulanLain" class="small text-muted mb-0">atau</label>'
        . '<input id="opkBulanLain" type="month" name="bulan" value="' . e($ym) . '" class="form-control toolbar-ctl" style="max-width:180px" data-opk-autosubmit aria-label="Pilih bulan lain">'
        . $extra
        . '<button type="button" class="btn toolbar-ctl toolbar-ctl-outline ms-auto" data-opk-print><i class="bi bi-printer" aria-hidden="true"></i><span>Cetak / PDF</span></button>'
        . '</form></section>';
}

/** Jalur status pengesahan + butang tindakan mengikut peranan */
function opkApprovalPanel(string $ym, string $section): string
{
    $p = opkApprovalStatus($ym, $section);
    $s = $p['status'];
    $back = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $html = '<section class="isisa-card p-3 mb-4 opk-verify opk-no-print" aria-label="Status pengesahan"><div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">'
        . '<span class="fw-semibold small">Pengesahan ' . e(opkMonthLabelFull($ym)) . '</span> ' . opkApprovalBadge($s);
    if ($p['ulasan']) {
        $html .= '<span class="small text-muted">' . e($p['ulasan']) . '</span>';
    }
    if ($p['updated_at'] && $p['updated_by']) {
        $html .= '<span class="small text-muted">· ' . e($p['nama_pengemaskini'] ?? '-') . ', ' . e(opkDateTime($p['updated_at'])) . '</span>';
    }
    $html .= '</div><form method="post" action="' . e(routeUrl('waste-contractor-monthly-approval')) . '" class="d-flex flex-wrap align-items-center gap-2">' . csrfField()
        . '<input type="hidden" name="bulan" value="' . e($ym) . '"><input type="hidden" name="bahagian" value="' . e($section) . '">'
        . '<input type="hidden" name="balik" value="' . e($back) . '">';
    $btn = '';
    $label = OPK_BAHAGIAN_BULANAN[$section][0];
    if (opkCanFillMonthly() && in_array($s, ['Draf', 'Perlu Pembetulan'], true)) {
        $btn .= '<button class="btn btn-primary btn-sm" name="tindakan" value="hantar"><i class="bi bi-send" aria-hidden="true"></i> Hantar untuk pengesahan</button>';
    }
    if (opkCanApproveMonthly() && $s === 'Menunggu Pengesahan') {
        $btn .= '<input type="text" name="ulasan" class="form-control form-control-sm" style="max-width:240px" placeholder="Ulasan (wajib jika dipulangkan)" maxlength="255" aria-label="Ulasan pengesahan">'
            . '<button class="btn btn-sm toolbar-ctl-outline" name="tindakan" value="pulang">Pulangkan</button>'
            . '<button class="btn btn-primary btn-sm" name="tindakan" value="sahkan" data-opk-confirm="Sahkan data ' . e($label) . ' bagi ' . e(opkMonthLabelFull($ym)) . '? Data akan dikunci.">Sahkan data</button>';
    }
    if (opkCanApproveMonthly() && $s === 'Disahkan') {
        $btn .= '<button class="btn btn-sm toolbar-ctl-outline" name="tindakan" value="buka" data-opk-confirm="Buka semula untuk suntingan? Status kembali kepada Draf.">Buka semula</button>';
    }
    if ($btn === '' && $s === 'Disahkan') {
        $btn = '<span class="small text-muted">Data dikunci selepas disahkan.</span>';
    }
    return $html . $btn . '</form></section>';
}

/** Jadual statistik (paparan) mengikut susunan laporan mesyuarat. $withTotal = tambah baris jumlah. */
function opkStatTable(array $rows, string $table, bool $withTotal = true): string
{
    $J = OPK_JADUAL_STATISTIK[$table];
    $lbl = $J[2];
    [$u1, $u2] = opkStatUnits($table);
    $has2 = $lbl[1] !== null;
    $cols = $has2 ? 5 : 3;
    $month = opkMonthLabelFull(opkSelectedMonth());
    $h = '<div class="table-responsive"><table class="table table-isisa align-middle opk-stat-table mb-0"><thead><tr><th rowspan="2">' . e($J[5] ?? 'Perkara') . '</th>'
        . '<th colspan="2" class="text-end">' . e($lbl[0]) . '</th>' . ($has2 ? '<th colspan="2" class="text-end">' . e($lbl[1]) . '</th>' : '') . '</tr><tr>'
        . '<th class="text-end">' . e($month) . '</th><th class="text-end">Kumulatif</th>' . ($has2 ? '<th class="text-end">' . e($month) . '</th><th class="text-end">Kumulatif</th>' : '') . '</tr></thead><tbody>';
    $group = null;
    foreach ($rows as $r) {
        if ($r['kumpulan'] !== null && $r['kumpulan'] !== $group) {
            $h .= '<tr class="opk-group-row"><th colspan="' . $cols . '">' . e(opkCleanLabel($r['kumpulan'])) . '</th></tr>';
        }
        $group = $r['kumpulan'];
        $h .= '<tr><td' . ($r['kumpulan'] !== null ? ' class="ps-4"' : '') . '>' . e(opkCleanLabel($r['item']))
            . ($r['catatan'] ? '<div class="small text-muted">' . e($r['catatan']) . '</div>' : '') . '</td>'
            . '<td class="text-end tabular-nums">' . opkFmt($r['nilai1'], $u1) . '</td><td class="text-end tabular-nums">' . opkFmt($r['kumulatif1'], $u1) . '</td>'
            . ($has2 ? '<td class="text-end tabular-nums">' . opkFmt($r['nilai2'], $u2) . '</td><td class="text-end tabular-nums">' . opkFmt($r['kumulatif2'], $u2) . '</td>' : '') . '</tr>';
    }
    if (!$rows) {
        $h .= '<tr><td colspan="' . $cols . '" class="text-center text-muted py-4">Tiada data bagi bulan ini.</td></tr>';
    } elseif ($withTotal) {
        $h .= '<tr class="opk-total-row"><td>JUMLAH KESELURUHAN</td><td class="text-end tabular-nums">' . opkFmt(opkColumnSum($rows, 'nilai1'), $u1) . '</td><td class="text-end tabular-nums">' . opkFmt(opkColumnSum($rows, 'kumulatif1'), $u1) . '</td>'
            . ($has2 ? '<td class="text-end tabular-nums">' . opkFmt(opkColumnSum($rows, 'nilai2'), $u2) . '</td><td class="text-end tabular-nums">' . opkFmt(opkColumnSum($rows, 'kumulatif2'), $u2) . '</td>' : '') . '</tr>';
    }
    return $h . '</tbody></table></div>';
}

/**
 * Graf bar mendatar: dua batang bagi setiap label (bulan semasa dan kumulatif).
 * $card = true: dibalut dalam kad dengan tajuk.
 */
function opkChartBK(string $title, array $labels, array $month, array $cum, string $unit = '', bool $card = true): string
{
    static $n = 0;
    $id = 'opkGbk' . (++$n);
    if (!$labels) {
        return $card ? '<section class="isisa-card p-3 p-md-4 mb-4"><h2 class="h6 fw-semibold mb-2">' . e($title) . '</h2><p class="small text-muted mb-0">Tiada data untuk graf.</p></section>' : '';
    }
    $labels = array_map(fn ($l) => explode("\n", wordwrap((string) $l, 40, "\n", true)), array_values($labels));
    $extra = array_sum(array_map(fn ($l) => max(1, count($l)) - 1, $labels));
    $height = max(150, count($labels) * 30 + $extra * 10 + 56);
    $dp = in_array($unit, ['tan', 'RM'], true) ? 2 : 0;
    $cfg = ['labels' => $labels, 'month' => array_map('floatval', array_values($month)), 'cum' => array_map('floatval', array_values($cum)),
        'monthLabel' => opkMonthLabelFull(opkSelectedMonth()), 'unit' => $unit, 'dp' => $dp];
    $h = '<div class="opk-chart-box" style="height:' . $height . 'px"><canvas id="' . $id . '" role="img" aria-label="' . e($title) . '"></canvas></div>'
        . '<script>window.addEventListener("load",function(){if(!window.Chart){return;}var d=' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';'
        . 'var f=function(v){return (d.unit==="RM"?"RM":"")+Number(v).toLocaleString("en-MY",{minimumFractionDigits:d.dp,maximumFractionDigits:d.dp})+(d.unit&&d.unit!=="RM"?" "+d.unit:"");};'
        . 'new Chart(document.getElementById("' . $id . '"),{type:"bar",data:{labels:d.labels,datasets:[{label:d.monthLabel,data:d.month,backgroundColor:"#386641",borderRadius:2,maxBarThickness:10},'
        . '{label:"Kumulatif",data:d.cum,backgroundColor:"#a7c957",borderRadius:2,maxBarThickness:10}]},options:{responsive:true,maintainAspectRatio:false,indexAxis:"y",'
        . 'plugins:{legend:{position:"bottom",labels:{boxWidth:10,font:{size:11}}},tooltip:{callbacks:{label:function(c){return c.dataset.label+": "+f(c.parsed.x);}}}},'
        . 'scales:{x:{beginAtZero:true,ticks:{callback:function(v){return Number(v).toLocaleString("en-MY");}}},y:{ticks:{autoSkip:false,font:{size:11}}}}}});});</script>';
    return $card ? '<section class="isisa-card p-3 p-md-4 mb-4 animate-in"><h2 class="h6 fw-semibold mb-3">' . e($title) . '</h2>' . $h . '</section>'
        : '<h3 class="small fw-semibold mt-3 mb-2">' . e($title) . '</h3>' . $h;
}

/** Graf bagi jadual statistik: satu graf untuk setiap lajur nilai (cth. Notis dan Kompaun) */
function opkStatChart(array $rows, string $table, bool $card = true): string
{
    $J = OPK_JADUAL_STATISTIK[$table];
    [$u1, $u2] = opkStatUnits($table);
    $show = fn ($u) => ['tan' => 'tan', 'rm2' => 'RM', 'rm' => 'RM'][$u] ?? '';
    $out = [];
    foreach ([1, 2] as $i) {
        if ($J[2][$i - 1] === null) {
            continue;
        }
        $l = $m = $c = [];
        foreach ($rows as $r) {
            if ((float) $r['nilai' . $i] == 0 && (float) $r['kumulatif' . $i] == 0) {
                continue;
            }
            $l[] = opkChartLabel($r['kumpulan'], $r['item']);
            $m[] = $r['nilai' . $i];
            $c[] = $r['kumulatif' . $i];
        }
        $out[] = opkChartBK($J[2][$i - 1], $l, $m, $c, $show($i === 1 ? $u1 : $u2), $card);
    }
    if (!$card || count($out) < 2) {
        return implode('', $out);
    }
    return '<div class="row g-3 g-lg-4"><div class="col-12 col-xl-6">' . implode('</div><div class="col-12 col-xl-6">', $out) . '</div></div>';
}

/** Tajuk kad jadual statistik dengan butang eksport & kemas kini */
function opkStatHeader(string $table, string $ym): string
{
    [$title, $section] = OPK_JADUAL_STATISTIK[$table];
    $links = '<a class="btn btn-sm btn-export btn-export-excel opk-no-print" href="' . e(routeUrl('waste-contractor-monthly-statistics-excel', ['b' => $table, 'bulan' => $ym])) . '">'
        . '<i class="bi bi-file-earmark-excel" aria-hidden="true"></i> Excel</a>';
    if (opkCanFillMonthly() && !opkMonthLocked($ym, $section)) {
        $links .= '<a class="btn btn-sm btn-primary opk-no-print" href="' . e(routeUrl('waste-contractor-monthly-statistics-form', ['b' => $table, 'bulan' => $ym])) . '">'
            . '<i class="bi bi-pencil-square" aria-hidden="true"></i> Kemas kini data</a>';
    }
    return '<div class="table-head mb-3"><div><h2 class="h6 fw-semibold mb-0">' . e($title) . ' Bulan ' . e(opkMonthLabelFull($ym)) . '</h2></div>'
        . '<div class="d-flex flex-wrap gap-2">' . $links . '</div></div>';
}
