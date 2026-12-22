-- =====================================================================
-- Jadual dikongsi Pengurusan Sisa (ditambah oleh modul Sisa Makanan, 18 Dis 2026)
-- Zon, seksyen kawasan Shah Alam, fasiliti, syarikat kontraktor, kenderaan
-- dan pautan pengguna kepada zon/fasiliti/syarikat. Modul lain boleh guna:
--   - facility           : pusat kompos (Sisa Makanan), MRF (Sisa Binaan), lain-lain
--   - contractor_company : Sisa Makanan, Operasi dan Kontraktor, Sisa Binaan
--                          (perkhidmatan setiap syarikat dalam ref_contractor_type)
--   - vehicle            : kenderaan kontraktor dengan kapasiti muatan
--   - ref_area_section   : seksyen KAWASAN Shah Alam (bukan ref_section, iaitu
--                          seksyen organisasi MBSA), dengan zon kutipan
-- Jalankan selepas users. Selamat dijalankan semula (IF NOT EXISTS / INSERT IGNORE).
-- Tiada CHECK pada lajur foreign key: MySQL 8 tidak membenarkannya bersama
-- ON UPDATE CASCADE.
-- =====================================================================
SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- 1. Status aliran semakan (dikongsi modul yang ada pengesahan dua peringkat)
--    URS D1: Dalam Semakan, Perlu Pembetulan, Disahkan. C1.8: Dimohon.
--    ID diberi mengikut turutan (14 ke atas); tambah juga dalam core/config/app.php.
-- --------------------------------------------------------------------------
INSERT IGNORE INTO `ref_status` (`ref_status_code`, `ref_status_description`)
VALUES ('APPLIED', 'Dimohon'),
    ('UNDER_REVIEW', 'Dalam Semakan'),
    ('NEEDS_CORRECTION', 'Perlu Pembetulan'),
    ('VERIFIED', 'Disahkan');

