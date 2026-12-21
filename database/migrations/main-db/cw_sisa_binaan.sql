-- =====================================================================
-- Pengurusan Sisa > Sisa Binaan (MyModules/Waste-Management/Constrution-Waste)
-- Jadual utama modul Sisa Binaan: laporan bulanan McSynergy bagi MRF Sisa Binaan
-- dan trip dalam fail tripnya. Semua jadual bermula dengan cw_.
-- Jalankan selepas main-db/jadual_dikongsi.sql dan reference/cw_rujukan.sql.
-- Selamat dijalankan semula (IF NOT EXISTS).
--
-- Turutan (jadual dirujuk mesti wujud dahulu):
--   cw_monthly_report,
--   cw_report_figure, cw_report_material, cw_report_summary,
--   cw_report_log, cw_recon_check,
--   cw_trip, cw_trip_correction
--
-- Satu rekod bagi setiap bulan bagi setiap fasiliti. Bulan yang belum ada laporan
-- tidak mempunyai baris; aplikasi memaparkannya sebagai "Belum dihantar".
-- Langkah (report_step): 0 serahan McSynergy, 1 semakan PPKP, 2 rekod PPKP,
--   3 semakan atau pembetulan PPKP Kanan, 4 rekonsiliasi, 5 pengesahan, 6 dikunci.
-- Sebab pemulangan, pembukaan semula dan pembetulan angka disimpan dalam
-- log_text cw_report_log. Nilai asal McSynergy kekal dalam figure_original_*.
--
-- Nilai yang DIKIRA dan tidak disimpan:
--   - jumlah tan bulan: hasil tambah cw_report_figure ikut jenis
--   - angka bulan yang ada fail trip: dikira daripada cw_trip (trip_is_removed = 0)
--   - status yang dipaparkan: daripada report_step dan bendera report_is_*
-- =====================================================================
SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- 1. cw_monthly_report: laporan bulanan McSynergy, satu baris setiap bulan setiap fasiliti
--    Fail trip tidak disimpan; trip yang dibaca daripadanya disimpan dalam cw_trip.
--    Laporan PDF disimpan dalam storage/ dan laluannya dalam report_pdf_path.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_monthly_report` (
  `cw_monthly_report_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_month` CHAR(7) NOT NULL COMMENT 'Bulan laporan, YYYY-MM',
  `facility_id` INT UNSIGNED NOT NULL COMMENT 'MRF yang melapor (facility jenis MRF)',
  `report_step` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 serahan, 1 semakan PPKP, 2 rekod PPKP, 3 semakan PPKP Kanan, 4 rekonsiliasi, 5 pengesahan, 6 dikunci',
  `report_is_draft` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 disimpan sebagai draf oleh McSynergy, belum dihantar',
  `report_is_returned` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 dipulangkan kepada McSynergy untuk dibetulkan',
  `report_return_note` VARCHAR(1000) NULL DEFAULT NULL COMMENT 'Sebab dipulangkan, dipaparkan kepada McSynergy',
  `trip_file_name` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nama fail trip yang dimuat naik; NULL bagi bulan sebelum fail trip',
  `trip_file_size` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Saiz fail trip (bait)',
  `report_pdf_path` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Laluan laporan PDF McSynergy dalam storage/',
  `report_explanation` VARCHAR(1000) NULL DEFAULT NULL COMMENT 'Penjelasan McSynergy bagi amaran semasa serahan',
  `report_is_declared` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 McSynergy mengaku maklumat adalah benar semasa menghantar',
  `report_submitted_at` DATETIME NULL DEFAULT NULL,
  `report_submitted_by` INT UNSIGNED NULL DEFAULT NULL,
  `report_is_verified` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 disahkan PPKP Kanan',
  `report_is_amended` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 ada angka atau trip yang dibetulkan pegawai',
  `report_is_imported` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 rekod lama yang diimport, bukan diserah melalui sistem',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_monthly_report_id`),
  UNIQUE INDEX `idx_cw_monthly_report_month` (`facility_id`, `report_month`),
  INDEX `idx_cw_monthly_report_step` (`report_step`),
  INDEX `idx_cw_monthly_report_submitted_by` (`report_submitted_by`),
  INDEX `idx_cw_monthly_report_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_monthly_report_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_monthly_report_submitted_by`
    FOREIGN KEY (`report_submitted_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_cw_monthly_report_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `chk_cw_monthly_report_month` CHECK (`report_month` REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])$'),
  CONSTRAINT `chk_cw_monthly_report_step` CHECK (`report_step` <= 6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 2. cw_report_figure: angka bulan ikut jenis sisa atau ikut sumber
--    Satu baris bagi setiap jenis (ref_cw_waste_type_id diisi) dan setiap sumber
--    (ref_cw_source_id diisi). Baris yang kedua-duanya NULL ialah jumlah trip bulan itu,
--    bagi bulan lama yang tiada pecahan trip. Tidak boleh kedua-duanya diisi.
--    figure_original_* ialah nilai asal McSynergy; figure_tonnes dan figure_trip_count
--    ialah nilai semasa selepas pembetulan.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_report_figure` (
  `cw_report_figure_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cw_monthly_report_id` INT UNSIGNED NOT NULL,
  `ref_cw_waste_type_id` INT UNSIGNED NULL DEFAULT NULL,
  `ref_cw_source_id` INT UNSIGNED NULL DEFAULT NULL,
  `figure_tonnes` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Berat semasa (tan)',
  `figure_trip_count` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Bilangan trip semasa; NULL jika tiada pecahan',
  `figure_original_tonnes` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Berat asal McSynergy (tan)',
  `figure_original_trip_count` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Bilangan trip asal McSynergy',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_report_figure_id`),
  INDEX `idx_cw_report_figure_report` (`cw_monthly_report_id`),
  INDEX `idx_cw_report_figure_type` (`ref_cw_waste_type_id`),
  INDEX `idx_cw_report_figure_source` (`ref_cw_source_id`),
  INDEX `idx_cw_report_figure_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_report_figure_report`
    FOREIGN KEY (`cw_monthly_report_id`)
    REFERENCES `cw_monthly_report` (`cw_monthly_report_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_cw_report_figure_type`
    FOREIGN KEY (`ref_cw_waste_type_id`)
    REFERENCES `ref_cw_waste_type` (`ref_cw_waste_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_report_figure_source`
    FOREIGN KEY (`ref_cw_source_id`)
    REFERENCES `ref_cw_source` (`ref_cw_source_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_report_figure_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `chk_cw_report_figure_one` CHECK (`ref_cw_waste_type_id` IS NULL OR `ref_cw_source_id` IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 3. cw_report_material: berat bahan yang keluar dari MRF bulan itu (masih cadangan)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_report_material` (
  `cw_monthly_report_id` INT UNSIGNED NOT NULL,
  `ref_cw_material_id` INT UNSIGNED NOT NULL,
  `material_tonnes` DECIMAL(10,2) NOT NULL COMMENT 'Berat keluar (tan)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_monthly_report_id`, `ref_cw_material_id`),
  INDEX `idx_cw_report_material_material` (`ref_cw_material_id`),
  INDEX `idx_cw_report_material_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_report_material_report`
    FOREIGN KEY (`cw_monthly_report_id`)
    REFERENCES `cw_monthly_report` (`cw_monthly_report_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_cw_report_material_material`
    FOREIGN KEY (`ref_cw_material_id`)
    REFERENCES `ref_cw_material` (`ref_cw_material_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_report_material_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 4. cw_report_summary: rumusan PPKP untuk mesyuarat jawatankuasa (bahagian L)
--    Ditulis PPKP pada langkah 2; PPKP Kanan boleh menyuntingnya pada langkah 3.
--    Suntingan terakhir: updated_by dan updated_at.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_report_summary` (
  `cw_monthly_report_id` INT UNSIGNED NOT NULL,
  `summary_text` VARCHAR(2000) NOT NULL COMMENT 'Perkara utama',
  `summary_issues` VARCHAR(1500) NULL DEFAULT NULL COMMENT 'Isu yang dikesan',
  `summary_actions` VARCHAR(1500) NULL DEFAULT NULL COMMENT 'Cadangan tindakan',
  `summary_written_by` INT UNSIGNED NULL DEFAULT NULL,
  `summary_written_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `summary_edit_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Bilangan suntingan selepas simpanan pertama',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_monthly_report_id`),
  INDEX `idx_cw_report_summary_written_by` (`summary_written_by`),
  INDEX `idx_cw_report_summary_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_report_summary_report`
    FOREIGN KEY (`cw_monthly_report_id`)
    REFERENCES `cw_monthly_report` (`cw_monthly_report_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_cw_report_summary_written_by`
    FOREIGN KEY (`summary_written_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_cw_report_summary_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 5. cw_report_log: sejarah setiap langkah laporan bulanan
--    Termasuk sebab pemulangan, pembukaan semula dan pembetulan angka.
--    users_id dan log_role NULL bagi rekod yang diimport oleh sistem.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_report_log` (
  `cw_report_log_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cw_monthly_report_id` INT UNSIGNED NOT NULL,
  `log_text` VARCHAR(2000) NOT NULL,
  `users_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Siapa; NULL bagi sistem',
  `log_role` VARCHAR(50) NULL DEFAULT NULL COMMENT 'Peranan semasa tindakan: McSynergy, PPKP, PPKP Kanan atau Pentadbir; NULL bagi sistem',
  `logged_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_report_log_id`),
  INDEX `idx_cw_report_log_report` (`cw_monthly_report_id`, `logged_at`),
  INDEX `idx_cw_report_log_user` (`users_id`),
  INDEX `idx_cw_report_log_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_report_log_report`
    FOREIGN KEY (`cw_monthly_report_id`)
    REFERENCES `cw_monthly_report` (`cw_monthly_report_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_cw_report_log_user`
    FOREIGN KEY (`users_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_cw_report_log_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 6. cw_recon_check: keputusan rekonsiliasi (langkah 4)
--    Diganti setiap kali rekonsiliasi dijalankan semula. Semakan yang gagal
--    (check_is_passed = 0) perlu penjelasan sebelum laporan disahkan.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_recon_check` (
  `cw_recon_check_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cw_monthly_report_id` INT UNSIGNED NOT NULL,
  `check_code` VARCHAR(50) NOT NULL COMMENT 'Contoh: WEIGHT, TRIPS, BALANCE, FILE_DUPLICATE',
  `check_name` VARCHAR(255) NOT NULL,
  `check_is_passed` TINYINT NULL DEFAULT NULL COMMENT '1 lulus, 0 perlu penjelasan, 2 makluman sahaja, NULL tidak berkenaan',
  `check_text` VARCHAR(1000) NOT NULL,
  `check_explanation` VARCHAR(1000) NULL DEFAULT NULL COMMENT 'Penjelasan PPKP Kanan bagi semakan yang gagal',
  `checked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_recon_check_id`),
  INDEX `idx_cw_recon_check_report` (`cw_monthly_report_id`),
  INDEX `idx_cw_recon_check_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_recon_check_report`
    FOREIGN KEY (`cw_monthly_report_id`)
    REFERENCES `cw_monthly_report` (`cw_monthly_report_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_cw_recon_check_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `chk_cw_recon_check_passed` CHECK (`check_is_passed` IS NULL OR `check_is_passed` IN (0, 1, 2))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 7. cw_trip: satu baris bagi setiap trip dalam fail trip McSynergy
--    trip_code dijana sistem (TRP-YYYYMM-NNNN) ikut tarikh, kemudian turutan fail,
--    kerana fail tiada no. tiket. Trip yang dibuang pegawai ditanda trip_is_removed
--    dan tidak dipadam; nilai sebelum pembetulan dalam cw_trip_correction.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_trip` (
  `cw_trip_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cw_monthly_report_id` INT UNSIGNED NOT NULL,
  `trip_code` VARCHAR(20) NOT NULL COMMENT 'TRP-YYYYMM-NNNN',
  `file_row_no` INT UNSIGNED NOT NULL COMMENT 'Baris dalam fail trip, untuk mesej',
  `trip_date` DATE NOT NULL,
  `ref_cw_waste_type_id` INT UNSIGNED NOT NULL,
  `vehicle_plate_no` VARCHAR(20) NOT NULL COMMENT 'Seperti ditulis: huruf besar, satu ruang',
  `trip_weight_kg` INT UNSIGNED NOT NULL,
  `ref_cw_area_id` INT UNSIGNED NOT NULL COMMENT 'Kawasan asal (lajur DESTINATION)',
  `trip_remark` VARCHAR(100) NULL DEFAULT NULL COMMENT 'Lajur REMARKS seperti ditulis',
  `ref_cw_panel_contractor_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Panel MBSA yang dipadankan daripada REMARKS',
  `ref_cw_source_id` INT UNSIGNED NOT NULL,
  `trip_is_removed` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 dibuang pegawai; tidak dikira',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_trip_id`),
  UNIQUE INDEX `idx_cw_trip_code` (`cw_monthly_report_id`, `trip_code`),
  INDEX `idx_cw_trip_date` (`trip_date`),
  INDEX `idx_cw_trip_plate` (`vehicle_plate_no`),
  INDEX `idx_cw_trip_type` (`ref_cw_waste_type_id`),
  INDEX `idx_cw_trip_area` (`ref_cw_area_id`),
  INDEX `idx_cw_trip_panel` (`ref_cw_panel_contractor_id`),
  INDEX `idx_cw_trip_source` (`ref_cw_source_id`),
  INDEX `idx_cw_trip_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_trip_report`
    FOREIGN KEY (`cw_monthly_report_id`)
    REFERENCES `cw_monthly_report` (`cw_monthly_report_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_trip_type`
    FOREIGN KEY (`ref_cw_waste_type_id`)
    REFERENCES `ref_cw_waste_type` (`ref_cw_waste_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_trip_area`
    FOREIGN KEY (`ref_cw_area_id`)
    REFERENCES `ref_cw_area` (`ref_cw_area_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_trip_panel`
    FOREIGN KEY (`ref_cw_panel_contractor_id`)
    REFERENCES `ref_cw_panel_contractor` (`ref_cw_panel_contractor_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_trip_source`
    FOREIGN KEY (`ref_cw_source_id`)
    REFERENCES `ref_cw_source` (`ref_cw_source_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_trip_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 8. cw_trip_correction: pembetulan satu trip oleh pegawai (langkah 1 hingga 3)
--    value_before dan value_after ialah trip dalam JSON (jenis, kawasan, berat, REMARKS);
--    value_after NULL bermaksud trip dibuang. Angka bulan dikira semula daripada trip.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_trip_correction` (
  `cw_trip_correction_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cw_trip_id` INT UNSIGNED NOT NULL,
  `value_before` TEXT NOT NULL COMMENT 'Trip sebelum pembetulan (JSON)',
  `value_after` TEXT NULL DEFAULT NULL COMMENT 'Trip selepas pembetulan (JSON); NULL jika dibuang',
  `correction_reason` VARCHAR(1000) NOT NULL,
  `corrected_by` INT UNSIGNED NULL DEFAULT NULL,
  `corrected_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_trip_correction_id`),
  INDEX `idx_cw_trip_correction_trip` (`cw_trip_id`),
  INDEX `idx_cw_trip_correction_by` (`corrected_by`),
  INDEX `idx_cw_trip_correction_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_trip_correction_trip`
    FOREIGN KEY (`cw_trip_id`)
    REFERENCES `cw_trip` (`cw_trip_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_cw_trip_correction_by`
    FOREIGN KEY (`corrected_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_cw_trip_correction_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
