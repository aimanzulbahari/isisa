<?php
declare(strict_types=1);

/**
 * IndustrialWasteModel: PDO/MySQL database layer for Sisa Industri (PAKSI · MBSA).
 *
 * Aligned with isisa_db.sql conventions:
 * - Reference tables: ref_mbsa_seksyen, ref_paksi_business_type,
 *   ref_paksi_waste_type, ref_paksi_collection_freq, ref_file_type, ref_status
 * - Main tables: paksi_contractor, paksi_contractor_lorry, paksi_industry,
 *   paksi_waste_report, paksi_waste_receipt
 * - Access scoping: $scopeUserId = null for Staff MBSA (Admin/Superadmin),
 *   or currentUserId() for Kontraktor PAKSI (own records only).
 */
final class IndustrialWasteModel
{
    /** @return array<int,string> */
    public static function seksyenList(): array
    {
        try {
            $rows = db()->query(
                'SELECT ref_mbsa_seksyen_description
                 FROM ref_mbsa_seksyen
                 WHERE ref_status_id = 1
                 ORDER BY sort_order ASC'
            )->fetchAll(PDO::FETCH_COLUMN);
            if ($rows !== []) {
                return array_map('strval', $rows);
            }
        } catch (Throwable $e) {
            // Fallback below if reference table has not been seeded yet
        }

        $list = [];
        for ($i = 1; $i <= 36; $i++) {
            $list[] = 'Seksyen ' . $i;
        }
        for ($i = 1; $i <= 20; $i++) {
            $list[] = 'Seksyen U' . $i;
        }
        return $list;
    }

    /** @return array<int,string> */
    public static function jenisPerniagaanList(): array
    {
        try {
            $rows = db()->query(
                'SELECT ref_paksi_business_type_description
                 FROM ref_paksi_business_type
                 WHERE ref_status_id = 1
                 ORDER BY ref_paksi_business_type_code ASC'
            )->fetchAll(PDO::FETCH_COLUMN);
            if ($rows !== []) {
                return array_map('strval', $rows);
            }
        } catch (Throwable $e) {
            // Fallback below
        }

        return [
            '01 - INDUSTRI ELEKTRIK',
            '02 - INDUSTRI PLASTIK',
            '03 - INDUSTRI GETAH',
            '04 - INDUSTRI LOGAM',
            '05 - INDUSTRI BAHAN KIMIA',
            '06 - INDUSTRI MAKANAN',
            '07 - INDUSTRI BENGKEL JENTERA',
            '08 - INDUSTRI KAYU / PAPAN',
            '09 - INDUSTRI KEJURUTERAAN',
            '10 - INDUSTRI MINUMAN',
            '11 - INDUSTRI PEMBUNGKUSAN',
            '12 - TRADING',
            '13 - INDUSTRI FARMASI',
            '14 - INDUSTRI KACA',
            '15 - PAMERAN RUANG PAMERAN',
            '16 - INDUSTRI BARANGAN KULIT',
            '17 - INDUSTRI BARANGAN BAYI',
            '18 - INDUSTRI PEMBINAAN',
            '19 - INDUSTRI TEKSTIL',
            '20 - MEMBUAT BARANGAN KECANTIKAN',
            '21 - INDUSTRI TELEKOMUNIKASI',
            '22 - INDUSTRI PERCETAKAN',
            '23 - INDUSTRI TEMBAKAU',
            '24 - INDUSTRI BAHAN LUSUH',
            '25 - INDUSTRI KENDERAAN',
            '26 - INDUSTRI PERSIAPAN HASIL DAGING',
            '27 - LESEN INDUSTRI KENDERAAN',
            '28 - INDUSTRI MEMBUAT KASUT',
            '29 - INDUSTRI PERABOT',
            '30 - INDUSTRI PENYELIDIKAN',
            '31 - INDUSTRI PENGANGKUTAN / KURIOR',
            '32 - INDUSTRI PERTANIAN / PENTERNAKAN',
            '33 - INDUSTRI KERTAS',
            '34 - INDUSTRI MAKANAN HAIWAN',
            '35 - INDUSTRI KOMPONEN KENDERAAN',
            '36 - INDUSTRI ELEKTRONIK',
            '37 - INDUSTRI PERALATAN RUMAHTANGGA',
            '38 - PERKHIDMATAN TAYAR',
            '39 - INDUSTRI MINYAK / GAS / CECAIR',
            '40 - INDUSTRI KONTRAKTOR',
            '41 - INDUSTRI PERALATAN PERKHEMAHAN',
            '42 - PELBAGAI LESEN INDUSTRI',
            '43 - INDUSTRI PERGUDANGAN / LOGISTIK',
            '44 - INDUSTRI SIMEN / KONKRIT',
            '45 - INDUSTRI KIMPALAN / FABRIKASI',
            '46 - LAIN-LAIN INDUSTRI',
        ];
    }