-- --------------------------------------------------------------------------
-- 2. zone: zon operasi (URS H2.4). Penyelia zon dipaut melalui user_assignment.
--    Data permulaan: zon kutipan KSM 1 hingga KSM 8, seperti dalam laporan bulanan JKAKS
--    November 2026. Seksyen dipaut kepada zon melalui ref_area_section.zone_id.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `zone` (
  `zone_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `zone_code` VARCHAR(30) NOT NULL COMMENT 'Contoh: KSM1',
  `zone_name` VARCHAR(150) NOT NULL COMMENT 'Contoh: KSM 1',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`zone_id`),
  UNIQUE INDEX `idx_zone_code` (`zone_code`),
  INDEX `idx_zone_status` (`ref_status_id`),
  INDEX `idx_zone_created_by` (`created_by`),
  INDEX `idx_zone_updated_by` (`updated_by`),

  CONSTRAINT `fk_zone_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_zone_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_zone_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `zone` (`zone_code`, `zone_name`, `created_by`, `ref_status_id`)
VALUES ('KSM1', 'KSM 1', 1, 1),
    ('KSM2', 'KSM 2', 1, 1),
    ('KSM3', 'KSM 3', 1, 1),
    ('KSM4', 'KSM 4', 1, 1),
    ('KSM5', 'KSM 5', 1, 1),
    ('KSM6', 'KSM 6', 1, 1),
    ('KSM7', 'KSM 7', 1, 1),
    ('KSM8', 'KSM 8', 1, 1);

-- --------------------------------------------------------------------------
-- 3. ref_area_section: seksyen KAWASAN Shah Alam (contoh: Seksyen 7, U13).
--    Berbeza daripada ref_section, iaitu seksyen ORGANISASI MBSA (URS H2.5).
--    Senarai penuh daripada JKAKS / Jabatan Perancangan; tiada data permulaan.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_area_section` (
  `ref_area_section_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_area_section_code` VARCHAR(50) NOT NULL COMMENT 'Contoh: S07, U13',
  `ref_area_section_name` VARCHAR(150) NOT NULL COMMENT 'Contoh: Seksyen 7',
  `zone_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Zon kutipan dalam laporan bulanan; NULL jika di luar zon (contoh Sungai Buloh)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_area_section_id`),
  UNIQUE INDEX `idx_ref_area_section_code` (`ref_area_section_code`),
  INDEX `idx_ref_area_section_name` (`ref_area_section_name`),
  INDEX `idx_ref_area_section_zone` (`zone_id`),
  INDEX `idx_ref_area_section_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_area_section_zone`
    FOREIGN KEY (`zone_id`)
    REFERENCES `zone` (`zone_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_ref_area_section_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seksyen kawasan yang digunakan modul Sisa Makanan, dengan zon kutipannya (laporan JKAKS November 2026)
INSERT IGNORE INTO `ref_area_section` (`ref_area_section_code`, `ref_area_section_name`, `zone_id`, `created_by`, `ref_status_id`)
VALUES ('S02', 'Seksyen 2', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S03', 'Seksyen 3', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S04', 'Seksyen 4', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S06', 'Seksyen 6', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S07', 'Seksyen 7', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S08', 'Seksyen 8', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S09', 'Seksyen 9', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S10', 'Seksyen 10', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S11', 'Seksyen 11', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('S13', 'Seksyen 13', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 2'), 1, 1),
    ('S15', 'Seksyen 15', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 2'), 1, 1),
    ('S16', 'Seksyen 16', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 2'), 1, 1),
    ('S17', 'Seksyen 17', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 2'), 1, 1),
    ('S18', 'Seksyen 18', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 2'), 1, 1),
    ('S19', 'Seksyen 19', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 2'), 1, 1),
    ('S20', 'Seksyen 20', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 2'), 1, 1),
    ('S22', 'Seksyen 22', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 2'), 1, 1),
    ('S23', 'Seksyen 23', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 3'), 1, 1),
    ('S24', 'Seksyen 24', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 3'), 1, 1),
    ('S25', 'Seksyen 25', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 3'), 1, 1),
    ('S26', 'Seksyen 26', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 3'), 1, 1),
    ('S27', 'Seksyen 27', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 3'), 1, 1),
    ('S28', 'Seksyen 28', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 3'), 1, 1),
    ('S30', 'Seksyen 30', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 3'), 1, 1),
    ('S31', 'Seksyen 31', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 4'), 1, 1),
    ('S32', 'Seksyen 32', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 4'), 1, 1),
    ('S33', 'Seksyen 33', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 4'), 1, 1),
    ('S34', 'Seksyen 34', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 4'), 1, 1),
    ('S35', 'Seksyen 35', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 4'), 1, 1),
    ('S36', 'Seksyen 36', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 4'), 1, 1),
    ('U1', 'U1', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 5'), 1, 1),
    ('U2', 'U2', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 5'), 1, 1),
    ('U3', 'U3', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 5'), 1, 1),
    ('U5', 'U5', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 6'), 1, 1),
    ('U6', 'U6', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 6'), 1, 1),
    ('U8', 'U8', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 6'), 1, 1),
    ('U9', 'U9', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 6'), 1, 1),
    ('U10', 'U10', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 6'), 1, 1),
    ('U12', 'U12', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 1'), 1, 1),
    ('U13', 'U13', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 7'), 1, 1),
    ('U16', 'U16', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 8'), 1, 1),
    ('U17', 'U17', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 8'), 1, 1),
    ('U18', 'U18', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 8'), 1, 1),
    ('U19', 'U19', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 8'), 1, 1),
    ('U20', 'U20', (SELECT `zone_id` FROM `zone` WHERE `zone_name` = 'KSM 8'), 1, 1),
    ('SGB', 'Sungai Buloh', NULL, 1, 1);

-- --------------------------------------------------------------------------
-- 4. ref_facility_type: jenis fasiliti
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_facility_type` (
  `ref_facility_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_facility_type_code` VARCHAR(50) NOT NULL,
  `ref_facility_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_facility_type_id`),
  UNIQUE INDEX `idx_ref_facility_type_code` (`ref_facility_type_code`),
  INDEX `idx_ref_facility_type_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_facility_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_facility_type` (`ref_facility_type_code`, `ref_facility_type_description`, `created_by`, `ref_status_id`)
VALUES ('COMPOST_CENTRE', 'Pusat Kompos', 1, 1),
    ('MRF', 'Pusat Pemulihan Bahan (MRF)', 1, 1),
    ('OTHERS', 'Lain-Lain', 1, 1);

-- --------------------------------------------------------------------------
-- 5. facility: fasiliti dikongsi; bagi modul ini ialah pusat kompos (URS H2.2)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `facility` (
  `facility_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `facility_code` VARCHAR(30) NOT NULL COMMENT 'Contoh: PK01',
  `facility_name` VARCHAR(255) NOT NULL COMMENT 'Contoh: Pasar Seksyen 6',
  `ref_facility_type_id` INT UNSIGNED NOT NULL,
  `zone_id` INT UNSIGNED NULL DEFAULT NULL,
  `ref_area_section_id` INT UNSIGNED NULL DEFAULT NULL,
  `facility_address` VARCHAR(255) NULL DEFAULT NULL,
  `facility_daily_capacity_kg` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Kapasiti sehari bagi semua mesin di fasiliti (kg)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`facility_id`),
  UNIQUE INDEX `idx_facility_code` (`facility_code`),
  INDEX `idx_facility_name` (`facility_name`),
  INDEX `idx_facility_type` (`ref_facility_type_id`),
  INDEX `idx_facility_zone` (`zone_id`),
  INDEX `idx_facility_area_section` (`ref_area_section_id`),
  INDEX `idx_facility_status` (`ref_status_id`),
  INDEX `idx_facility_created_by` (`created_by`),
  INDEX `idx_facility_updated_by` (`updated_by`),

  CONSTRAINT `fk_facility_type`
    FOREIGN KEY (`ref_facility_type_id`)
    REFERENCES `ref_facility_type` (`ref_facility_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_facility_zone`
    FOREIGN KEY (`zone_id`)
    REFERENCES `zone` (`zone_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_facility_area_section`
    FOREIGN KEY (`ref_area_section_id`)
    REFERENCES `ref_area_section` (`ref_area_section_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_facility_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_facility_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_facility_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 6. contractor_company: syarikat kontraktor (URS H2.1)
--    Pengguna kontraktor (users, ref_role_type CONTRACTOR) dipaut melalui user_assignment.
--    ref_contractor_type menyatakan perkhidmatan syarikat, supaya setiap modul hanya
--    menawarkan syarikatnya sendiri: modul Sisa Makanan menawarkan jenis
--    FOOD_WASTE_COLLECTION sahaja, jadi McSynergy (pengendali MRF Sisa Binaan) tidak
--    muncul sebagai kontraktor kutipan sisa makanan. Jenis boleh kosong bagi syarikat
--    yang ditambah modul lain; syarikat itu tidak ditawarkan oleh modul yang menapis jenis.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_contractor_type` (
  `ref_contractor_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_contractor_type_code` VARCHAR(50) NOT NULL,
  `ref_contractor_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`ref_contractor_type_id`),
  UNIQUE INDEX `idx_ref_contractor_type_code` (`ref_contractor_type_code`),
  INDEX `idx_ref_contractor_type_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_contractor_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_contractor_type` (`ref_contractor_type_code`, `ref_contractor_type_description`, `created_by`, `ref_status_id`)
VALUES ('FOOD_WASTE_COLLECTION', 'Kutipan Sisa Makanan', 1, 1),
    ('MRF_OPERATOR', 'Pengendali MRF Sisa Binaan', 1, 1),
    ('OTHERS', 'Lain-Lain', 1, 1);

CREATE TABLE IF NOT EXISTS `contractor_company` (
  `contractor_company_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contractor_company_code` VARCHAR(30) NOT NULL COMMENT 'Contoh: KT01',
  `contractor_company_name` VARCHAR(255) NOT NULL,
  `ref_contractor_type_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Perkhidmatan syarikat (ref_contractor_type)',
  `contractor_contract_no` VARCHAR(100) NULL DEFAULT NULL COMMENT 'No. kontrak dengan MBSA',
  `zone_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Zon atau kawasan kontrak',
  `contractor_phone` VARCHAR(20) NULL DEFAULT NULL,
  `contractor_email` VARCHAR(150) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`contractor_company_id`),
  UNIQUE INDEX `idx_contractor_company_code` (`contractor_company_code`),
  INDEX `idx_contractor_company_name` (`contractor_company_name`),
  INDEX `idx_contractor_company_type` (`ref_contractor_type_id`),
  INDEX `idx_contractor_company_zone` (`zone_id`),
  INDEX `idx_contractor_company_status` (`ref_status_id`),
  INDEX `idx_contractor_company_created_by` (`created_by`),
  INDEX `idx_contractor_company_updated_by` (`updated_by`),

  CONSTRAINT `fk_contractor_company_type`
    FOREIGN KEY (`ref_contractor_type_id`)
    REFERENCES `ref_contractor_type` (`ref_contractor_type_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_contractor_company_zone`
    FOREIGN KEY (`zone_id`)
    REFERENCES `zone` (`zone_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_contractor_company_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_contractor_company_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_contractor_company_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jika contractor_company sudah wujud TANPA ref_contractor_type_id (CREATE di atas
-- melangkau jadual yang sudah ada), tambah lajur, indeks dan foreign key sekarang.
-- Tiada kesan jika lajur itu sudah ada.
SET
    @col_cc_type := (
        SELECT COUNT(*)
        FROM information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'contractor_company'
            AND COLUMN_NAME = 'ref_contractor_type_id'
    );

SET
    @col_cc_type_sql := IF(
        @col_cc_type = 0,
        'ALTER TABLE `contractor_company` ADD COLUMN `ref_contractor_type_id` INT UNSIGNED NULL DEFAULT NULL COMMENT ''Perkhidmatan syarikat (ref_contractor_type)'' AFTER `contractor_company_name`, ADD INDEX `idx_contractor_company_type` (`ref_contractor_type_id`), ADD CONSTRAINT `fk_contractor_company_type` FOREIGN KEY (`ref_contractor_type_id`) REFERENCES `ref_contractor_type` (`ref_contractor_type_id`) ON UPDATE CASCADE ON DELETE SET NULL',
        'SELECT ''contractor_company.ref_contractor_type_id already exists'' AS info'
    );

PREPARE col_cc_type_stmt FROM @col_cc_type_sql;

EXECUTE col_cc_type_stmt;

DEALLOCATE PREPARE col_cc_type_stmt;

-- --------------------------------------------------------------------------
-- 7. vehicle: kenderaan kontraktor dengan kapasiti muatan (URS H2.8, F30)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `vehicle` (
  `vehicle_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_registration_no` VARCHAR(20) NOT NULL COMMENT 'No. pendaftaran, contoh: BPK 4821',
  `vehicle_type` VARCHAR(100) NULL DEFAULT NULL COMMENT 'Contoh: Lori tong, Van',
  `vehicle_capacity_kg` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Kapasiti muatan; berat kutipan tidak boleh melebihi (D4)',
  `contractor_company_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`vehicle_id`),
  UNIQUE INDEX `idx_vehicle_registration_no` (`vehicle_registration_no`),
  INDEX `idx_vehicle_contractor` (`contractor_company_id`),
  INDEX `idx_vehicle_status` (`ref_status_id`),
  INDEX `idx_vehicle_created_by` (`created_by`),
  INDEX `idx_vehicle_updated_by` (`updated_by`),

  CONSTRAINT `fk_vehicle_contractor`
    FOREIGN KEY (`contractor_company_id`)
    REFERENCES `contractor_company` (`contractor_company_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_vehicle_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_vehicle_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_vehicle_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 8. user_assignment: pautan pengguna kepada zon, fasiliti atau syarikat (URS H2.6)
--    ZONE_SUPERVISOR -> zone_id      (penyelia zon nampak rekod zonnya sahaja)
--    FACILITY_STAFF  -> facility_id  (petugas terkunci kepada pusatnya)
--    CONTRACTOR      -> contractor_company_id
--    Hanya satu daripada tiga lajur diisi, mengikut jenis; disemak oleh aplikasi.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_assignment` (
  `user_assignment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `users_id` INT UNSIGNED NOT NULL,
  `assignment_type` VARCHAR(30) NOT NULL COMMENT 'ZONE_SUPERVISOR, FACILITY_STAFF atau CONTRACTOR',
  `zone_id` INT UNSIGNED NULL DEFAULT NULL,
  `facility_id` INT UNSIGNED NULL DEFAULT NULL,
  `contractor_company_id` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`user_assignment_id`),
  INDEX `idx_user_assignment_user` (`users_id`, `assignment_type`),
  INDEX `idx_user_assignment_zone` (`zone_id`),
  INDEX `idx_user_assignment_facility` (`facility_id`),
  INDEX `idx_user_assignment_contractor` (`contractor_company_id`),
  INDEX `idx_user_assignment_status` (`ref_status_id`),

  CONSTRAINT `chk_user_assignment_type`
    CHECK (`assignment_type` IN ('ZONE_SUPERVISOR', 'FACILITY_STAFF', 'CONTRACTOR')),

  CONSTRAINT `fk_user_assignment_user`
    FOREIGN KEY (`users_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_user_assignment_zone`
    FOREIGN KEY (`zone_id`)
    REFERENCES `zone` (`zone_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_user_assignment_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_user_assignment_contractor`
    FOREIGN KEY (`contractor_company_id`)
    REFERENCES `contractor_company` (`contractor_company_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_user_assignment_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
