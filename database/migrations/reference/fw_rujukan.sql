-- =====================================================================
-- Pengurusan Sisa > Sisa Makanan (MyModules/Waste-Management/Food-Waste)
-- Senarai rujukan dan had yang diurus pentadbir di halaman Senarai Rujukan.
-- Semua jadual bermula dengan ref_fw_ atau fw_.
-- Jalankan selepas main-db/jadual_dikongsi.sql. Selamat dijalankan semula.
-- =====================================================================
SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- 1. Status khusus modul (mengikut corak TICKET_* bagi helpdesk)
--    Pengkomposan, C4.7: Sedang diproses, Siap, Pembungkusan, Edaran
--    Permohonan kompos, C6.6: Mohon, Hantar, Selesai
--    Tambah juga dalam core/config/app.php.
-- --------------------------------------------------------------------------
INSERT IGNORE INTO `ref_status` (`ref_status_code`, `ref_status_description`)
VALUES ('COMPOST_PROCESSING', 'Sedang Diproses'),
    ('COMPOST_READY', 'Siap'),
    ('COMPOST_PACKING', 'Pembungkusan'),
    ('COMPOST_DISTRIBUTION', 'Edaran'),
    ('REQUEST_NEW', 'Mohon'),
    ('REQUEST_SENT', 'Hantar'),
    ('REQUEST_DONE', 'Selesai');

-- --------------------------------------------------------------------------
-- 2. ref_fw_premise_type: jenis premis (C1.3; F6 masih terbuka)
--    Gerai majlis dikira bersama pasar dalam laporan bulanan JKAKS (baris B).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_fw_premise_type` (
  `ref_fw_premise_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_fw_premise_type_code` VARCHAR(50) NOT NULL,
  `ref_fw_premise_type_description` VARCHAR(255) NOT NULL,
  `premise_type_report_source` CHAR(1) NOT NULL DEFAULT 'C' COMMENT 'Baris laporan bulanan: A restoran, B gerai dan pasar majlis, C lain-lain',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_fw_premise_type_id`),
  UNIQUE INDEX `idx_ref_fw_premise_type_code` (`ref_fw_premise_type_code`),
  INDEX `idx_ref_fw_premise_type_status` (`ref_status_id`),

  CONSTRAINT `chk_ref_fw_premise_type_source`
    CHECK (`premise_type_report_source` IN ('A', 'B', 'C')),

  CONSTRAINT `fk_ref_fw_premise_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_fw_premise_type` (`ref_fw_premise_type_code`, `ref_fw_premise_type_description`, `premise_type_report_source`, `created_by`, `ref_status_id`)
VALUES ('MARKET', 'Pasar', 'B', 1, 1),
    ('COUNCIL_STALL', 'Gerai majlis', 'B', 1, 1),
    ('FOOD_PREMISE', 'Premis makanan', 'A', 1, 1),
    ('INSTITUTION', 'Institusi', 'C', 1, 1),
    ('COMMUNITY', 'Komuniti', 'C', 1, 1),
    ('SPECIAL_EVENT', 'Acara khas', 'C', 1, 1),
    ('OTHERS', 'Lain-lain', 'C', 1, 1);

-- --------------------------------------------------------------------------
-- 3. ref_fw_reject_reason: sebab sisa ditolak di pusat (C3.7)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_fw_reject_reason` (
  `ref_fw_reject_reason_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_fw_reject_reason_code` VARCHAR(50) NOT NULL,
  `ref_fw_reject_reason_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_fw_reject_reason_id`),
  UNIQUE INDEX `idx_ref_fw_reject_reason_code` (`ref_fw_reject_reason_code`),
  INDEX `idx_ref_fw_reject_reason_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_fw_reject_reason_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_fw_reject_reason` (`ref_fw_reject_reason_code`, `ref_fw_reject_reason_description`, `created_by`, `ref_status_id`)
VALUES ('PLASTIC', 'Plastik', 1, 1),
    ('METAL', 'Logam', 1, 1),
    ('GLASS', 'Kaca', 1, 1),
    ('LARGE_BONE', 'Tulang besar', 1, 1),
    ('OVER_48_HOURS', 'Sisa melebihi 48 jam', 1, 1),
    ('OTHERS', 'Lain-lain', 1, 1);

-- --------------------------------------------------------------------------
-- 4. ref_fw_stock_movement_type: jenis pergerakan stok kompos (C5.2; pelarasan F20)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_fw_stock_movement_type` (
  `ref_fw_stock_movement_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_fw_stock_movement_type_code` VARCHAR(50) NOT NULL,
  `ref_fw_stock_movement_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_fw_stock_movement_type_id`),
  UNIQUE INDEX `idx_ref_fw_stock_movement_type_code` (`ref_fw_stock_movement_type_code`),
  INDEX `idx_ref_fw_stock_movement_type_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_fw_stock_movement_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_fw_stock_movement_type` (`ref_fw_stock_movement_type_code`, `ref_fw_stock_movement_type_description`, `created_by`, `ref_status_id`)
