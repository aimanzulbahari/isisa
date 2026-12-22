-- ==========================================================================
-- ISISA - Database setup (isisa_db)
--
-- All files in database/migrations/, joined in the right order
-- (a table must come AFTER the tables its foreign keys point to).
--
-- Safe to run again: tables use "IF NOT EXISTS" and the starter data uses
-- "INSERT IGNORE", so nothing is deleted or duplicated.
--
-- Order:
--   1. ref_status                                  (used by almost every table)
--   2. ref_role, ref_role_type, ref_department, ref_branch, ref_division,
--      ref_states, ref_file_type, ref_severity,
--      ref_announcement_type, ref_helpdesk_type, ref_program_type,
--      ref_target_group                             (need only ref_status)
--   3. ref_section, system_info                    (need ref_department)
--   4. users                                       (needs the tables above)
--   5. login_logs, audits, sessions, ref_no_counters, helpdesk,
--      announcement, maintenance, data_backup
--   6. Starter user: Superadmin
--   7. Starter maintenance row (needs the Superadmin user)
--   8. program_basic_info, then program_target_group, program_partnership_agency,
--      program_objective, program_summary_planning, program_management_info
--  10. Shared waste tables: zone, ref_area_section, ref_facility_type, facility,
--      ref_contractor_type, contractor_company, vehicle, user_assignment (main-db/jadual_dikongsi.sql)
--  13. Sisa Binaan: ref_cw_* and cw_setting, plus the MRF and McSynergy rows in
--      facility and contractor_company (reference/cw_rujukan.sql),
--      then cw_* (main-db/cw_sisa_binaan.sql)
--
-- All reference migration files now contain data.
-- ==========================================================================

CREATE DATABASE IF NOT EXISTS `isisa_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `isisa_db`;

SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- 1. ref_status   (migrations/ref_status.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_status
CREATE TABLE IF NOT EXISTS `ref_status` (
  `ref_status_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_status_code` VARCHAR(50) NOT NULL,
  `ref_status_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

