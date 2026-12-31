-- =====================================================================
-- Pengurusan Sisa > Sisa Binaan (MyModules/Waste-Management/Constrution-Waste)
-- Senarai rujukan dan had bagi fail trip McSynergy, diurus pentadbir di halaman
-- Senarai Rujukan. Semua jadual bermula dengan ref_cw_ atau cw_.
-- Jalankan selepas main-db/jadual_dikongsi.sql. Selamat dijalankan semula.
--
-- Turutan:
--   rekod dikongsi (MRF dalam facility, McSynergy dalam contractor_company
--   dengan jenis MRF_OPERATOR),
--   ref_cw_waste_type, ref_cw_source, ref_cw_material,
--   ref_cw_area, ref_cw_area_spelling,
--   ref_cw_panel_contractor, ref_cw_panel_alias,
--   cw_setting
--
-- Kod (…_code) tidak berubah selepas dicipta: trip yang disimpan merujuk id, dan
-- nama baharu dipaparkan di semua tempat. Item tidak dipadam; panel yang tamat
-- ditanda tidak aktif supaya rekod lama kekal.
-- Senarai panel MBSA sebenar dimasukkan di halaman Senarai Rujukan, bukan di sini
-- (repositori ini awam). Hanya MBSA sendiri dimasukkan.
-- =====================================================================
SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- 1. Rekod dikongsi yang diperlukan modul ini
--    MRF Sisa Binaan ialah satu fasiliti jenis MRF; McSynergy ialah syarikat
--    pengendalinya. Pengguna McSynergy dipaut melalui user_assignment (CONTRACTOR).
-- --------------------------------------------------------------------------
INSERT IGNORE INTO `facility` (`facility_code`, `facility_name`, `ref_facility_type_id`, `facility_address`, `created_by`, `ref_status_id`)
SELECT 'MRF01', 'MRF Sisa Binaan, Pusat Ekonomi Kitaran Seksyen U1', `ref_facility_type_id`, 'Pusat Ekonomi Kitaran, Seksyen U1, Shah Alam', 1, 1
FROM `ref_facility_type` WHERE `ref_facility_type_code` = 'MRF';

INSERT IGNORE INTO `contractor_company` (`contractor_company_code`, `contractor_company_name`, `ref_contractor_type_id`, `created_by`, `ref_status_id`)
SELECT 'MCS', 'McSynergy', `ref_contractor_type_id`, 1, 1
FROM `ref_contractor_type` WHERE `ref_contractor_type_code` = 'MRF_OPERATOR';

-- McSynergy yang dimasukkan sebelum lajur jenis wujud: tandakan sebagai pengendali MRF
UPDATE `contractor_company` c
JOIN `ref_contractor_type` t ON t.`ref_contractor_type_code` = 'MRF_OPERATOR'
SET c.`ref_contractor_type_id` = t.`ref_contractor_type_id`
WHERE c.`contractor_company_code` = 'MCS' AND c.`ref_contractor_type_id` IS NULL;

-- --------------------------------------------------------------------------
-- 2. ref_cw_waste_type: jenis sisa (kertas jawatankuasa, bahagian J)
--    Tetap: tidak diubah di Senarai Rujukan. waste_type_is_offered = 0 bermaksud
--    jenis itu kekal bagi bulan lama tetapi tidak ditawarkan bagi bulan baharu.
--    Ejaan dalam fail trip ("SISA P&P", "SISA KAYU") dibaca oleh kod modul.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_cw_waste_type` (
  `ref_cw_waste_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_cw_waste_type_code` VARCHAR(30) NOT NULL,
  `ref_cw_waste_type_name` VARCHAR(100) NOT NULL,
  `waste_type_is_offered` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 ditawarkan bagi bulan baharu; 0 kekal bagi bulan lama sahaja',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_cw_waste_type_id`),
  UNIQUE INDEX `idx_ref_cw_waste_type_code` (`ref_cw_waste_type_code`),
  INDEX `idx_ref_cw_waste_type_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_cw_waste_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_cw_waste_type` (`ref_cw_waste_type_code`, `ref_cw_waste_type_name`, `waste_type_is_offered`, `created_by`, `ref_status_id`)
VALUES ('PNP', 'Sisa P&P', 1, 1, 1),
    ('INDUSTRI', 'Sisa industri', 0, 1, 1),
    ('KAYU', 'Sisa kayu', 1, 1, 1);