VALUES ('SALE', 'Jualan', 1, 1),
    ('FREE_DISTRIBUTION', 'Agihan percuma', 1, 1),
    ('INTERNAL_USE', 'Guna dalaman', 1, 1),
    ('ADJUSTMENT', 'Pelarasan stok', 1, 1);

-- --------------------------------------------------------------------------
-- 5. ref_fw_applicant_type: jenis pemohon kompos (C6.2)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_fw_applicant_type` (
  `ref_fw_applicant_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_fw_applicant_type_code` VARCHAR(50) NOT NULL,
  `ref_fw_applicant_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_fw_applicant_type_id`),
  UNIQUE INDEX `idx_ref_fw_applicant_type_code` (`ref_fw_applicant_type_code`),
  INDEX `idx_ref_fw_applicant_type_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_fw_applicant_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_fw_applicant_type` (`ref_fw_applicant_type_code`, `ref_fw_applicant_type_description`, `created_by`, `ref_status_id`)
VALUES ('COMMUNITY', 'Komuniti', 1, 1),
    ('COMMUNITY_GARDEN', 'Kebun komuniti', 1, 1),
    ('MPP', 'Ahli Majlis (MPP)', 1, 1),
    ('OTHERS', 'Lain-lain', 1, 1);

-- --------------------------------------------------------------------------
-- 6. fw_setting: had dan tetapan yang boleh diubah pentadbir (D4, D22)
--    Setiap perubahan ialah baris baharu dengan tarikh mula, supaya laporan yang
--    sudah dihantar tidak berubah. Nilai semasa = baris terkini bagi kunci itu.
--    Nilai ialah CADANGAN penyedia sehingga JKAKS menetapkan had (F3, F4, F31, F32).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_setting` (
  `fw_setting_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(50) NOT NULL,
  `setting_value` VARCHAR(100) NOT NULL,
  `setting_effective_from` DATE NOT NULL DEFAULT '2026-01-01' COMMENT 'Nilai digunakan bagi rekod bertarikh dari tarikh ini; rekod lama kekal dengan had pada masanya',
  `setting_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_setting_id`),
  UNIQUE INDEX `idx_fw_setting_key_from` (`setting_key`, `setting_effective_from`),
  INDEX `idx_fw_setting_status` (`ref_status_id`),

  CONSTRAINT `fk_fw_setting_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `fw_setting` (`setting_key`, `setting_value`, `setting_description`, `created_by`, `ref_status_id`)
VALUES ('COLLECTION_DEADLINE_DAYS', '1', 'Rekod kutipan perlu dihantar dalam n hari selepas tarikh kutipan; lewat ditanda (D22, F31)', 1, 1),
    ('RECEIPT_DIFF_PCT', '5', 'Penjelasan wajib jika berat diterima berbeza lebih n% daripada jumlah kutipan (C3.8)', 1, 1),
    ('YIELD_MIN_PCT', '20', 'Had bawah julat rujukan kadar hasil kompos; di luar julat ialah nota, bukan ralat (F3)', 1, 1),
    ('YIELD_MAX_PCT', '40', 'Had atas julat rujukan kadar hasil kompos (F3)', 1, 1),
    ('UNUSUAL_MIN_COUNT', '3', 'Bilangan kutipan disahkan minimum sebelum semakan berat luar biasa (D4)', 1, 1),
    ('UNUSUAL_MAD_FACTOR', '6', 'Berat luar biasa jika melebihi median tambah n kali sisihan mutlak median (D4, F32)', 1, 1),
    ('UNUSUAL_RATIO', '3', 'Dan melebihi n kali median, atau kurang daripada median dibahagi n (D4, F4)', 1, 1),
    ('PHOTO_MAX_MB', '20', 'Saiz maksimum gambar penerimaan dalam MB (C3.10)', 1, 1),
    ('QUALITY_MOISTURE_MAX_PCT', '30', 'Ujian kualiti: kelembapan maksimum (%); di atas had ini tidak boleh Lulus (MS 1517)', 1, 1),
    ('QUALITY_ORGANIC_MIN_PCT', '50', 'Ujian kualiti: bahan organik minimum (%); di bawah had ini tidak boleh Lulus (MS 1517)', 1, 1);