    /** @return array<int,string> */
    public static function jenisSisaList(): array
    {
        try {
            $rows = db()->query(
                'SELECT ref_paksi_waste_type_description
                 FROM ref_paksi_waste_type
                 WHERE ref_status_id = 1
                 ORDER BY ref_paksi_waste_type_id ASC'
            )->fetchAll(PDO::FETCH_COLUMN);
            if ($rows !== []) {
                return array_map('strval', $rows);
            }
        } catch (Throwable $e) {
            // Fallback below
        }

        return [
            'Kertas & Kadbod',
            'Plastik Industri / Pembungkusan',
            'Logam & Besi Skrap',
            'Kayu & Palet',
            'Kaca',
            'Sisa Makanan & Organik',
            'Sisa Tekstil & Getah',
            'Sisa Pepejal Industri Am',
            'Lain-lain',
        ];
    }

    /** @return array<int,string> */
    public static function kekerapanList(): array
    {
        try {
            $rows = db()->query(
                'SELECT ref_paksi_collection_freq_description
                 FROM ref_paksi_collection_freq
                 WHERE ref_status_id = 1
                 ORDER BY ref_paksi_collection_freq_id ASC'
            )->fetchAll(PDO::FETCH_COLUMN);
            if ($rows !== []) {
                return array_map('strval', $rows);
            }
        } catch (Throwable $e) {
            // Fallback below
        }

        return [
            'Harian',
            '3 Kali Seminggu',
            'Mingguan',
            'Dua Minggu Sekali',
            'Bulanan',
            'Atas Permintaan',
        ];
    }

    /** Resolve reference ID by description text (throws descriptive error if invalid). */
    private static function resolveRefId(string $table, string $idCol, string $descCol, string $value, string $label): int
    {
        $stmt = db()->prepare("SELECT {$idCol} FROM {$table} WHERE {$descCol} = :val LIMIT 1");
        $stmt->execute(['val' => $value]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Nilai {$label} tidak sah: {$value}");
        }
        return (int) $id;
    }

