-- DATA CONTOH modul Sisa Binaan (untuk demo dan ujian sahaja, JANGAN import ke server sebenar).
-- Dijana oleh D:\MySISA\db-sisa-binaan\jana-data-contoh.php daripada data contoh halaman modul.
-- Rekaan: laporan bulanan MRF Januari hingga Oktober 2026 dan kontraktor panel P01 hingga P09.
-- Hanya MBSA, nama kawasan dan nama MRF yang sebenar; angka dan nama syarikat lain ialah rekaan.
-- Jalankan selepas main-db/jadual_dikongsi.sql, reference/cw_rujukan.sql dan main-db/cw_sisa_binaan.sql.
-- Pegawai dan McSynergy dalam rekod contoh tidak dinamakan (*_by dan users_id NULL).
SET NAMES utf8mb4;

-- Kontraktor panel MBSA (rekaan; senarai sebenar dimasukkan di Senarai Rujukan)
INSERT IGNORE INTO `ref_cw_panel_contractor` (`panel_code`, `panel_name`, `panel_is_active`, `created_by`, `ref_status_id`) VALUES
  ('P01', 'Angsana Sisa Trading', 1, 1, 1),
  ('P02', 'Bayu Murni Enterprise', 1, 1, 1),
  ('P03', 'Cempaka Logistik Sdn Bhd', 1, 1, 1),
  ('P04', 'Delima Waste Services', 1, 1, 1),
  ('P05', 'Embun Jaya Enterprise', 1, 1, 1),
  ('P06', 'Fajar Bersih Transport & Trading', 1, 1, 1),
  ('P07', 'Gemilang Hijau Resources', 1, 1, 1),
  ('P08', 'Harmoni Kitar Sdn Bhd', 1, 1, 1),
  ('P09', 'Intan Sisa Enterprise', 0, 1, 1);

INSERT IGNORE INTO `ref_cw_panel_alias` (`ref_cw_panel_contractor_id`, `alias_text`, `created_by`, `ref_status_id`) VALUES
  ((SELECT `ref_cw_panel_contractor_id` FROM `ref_cw_panel_contractor` WHERE `panel_code` = 'P01' LIMIT 1), 'ANGSANA SISA', 1, 1),
  ((SELECT `ref_cw_panel_contractor_id` FROM `ref_cw_panel_contractor` WHERE `panel_code` = 'P02' LIMIT 1), 'BAYU MURNI ENT', 1, 1),
  ((SELECT `ref_cw_panel_contractor_id` FROM `ref_cw_panel_contractor` WHERE `panel_code` = 'P03' LIMIT 1), 'CEMPAKA', 1, 1),
  ((SELECT `ref_cw_panel_contractor_id` FROM `ref_cw_panel_contractor` WHERE `panel_code` = 'P06' LIMIT 1), 'FAJAR BERSIH', 1, 1),
  ((SELECT `ref_cw_panel_contractor_id` FROM `ref_cw_panel_contractor` WHERE `panel_code` = 'P07' LIMIT 1), 'GEMILANG HIJAU', 1, 1);

-- Laporan bulanan MRF (Januari hingga September diimport dan dikunci; Oktober menunggu semakan PPKP)
INSERT IGNORE INTO `cw_monthly_report` (`report_month`, `facility_id`, `report_step`, `report_is_draft`, `report_is_returned`, `report_return_note`, `report_pdf_path`, `report_explanation`, `report_is_declared`, `report_submitted_at`, `report_is_verified`, `report_is_amended`, `report_is_imported`, `created_by`, `ref_status_id`) VALUES
  ('2026-01', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-02', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-03', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-04', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-05', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-06', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-07', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-08', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-09', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 6, 0, 0, NULL, NULL, NULL, 0, NULL, 1, 0, 1, 1, 1),
  ('2026-10', (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1), 1, 0, 0, NULL, 'sisa-binaan/2026-10/Laporan MRF McSynergy Okt 2026.pdf', NULL, 1, '2026-11-05 10:14:00', 0, 0, 0, 1, 1);

