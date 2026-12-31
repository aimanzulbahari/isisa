<?php
declare(strict_types=1);

/**
 * Breadcrumb paths, one for each route in routes/web.php.
 *
 *   'route-name' => [
 *       ['label' => 'Text shown', 'route' => 'route-to-link-to'],   // a link
 *       ['label' => 'Group name', 'route' => null],                 // plain text (no page)
 *       ['label' => 'This page'],                                   // the last step = current page
 *   ]
 *
 * The first step gets a house icon. The last step is never a link.
 * src/components/breadcrumbs.php reads this list and prints it.
 * A route that is not listed here shows no breadcrumb.
 *
 */

// The page that the "Dashboard" step links to
$dashboard = ['label' => 'Dashboard', 'route' => 'dashboard'];

// The "Components" group has no page of its own, so it is plain text
$components = ['label' => 'Components', 'route' => null];

// The "Dashboard" menu group has no page of its own, so it is plain text
$dashboardGroup = ['label' => 'Dashboard', 'route' => null];

return [

    'guide' => [$dashboard, ['label' => 'Guide', 'route' => null], ['label' => 'README.md']],

    'components-main'   => [$dashboard, $components, ['label' => 'Main']],
    'components-basic'  => [$dashboard, $components, ['label' => 'Basic']],
    'components-form'   => [$dashboard, $components, ['label' => 'Form']],
    'components-tables' => [$dashboard, $components, ['label' => 'Tables']],
    'components-cards'  => [$dashboard, $components, ['label' => 'Cards']],
    'components-charts' => [$dashboard, $components, ['label' => 'Charts']],
    'components-alerts' => [$dashboard, $components, ['label' => 'Alerts']],
    'components-toastr' => [$dashboard, $components, ['label' => 'Toastr']],

    'dashboard-executive' => [$dashboardGroup, ['label' => 'Eksekutif']],
    'dashboard-kpi' => [$dashboardGroup, ['label' => 'KPI & Analitik']],
    'dashboard-operation' => [$dashboardGroup, ['label' => 'Operasi Dan Data']],

    'dashboard'        => [['label' => 'Dashboard']],

    'wisma-department' => [$dashboard, ['label' => 'Wisma', 'route' => null], ['label' => 'Jabatan']],
    'wisma-section' => [$dashboard, ['label' => 'Wisma', 'route' => null], ['label' => 'Seksyen']],
    'wisma-division' => [$dashboard, ['label' => 'Wisma', 'route' => null], ['label' => 'Bahagian']],
    'wisma-branch' => [$dashboard, ['label' => 'Wisma', 'route' => null], ['label' => 'Cawangan']],
    'role-role' => [$dashboard, ['label' => 'Peranan', 'route' => null], ['label' => 'Peranan']],
    'role-type' => [$dashboard, ['label' => 'Peranan', 'route' => null], ['label' => 'Jenis Peranan']],
    'users-users' => [$dashboard, ['label' => 'Pengguna', 'route' => null], ['label' => 'Pengguna']],
    'users-employee' => [$dashboard, ['label' => 'Pengguna', 'route' => null], ['label' => 'Kakitangan']],
    'users-contractor' => [$dashboard, ['label' => 'Pengguna', 'route' => null], ['label' => 'Kontraktor']],
    'data-program-category' => [$dashboard, ['label' => 'Pengurusan Data', 'route' => null], ['label' => 'Program & Aktiviti', 'route' => null], ['label' => 'Data Kategori Program']],
    'data-target-group' => [$dashboard, ['label' => 'Pengurusan Data', 'route' => null], ['label' => 'Program & Aktiviti', 'route' => null], ['label' => 'Data Kumpulan Sasaran']],
    'system-audit' => [$dashboard, ['label' => 'Tetapan Sistem', 'route' => null], ['label' => 'Jejak Audit']],
    'system-backup' => [$dashboard, ['label' => 'Tetapan Sistem', 'route' => null], ['label' => 'Backup Data']],
    'broadcast-program' => [$dashboard, ['label' => 'Hebahan', 'route' => null], ['label' => 'Program & Aktiviti', 'route' => null], ['label' => 'Senarai Program']],
    'broadcast-program-view' => [$dashboard, ['label' => 'Hebahan', 'route' => null], ['label' => 'Program & Aktiviti', 'route' => null], ['label' => 'Senarai Program', 'route' => 'broadcast-program'], ['label' => 'Lihat Program']],
    'broadcast-program-edit' => [$dashboard, ['label' => 'Hebahan', 'route' => null], ['label' => 'Program & Aktiviti', 'route' => null], ['label' => 'Senarai Program', 'route' => 'broadcast-program'], ['label' => 'Kemaskini Program']],
    'broadcast-program-history' => [$dashboard, ['label' => 'Hebahan', 'route' => null], ['label' => 'Program & Aktiviti', 'route' => null], ['label' => 'Senarai Program', 'route' => 'broadcast-program'], ['label' => 'Sejarah Program']],
    'broadcast-program-new' => [$dashboard, ['label' => 'Hebahan', 'route' => null], ['label' => 'Program & Aktiviti', 'route' => null], ['label' => 'Daftar Program']],
    'broadcast-program-holiday' => [$dashboard, ['label' => 'Hebahan', 'route' => null], ['label' => 'Program & Aktiviti', 'route' => null], ['label' => 'Tetapan Cuti Umum']],
    'announcement' => [$dashboard, ['label' => 'Hebahan', 'route' => null], ['label' => 'Pengumuman']],
    'waste-food-premise' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Premis']],
    'waste-food-premise-new' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Premis', 'route' => 'waste-food-premise'], ['label' => 'Daftar Premis']],
    'waste-food-premise-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Premis', 'route' => 'waste-food-premise'], ['label' => 'Lihat Premis']],
    'waste-food-premise-edit' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Premis', 'route' => 'waste-food-premise'], ['label' => 'Sunting Premis']],
    'waste-food-collection' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Kutipan']],
    'waste-food-collection-new' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Kutipan', 'route' => 'waste-food-collection'], ['label' => 'Rekod Kutipan']],
    'waste-food-collection-daily' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Kutipan', 'route' => 'waste-food-collection'], ['label' => 'Kemasukan Harian']],
    'waste-food-collection-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Kutipan', 'route' => 'waste-food-collection'], ['label' => 'Lihat Kutipan']],
    'waste-food-collection-edit' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Kutipan', 'route' => 'waste-food-collection'], ['label' => 'Sunting Kutipan']],
    'waste-food-receipt' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Penerimaan']],
    'waste-food-receipt-new' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Penerimaan', 'route' => 'waste-food-receipt'], ['label' => 'Rekod Penerimaan']],
    'waste-food-receipt-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Penerimaan', 'route' => 'waste-food-receipt'], ['label' => 'Lihat Penerimaan']],
    'waste-food-receipt-edit' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Penerimaan', 'route' => 'waste-food-receipt'], ['label' => 'Sunting Penerimaan']],
    'waste-food-review' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Semakan']],
    'waste-food-review-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Semakan', 'route' => 'waste-food-review'], ['label' => 'Semak Rekod']],
    'waste-food-composting' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Pengkomposan']],
    'waste-food-composting-new' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Pengkomposan', 'route' => 'waste-food-composting'], ['label' => 'Rekod Pengkomposan']],
    'waste-food-composting-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Pengkomposan', 'route' => 'waste-food-composting'], ['label' => 'Lihat Pengkomposan']],
    'waste-food-composting-edit' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Pengkomposan', 'route' => 'waste-food-composting'], ['label' => 'Sunting Pengkomposan']],
    'waste-food-quality' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Pengkomposan', 'route' => 'waste-food-composting'], ['label' => 'Ujian Kualiti']],
    'waste-food-quality-new' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Pengkomposan', 'route' => 'waste-food-composting'], ['label' => 'Ujian Kualiti', 'route' => 'waste-food-quality'], ['label' => 'Rekod Ujian Kualiti']],
    'waste-food-quality-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Pengkomposan', 'route' => 'waste-food-composting'], ['label' => 'Ujian Kualiti', 'route' => 'waste-food-quality'], ['label' => 'Lihat Ujian Kualiti']],
    'waste-food-quality-edit' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Pengkomposan', 'route' => 'waste-food-composting'], ['label' => 'Ujian Kualiti', 'route' => 'waste-food-quality'], ['label' => 'Sunting Ujian Kualiti']],
    'waste-food-stock' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Stok & Agihan']],
    'waste-food-stock-new' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Stok & Agihan', 'route' => 'waste-food-stock'], ['label' => 'Rekod Jualan / Agihan']],
    'waste-food-stock-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Stok & Agihan', 'route' => 'waste-food-stock'], ['label' => 'Lihat Rekod Stok']],
    'waste-food-stock-edit' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Stok & Agihan', 'route' => 'waste-food-stock'], ['label' => 'Sunting Rekod Stok']],
    'waste-food-request' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Stok & Agihan', 'route' => 'waste-food-stock'], ['label' => 'Permohonan Kompos']],
    'waste-food-request-new' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Stok & Agihan', 'route' => 'waste-food-stock'], ['label' => 'Permohonan Kompos', 'route' => 'waste-food-request'], ['label' => 'Permohonan Baharu']],
    'waste-food-request-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Stok & Agihan', 'route' => 'waste-food-stock'], ['label' => 'Permohonan Kompos', 'route' => 'waste-food-request'], ['label' => 'Lihat Permohonan']],
    'waste-food-request-edit' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Stok & Agihan', 'route' => 'waste-food-stock'], ['label' => 'Permohonan Kompos', 'route' => 'waste-food-request'], ['label' => 'Sunting Permohonan']],
    'waste-food-action' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Semakan', 'route' => 'waste-food-review'], ['label' => 'Maklum Balas Tindakan']],
    'waste-food-reference' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Senarai Rujukan']],
    'waste-food-help' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Bantuan']],
    'waste-recycling-overview' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Ringkasan']],
    'waste-recycling-receipt' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Penerimaan']],
    'waste-recycling-receipt-form' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Penerimaan', 'route' => 'waste-recycling-receipt'], ['label' => 'Borang Penerimaan']],
    'waste-recycling-receipt-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Penerimaan', 'route' => 'waste-recycling-receipt'], ['label' => 'Butiran Penerimaan']],
    'waste-recycling-output' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Output & Jualan']],
    'waste-recycling-output-form' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Output & Jualan', 'route' => 'waste-recycling-output'], ['label' => 'Borang Jualan']],
    'waste-recycling-output-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Output & Jualan', 'route' => 'waste-recycling-output'], ['label' => 'Butiran Jualan']],
    'waste-recycling-compound' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Kompaun']],
    'waste-recycling-compound-form' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Kompaun', 'route' => 'waste-recycling-compound'], ['label' => 'Borang Kompaun']],
    'waste-recycling-compound-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Kompaun', 'route' => 'waste-recycling-compound'], ['label' => 'Butiran Kompaun']],
    'waste-recycling-report' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Laporan & Prestasi']],
    'waste-recycling-analysis' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Analisis']],
    'waste-recycling-waste' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Sisa Bulanan']],
    'waste-recycling-map' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Lokasi Kitar Semula']],
    'waste-recycling-reference' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Kitar Semula', 'route' => null], ['label' => 'Senarai Rujukan']],
    'waste-construction-report' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Laporan Bulanan']],
    'waste-construction-report-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Laporan Bulanan', 'route' => 'waste-construction-report'], ['label' => 'Rekod Bulanan']],
    'waste-construction-report-submit' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Laporan Bulanan', 'route' => 'waste-construction-report'], ['label' => 'Hantar Laporan']],
    'waste-construction-overview' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Ringkasan']],
    'waste-construction-reconciliation' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Rekonsiliasi']],
    'waste-construction-committee' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Laporan Jawatankuasa']],
    'waste-construction-analysis' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Analisis']],
    'waste-construction-reference' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Senarai Rujukan']],
    'waste-construction-help' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Binaan', 'route' => null], ['label' => 'Bantuan']],
    'waste-food-report' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Laporan Bulanan']],
    'waste-food-report-flow' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Makanan', 'route' => null], ['label' => 'Laporan Aliran']],
    'waste-industrial-dashboard' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Industri (PAKSI)', 'route' => null], ['label' => 'Dashboard Utama']],
    'waste-industrial-form' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Industri (PAKSI)', 'route' => 'waste-industrial-dashboard'], ['label' => 'Borang Pelaporan']],
    'waste-industrial-records' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Sisa Industri (PAKSI)', 'route' => 'waste-industrial-dashboard'], ['label' => 'Rekod Laporan']],

    // Pengurusan Sisa > Operasi-Kontraktor
    'waste-contractor-dashboard' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => null], ['label' => 'Dashboard Operasi']],
    'waste-contractor-report' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Operasi']],
    'waste-contractor-report-form' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Operasi', 'route' => 'waste-contractor-report'], ['label' => 'Borang Laporan']],
    'waste-contractor-report-view' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Operasi', 'route' => 'waste-contractor-report'], ['label' => 'Butiran Laporan']],
    'waste-contractor-kpi' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'KPI & Prestasi']],
    'waste-contractor-analysis' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Analisis Pintar']],
    'waste-contractor-reference' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Data Rujukan']],
    'waste-contractor-monthly' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Bulanan JKAKS']],
    'waste-contractor-monthly-contractor' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Bulanan JKAKS', 'route' => 'waste-contractor-monthly'], ['label' => 'Maklumat Kontraktor']],
    'waste-contractor-monthly-performance' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Bulanan JKAKS', 'route' => 'waste-contractor-monthly'], ['label' => 'Prestasi Kontraktor']],
    'waste-contractor-monthly-enforcement' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Bulanan JKAKS', 'route' => 'waste-contractor-monthly'], ['label' => 'Penguatkuasaan & Operasi']],
    'waste-contractor-monthly-statistics' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Bulanan JKAKS', 'route' => 'waste-contractor-monthly'], ['label' => 'Statistik']],
    'waste-contractor-monthly-statistics-form' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Bulanan JKAKS', 'route' => 'waste-contractor-monthly'], ['label' => 'Kemas Kini Statistik']],
    'waste-contractor-monthly-disposal' => [$dashboard, ['label' => 'Pengurusan Sisa', 'route' => null], ['label' => 'Operasi-Kontraktor', 'route' => 'waste-contractor-dashboard'], ['label' => 'Laporan Bulanan JKAKS', 'route' => 'waste-contractor-monthly'], ['label' => 'Laporan Pelupusan']],

    // Pages from the profile menu in the header (src/layout/header.php)
    'notification' => [$dashboard, ['label' => 'Notifikasi']],
    'accounts' => [$dashboard, ['label' => 'Akaun Saya']],

    'system-info' => [$dashboard, ['label' => 'Tetapan Sistem', 'route' => null], ['label' => 'Info Sistem']],
    'system-maintenance' => [$dashboard, ['label' => 'Tetapan Sistem', 'route' => null], ['label' => 'Penyelenggaraan']],
    'meja-dashboard' => [$dashboard, ['label' => 'Meja Bantuan', 'route' => null], ['label' => 'Dashboard']],
    'meja-list' => [$dashboard, ['label' => 'Meja Bantuan', 'route' => null], ['label' => 'Senarai Aduan']],

];