-- --------------------------------------------------------------------------
-- 3. ref_cw_source: sumber sisa (kertas jawatankuasa, bahagian K)
--    Trip ialah PANEL jika dari Shah Alam dan REMARKS menamakan kontraktor panel MBSA.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_cw_source` (
  `ref_cw_source_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_cw_source_code` VARCHAR(30) NOT NULL,
  `ref_cw_source_name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_cw_source_id`),
  UNIQUE INDEX `idx_ref_cw_source_code` (`ref_cw_source_code`),
  INDEX `idx_ref_cw_source_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_cw_source_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_cw_source` (`ref_cw_source_code`, `ref_cw_source_name`, `created_by`, `ref_status_id`)
VALUES ('PANEL', 'Panel MBSA', 1, 1),
    ('SA', 'Bukan panel, kawasan Shah Alam', 1, 1),
    ('LUAR', 'Bukan panel, luar Shah Alam', 1, 1);

-- --------------------------------------------------------------------------
-- 4. ref_cw_material: bahan yang keluar dari MRF (masih cadangan)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_cw_material` (
  `ref_cw_material_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_cw_material_code` VARCHAR(30) NOT NULL,
  `ref_cw_material_name` VARCHAR(100) NOT NULL,
  `material_is_recovered` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 bahan dipulih; 0 dihantar untuk pelupusan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_cw_material_id`),
  UNIQUE INDEX `idx_ref_cw_material_code` (`ref_cw_material_code`),
  INDEX `idx_ref_cw_material_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_cw_material_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_cw_material` (`ref_cw_material_code`, `ref_cw_material_name`, `material_is_recovered`, `created_by`, `ref_status_id`)
VALUES ('BATU', 'Batu', 1, 1, 1),
    ('BESI', 'Besi', 1, 1, 1),
    ('PLASTIK', 'Plastik', 1, 1, 1),
    ('KOTAK', 'Kotak', 1, 1, 1),
    ('KAYU', 'Kayu', 1, 1, 1),
    ('LUPUS', 'Sisa pelupusan', 0, 1, 1);

-- --------------------------------------------------------------------------
-- 5. ref_cw_area: kawasan asal sisa (lajur DESTINATION dalam fail trip)
--    area_is_fixed = 1: SA menentukan sumber, TD bermaksud "tidak dinyatakan";
--    kedua-duanya tidak boleh diubah peranannya.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_cw_area` (
  `ref_cw_area_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_cw_area_code` VARCHAR(30) NOT NULL,
  `ref_cw_area_name` VARCHAR(100) NOT NULL,
  `area_in_shah_alam` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 dalam kawasan Shah Alam',
  `area_is_fixed` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 kawasan sistem (SA, TD) yang tidak boleh diubah peranannya',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_cw_area_id`),
  UNIQUE INDEX `idx_ref_cw_area_code` (`ref_cw_area_code`),
  INDEX `idx_ref_cw_area_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_cw_area_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_cw_area` (`ref_cw_area_code`, `ref_cw_area_name`, `area_in_shah_alam`, `area_is_fixed`, `created_by`, `ref_status_id`)
VALUES ('SA', 'Shah Alam', 1, 1, 1, 1),
    ('KL', 'Kuala Lumpur', 0, 0, 1, 1),
    ('PJ', 'Petaling Jaya', 0, 0, 1, 1),
    ('SJ', 'Subang Jaya', 0, 0, 1, 1),
    ('TD', 'Tidak dinyatakan', 0, 1, 1, 1);

-- --------------------------------------------------------------------------
-- 6. ref_cw_area_spelling: ejaan kawasan dalam fail trip
--    Dibandingkan tanpa mengira huruf besar dan ruang berlebihan.
--    "DENY" ialah apa yang laporan McSynergy panggil "tidak dinyatakan".
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_cw_area_spelling` (
  `ref_cw_area_spelling_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_cw_area_id` INT UNSIGNED NOT NULL,
  `spelling_text` VARCHAR(100) NOT NULL COMMENT 'Huruf besar, satu ruang',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_cw_area_spelling_id`),
  UNIQUE INDEX `idx_ref_cw_area_spelling_text` (`spelling_text`),
  INDEX `idx_ref_cw_area_spelling_area` (`ref_cw_area_id`),
  INDEX `idx_ref_cw_area_spelling_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_cw_area_spelling_area`
    FOREIGN KEY (`ref_cw_area_id`)
    REFERENCES `ref_cw_area` (`ref_cw_area_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_ref_cw_area_spelling_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_cw_area_spelling` (`ref_cw_area_id`, `spelling_text`, `created_by`, `ref_status_id`)
SELECT a.`ref_cw_area_id`, s.`spelling_text`, 1, 1
FROM (
    SELECT 'SA' AS `code`, 'SHAH ALAM' AS `spelling_text`
    UNION ALL SELECT 'KL', 'KUALA LUMPUR'
    UNION ALL SELECT 'PJ', 'PETALING JAYA'
    UNION ALL SELECT 'SJ', 'SUBANG JAYA'
    UNION ALL SELECT 'TD', 'DENY'
    UNION ALL SELECT 'TD', 'TIDAK DINYATAKAN'
) s
JOIN `ref_cw_area` a ON a.`ref_cw_area_code` = s.`code`;

-- --------------------------------------------------------------------------
-- 7. ref_cw_panel_contractor: kontraktor panel MBSA
--    panel_is_active = 0: tidak lagi dalam panel; dikekalkan untuk rekod lama.
--    Kenderaan MBSA sendiri disenaraikan bersama panel.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_cw_panel_contractor` (
  `ref_cw_panel_contractor_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `panel_code` VARCHAR(30) NOT NULL,
  `panel_name` VARCHAR(255) NOT NULL,
  `panel_is_active` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 dalam panel sekarang; 0 tidak lagi, kekal untuk rekod lama',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_cw_panel_contractor_id`),
  UNIQUE INDEX `idx_ref_cw_panel_contractor_code` (`panel_code`),
  INDEX `idx_ref_cw_panel_contractor_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_cw_panel_contractor_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_cw_panel_contractor` (`panel_code`, `panel_name`, `panel_is_active`, `created_by`, `ref_status_id`)
VALUES ('MBSA', 'Majlis Bandaraya Shah Alam', 1, 1, 1);

-- --------------------------------------------------------------------------
-- 8. ref_cw_panel_alias: ejaan lain nama panel dalam lajur REMARKS
--    (contohnya nama pendek). Nama penuh dipadankan tanpa alias.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_cw_panel_alias` (
  `ref_cw_panel_alias_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_cw_panel_contractor_id` INT UNSIGNED NOT NULL,
  `alias_text` VARCHAR(100) NOT NULL COMMENT 'Huruf besar, satu ruang',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_cw_panel_alias_id`),
  UNIQUE INDEX `idx_ref_cw_panel_alias_text` (`alias_text`),
  INDEX `idx_ref_cw_panel_alias_panel` (`ref_cw_panel_contractor_id`),
  INDEX `idx_ref_cw_panel_alias_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_cw_panel_alias_panel`
    FOREIGN KEY (`ref_cw_panel_contractor_id`)
    REFERENCES `ref_cw_panel_contractor` (`ref_cw_panel_contractor_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_ref_cw_panel_alias_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_cw_panel_alias` (`ref_cw_panel_contractor_id`, `alias_text`, `created_by`, `ref_status_id`)
SELECT `ref_cw_panel_contractor_id`, 'MBSA', 1, 1
FROM `ref_cw_panel_contractor` WHERE `panel_code` = 'MBSA';

-- --------------------------------------------------------------------------
-- 9. cw_setting: had semakan fail trip (cadangan sehingga JKAKS menetapkannya)
--    Perubahan digunakan bagi fail trip yang dibaca selepasnya.
--    Tidak berhubung dengan jadual lain.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cw_setting` (
  `cw_setting_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_label` VARCHAR(255) NOT NULL,
  `setting_value` VARCHAR(100) NOT NULL,
  `setting_min` INT NULL DEFAULT NULL COMMENT 'Nilai terkecil yang dibenarkan di Senarai Rujukan',
  `setting_max` INT NULL DEFAULT NULL COMMENT 'Nilai terbesar yang dibenarkan di Senarai Rujukan',
  `setting_unit` VARCHAR(20) NULL DEFAULT NULL COMMENT 'Contoh: kg, %, trip',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`cw_setting_id`),
  UNIQUE INDEX `idx_cw_setting_key` (`setting_key`),
  INDEX `idx_cw_setting_status` (`ref_status_id`),

  CONSTRAINT `fk_cw_setting_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `cw_setting` (`setting_key`, `setting_label`, `setting_value`, `setting_min`, `setting_max`, `setting_unit`, `created_by`, `ref_status_id`)
VALUES ('TRIP_KG_MIN', 'Berat minimum satu trip', '100', 10, 2000, 'kg', 1, 1),
    ('TRIP_KG_MAX', 'Berat maksimum satu trip', '10000', 1000, 50000, 'kg', 1, 1),
    ('UNSTATED_PCT', 'Had berat tanpa kawasan', '10', 0, 100, '%', 1, 1),
    ('VEHICLE_DAY_MAX', 'Had trip satu kenderaan sehari', '8', 1, 50, 'trip', 1, 1);