-- Angka bulanan (baris tanpa jenis dan sumber = jumlah trip bulan itu)
INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 520.00 AS c3, NULL AS c4, 520.00 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 310.00, NULL, 310.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 45.00, NULL, 45.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 95.00, NULL, 95.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 280.00, NULL, 280.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 500.00, NULL, 500.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 410, NULL, 410, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 480.50 AS c3, NULL AS c4, 480.50 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 265.00, NULL, 265.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 52.50, NULL, 52.50, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 88.00, NULL, 88.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 250.00, NULL, 250.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 460.00, NULL, 460.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 385, NULL, 385, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 560.00 AS c3, NULL AS c4, 560.00 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 298.40, NULL, 298.40, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 61.60, NULL, 61.60, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 102.50, NULL, 102.50, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 300.00, NULL, 300.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 518.00, NULL, 518.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 432, NULL, 432, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 590.00 AS c3, NULL AS c4, 590.00 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 305.00, NULL, 305.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 55.00, NULL, 55.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 99.50, NULL, 99.50, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 310.00, NULL, 310.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 540.00, NULL, 540.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 448, NULL, 448, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 505.00 AS c3, NULL AS c4, 505.00 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 290.00, NULL, 290.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 50.00, NULL, 50.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 90.00, NULL, 90.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 275.00, NULL, 275.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 480.00, NULL, 480.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 401, NULL, 401, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 615.00 AS c3, NULL AS c4, 615.00 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 320.00, NULL, 320.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 65.00, NULL, 65.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 110.00, NULL, 110.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 330.00, NULL, 330.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 560.00, NULL, 560.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 466, NULL, 466, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 640.00 AS c3, NULL AS c4, 640.00 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 312.00, NULL, 312.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 58.00, NULL, 58.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 105.00, NULL, 105.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 335.00, NULL, 335.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 570.00, NULL, 570.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 479, NULL, 479, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 600.00 AS c3, NULL AS c4, 600.00 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 300.00, NULL, 300.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 70.00, NULL, 70.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 112.00, NULL, 112.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 318.00, NULL, 318.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 540.00, NULL, 540.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 455, NULL, 455, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 655.00 AS c3, NULL AS c4, 655.00 AS c5, NULL AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 325.00, NULL, 325.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 60.00, NULL, 60.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 115.00, NULL, 115.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 345.00, NULL, 345.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 580.00, NULL, 580.00, NULL, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 490, NULL, 490, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_figure` (`cw_monthly_report_id`, `ref_cw_waste_type_id`, `ref_cw_source_id`, `figure_tonnes`, `figure_trip_count`, `figure_original_tonnes`, `figure_original_trip_count`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'PNP' LIMIT 1) AS c1, NULL AS c2, 625.00 AS c3, 295 AS c4, 625.00 AS c5, 295 AS c6, 1 AS c7, 1 AS c8
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'INDUSTRI' LIMIT 1), NULL, 315.00, 148, 315.00, 148, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_waste_type_id` FROM `ref_cw_waste_type` WHERE `ref_cw_waste_type_code` = 'KAYU' LIMIT 1), NULL, 60.00, 29, 60.00, 29, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'PANEL' LIMIT 1), 108.00, 52, 108.00, 52, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'SA' LIMIT 1), 332.00, 157, 332.00, 157, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, (SELECT `ref_cw_source_id` FROM `ref_cw_source` WHERE `ref_cw_source_code` = 'LUAR' LIMIT 1), 560.00, 263, 560.00, 263, 1, 1
  UNION ALL SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), NULL, NULL, NULL, 472, NULL, 472, 1, 1
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_figure` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

-- Bahan keluar dari MRF (contoh: lebih berat daripada yang diterima, untuk semakan rekonsiliasi)
INSERT IGNORE INTO `cw_report_material` (`cw_monthly_report_id`, `ref_cw_material_id`, `material_tonnes`, `created_by`, `ref_status_id`) VALUES
  ((SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_material_id` FROM `ref_cw_material` WHERE `ref_cw_material_code` = 'BATU' LIMIT 1), 780.00, 1, 1),
  ((SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_material_id` FROM `ref_cw_material` WHERE `ref_cw_material_code` = 'BESI' LIMIT 1), 18.00, 1, 1),
  ((SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_material_id` FROM `ref_cw_material` WHERE `ref_cw_material_code` = 'PLASTIK' LIMIT 1), 6.00, 1, 1),
  ((SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_material_id` FROM `ref_cw_material` WHERE `ref_cw_material_code` = 'KOTAK' LIMIT 1), 9.00, 1, 1),
  ((SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_material_id` FROM `ref_cw_material` WHERE `ref_cw_material_code` = 'KAYU' LIMIT 1), 62.00, 1, 1),
  ((SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), (SELECT `ref_cw_material_id` FROM `ref_cw_material` WHERE `ref_cw_material_code` = 'LUPUS' LIMIT 1), 140.00, 1, 1);