-- Primary Key & Indexing
PRIMARY KEY (`ref_status_id`),
  UNIQUE INDEX `idx_ref_status_code` (`ref_status_code`),
  INDEX `idx_ref_status_description` (`ref_status_description`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data permulaan & status log masuk
INSERT IGNORE INTO
    `ref_status` (
        `ref_status_code`,
        `ref_status_description`
    )
VALUES ('ACTIVE', 'Active'), -- ID: 1
    ('NOT_ACTIVE', 'Not Active'), -- ID: 2
    ('SUCCESS', 'Success'), -- ID: 3
    ('FAILED', 'Failed'), -- ID: 4
    ('LOCKED', 'Locked'), -- ID: 5
    ('TICKET_OPEN', 'Dibuka'), -- ID: 6
    (
        'TICKET_IN_PROGRESS',
        'Dalam Tindakan'
    ), -- ID: 7
    (
        'TICKET_ON_HOLD',
        'Ditangguhkan'
    ), -- ID: 8
    (
        'TICKET_TRANSFERRED',
        'Dipindahkan'
    ), -- ID: 9
    ('TICKET_CLOSED', 'Ditutup'), -- ID: 10
    ('IN_PROGRESS', 'Dalam Proses'), -- ID: 11
    ('APPROVED', 'Diluluskan'), -- ID: 12
    (
        'NOT_APPROVED',
        'Tidak Diluluskan'
    ), -- ID: 13
    ('CANCELLED', 'Dibatalkan'), -- ID: 14
    ('POSTPONED', 'Ditangguhkan'), -- ID: 15
    ('COMPLETED', 'Selesai'); -- ID: 16

-- --------------------------------------------------------------------------
-- 2. ref_role   (migrations/ref_role.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_role
CREATE TABLE IF NOT EXISTS `ref_role` (
  `ref_role_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_role_code` VARCHAR(50) NOT NULL,
  `ref_role_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key


PRIMARY KEY (`ref_role_id`),
  UNIQUE INDEX `idx_ref_role_code` (`ref_role_code`),
  INDEX `idx_ref_role_description` (`ref_role_description`),
  INDEX `idx_ref_role_status` (`ref_status_id`),
  INDEX `idx_ref_role_created_by` (`created_by`),

  CONSTRAINT `fk_ref_role_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data peranan (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_role` (
        `ref_role_code`,
        `ref_role_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES (
        'SUPERADMIN',
        'Superadmin',
        1,
        1
    ),
    ('ADMIN', 'Pentadbir', 1, 1),
    ('USERS', 'Pengguna', 1, 1),
    ('GUEST', 'Tetamu', 1, 1),
    ('REVIEWER', 'Penyemak', 1, 1),
    ('APPROVER', 'Pelulus', 1, 1);

-- --------------------------------------------------------------------------
-- 2. ref_role_type   (migrations/ref_role_type.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_role_type
CREATE TABLE IF NOT EXISTS `ref_role_type` (
  `ref_role_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_role_type_code` VARCHAR(50) NOT NULL,
  `ref_role_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_role_type_id`),
  UNIQUE INDEX `idx_ref_role_type_code` (`ref_role_type_code`),
  INDEX `idx_ref_role_type_description` (`ref_role_type_description`),
  INDEX `idx_ref_role_type_status` (`ref_status_id`),
  INDEX `idx_ref_role_type_created_by` (`created_by`),

  CONSTRAINT `fk_ref_role_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data jenis peranan (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_role_type` (
        `ref_role_type_code`,
        `ref_role_type_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES ('DIRECTOR', 'Pengarah', 1, 1),
    (
        'DEPUTY_DIRECTOR',
        'Timbalan Pengarah',
        1,
        1
    ),
    (
        'ASSISTANT_DIRECTOR',
        'Penolong Pengarah',
        1,
        1
    ),
    ('OFFICER', 'Pegawai', 1, 1),
    (
        'ASSISTANT_OFFICER',
        'Penolong Pegawai',
        1,
        1
    ),
    (
        'ADMINISTRATIVE_ASSISTANT',
        'Penolong Tadbir',
        1,
        1
    ),
    (
        'CONTRACTOR',
        'Kontraktor',
        1,
        1
    );

-- --------------------------------------------------------------------------
-- 2. ref_department   (migrations/ref_department.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_department
CREATE TABLE IF NOT EXISTS `ref_department` (
  `ref_department_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_department_code` VARCHAR(50) NOT NULL,
  `ref_department_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_department_id`),
  UNIQUE INDEX `idx_ref_department_code` (`ref_department_code`),
  INDEX `idx_ref_department_description` (`ref_department_description`),
  INDEX `idx_ref_department_status` (`ref_status_id`),
  INDEX `idx_ref_department_created_by` (`created_by`),
  
  CONSTRAINT `fk_ref_department_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data jabatan berdasarkan gambar (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_department` (
        `ref_department_code`,
        `ref_department_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES (
        'PDB',
        'Pejabat Datuk Bandar',
        1,
        1
    ),
    (
        'PTDB',
        'Pejabat Timbalan Datuk Bandar',
        1,
        1
    ),
    (
        'JKP',
        'Jabatan Khidmat Pengurusan',
        1,
        1
    ),
    (
        'JKW',
        'Jabatan Kewangan',
        1,
        1
    ),
    (
        'JPPH',
        'Jabatan Penilaian Dan Pengurusan Harta',
        1,
        1
    ),
    (
        'JKT',
        'Jabatan Kejuruteraan',
        1,
        1
    ),
    (
        'JPR',
        'Jabatan Perancangan',
        1,
        1
    ),
    (
        'JLS',
        'Jabatan Landskap',
        1,
        1
    ),
    (
        'JPL',
        'Jabatan Pelesenan',
        1,
        1
    ),
    (
        'JKPS',
        'Jabatan Kesihatan Persekitaran',
        1,
        1
    ),
    (
        'JBG',
        'Jabatan Bangunan',
        1,
        1
    ),
    (
        'JPK',
        'Jabatan Pembangunan Komuniti',
        1,
        1
    ),
    (
        'JPKU',
        'Jabatan Penguatkuasaan',
        1,
        1
    ),
    (
        'JKAKS',
        'Jabatan Kebersihan Awam & Kelestarian Sisa',
        1,
        1
    ),
    (
        'JDTM',
        'Jabatan Digital & Teknologi Maklumat',
        1,
        1
    ),
    (
        'JKPA',
        'Jabatan Korporat & Perhubungan Awam',
        1,
        1
    ),
    (
        'JPU',
        'Jabatan Perundangan',
        1,
        1
    ),
    (
        'JKUB',
        'Jabatan Kontrak & Ukur Bahan',
        1,
        1
    ),
    (
        'JPB',
        'Jabatan Pengangkutan Bandar',
        1,
        1
    );

-- --------------------------------------------------------------------------
-- 2. ref_branch   (migrations/ref_branch.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_branch
CREATE TABLE IF NOT EXISTS `ref_branch` (
  `ref_branch_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_branch_code` VARCHAR(50) NOT NULL,
  `ref_branch_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_branch_id`),
  UNIQUE INDEX `idx_ref_branch_code` (`ref_branch_code`),
  INDEX `idx_ref_branch_description` (`ref_branch_description`),
  INDEX `idx_ref_branch_status` (`ref_status_id`),
  INDEX `idx_ref_branch_created_by` (`created_by`),
  
  CONSTRAINT `fk_ref_branch_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data cawangan berdasarkan gambar (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_branch` (
        `ref_branch_code`,
        `ref_branch_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES (
        'PCSB',
        'Pejabat Cawangan Sungai Buloh',
        1,
        1
    ),
    (
        'PCKK',
        'Pejabat Cawangan Kota Kemuning',
        1,
        1
    ),
    (
        'PCSA',
        'Pejabat Cawangan Setia Alam',
        1,
        1
    );

-- --------------------------------------------------------------------------
-- 2. ref_division   (migrations/ref_division.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_division
CREATE TABLE IF NOT EXISTS `ref_division` (
  `ref_division_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_division_code` VARCHAR(50) NOT NULL,
  `ref_division_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_division_id`),
  UNIQUE INDEX `idx_ref_division_code` (`ref_division_code`),
  INDEX `idx_ref_division_description` (`ref_division_description`),
  INDEX `idx_ref_division_status` (`ref_status_id`),
  INDEX `idx_ref_division_created_by` (`created_by`),
  
  CONSTRAINT `fk_ref_division_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data bahagian berdasarkan gambar (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_division` (
        `ref_division_code`,
        `ref_division_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES (
        'BAD',
        'Bahagian Audit Dalam',
        1,
        1
    ),
    (
        'COB',
        'Bahagian Pesuruhjaya Bangunan (COB)',
        1,
        1
    ),
    (
        'OSC',
        'Bahagian Pusat Setempat (OSC)',
        1,
        1
    ),
    (
        'BI',
        'Bahagian Integriti',
        1,
        1
    );

-- --------------------------------------------------------------------------
-- 2. ref_states   (migrations/ref_states.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_states
CREATE TABLE IF NOT EXISTS `ref_states` (
  `ref_state_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_state_code` VARCHAR(50) NOT NULL,
  `ref_state_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_state_id`),
  UNIQUE INDEX `idx_ref_state_code` (`ref_state_code`),
  INDEX `idx_ref_state_description` (`ref_state_description`),
  INDEX `idx_ref_state_status` (`ref_status_id`),
  INDEX `idx_ref_state_created_by` (`created_by`),
  
  CONSTRAINT `fk_ref_state_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data negeri & wilayah persekutuan berdasarkan gambar (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_states` (
        `ref_state_code`,
        `ref_state_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES ('JHR', 'Johor', 1, 1),
    ('KDH', 'Kedah', 1, 1),
    ('KTN', 'Kelantan', 1, 1),
    ('MLK', 'Melaka', 1, 1),
    (
        'NSN',
        'Negeri Sembilan',
        1,
        1
    ),
    ('PHG', 'Pahang', 1, 1),
    ('PRK', 'Perak', 1, 1),
    ('PLS', 'Perlis', 1, 1),
    ('PNG', 'Pulau Pinang', 1, 1),
    ('SGR', 'Selangor', 1, 1),
    ('TRG', 'Terengganu', 1, 1),
    (
        'KUL',
        'Wilayah Persekutuan Kuala Lumpur',
        1,
        1
    ),
    (
        'PJY',
        'Wilayah Persekutuan Putrajaya',
        1,
        1
    ),
    ('SBH', 'Sabah', 1, 1),
    ('SWK', 'Sarawak', 1, 1),
    (
        'LBN',
        'Wilayah Persekutuan Labuan',
        1,
        1
    );

-- --------------------------------------------------------------------------
-- 2. ref_file_type   (migrations/ref_file_types.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_file_type
CREATE TABLE IF NOT EXISTS `ref_file_type` (
  `ref_file_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_file_type_code` VARCHAR(50) NOT NULL,
  `ref_file_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_file_type_id`),
  UNIQUE INDEX `idx_ref_file_type_code` (`ref_file_type_code`),
  INDEX `idx_ref_file_type_description` (`ref_file_type_description`),
  INDEX `idx_ref_file_type_status` (`ref_status_id`),
  INDEX `idx_ref_file_type_created_by` (`created_by`),
  
  CONSTRAINT `fk_ref_file_type_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan contoh data jenis fail umum (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_file_type` (
        `ref_file_type_code`,
        `ref_file_type_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES (
        'PDF',
        'Portable Document Format (.pdf)',
        1,
        1
    ),
    (
        'DOCX',
        'Microsoft Word Document (.docx)',
        1,
        1
    ),
    (
        'XLSX',
        'Microsoft Excel Spreadsheet (.xlsx)',
        1,
        1
    ),
    (
        'JPG',
        'JPEG Image (.jpg)',
        1,
        1
    ),
    (
        'PNG',
        'Portable Network Graphics (.png)',
        1,
        1
    );

-- --------------------------------------------------------------------------
-- 2. ref_severity   (migrations/ref_severity.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_severity
CREATE TABLE IF NOT EXISTS `ref_severity` (
  `ref_severity_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_severity_code` VARCHAR(50) NOT NULL,
  `ref_severity_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_severity_id`),
  UNIQUE INDEX `idx_ref_severity_code` (`ref_severity_code`),
  INDEX `idx_ref_severity_description` (`ref_severity_description`),
  INDEX `idx_ref_severity_status` (`ref_status_id`),
  INDEX `idx_ref_severity_created_by` (`created_by`),

  CONSTRAINT `fk_ref_severity_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data tahap keterukan (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_severity` (
        `ref_severity_code`,
        `ref_severity_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES ('LOW', 'Rendah', 1, 1),
    ('MEDIUM', 'Sederhana', 1, 1),
    ('HIGH', 'Tinggi', 1, 1),
    ('CRITICAL', 'Kritikal', 1, 1);

-- --------------------------------------------------------------------------
-- 2. ref_announcement_type   (migrations/ref_announcement_type.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_announcement_type
CREATE TABLE IF NOT EXISTS `ref_announcement_type` (
  `ref_announcement_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_announcement_type_code` VARCHAR(50) NOT NULL,
  `ref_announcement_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_announcement_type_id`),
  UNIQUE INDEX `idx_ref_announcement_type_code` (`ref_announcement_type_code`),
  INDEX `idx_ref_announcement_type_description` (`ref_announcement_type_description`),
  INDEX `idx_ref_announcement_type_status` (`ref_status_id`),
  INDEX `idx_ref_announcement_type_created_by` (`created_by`),

  CONSTRAINT `fk_ref_announcement_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data jenis pengumuman (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_announcement_type` (
        `ref_announcement_type_code`,
        `ref_announcement_type_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES ('GENERAL', 'Umum', 1, 1);

-- --------------------------------------------------------------------------
-- 2. ref_helpdesk_type   (migrations/ref_helpdesk_type.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_helpdesk_type
CREATE TABLE IF NOT EXISTS `ref_helpdesk_type` (
  `ref_helpdesk_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_helpdesk_type_code` VARCHAR(50) NOT NULL,
  `ref_helpdesk_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_helpdesk_type_id`),
  UNIQUE INDEX `idx_ref_helpdesk_type_code` (`ref_helpdesk_type_code`),
  INDEX `idx_ref_helpdesk_type_description` (`ref_helpdesk_type_description`),
  INDEX `idx_ref_helpdesk_type_status` (`ref_status_id`),
  INDEX `idx_ref_helpdesk_type_created_by` (`created_by`),

  CONSTRAINT `fk_ref_helpdesk_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data jenis helpdesk (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_helpdesk_type` (
        `ref_helpdesk_type_code`,
        `ref_helpdesk_type_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES ('SYSTEM', 'Sistem', 1, 1);

-- --------------------------------------------------------------------------
-- 2. ref_program_type   (migrations/reference/ref_program_type.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_program_type
CREATE TABLE IF NOT EXISTS `ref_program_type` (
  `ref_program_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_program_type_code` VARCHAR(50) NOT NULL,
  `ref_program_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_program_type_id`),
  UNIQUE INDEX `idx_ref_program_type_code` (`ref_program_type_code`),
  INDEX `idx_ref_program_type_description` (`ref_program_type_description`),
  INDEX `idx_ref_program_type_status` (`ref_status_id`),
  INDEX `idx_ref_program_type_created_by` (`created_by`),

  CONSTRAINT `fk_ref_program_type_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data jenis program (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_program_type` (
        `ref_program_type_code`,
        `ref_program_type_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES
    ('OPS_OTS', 'OPS OTS', 1, 1), -- ID: 1
    ('OPS_TASKFORCE', 'OPS TASKFORCE', 1, 1), -- ID: 2
    ('OPS_PEMBERSIHAN', 'OPS PEMBERSIHAN', 1, 1), -- ID: 3
    ('SPC_RORO', 'SPC RORO', 1, 1), -- ID: 4
    ('HCM', 'HCM', 1, 1), -- ID: 5
    ('KOMPOS', 'KOMPOS', 1, 1), -- ID: 6
    ('TANDAS', 'TANDAS', 1, 1), -- ID: 7
    ('GERAI', 'GERAI', 1, 1), -- ID: 8
    ('PASAR', 'PASAR', 1, 1), -- ID: 9
    ('REX', 'REX', 1, 1), -- ID: 10
    ('KIKOM', 'KIKOM', 1, 1), -- ID: 11
    ('SELESA', 'SELESA', 1, 1), -- ID: 12
    ('KARNIVAL', 'KARNIVAL', 1, 1), -- ID: 13
    ('HTPKS', 'HTPKS', 1, 1), -- ID: 14
    ('KBPSG', 'KBPSG', 1, 1), -- ID: 15
    ('PAKSI', 'PAKSI', 1, 1), -- ID: 16
    ('EAR', 'EAR', 1, 1), -- ID: 17
    ('OTHERS', 'LAIN-LAIN', 1, 1); -- ID: 18

-- --------------------------------------------------------------------------
-- 2. ref_target_group   (migrations/reference/ref_target_group.sql)
-- --------------------------------------------------------------------------
-- 1. Cipta jadual ref_target_group
CREATE TABLE IF NOT EXISTS `ref_target_group` (
  `ref_target_group_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_target_group_code` VARCHAR(50) NOT NULL,
  `ref_target_group_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`ref_target_group_id`),
  UNIQUE INDEX `idx_ref_target_group_code` (`ref_target_group_code`),
  INDEX `idx_ref_target_group_description` (`ref_target_group_description`),
  INDEX `idx_ref_target_group_status` (`ref_status_id`),
  INDEX `idx_ref_target_group_created_by` (`created_by`),

  CONSTRAINT `fk_ref_target_group_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Masukkan data kumpulan sasaran (created_by = 1, ref_status_id = 1)
INSERT IGNORE INTO
    `ref_target_group` (
        `ref_target_group_code`,
        `ref_target_group_description`,
        `created_by`,
        `ref_status_id`
    )
VALUES ('COMMUNITY', 'Komuniti', 1, 1),
    ('STUDENT', 'Pelajar', 1, 1),
    (
        'GOVERNMENT_AGENCY',
        'Agensi Kerajaan',
        1,
        1
    ),
    ('PRIVATE', 'Swasta', 1, 1),
    ('NGO', 'NGO', 1, 1),
    ('OTHERS', 'Lain-Lain', 1, 1);

-- --------------------------------------------------------------------------
-- 3. ref_section   (migrations/ref_section.sql)
-- --------------------------------------------------------------------------
-- Cipta jadual ref_section
CREATE TABLE IF NOT EXISTS `ref_section` (
  `ref_section_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_department_id` INT UNSIGNED NOT NULL,
  `ref_section_code` VARCHAR(50) NOT NULL,
  `ref_section_name` VARCHAR(255) NOT NULL COMMENT 'Nama seksyen',
  `ref_unit_name` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nama unit (pilihan)',
  `ref_section_description` VARCHAR(300) NULL DEFAULT NULL COMMENT 'Keterangan seksyen (textarea popup Tambah Seksyen)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Keys


PRIMARY KEY (`ref_section_id`),
  UNIQUE INDEX `idx_ref_section_code` (`ref_section_code`),
  INDEX `idx_ref_section_department` (`ref_department_id`),
  INDEX `idx_ref_section_name` (`ref_section_name`),
  INDEX `idx_ref_section_unit` (`ref_unit_name`),
  INDEX `idx_ref_section_status` (`ref_status_id`),
  INDEX `idx_ref_section_created_by` (`created_by`),
  
  CONSTRAINT `fk_ref_section_department` 
    FOREIGN KEY (`ref_department_id`) 
    REFERENCES `ref_department` (`ref_department_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT,

  CONSTRAINT `fk_ref_section_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 3. system_info   (migrations/system_info.sql)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `system_info` (
  `system_info_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `system_name` VARCHAR(150) NOT NULL,
  `system_short_name` VARCHAR(50) NULL DEFAULT NULL,
  `system_version` VARCHAR(20) NOT NULL DEFAULT '1.0.0',
  `organization_name` VARCHAR(255) NOT NULL,
  `system_department` INT UNSIGNED NULL DEFAULT NULL,
  `support_email` VARCHAR(150) NULL DEFAULT NULL,
  `support_phone` VARCHAR(50) NULL DEFAULT NULL,
  `logo_path` VARCHAR(255) NULL DEFAULT NULL,
  `agency_logo_path` VARCHAR(255) NULL DEFAULT NULL,
  `copyright_text` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`system_info_id`),
  INDEX `idx_system_info_department` (`system_department`),
  INDEX `idx_system_info_created_by` (`created_by`),
  
  CONSTRAINT `fk_system_info_department` 
    FOREIGN KEY (`system_department`) 
    REFERENCES `ref_department` (`ref_department_id`) 
    ON UPDATE CASCADE 
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 4. users   (migrations/users.sql)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `users_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `myID` VARCHAR(20) NOT NULL COMMENT 'IC Number (contoh: 900101105544)',
  `fullname` VARCHAR(255) NOT NULL,
  `dob` DATE NULL DEFAULT NULL COMMENT 'Tarikh lahir diekstrak daripada myID',
  `age` TINYINT UNSIGNED NULL DEFAULT NULL COMMENT 'Umur dikira secara automatik',
  `ref_role_id` INT UNSIGNED NOT NULL,
  `ref_role_type_id` INT UNSIGNED NULL DEFAULT NULL,
  `ref_department_id` INT UNSIGNED NULL DEFAULT NULL,
  `ref_branch_id` INT UNSIGNED NULL DEFAULT NULL,
  `ref_division_id` INT UNSIGNED NULL DEFAULT NULL,
  `ref_section_id` INT UNSIGNED NULL DEFAULT NULL,
  `position` VARCHAR(150) NULL DEFAULT NULL COMMENT 'Jawatan pengguna (contoh: Pegawai Kesihatan Persekitaran)',
  `phone_number` VARCHAR(20) NULL DEFAULT NULL,
  `office_extension` VARCHAR(20) NULL DEFAULT NULL COMMENT 'Sambungan telefon pejabat',
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key & Indexing
PRIMARY KEY (`users_id`),
UNIQUE INDEX `idx_users_myID` (`myID`),
UNIQUE INDEX `idx_users_email` (`email`),
INDEX `idx_users_fullname` (`fullname`),
INDEX `idx_users_role` (`ref_role_id`),
INDEX `idx_users_role_type` (`ref_role_type_id`),
INDEX `idx_users_department` (`ref_department_id`),
INDEX `idx_users_branch` (`ref_branch_id`),
INDEX `idx_users_division` (`ref_division_id`),
INDEX `idx_users_section` (`ref_section_id`),
INDEX `idx_users_status` (`ref_status_id`),
INDEX `idx_users_created_by` (`created_by`),

-- Foreign Keys

CONSTRAINT `fk_users_role` 
    FOREIGN KEY (`ref_role_id`) 
    REFERENCES `ref_role` (`ref_role_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT,

  CONSTRAINT `fk_users_role_type` 
    FOREIGN KEY (`ref_role_type_id`) 
    REFERENCES `ref_role_type` (`ref_role_type_id`) 
    ON UPDATE CASCADE 
    ON DELETE SET NULL,

  CONSTRAINT `fk_users_department` 
    FOREIGN KEY (`ref_department_id`) 
    REFERENCES `ref_department` (`ref_department_id`) 
    ON UPDATE CASCADE 
    ON DELETE SET NULL,

  CONSTRAINT `fk_users_branch` 
    FOREIGN KEY (`ref_branch_id`) 
    REFERENCES `ref_branch` (`ref_branch_id`) 
    ON UPDATE CASCADE 
    ON DELETE SET NULL,

  CONSTRAINT `fk_users_division` 
    FOREIGN KEY (`ref_division_id`) 
    REFERENCES `ref_division` (`ref_division_id`) 
    ON UPDATE CASCADE 
    ON DELETE SET NULL,

  CONSTRAINT `fk_users_section` 
    FOREIGN KEY (`ref_section_id`) 
    REFERENCES `ref_section` (`ref_section_id`) 
    ON UPDATE CASCADE 
    ON DELETE SET NULL,

  CONSTRAINT `fk_users_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If the `users` table already existed WITHOUT `office_extension` (the CREATE above skips an
-- existing table), add the column now. Does nothing when the column is already there.
SET
    @col_office_ext := (
        SELECT COUNT(*)
        FROM information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'users'
            AND COLUMN_NAME = 'office_extension'
    );

SET
    @col_office_ext_sql := IF(
        @col_office_ext = 0,
        'ALTER TABLE `users` ADD COLUMN `office_extension` VARCHAR(20) NULL DEFAULT NULL COMMENT ''Sambungan telefon pejabat'' AFTER `phone_number`',
        'SELECT ''users.office_extension already exists'' AS info'
    );

PREPARE col_office_ext_stmt FROM @col_office_ext_sql;

EXECUTE col_office_ext_stmt;

DEALLOCATE PREPARE col_office_ext_stmt;

-- --------------------------------------------------------------------------
-- 5. login_logs   (migrations/login_logs.sql)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_logs` (
  `login_log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `username_attempted` VARCHAR(150) NOT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL,
  `failure_reason` VARCHAR(255) NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` TEXT NULL DEFAULT NULL,
  `device_type` VARCHAR(50) NULL DEFAULT NULL,
  `session_id` VARCHAR(255) NULL DEFAULT NULL,
  `login_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `logout_at` TIMESTAMP NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`login_log_id`),
  INDEX `idx_login_logs_user_id` (`user_id`),
  INDEX `idx_login_logs_username` (`username_attempted`),
  INDEX `idx_login_logs_status` (`ref_status_id`),
  INDEX `idx_login_logs_ip` (`ip_address`),
  INDEX `idx_login_logs_login_at` (`login_at`),

  CONSTRAINT `fk_login_logs_user`
    FOREIGN KEY (`user_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_login_logs_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 5. audits   (migrations/audits.sql)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audits` (
  `audit_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `event` VARCHAR(50) NOT NULL COMMENT 'Contoh: CREATED, UPDATED, DELETED, RESTORED',
  `auditable_type` VARCHAR(150) NOT NULL COMMENT 'Nama jadual atau model yang terlibat',
  `auditable_id` BIGINT UNSIGNED NOT NULL COMMENT 'ID rekod yang diubah',
  `old_values` JSON NULL DEFAULT NULL COMMENT 'Nilai data sebelum perubahan',
  `new_values` JSON NULL DEFAULT NULL COMMENT 'Nilai data selepas perubahan',
  `url` TEXT NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

-- Primary Key & Indexing
PRIMARY KEY (`audit_id`),
INDEX `idx_audits_user_id` (`user_id`),
INDEX `idx_audits_auditable` (
    `auditable_type`,
    `auditable_id`
),
INDEX `idx_audits_event` (`event`),
INDEX `idx_audits_created_at` (`created_at`),

-- Foreign Key: the user who did the action (needs the `users` table to exist first).
-- ON DELETE SET NULL keeps the audit history if that user is deleted later.
CONSTRAINT `fk_audits_user`
    FOREIGN KEY (`user_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If the `audits` table already existed WITHOUT this foreign key (the line above skips an
-- existing table), add it now. Does nothing when the foreign key is already there.
SET
    @fk_audits_user := (
        SELECT COUNT(*)
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE
            CONSTRAINT_SCHEMA = DATABASE()
            AND TABLE_NAME = 'audits'
            AND CONSTRAINT_NAME = 'fk_audits_user'
    );

SET
    @fk_audits_sql := IF(
        @fk_audits_user = 0,
        'ALTER TABLE `audits` ADD CONSTRAINT `fk_audits_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL',
        'SELECT ''fk_audits_user already exists'' AS info'
    );

PREPARE fk_audits_stmt FROM @fk_audits_sql;

EXECUTE fk_audits_stmt;

DEALLOCATE PREPARE fk_audits_stmt;

-- --------------------------------------------------------------------------
-- 5. sessions   (migrations/session.sql)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
  `session_id` VARCHAR(255) NOT NULL,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `user_agent` TEXT NULL DEFAULT NULL,
  `payload` LONGTEXT NOT NULL,
  `last_activity` INT UNSIGNED NOT NULL,
  `expires_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

-- Primary Key & Indexing
PRIMARY KEY (`session_id`),
  INDEX `idx_sessions_user_id` (`user_id`),
  INDEX `idx_sessions_last_activity` (`last_activity`),
  INDEX `idx_sessions_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 5. ref_no_counters   (migrations/ref_no_counters.sql)
-- Running numbers for reference numbers such as ISISA/HD/2026/1/00001
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_no_counters` (
  `prefix` VARCHAR(30) NOT NULL COMMENT 'Contoh: ISISA/HD',
  `year` SMALLINT UNSIGNED NOT NULL,
  `last_no` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

-- Primary Key
PRIMARY KEY (`prefix`, `year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 5. helpdesk   (migrations/helpdesk.sql)
-- --------------------------------------------------------------------------
-- Aduan / tiket Helpdesk.
-- helpdesk_reference_no dijana oleh ref_no_counters (cth: ISISA/HD/2026/1/00001).
CREATE TABLE IF NOT EXISTS `helpdesk` (
  `helpdesk_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `helpdesk_reference_no` VARCHAR(50) NOT NULL COMMENT 'Contoh: ISISA/HD/2026/1/00001',
  `helpdesk_type_id` INT UNSIGNED NOT NULL,
  `helpdesk_severity_id` INT UNSIGNED NOT NULL,
  `helpdesk_title` VARCHAR(255) NOT NULL,
  `helpdesk_description` TEXT NOT NULL,
  `helpdesk_attachment` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Laluan fail lampiran',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `status_id` INT UNSIGNED NOT NULL DEFAULT 6 COMMENT 'ref_status: TICKET_OPEN, TICKET_IN_PROGRESS, ...',

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`helpdesk_id`),
  UNIQUE INDEX `idx_helpdesk_reference_no` (`helpdesk_reference_no`),
  INDEX `idx_helpdesk_type` (`helpdesk_type_id`),
  INDEX `idx_helpdesk_severity` (`helpdesk_severity_id`),
  INDEX `idx_helpdesk_title` (`helpdesk_title`),
  INDEX `idx_helpdesk_status` (`status_id`),
  INDEX `idx_helpdesk_created_by` (`created_by`),
  INDEX `idx_helpdesk_updated_by` (`updated_by`),
  INDEX `idx_helpdesk_created_at` (`created_at`),

  CONSTRAINT `fk_helpdesk_type`
    FOREIGN KEY (`helpdesk_type_id`)
    REFERENCES `ref_helpdesk_type` (`ref_helpdesk_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_helpdesk_severity`
    FOREIGN KEY (`helpdesk_severity_id`)
    REFERENCES `ref_severity` (`ref_severity_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_helpdesk_status`
    FOREIGN KEY (`status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_helpdesk_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_helpdesk_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 5. announcement   (migrations/announcement.sql)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcement` (
  `announcement_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `announcement_title` VARCHAR(255) NOT NULL,
  `announcement_type_id` INT UNSIGNED NOT NULL,
  `announcement_description` TEXT NULL DEFAULT NULL,
  `announcement_start_date` DATETIME NOT NULL COMMENT 'Pengumuman mula dipaparkan',
  `announcement_end_date` DATETIME NULL DEFAULT NULL COMMENT 'Pengumuman tamat dipaparkan (NULL = tiada tarikh tamat)',
  `announcement_status_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key & Indexing
PRIMARY KEY (`announcement_id`),
INDEX `idx_announcement_title` (`announcement_title`),
INDEX `idx_announcement_type` (`announcement_type_id`),
INDEX `idx_announcement_status` (`announcement_status_id`),
INDEX `idx_announcement_dates` (
    `announcement_start_date`,
    `announcement_end_date`
),
INDEX `idx_announcement_created_by` (`created_by`),
INDEX `idx_announcement_updated_by` (`updated_by`),

-- Foreign Keys
CONSTRAINT `fk_announcement_type` FOREIGN KEY (`announcement_type_id`) REFERENCES `ref_announcement_type` (`ref_announcement_type_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
CONSTRAINT `fk_announcement_status` FOREIGN KEY (`announcement_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
CONSTRAINT `fk_announcement_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
CONSTRAINT `fk_announcement_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,

-- The end date can not be before the start date
CONSTRAINT `chk_announcement_dates`
    CHECK (`announcement_end_date` IS NULL OR `announcement_end_date` >= `announcement_start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 5. maintenance   (migrations/maintenance.sql)
-- Penyelenggaraan (maintenance mode). Needs: ref_status and users.
-- --------------------------------------------------------------------------
-- Satu baris tetapan sahaja (maintenance_id = 1); borang "Kemaskini Penyelenggaraan" mengemas kini baris ini.
--
-- Pemetaan medan borang:
--   Set Status Penyelenggaraan        -> maintenance_status_id (ref_status: 1 = Penyelenggaraan Aktif, 2 = Penyelenggaraan Tidak Aktif)
--   Tarikh & Masa Mula                -> maintenance_start_date
--   Tarikh & Masa Tamat               -> maintenance_end_date
--   Pegawai Yang Bertanggungjawab     -> maintenance_officer_id (pengguna yang menyimpan; dirakam automatik)
--   Mesej Penyelenggaraan             -> maintenance_message (maks. 500 aksara)
--   Peranan Yang Boleh Akses Sistem   -> enam lajur allow_* (satu bagi setiap peranan ref_role; 1 = boleh masuk semasa penyelenggaraan)
-- Kotak akuan "Saya mengesahkan ..." hanya semakan borang dan tidak disimpan.
-- Tarikh mula/tamat dan pegawai boleh NULL supaya baris awal (Tidak Aktif) sah;
-- borang mewajibkan tarikh apabila status Aktif disimpan.
CREATE TABLE IF NOT EXISTS `maintenance` (
  `maintenance_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `maintenance_start_date` DATETIME NULL DEFAULT NULL COMMENT 'Tarikh & masa penyelenggaraan mula',
  `maintenance_end_date` DATETIME NULL DEFAULT NULL COMMENT 'Tarikh & masa penyelenggaraan tamat',
  `maintenance_officer_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pegawai yang bertanggungjawab (users)',
  `maintenance_message` VARCHAR(500) NULL DEFAULT NULL COMMENT 'Mesej dipaparkan kepada pengguna semasa penyelenggaraan',
  `allow_superadmin` TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Superadmin (ref_role_id 1) boleh akses',
  `allow_admin` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Admin / Pentadbir (ref_role_id 2) boleh akses',
  `allow_users` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Users / Pengguna (ref_role_id 3) boleh akses',
  `allow_guest` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Guest / Tetamu (ref_role_id 4) boleh akses',
  `allow_reviewer` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Reviewer / Penyemak (ref_role_id 5) boleh akses',
  `allow_approver` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Approver / Pelulus (ref_role_id 6) boleh akses',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `maintenance_status_id` INT UNSIGNED NOT NULL DEFAULT 2 COMMENT '1 = Penyelenggaraan Aktif, 2 = Penyelenggaraan Tidak Aktif (bertukar automatik kepada 2 apabila tarikh tamat berlalu)',

-- Primary Key & Indexing
PRIMARY KEY (`maintenance_id`),
INDEX `idx_maintenance_status` (`maintenance_status_id`),
INDEX `idx_maintenance_dates` (
    `maintenance_start_date`,
    `maintenance_end_date`
),
INDEX `idx_maintenance_officer` (`maintenance_officer_id`),
INDEX `idx_maintenance_created_by` (`created_by`),
INDEX `idx_maintenance_updated_by` (`updated_by`),

-- Foreign Keys
CONSTRAINT `fk_maintenance_status` FOREIGN KEY (`maintenance_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
CONSTRAINT `fk_maintenance_officer` FOREIGN KEY (`maintenance_officer_id`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
CONSTRAINT `fk_maintenance_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
CONSTRAINT `fk_maintenance_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,

-- Tarikh tamat tidak boleh sebelum tarikh mula
CONSTRAINT `chk_maintenance_dates`
    CHECK (`maintenance_end_date` IS NULL OR `maintenance_start_date` IS NULL OR `maintenance_end_date` >= `maintenance_start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 5. data_backup   (migrations/data_backup.sql)
-- Data backup records. Needs: ref_status and users.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `data_backup` (
  `data_backup_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `data_backup_code` VARCHAR(50) NOT NULL COMMENT 'Kod unik sandaran',
  `data_backup_name` VARCHAR(255) NOT NULL COMMENT 'Nama sandaran',
  `file_path` VARCHAR(255) NOT NULL COMMENT 'Laluan fail sandaran',
  `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Saiz fail dalam bait',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key & Indexing
PRIMARY KEY (`data_backup_id`),
UNIQUE INDEX `idx_data_backup_code` (`data_backup_code`),
INDEX `idx_data_backup_name` (`data_backup_name`),
INDEX `idx_data_backup_status` (`status_id`),
INDEX `idx_data_backup_created_by` (`created_by`),
INDEX `idx_data_backup_updated_by` (`updated_by`),
INDEX `idx_data_backup_created_at` (`created_at`),

-- Foreign Keys
CONSTRAINT `fk_data_backup_status`
    FOREIGN KEY (`status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_data_backup_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_data_backup_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 6. Starter user: SUPERADMIN
--
--   Login (IC number) : 010101010101        <- placeholder IC, change it later
--   Password          : set at setup time. Only its hash is stored below, never the password.
--
--   CHANGE THE PASSWORD after the first login (it was shared in a chat).
--   To set a new one: make a hash with
--     php -r "echo password_hash('YourPasswordHere', PASSWORD_DEFAULT);"
--   then run:  UPDATE `users` SET `password` = 'THE_HASH' WHERE `users_id` = 1;
--
--   users_id = 1 on purpose: the starter rows of the ref_* tables use created_by = 1.
--   The role and the status are looked up by CODE, so this still works if the IDs change.
-- --------------------------------------------------------------------------
INSERT IGNORE INTO
    `users` (
        `users_id`,
        `myID`,
        `fullname`,
        `dob`,
        `age`,
        `ref_role_id`,
        `email`,
        `password`,
        `created_by`,
        `ref_status_id`
    )
VALUES (
        1,
        '010605100717',
        'Superadmin ISISA',
        '2001-01-01',
        TIMESTAMPDIFF(YEAR, '2001-01-01', CURDATE()),
        (
            SELECT `ref_role_id`
            FROM `ref_role`
            WHERE
                `ref_role_code` = 'SUPERADMIN'
        ),
        'superadmin@isisa.local',
        '$2y$10$D9Yb1dJ05naDgW65UbM2JutYI75N0pCxYQxtFBCzmszHPUEutHBI.', -- password hash only (the password itself is never stored)
        1,
        (
            SELECT `ref_status_id`
            FROM `ref_status`
            WHERE
                `ref_status_code` = 'ACTIVE'
        )
    );

-- --------------------------------------------------------------------------
-- 7. Starter maintenance row (after the starter user, because created_by = 1)
-- --------------------------------------------------------------------------
-- Data awal: satu baris tetapan, Penyelenggaraan Tidak Aktif (status 2), hanya Superadmin dibenarkan (allow_* lain = 0).
INSERT IGNORE INTO
    `maintenance` (
        `maintenance_id`,
        `maintenance_status_id`,
        `created_by`
    )
VALUES (1, 2, 1);

-- --------------------------------------------------------------------------
-- 8. program_basic_info   (migrations/main-db/program_basic_info.sql)
-- --------------------------------------------------------------------------
-- Program Dan Aktiviti: maklumat asas program (Daftar Program, section 1).
-- Perlu dijalankan selepas ref_status, ref_program_type dan users.
CREATE TABLE IF NOT EXISTS `program_basic_info` (
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_reference_no` VARCHAR(50) NOT NULL COMMENT 'No. rujukan program (dijana oleh sistem)',
  `program_name` VARCHAR(255) NOT NULL COMMENT 'Nama program / aktiviti',
  `program_category` INT UNSIGNED NOT NULL COMMENT 'ref_program_type',
  `program_date` DATE NOT NULL,
  `program_time_start` TIME NOT NULL,
  `program_time_end` TIME NOT NULL,
  `program_location` VARCHAR(255) NOT NULL,
  `program_division_responsibility` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Bahagian / unit bertanggungjawab',
  `program_officer_coordinator` VARCHAR(150) NULL DEFAULT NULL COMMENT 'Pegawai penyelaras',
  `program_officer_executor` VARCHAR(150) NULL DEFAULT NULL COMMENT 'Pegawai pelaksana',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`program_basic_info_id`),
  UNIQUE INDEX `idx_program_basic_info_reference_no` (`program_reference_no`),
  INDEX `idx_program_basic_info_name` (`program_name`),
  INDEX `idx_program_basic_info_category` (`program_category`),
  INDEX `idx_program_basic_info_date` (`program_date`),
  INDEX `idx_program_basic_info_status` (`ref_status_id`),
  INDEX `idx_program_basic_info_created_by` (`created_by`),
  INDEX `idx_program_basic_info_updated_by` (`updated_by`),

  CONSTRAINT `fk_program_basic_info_category`
    FOREIGN KEY (`program_category`)
    REFERENCES `ref_program_type` (`ref_program_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_program_basic_info_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_program_basic_info_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_basic_info_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 8. program_target_group   (migrations/main-db/program_target_group.sql)
-- --------------------------------------------------------------------------
-- Program Dan Aktiviti: sasaran dan penglibatan peserta (Daftar Program, section 2).
-- Perlu dijalankan selepas program_basic_info, ref_target_group dan users.
CREATE TABLE IF NOT EXISTS `program_target_group` (
  `program_target_group_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_target_group` INT UNSIGNED NOT NULL COMMENT 'ref_target_group',
  `program_target_group_other` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Teks jika pilih Lain-Lain',
  `program_total_participant` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Jumlah peserta',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_target_group_id`),
INDEX `idx_program_target_group_program` (`program_basic_info_id`),
INDEX `idx_program_target_group_group` (`program_target_group`),
INDEX `idx_program_target_group_created_by` (`created_by`),
INDEX `idx_program_target_group_updated_by` (`updated_by`),

-- Apabila program dipadam, rekod sasarannya dipadam sekali

CONSTRAINT `fk_program_target_group_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_target_group_group`
    FOREIGN KEY (`program_target_group`)
    REFERENCES `ref_target_group` (`ref_target_group_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_program_target_group_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_target_group_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 8. program_agency_partnership   (migrations/main-db/program_agency_partnership.sql)
-- --------------------------------------------------------------------------
-- Program Dan Aktiviti: agensi dan rakan strategik (Daftar Program, section 3).
-- Satu program boleh ada banyak baris. Perlu dijalankan selepas program_basic_info dan users.
CREATE TABLE IF NOT EXISTS `program_partnership_agency` (
  `program_partnership_agency_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_agency_name` VARCHAR(255) NOT NULL COMMENT 'Nama agensi',
  `program_strategic_partner` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Rakan strategik',
  `program_role_description` TEXT NULL DEFAULT NULL COMMENT 'Peranan',
  `program_involvement` TEXT NULL DEFAULT NULL COMMENT 'Penglibatan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (
    `program_partnership_agency_id`
),
INDEX `idx_program_partnership_agency_program` (`program_basic_info_id`),
INDEX `idx_program_partnership_agency_name` (`program_agency_name`),
INDEX `idx_program_partnership_agency_created_by` (`created_by`),
INDEX `idx_program_partnership_agency_updated_by` (`updated_by`),

-- Apabila program dipadam, rekod agensinya dipadam sekali
CONSTRAINT `fk_program_partnership_agency_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_partnership_agency_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_partnership_agency_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 8. program_objective   (migrations/main-db/program_objective.sql)
-- --------------------------------------------------------------------------
-- Program Dan Aktiviti: objektif program (Daftar Program, section 4).
-- Satu program boleh ada banyak objektif. Perlu dijalankan selepas program_basic_info dan users.
CREATE TABLE IF NOT EXISTS `program_objective` (
  `program_objective_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_objective_info` TEXT NOT NULL COMMENT 'Objektif program',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_objective_id`),
INDEX `idx_program_objective_program` (`program_basic_info_id`),
INDEX `idx_program_objective_created_by` (`created_by`),
INDEX `idx_program_objective_updated_by` (`updated_by`),

-- Apabila program dipadam, objektifnya dipadam sekali

CONSTRAINT `fk_program_objective_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_objective_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_objective_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 8. program_summary_Planing   (migrations/main-db/program_summary_Planing.sql)
-- --------------------------------------------------------------------------
-- Program Dan Aktiviti: ringkasan perancangan dan pelaksanaan (Daftar Program, section 5).
-- Setiap pengisian / aktiviti disimpan sebagai satu baris. Perlu dijalankan selepas program_basic_info dan users.
CREATE TABLE IF NOT EXISTS `program_summary_planning` (
  `program_summary_planning_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_synopsis` TEXT NULL DEFAULT NULL COMMENT 'Sinopsis / penerangan program',
  `program_planning_activity` TEXT NULL DEFAULT NULL COMMENT 'Pengisian / aktiviti yang dirancang',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_summary_planning_id`),
INDEX `idx_program_summary_planning_program` (`program_basic_info_id`),
INDEX `idx_program_summary_planning_created_by` (`created_by`),
INDEX `idx_program_summary_planning_updated_by` (`updated_by`),

-- Apabila program dipadam, ringkasannya dipadam sekali
CONSTRAINT `fk_program_summary_planning_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_summary_planning_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_summary_planning_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 8. program_management_info   (migrations/main-db/program_management_info.sql)
-- --------------------------------------------------------------------------
-- Program Dan Aktiviti: maklumat pengurusan program, pilihan (Daftar Program, section 6).
-- Perlu dijalankan selepas ref_status, program_basic_info dan users.
CREATE TABLE IF NOT EXISTS `program_management_info` (
  `program_management_info_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_estimated_expenses` DECIMAL(15,2) NULL DEFAULT NULL COMMENT 'Anggaran perbelanjaan (RM)',
  `program_source_of_allocation` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Sumber peruntukan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'ref_status',

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_management_info_id`),
INDEX `idx_program_management_info_program` (`program_basic_info_id`),
INDEX `idx_program_management_info_status` (`ref_status_id`),
INDEX `idx_program_management_info_created_by` (`created_by`),
INDEX `idx_program_management_info_updated_by` (`updated_by`),

-- Apabila program dipadam, maklumat pengurusannya dipadam sekali
CONSTRAINT `fk_program_management_info_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_management_info_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_program_management_info_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_management_info_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cuti Umum (public holidays)
-- Needs: ref_status and users (create them first).
CREATE TABLE IF NOT EXISTS `public_holiday` (
  `public_holiday_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_holiday_name` VARCHAR(255) NOT NULL,
  `public_holiday_start_date` DATE NOT NULL COMMENT 'Tarikh cuti mula',
  `public_holiday_end_date` DATE NOT NULL COMMENT 'Tarikh cuti tamat (sama dengan tarikh mula jika sehari)',
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key & Indexing
PRIMARY KEY (`public_holiday_id`),
-- Two holidays may share a date, but the same holiday can not be saved twice
UNIQUE INDEX `uq_public_holiday_date_name` (
    `public_holiday_start_date`,
    `public_holiday_name`
),
INDEX `idx_public_holiday_dates` (
    `public_holiday_start_date`,
    `public_holiday_end_date`
),
INDEX `idx_public_holiday_status` (`ref_status_id`),
INDEX `idx_public_holiday_created_by` (`created_by`),
INDEX `idx_public_holiday_updated_by` (`updated_by`),

-- Foreign Keys
CONSTRAINT `fk_public_holiday_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
CONSTRAINT `fk_public_holiday_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
CONSTRAINT `fk_public_holiday_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,

-- The end date can not be before the start date
CONSTRAINT `chk_public_holiday_dates` CHECK (`public_holiday_end_date` >= `public_holiday_start_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- =====================================================================
-- Pengurusan Sisa > Sisa Binaan (MyModules/Waste-Management/Constrution-Waste)
-- Senarai rujukan dan had bagi fail trip McSynergy, diurus pentadbir di halaman
-- Senarai Rujukan. Semua jadual bermula dengan ref_cw_ atau cw_.
-- Jalankan selepas main-db/jadual_dikongsi.sql. Selamat dijalankan semula.
--
-- Turutan:
--   rekod dikongsi (MRF dalam facility, McSynergy dalam contractor_company),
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
