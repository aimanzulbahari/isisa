<?php
declare(strict_types=1);

/**
 * WasteController: logik "Sisa Bulanan" (Waste.php), Pegawai JKAKS sahaja.
 *
 * Jumlah sisa pepejal ke tapak pelupusan sebulan (tan), untuk mengira Kadar Kitar Semula:
 * KKS = kitar semula ÷ (kitar semula + sisa ke pelupusan) × 100.
 * POST: simpan (ganti jika bulan sudah ada) atau padam satu bulan.
 */

require_once dirname(__DIR__) . '/KsData.php';

if (!function_exists('handleKsWaste')) {
    /** @return array<string,mixed> */
    function handleKsWaste(): array
    {
        $self = routeUrl('waste-recycling-waste');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['ks_try'])) {
            ksHandleTry($self);
        }
        ksRequire('ADMIN');
        $db = db();
        $edit = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['edit'] ?? '')) ? (string) $_GET['edit'] : '';
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $month = (string) ($_POST['bulan'] ?? '');
            if (isset($_POST['padam']) && preg_match('/^\d{4}-\d{2}$/', $month)) {
                $db->prepare('DELETE FROM ks_sisa_bulanan WHERE bulan = :b')->execute(['b' => $month]);
                audit('DELETED', 'ks_sisa_bulanan', (int) str_replace('-', '', $month), ['bulan' => $month], null);
                setFlash('success', 'Data sisa ' . ksMonth($month, true) . ' dipadam.');
                redirect($self, 303);
            }
            $tan = ksNumber($_POST['sisa_tan'] ?? '');
            $source = mb_substr(trim((string) ($_POST['sumber'] ?? '')), 0, 150);
            if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
                $errors['bulan'] = 'Pilih bulan.';
            } elseif ($month > date('Y-m')) {
                $errors['bulan'] = 'Bulan tidak boleh melebihi bulan semasa.';
            }
            if ($tan === null) {
                $errors['sisa_tan'] = 'Jumlah sisa wajib diisi.';
            } elseif ($tan <= 0) {
                $errors['sisa_tan'] = 'Jumlah mesti lebih daripada 0.';
            } elseif ($tan > 1000000) {
                $errors['sisa_tan'] = 'Jumlah melebihi had munasabah (1,000,000 tan sebulan).';
            }
            if ($errors === []) {
                $old = $db->prepare('SELECT sisa_tan, sumber FROM ks_sisa_bulanan WHERE bulan = :b');
                $old->execute(['b' => $month]);
                $old = $old->fetch() ?: null;
                $db->prepare('INSERT INTO ks_sisa_bulanan (bulan, sisa_tan, sumber, dikemaskini_oleh) VALUES (:b, :t, :s, :u)
                    ON DUPLICATE KEY UPDATE sisa_tan = VALUES(sisa_tan), sumber = VALUES(sumber), dikemaskini_oleh = VALUES(dikemaskini_oleh)')
                    ->execute(['b' => $month, 't' => round((float) $tan, 2), 's' => $source ?: null, 'u' => currentUserId()]);
                audit($old ? 'UPDATED' : 'CREATED', 'ks_sisa_bulanan', (int) str_replace('-', '', $month), $old, ['sisa_tan' => round((float) $tan, 2), 'sumber' => $source ?: null]);
                setFlash('success', 'Sisa ' . ksMonth($month, true) . ' disimpan' . ($old ? ' (menggantikan nilai lama)' : '') . '. KKS bulan ini kini dikira dalam laporan.');
                redirect($self, 303);
            }
            $edit = $month;
        }

        $data = [];
        foreach ($db->query('SELECT s.*, u.fullname FROM ks_sisa_bulanan s LEFT JOIN users u ON u.users_id = s.dikemaskini_oleh ORDER BY s.bulan DESC') as $r) {
            $data[$r['bulan']] = $r;
        }
        $months = [];
        for ($d = new DateTime('first day of this month'), $i = 0; $i < 12; $i++, $d->modify('-1 month')) {
            $months[] = $d->format('Y-m');
        }
        $months = array_unique(array_merge($months, array_keys($data)));
        rsort($months);
        $st = $db->prepare("SELECT DATE_FORMAT(t.tarikh, '%Y-%m') ym, SUM(i.berat_diterima_kg) kg FROM ks_penerimaan t
            JOIN ks_penerimaan_item i ON i.penerimaan_id = t.penerimaan_id WHERE t.status = 'Disahkan' AND t.tarikh >= :d GROUP BY ym");
        $st->execute(['d' => end($months) . '-01']);
        $recycled = $st->fetchAll(PDO::FETCH_KEY_PAIR);

        $form = ['bulan' => $edit ?: date('Y-m', strtotime('first day of last month')), 'sisa_tan' => '', 'sumber' => ''];
        if (isset($data[$form['bulan']])) {
            $form = array_merge($form, array_intersect_key($data[$form['bulan']], $form));
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $form = array_merge($form, array_map('strval', array_intersect_key($_POST, $form)));
        }

        return [
            'data'     => $data,
            'months'   => $months,
            'recycled' => $recycled,
            'form'     => $form,
            'errors'   => $errors,
            'flash'    => pullFlash(),
        ];
    }
}