-- Rumusan PPKP untuk jawatankuasa (contoh)
INSERT IGNORE INTO `cw_report_summary` (`cw_monthly_report_id`, `summary_text`, `summary_issues`, `summary_actions`, `summary_written_at`, `summary_edit_count`, `created_by`, `ref_status_id`) VALUES
  ((SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1), 'Pada bulan September 2026, MRF menerima 1,040.00 tan sisa binaan daripada 490 trip, naik 7.2% berbanding Ogos 2026 (970.00 tan). Sisa P&P 655.00 tan (63%), sisa industri 325.00 tan (31%) dan sisa kayu 60.00 tan (6%). Lebih separuh berat (580.00 tan, 56%) datang dari luar Shah Alam. (Rumusan contoh, angka rekaan.)', 'Sisa dari luar Shah Alam kekal melebihi separuh berat diterima. (Contoh.)', 'McSynergy diminta menyatakan kawasan asal bagi setiap trip mulai Oktober 2026. (Contoh.)', '2026-10-09 15:20:00', 0, 1, 1);

-- Sejarah laporan
INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-01' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-02' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-03' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-04' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-05' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-06' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-07' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-08' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Rekod contoh diimport (angka rekaan)' AS c1, NULL AS c2, '2026-10-01 08:00:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-09' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

INSERT INTO `cw_report_log` (`cw_monthly_report_id`, `log_text`, `log_role`, `logged_at`, `created_by`, `ref_status_id`)
SELECT * FROM (
  SELECT (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1) AS c0, 'Laporan dihantar' AS c1, 'McSynergy' AS c2, '2026-11-05 10:14:00' AS c3, 1 AS c4, 1 AS c5
) AS x
WHERE NOT EXISTS (SELECT 1 FROM `cw_report_log` WHERE `cw_monthly_report_id` = (SELECT `cw_monthly_report_id` FROM `cw_monthly_report` WHERE `report_month` = '2026-10' AND `facility_id` = (SELECT `facility_id` FROM `facility` WHERE `facility_code` = 'MRF01' LIMIT 1) LIMIT 1));

-- Padam baris ini (atau seluruh data contoh) sebelum sistem digunakan dengan data sebenar.
INSERT IGNORE INTO `cw_setting` (`setting_key`, `setting_label`, `setting_value`, `created_by`, `ref_status_id`) VALUES
  ('SAMPLE_DATA', 'Pangkalan data mengandungi laporan contoh bagi bulan ini (cw_data_contoh.sql); halaman memaparkan amaran selagi baris ini ada', '2026-01/2026-10', 1, 1);

INSERT IGNORE INTO `cw_setting` (`setting_key`, `setting_label`, `setting_value`, `created_by`, `ref_status_id`) VALUES
  ('SAMPLE_PRINTED_PAPER', 'Jumlah dicetak dalam kertas jawatankuasa contoh: bulan;trip ikut jenis;tan ikut jenis;trip ikut sumber;tan ikut sumber (rekaan)', '2026-10;4438;9408.00;4436;9480.00', 1, 1);