    /** Resolve ref_file_type_id from filename extension (nullable if extension not in ref_file_type). */
    private static function resolveFileTypeId(string $fileName): ?int
    {
        if ($fileName === '') {
            return null;
        }
        $ext = strtoupper(pathinfo($fileName, PATHINFO_EXTENSION));
        if ($ext === 'JPEG') {
            $ext = 'JPG';
        }
        $stmt = db()->prepare('SELECT ref_file_type_id FROM ref_file_type WHERE ref_file_type_code = :code LIMIT 1');
        $stmt->execute(['code' => $ext]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    /** Generate next unique reference number, e.g. PKSI-2026-001. */
    public static function nextRefCode(string $table, string $refCol, string $prefix): string
    {
        $year = date('Y');
        $stmt = db()->prepare("SELECT COUNT(*) FROM {$table} WHERE {$refCol} LIKE :pfx");
        $stmt->execute(['pfx' => "{$prefix}-{$year}-%"]);
        $seq = (int) $stmt->fetchColumn() + 1;

        while (true) {
            $code = sprintf('%s-%s-%03d', $prefix, $year, $seq);
            $chk  = db()->prepare("SELECT 1 FROM {$table} WHERE {$refCol} = :code LIMIT 1");
            $chk->execute(['code' => $code]);
            if (!$chk->fetchColumn()) {
                return $code;
            }
            $seq++;
        }
    }

    /** @return array{contractors:int,industries:int,total_tan:float,reports:int} */
    public static function dashboardStats(?int $scopeUserId): array
    {
        $cond   = $scopeUserId !== null ? ' WHERE ref_status_id = 1 AND created_by = :uid' : ' WHERE ref_status_id = 1';
        $params = $scopeUserId !== null ? ['uid' => $scopeUserId] : [];

        $cStmt = db()->prepare("SELECT COUNT(*) FROM paksi_contractor{$cond}");
        $cStmt->execute($params);

        $iStmt = db()->prepare("SELECT COUNT(*) FROM paksi_industry{$cond}");
        $iStmt->execute($params);

        $rStmt = db()->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(quantity_metric_ton), 0) AS total_tan FROM paksi_waste_report{$cond}");
        $rStmt->execute($params);
        $rRow = $rStmt->fetch() ?: ['cnt' => 0, 'total_tan' => 0];

        return [
            'contractors' => (int) $cStmt->fetchColumn(),
            'industries'  => (int) $iStmt->fetchColumn(),
            'reports'     => (int) $rRow['cnt'],
            'total_tan'   => (float) $rRow['total_tan'],
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function listContractors(?int $scopeUserId, string $sort = 'seksyen-asc'): array
    {
        $where  = ' WHERE c.ref_status_id = 1';
        $params = [];
        if ($scopeUserId !== null) {
            $where .= ' AND c.created_by = :uid';
            $params['uid'] = $scopeUserId;
        }

        $order = match ($sort) {
            'seksyen-desc' => 'sk.sort_order DESC, c.paksi_contractor_id DESC',
            'latest'       => 'c.paksi_contractor_id DESC',
            default        => 'sk.sort_order ASC, c.paksi_contractor_id DESC',
        };

        $stmt = db()->prepare(
            "SELECT c.paksi_contractor_id AS id,
                    c.contractor_reference_no AS ref_code,
                    c.contractor_name AS nama_kontraktor,
                    c.contractor_address AS alamat,
                    sk.ref_mbsa_seksyen_description AS seksyen,
                    c.paksi_appointment_date AS tarikh_lantikan_paksi,
                    COALESCE(c.certificate_file_name, '') AS sijil_nama,
                    COALESCE(c.certificate_file_path, '') AS sijil_path,
                    c.file_registration_no AS no_pendaftaran_fail,
                    c.industrial_license_no AS no_lesen_industri,
                    c.waste_disposal_license_no AS no_lesen_buang_sampah,
                    c.ssm_no AS no_ssm,
                    c.total_lorry AS bil_lori,
                    c.total_factory AS bil_kilang,
                    c.reporting_officer_name AS nama_pegawai,
                    c.reporting_officer_phone AS no_telefon_pegawai,
                    c.created_by, c.created_at
             FROM paksi_contractor c
             JOIN ref_mbsa_seksyen sk ON sk.ref_mbsa_seksyen_id = c.ref_mbsa_seksyen_id
             {$where}
             ORDER BY {$order}"
        );
        $stmt->execute($params);
        return self::attachLorryPlates($stmt->fetchAll());
    }

    /** @return array<string,mixed>|null */
    public static function findContractor(int $id, ?int $scopeUserId): ?array
    {
        $sql = "SELECT c.paksi_contractor_id AS id,
                       c.contractor_reference_no AS ref_code,
                       c.contractor_name AS nama_kontraktor,
                       c.contractor_address AS alamat,
                       sk.ref_mbsa_seksyen_description AS seksyen,
                       c.paksi_appointment_date AS tarikh_lantikan_paksi,
                       COALESCE(c.certificate_file_name, '') AS sijil_nama,
                       COALESCE(c.certificate_file_path, '') AS sijil_path,
                       c.file_registration_no AS no_pendaftaran_fail,
                       c.industrial_license_no AS no_lesen_industri,
                       c.waste_disposal_license_no AS no_lesen_buang_sampah,
                       c.ssm_no AS no_ssm,
                       c.total_lorry AS bil_lori,
                       c.total_factory AS bil_kilang,
                       c.reporting_officer_name AS nama_pegawai,
                       c.reporting_officer_phone AS no_telefon_pegawai,
                       c.created_by
                FROM paksi_contractor c
                JOIN ref_mbsa_seksyen sk ON sk.ref_mbsa_seksyen_id = c.ref_mbsa_seksyen_id
                WHERE c.paksi_contractor_id = :id AND c.ref_status_id = 1";
        $params = ['id' => $id];
        if ($scopeUserId !== null) {
            $sql .= ' AND c.created_by = :uid';
            $params['uid'] = $scopeUserId;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return self::attachLorryPlates([$row])[0] ?? null;
    }

    /**
     * Attach lorry plates from paksi_contractor_lorry.
     *
     * @param array<int,array<string,mixed>> $contractors
     * @return array<int,array<string,mixed>>
     */
    private static function attachLorryPlates(array $contractors): array
    {
        if ($contractors === []) {
            return [];
        }
        $ids = array_map(static fn (array $c): int => (int) $c['id'], $contractors);
        $in  = implode(',', array_fill(0, count($ids), '?'));

        $stmt = db()->prepare(
            "SELECT paksi_contractor_id, lorry_plate_no
             FROM paksi_contractor_lorry
             WHERE paksi_contractor_id IN ({$in}) AND ref_status_id = 1
             ORDER BY paksi_contractor_lorry_id ASC"
        );
        $stmt->execute($ids);
        $grouped = [];
        foreach ($stmt->fetchAll() as $l) {
            $grouped[(int) $l['paksi_contractor_id']][] = (string) $l['lorry_plate_no'];
        }
        foreach ($contractors as &$c) {
            $c['no_plat_lori'] = $grouped[(int) $c['id']] ?? [];
        }
        return $contractors;
    }

    /** @return array<int,array<string,mixed>> */
    public static function listIndustries(?int $scopeUserId, string $sort = 'seksyen-asc'): array
    {
        $where  = ' WHERE i.ref_status_id = 1';
        $params = [];
        if ($scopeUserId !== null) {
            $where .= ' AND i.created_by = :uid';
            $params['uid'] = $scopeUserId;
        }

        $order = match ($sort) {
            'seksyen-desc' => 'sk.sort_order DESC, i.paksi_industry_id DESC',
            'latest'       => 'i.paksi_industry_id DESC',
            default        => 'sk.sort_order ASC, i.paksi_industry_id DESC',
        };

        $stmt = db()->prepare(
            "SELECT i.paksi_industry_id AS id,
                    i.industry_reference_no AS ref_code,
                    i.paksi_contractor_id AS contractor_id,
                    i.industry_name AS nama_industri,
                    i.industry_address AS alamat,
                    sk.ref_mbsa_seksyen_description AS seksyen,
                    i.reporting_date AS tarikh_pelaporan,
                    bt.ref_paksi_business_type_description AS jenis_perniagaan,
                    c.contractor_name AS nama_kontraktor
             FROM paksi_industry i
             JOIN paksi_contractor c ON c.paksi_contractor_id = i.paksi_contractor_id
             JOIN ref_mbsa_seksyen sk ON sk.ref_mbsa_seksyen_id = i.ref_mbsa_seksyen_id
             JOIN ref_paksi_business_type bt ON bt.ref_paksi_business_type_id = i.ref_paksi_business_type_id
             {$where}
             ORDER BY {$order}"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function findIndustry(int $id, ?int $scopeUserId): ?array
    {
        $sql = "SELECT i.paksi_industry_id AS id,
                       i.industry_reference_no AS ref_code,
                       i.paksi_contractor_id AS contractor_id,
                       i.industry_name AS nama_industri,
                       i.industry_address AS alamat,
                       sk.ref_mbsa_seksyen_description AS seksyen,
                       i.reporting_date AS tarikh_pelaporan,
                       bt.ref_paksi_business_type_description AS jenis_perniagaan
                FROM paksi_industry i
                JOIN ref_mbsa_seksyen sk ON sk.ref_mbsa_seksyen_id = i.ref_mbsa_seksyen_id
                JOIN ref_paksi_business_type bt ON bt.ref_paksi_business_type_id = i.ref_paksi_business_type_id
                WHERE i.paksi_industry_id = :id AND i.ref_status_id = 1";
        $params = ['id' => $id];
        if ($scopeUserId !== null) {
            $sql .= ' AND i.created_by = :uid';
            $params['uid'] = $scopeUserId;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Base SELECT + JOIN clause for paksi_waste_report. */
    private static function reportSelectSql(): string
    {
        return "SELECT r.paksi_waste_report_id AS id,
                       r.report_reference_no AS ref_code,
                       r.paksi_contractor_id AS contractor_id,
                       r.paksi_industry_id AS industry_id,
                       sk.ref_mbsa_seksyen_description AS seksyen,
                       r.report_date AS tarikh_laporan,
                       wt.ref_paksi_waste_type_description AS jenis_sisa,
                       COALESCE(r.waste_type_other, '') AS jenis_sisa_lain,
                       r.quantity_metric_ton AS kuantiti_tan,
                       cf.ref_paksi_collection_freq_description AS kekerapan_kutipan,
                       r.disposal_site_name AS nama_tapak_pelupusan,
                       r.disposal_site_address AS alamat_tapak_pelupusan,
                       COALESCE(r.remarks, '') AS catatan,
                       c.contractor_name AS nama_kontraktor,
                       c.ssm_no AS no_ssm,
                       c.industrial_license_no AS no_lesen_industri,
                       c.waste_disposal_license_no AS no_lesen_buang_sampah,
                       c.reporting_officer_name AS nama_pegawai,
                       c.reporting_officer_phone AS no_telefon_pegawai,
                       i.industry_name AS nama_industri,
                       i.industry_address AS alamat_industri,
                       bt.ref_paksi_business_type_description AS jenis_perniagaan
                FROM paksi_waste_report r
                JOIN paksi_contractor c          ON c.paksi_contractor_id = r.paksi_contractor_id
                JOIN paksi_industry i            ON i.paksi_industry_id = r.paksi_industry_id
                JOIN ref_mbsa_seksyen sk         ON sk.ref_mbsa_seksyen_id = r.ref_mbsa_seksyen_id
                JOIN ref_paksi_business_type bt  ON bt.ref_paksi_business_type_id = i.ref_paksi_business_type_id
                JOIN ref_paksi_waste_type wt     ON wt.ref_paksi_waste_type_id = r.ref_paksi_waste_type_id
                JOIN ref_paksi_collection_freq cf ON cf.ref_paksi_collection_freq_id = r.ref_paksi_collection_freq_id";
    }

    /** @return array<int,array<string,mixed>> */
    public static function listReports(
        ?int $scopeUserId,
        string $q = '',
        string $seksyen = '',
        string $sort = 'seksyen-asc',
        ?int $limit = null,
        int $offset = 0
    ): array {
        [$where, $params] = self::reportWhere($scopeUserId, $q, $seksyen);

        $order = match ($sort) {
            'seksyen-desc'          => 'sk.sort_order DESC, r.paksi_waste_report_id DESC',
            'tarikh-desc', 'latest' => 'r.report_date DESC, r.paksi_waste_report_id DESC',
            'kuantiti-desc'         => 'r.quantity_metric_ton DESC, r.paksi_waste_report_id DESC',
            default                 => 'sk.sort_order ASC, r.paksi_waste_report_id DESC',
        };

        $sql = self::reportSelectSql() . " {$where} ORDER BY {$order}";
        if ($limit !== null) {
            $sql .= ' LIMIT :lim OFFSET :off';
        }

        $stmt = db()->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        if ($limit !== null) {
            $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue('off', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();
        return self::attachReceipts($stmt->fetchAll());
    }

    public static function countReports(?int $scopeUserId, string $q = '', string $seksyen = ''): int
    {
        [$where, $params] = self::reportWhere($scopeUserId, $q, $seksyen);
        $stmt = db()->prepare(
            "SELECT COUNT(*)
             FROM paksi_waste_report r
             JOIN paksi_contractor c          ON c.paksi_contractor_id = r.paksi_contractor_id
             JOIN paksi_industry i            ON i.paksi_industry_id = r.paksi_industry_id
             JOIN ref_mbsa_seksyen sk         ON sk.ref_mbsa_seksyen_id = r.ref_mbsa_seksyen_id
             JOIN ref_paksi_waste_type wt     ON wt.ref_paksi_waste_type_id = r.ref_paksi_waste_type_id
             {$where}"
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** @return array{0:string,1:array<string,mixed>} */
    private static function reportWhere(?int $scopeUserId, string $q, string $seksyen): array
    {
        $sql    = ' WHERE r.ref_status_id = 1';
        $params = [];

        if ($scopeUserId !== null) {
            $sql .= ' AND r.created_by = :uid';
            $params['uid'] = $scopeUserId;
        }
        if ($seksyen !== '') {
            $sql .= ' AND sk.ref_mbsa_seksyen_description = :seksyen';
            $params['seksyen'] = $seksyen;
        }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $sql .= ' AND (r.report_reference_no LIKE :q1 OR i.industry_name LIKE :q2 OR c.contractor_name LIKE :q3
                           OR wt.ref_paksi_waste_type_description LIKE :q4 OR r.waste_type_other LIKE :q5
                           OR r.disposal_site_name LIKE :q6
                           OR EXISTS (SELECT 1 FROM paksi_waste_receipt rc
                                      WHERE rc.paksi_waste_report_id = r.paksi_waste_report_id
                                        AND rc.receipt_no LIKE :q7))';
            for ($n = 1; $n <= 7; $n++) {
                $params['q' . $n] = $like;
            }
        }
        return [$sql, $params];
    }

    /** @return array<string,mixed>|null */
    public static function findReport(int $id, ?int $scopeUserId): ?array
    {
        $sql    = self::reportSelectSql() . ' WHERE r.paksi_waste_report_id = :id AND r.ref_status_id = 1';
        $params = ['id' => $id];
        if ($scopeUserId !== null) {
            $sql .= ' AND r.created_by = :uid';
            $params['uid'] = $scopeUserId;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return self::attachReceipts([$row])[0] ?? null;
    }

    /**
     * Fetch multiple reports by IDs (for Staff MBSA multi-receipt PDF download).
     *
     * @param array<int,int> $ids
     * @return array<int,array<string,mixed>>
     */
    public static function findReportsByIds(array $ids, ?int $scopeUserId): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $v): bool => $v > 0)));
        if ($clean === []) {
            return [];
        }

        $placeholders = [];
        $params       = [];
        foreach ($clean as $idx => $val) {
            $key            = 'id_' . $idx;
            $placeholders[] = ':' . $key;
            $params[$key]   = $val;
        }

        $sql = self::reportSelectSql()
            . ' WHERE r.paksi_waste_report_id IN (' . implode(',', $placeholders) . ') AND r.ref_status_id = 1';

        if ($scopeUserId !== null) {
            $sql .= ' AND r.created_by = :uid';
            $params['uid'] = $scopeUserId;
        }
        $sql .= ' ORDER BY sk.sort_order ASC, r.paksi_waste_report_id DESC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return self::attachReceipts($stmt->fetchAll());
    }

    /**
     * Attach child rows from paksi_waste_receipt.
     *
     * @param array<int,array<string,mixed>> $reports
     * @return array<int,array<string,mixed>>
     */
    private static function attachReceipts(array $reports): array
    {
        if ($reports === []) {
            return [];
        }
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $reports);
        $in  = implode(',', array_fill(0, count($ids), '?'));

        $stmt = db()->prepare(
            "SELECT paksi_waste_receipt_id AS id,
                    paksi_waste_report_id AS report_id,
                    receipt_no AS no_resit,
                    receipt_date AS tarikh_resit,
                    COALESCE(attachment_file_name, '') AS file_nama,
                    COALESCE(attachment_file_path, '') AS file_path
             FROM paksi_waste_receipt
             WHERE paksi_waste_report_id IN ({$in}) AND ref_status_id = 1
             ORDER BY paksi_waste_receipt_id ASC"
        );
        $stmt->execute($ids);
        $grouped = [];
        foreach ($stmt->fetchAll() as $rc) {
            $grouped[(int) $rc['report_id']][] = $rc;
        }
        foreach ($reports as &$rep) {
            $rep['receipts'] = $grouped[(int) $rep['id']] ?? [];
        }
        return $reports;
    }

    /**
     * Atomically save/update Contractor (+ Lorries) + Industry + Waste Report + Receipts.
     *
     * @param array<string,mixed> $contractorData
     * @param array<string,mixed> $industryData
     * @param array<string,mixed> $reportData
     * @param array<int,array{no_resit:string,tarikh_resit:string,file_nama:string,file_path:string}> $receipts
     * @return array{report_id:int,ref_code:string}
     */
    public static function saveUnifiedReport(
        array $contractorData,
        array $industryData,
        array $reportData,
        array $receipts,
        int $userId,
        ?int $scopeUserId
    ): array {
        $pdo = db();

        // Resolve all reference IDs against ref_* tables
        $cSeksyenId   = self::resolveRefId('ref_mbsa_seksyen', 'ref_mbsa_seksyen_id', 'ref_mbsa_seksyen_description', (string) $contractorData['seksyen'], 'Seksyen Kontraktor');
        $iSeksyenId   = self::resolveRefId('ref_mbsa_seksyen', 'ref_mbsa_seksyen_id', 'ref_mbsa_seksyen_description', (string) $industryData['seksyen'], 'Seksyen Industri');
        $businessId   = self::resolveRefId('ref_paksi_business_type', 'ref_paksi_business_type_id', 'ref_paksi_business_type_description', (string) $industryData['jenis_perniagaan'], 'Jenis Perniagaan');
        $wasteTypeId  = self::resolveRefId('ref_paksi_waste_type', 'ref_paksi_waste_type_id', 'ref_paksi_waste_type_description', (string) $reportData['jenis_sisa'], 'Jenis Sisa');
        $freqId       = self::resolveRefId('ref_paksi_collection_freq', 'ref_paksi_collection_freq_id', 'ref_paksi_collection_freq_description', (string) $reportData['kekerapan_kutipan'], 'Kekerapan Kutipan');
        $sijilTypeId  = self::resolveFileTypeId((string) ($contractorData['sijil_nama'] ?? ''));

        $pdo->beginTransaction();

        try {
            // 1. Upsert Contractor
            $contractorId = (int) ($contractorData['id'] ?? 0);
            if ($contractorId > 0 && self::findContractor($contractorId, $scopeUserId) !== null) {
                $stmt = $pdo->prepare(
                    'UPDATE paksi_contractor
                     SET contractor_name = :nama,
                         contractor_address = :alamat,
                         ref_mbsa_seksyen_id = :seksyen_id,
                         paksi_appointment_date = :tarikh,
                         certificate_file_name = :sijil_nama,
                         certificate_file_path = :sijil_path,
                         ref_file_type_id = :ft_id,
                         file_registration_no = :no_fail,
                         industrial_license_no = :no_li,
                         waste_disposal_license_no = :no_lbs,
                         ssm_no = :no_ssm,
                         total_lorry = :bil_lori,
                         total_factory = :bil_kilang,
                         reporting_officer_name = :pegawai,
                         reporting_officer_phone = :tel,
                         updated_by = :uid
                     WHERE paksi_contractor_id = :id'
                );
                $stmt->execute([
                    'nama'       => $contractorData['nama_kontraktor'],
                    'alamat'     => $contractorData['alamat'],
                    'seksyen_id' => $cSeksyenId,
                    'tarikh'     => $contractorData['tarikh_lantikan_paksi'],
                    'sijil_nama' => $contractorData['sijil_nama'] ?: null,
                    'sijil_path' => $contractorData['sijil_path'] ?: null,
                    'ft_id'      => $sijilTypeId,
                    'no_fail'    => $contractorData['no_pendaftaran_fail'],
                    'no_li'      => $contractorData['no_lesen_industri'],
                    'no_lbs'     => $contractorData['no_lesen_buang_sampah'],
                    'no_ssm'     => $contractorData['no_ssm'],
                    'bil_lori'   => $contractorData['bil_lori'],
                    'bil_kilang' => $contractorData['bil_kilang'],
                    'pegawai'    => $contractorData['nama_pegawai'],
                    'tel'        => $contractorData['no_telefon_pegawai'],
                    'uid'        => $userId,
                    'id'         => $contractorId,
                ]);
                $pdo->prepare('DELETE FROM paksi_contractor_lorry WHERE paksi_contractor_id = :cid')->execute(['cid' => $contractorId]);
            } else {
                $cRef = self::nextRefCode('paksi_contractor', 'contractor_reference_no', 'PKSI');
                $stmt = $pdo->prepare(
                    'INSERT INTO paksi_contractor
                     (contractor_reference_no, contractor_name, contractor_address, ref_mbsa_seksyen_id,
                      paksi_appointment_date, certificate_file_name, certificate_file_path, ref_file_type_id,
                      file_registration_no, industrial_license_no, waste_disposal_license_no, ssm_no,
                      total_lorry, total_factory, reporting_officer_name, reporting_officer_phone,
                      created_by, updated_by, ref_status_id)
                     VALUES
                     (:ref, :nama, :alamat, :seksyen_id,
                      :tarikh, :sijil_nama, :sijil_path, :ft_id,
                      :no_fail, :no_li, :no_lbs, :no_ssm,
                      :bil_lori, :bil_kilang, :pegawai, :tel,
                      :uid, :uid2, 1)'
                );
                $stmt->execute([
                    'ref'        => $cRef,
                    'nama'       => $contractorData['nama_kontraktor'],
                    'alamat'     => $contractorData['alamat'],
                    'seksyen_id' => $cSeksyenId,
                    'tarikh'     => $contractorData['tarikh_lantikan_paksi'],
                    'sijil_nama' => $contractorData['sijil_nama'] ?: null,
                    'sijil_path' => $contractorData['sijil_path'] ?: null,
                    'ft_id'      => $sijilTypeId,
                    'no_fail'    => $contractorData['no_pendaftaran_fail'],
                    'no_li'      => $contractorData['no_lesen_industri'],
                    'no_lbs'     => $contractorData['no_lesen_buang_sampah'],
                    'no_ssm'     => $contractorData['no_ssm'],
                    'bil_lori'   => $contractorData['bil_lori'],
                    'bil_kilang' => $contractorData['bil_kilang'],
                    'pegawai'    => $contractorData['nama_pegawai'],
                    'tel'        => $contractorData['no_telefon_pegawai'],
                    'uid'        => $userId,
                    'uid2'       => $userId,
                ]);
                $contractorId = (int) $pdo->lastInsertId();
            }

            // 1b. Insert Contractor Lorry Plates
            $lStmt = $pdo->prepare(
                'INSERT INTO paksi_contractor_lorry (paksi_contractor_id, lorry_plate_no, created_by, updated_by, ref_status_id)
                 VALUES (:cid, :plate, :uid, :uid2, 1)'
            );
            foreach ($contractorData['no_plat_lori'] as $plate) {
                $lStmt->execute([
                    'cid'   => $contractorId,
                    'plate' => $plate,
                    'uid'   => $userId,
                    'uid2'  => $userId,
                ]);
            }

            // 2. Upsert Industry
            $industryId = (int) ($industryData['id'] ?? 0);
            if ($industryId > 0 && self::findIndustry($industryId, $scopeUserId) !== null) {
                $stmt = $pdo->prepare(
                    'UPDATE paksi_industry
                     SET paksi_contractor_id = :cid,
                         industry_name = :nama,
                         industry_address = :alamat,
                         ref_mbsa_seksyen_id = :seksyen_id,
                         reporting_date = :tarikh,
                         ref_paksi_business_type_id = :bt_id,
                         updated_by = :uid
                     WHERE paksi_industry_id = :id'
                );
                $stmt->execute([
                    'cid'        => $contractorId,
                    'nama'       => $industryData['nama_industri'],
                    'alamat'     => $industryData['alamat'],
                    'seksyen_id' => $iSeksyenId,
                    'tarikh'     => $industryData['tarikh_pelaporan'],
                    'bt_id'      => $businessId,
                    'uid'        => $userId,
                    'id'         => $industryId,
                ]);
            } else {
                $iRef = self::nextRefCode('paksi_industry', 'industry_reference_no', 'IND');
                $stmt = $pdo->prepare(
                    'INSERT INTO paksi_industry
                     (industry_reference_no, paksi_contractor_id, industry_name, industry_address,
                      ref_mbsa_seksyen_id, reporting_date, ref_paksi_business_type_id,
                      created_by, updated_by, ref_status_id)
                     VALUES
                     (:ref, :cid, :nama, :alamat, :seksyen_id, :tarikh, :bt_id, :uid, :uid2, 1)'
                );
                $stmt->execute([
                    'ref'        => $iRef,
                    'cid'        => $contractorId,
                    'nama'       => $industryData['nama_industri'],
                    'alamat'     => $industryData['alamat'],
                    'seksyen_id' => $iSeksyenId,
                    'tarikh'     => $industryData['tarikh_pelaporan'],
                    'bt_id'      => $businessId,
                    'uid'        => $userId,
                    'uid2'       => $userId,
                ]);
                $industryId = (int) $pdo->lastInsertId();
            }

            // 3. Upsert Waste Report
            $reportId = (int) ($reportData['id'] ?? 0);
            $existing = $reportId > 0 ? self::findReport($reportId, $scopeUserId) : null;

            if ($existing !== null) {
                $refCode = (string) $existing['ref_code'];
                $stmt = $pdo->prepare(
                    'UPDATE paksi_waste_report
                     SET paksi_contractor_id = :cid,
                         paksi_industry_id = :iid,
                         ref_mbsa_seksyen_id = :seksyen_id,
                         report_date = :tarikh,
                         ref_paksi_waste_type_id = :wt_id,
                         waste_type_other = :jenis_lain,
                         quantity_metric_ton = :qty,
                         ref_paksi_collection_freq_id = :freq_id,
                         disposal_site_name = :tapak_nama,
                         disposal_site_address = :tapak_alamat,
                         remarks = :catatan,
                         updated_by = :uid
                     WHERE paksi_waste_report_id = :id'
                );
                $stmt->execute([
                    'cid'          => $contractorId,
                    'iid'          => $industryId,
                    'seksyen_id'   => $iSeksyenId,
                    'tarikh'       => $industryData['tarikh_pelaporan'],
                    'wt_id'        => $wasteTypeId,
                    'jenis_lain'   => $reportData['jenis_sisa_lain'] ?: null,
                    'qty'          => $reportData['kuantiti_tan'],
                    'freq_id'      => $freqId,
                    'tapak_nama'   => $reportData['nama_tapak_pelupusan'],
                    'tapak_alamat' => $reportData['alamat_tapak_pelupusan'],
                    'catatan'      => $reportData['catatan'] ?: null,
                    'uid'          => $userId,
                    'id'           => $reportId,
                ]);
                $pdo->prepare('DELETE FROM paksi_waste_receipt WHERE paksi_waste_report_id = :rid')->execute(['rid' => $reportId]);
            } else {
                $refCode = self::nextRefCode('paksi_waste_report', 'report_reference_no', 'SISA');
                $stmt = $pdo->prepare(
                    'INSERT INTO paksi_waste_report
                     (report_reference_no, paksi_contractor_id, paksi_industry_id, ref_mbsa_seksyen_id,
                      report_date, ref_paksi_waste_type_id, waste_type_other, quantity_metric_ton,
                      ref_paksi_collection_freq_id, disposal_site_name, disposal_site_address, remarks,
                      created_by, updated_by, ref_status_id)
                     VALUES
                     (:ref, :cid, :iid, :seksyen_id,
                      :tarikh, :wt_id, :jenis_lain, :qty,
                      :freq_id, :tapak_nama, :tapak_alamat, :catatan,
                      :uid, :uid2, 1)'
                );
                $stmt->execute([
                    'ref'          => $refCode,
                    'cid'          => $contractorId,
                    'iid'          => $industryId,
                    'seksyen_id'   => $iSeksyenId,
                    'tarikh'       => $industryData['tarikh_pelaporan'],
                    'wt_id'        => $wasteTypeId,
                    'jenis_lain'   => $reportData['jenis_sisa_lain'] ?: null,
                    'qty'          => $reportData['kuantiti_tan'],
                    'freq_id'      => $freqId,
                    'tapak_nama'   => $reportData['nama_tapak_pelupusan'],
                    'tapak_alamat' => $reportData['alamat_tapak_pelupusan'],
                    'catatan'      => $reportData['catatan'] ?: null,
                    'uid'          => $userId,
                    'uid2'         => $userId,
                ]);
                $reportId = (int) $pdo->lastInsertId();
            }

            // 4. Insert Receipts
            $rcStmt = $pdo->prepare(
                'INSERT INTO paksi_waste_receipt
                 (paksi_waste_report_id, receipt_no, receipt_date, attachment_file_name,
                  attachment_file_path, ref_file_type_id, created_by, updated_by, ref_status_id)
                 VALUES
                 (:rid, :no_resit, :tarikh, :fnama, :fpath, :ft_id, :uid, :uid2, 1)'
            );
            foreach ($receipts as $rc) {
                $rcStmt->execute([
                    'rid'      => $reportId,
                    'no_resit' => $rc['no_resit'],
                    'tarikh'   => $rc['tarikh_resit'],
                    'fnama'    => $rc['file_nama'] ?: null,
                    'fpath'    => $rc['file_path'] ?: null,
                    'ft_id'    => self::resolveFileTypeId((string) ($rc['file_nama'] ?? '')),
                    'uid'      => $userId,
                    'uid2'     => $userId,
                ]);
            }

            $pdo->commit();
            return ['report_id' => $reportId, 'ref_code' => $refCode];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function deleteReport(int $id, ?int $scopeUserId): bool
    {
        $sql    = 'DELETE FROM paksi_waste_report WHERE paksi_waste_report_id = :id';
        $params = ['id' => $id];
        if ($scopeUserId !== null) {
            $sql .= ' AND created_by = :uid';
            $params['uid'] = $scopeUserId;
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    /** Find attachment metadata safely (checks ownership for non-admin). */
    public static function findAttachment(string $type, int $id, ?int $scopeUserId): ?array
    {
        if ($type === 'sijil') {
            $c = self::findContractor($id, $scopeUserId);
            if (!$c || empty($c['sijil_path'])) {
                return null;
            }
            return ['name' => (string) $c['sijil_nama'], 'path' => (string) $c['sijil_path']];
        }

        if ($type === 'receipt') {
            $sql = 'SELECT rc.attachment_file_name AS file_nama, rc.attachment_file_path AS file_path
                    FROM paksi_waste_receipt rc
                    JOIN paksi_waste_report r ON r.paksi_waste_report_id = rc.paksi_waste_report_id
                    WHERE rc.paksi_waste_receipt_id = :id AND rc.ref_status_id = 1';
            $params = ['id' => $id];
            if ($scopeUserId !== null) {
                $sql .= ' AND r.created_by = :uid';
                $params['uid'] = $scopeUserId;
            }
            $stmt = db()->prepare($sql . ' LIMIT 1');
            $stmt->execute($params);
            $row = $stmt->fetch();
            if (!$row || empty($row['file_path'])) {
                return null;
            }
            return ['name' => (string) $row['file_nama'], 'path' => (string) $row['file_path']];
        }

        return null;
    }
}
