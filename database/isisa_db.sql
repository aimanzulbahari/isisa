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
-- Pengurusan Sisa > Kitar Semula (MyModules/Waste-Management/Recycling)
-- Jadual modul Kitar Semula. Semua jadual bermula dengan ks_.
-- Jalankan selepas users. Selamat dijalankan semula (IF NOT EXISTS / INSERT IGNORE).
--
-- Aliran (maklum balas JKAKS): pengusaha MENGHANTAR data penerimaan bahan kitar semula
-- di pusat pengumpulan, kemudian jualan (output) kepada MBSA; JKAKS mengesahkan.
-- Status rekod: Draf -> Dihantar -> Disahkan / Perlu Pembetulan.
-- =====================================================================

-- Seksyen dan zon pentadbiran Shah Alam (untuk pusat, pengusaha dan kutipan)
CREATE TABLE IF NOT EXISTS `ks_seksyen` (
  `seksyen_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_seksyen` VARCHAR(20) NOT NULL,
  `nama_kawasan` VARCHAR(150) NOT NULL,
  `zon_pentadbiran` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`seksyen_id`),
  UNIQUE INDEX `uq_ks_seksyen_kod` (`kod_seksyen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pusat pengumpulan kitar semula (PKS)
CREATE TABLE IF NOT EXISTS `ks_pusat` (
  `pusat_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_pusat` VARCHAR(20) NOT NULL,
  `nama_pusat` VARCHAR(150) NOT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL,
  `alamat` VARCHAR(255) NULL DEFAULT NULL,
  `no_telefon` VARCHAR(20) NULL DEFAULT NULL,
  `kapasiti_tan` DECIMAL(10,2) NULL DEFAULT NULL,
  `status_operasi` ENUM('Beroperasi','Ditutup Sementara','Tidak Aktif') NOT NULL DEFAULT 'Beroperasi',
  PRIMARY KEY (`pusat_id`),
  UNIQUE INDEX `uq_ks_pusat_kod` (`kod_pusat`),
  CONSTRAINT `fk_ks_pusat_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `ks_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jenis bahan kitar semula; faktor_co2 = kg CO2e dielakkan bagi setiap kg dikitar semula
CREATE TABLE IF NOT EXISTS `ks_jenis_bahan` (
  `bahan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_bahan` VARCHAR(10) NOT NULL,
  `nama_bahan` VARCHAR(80) NOT NULL,
  `faktor_co2` DECIMAL(6,3) NOT NULL DEFAULT 0.000,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`bahan_id`),
  UNIQUE INDEX `uq_ks_bahan_kod` (`kod_bahan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pengusaha kitar semula (syarikat / persatuan / program yang menghantar data)
CREATE TABLE IF NOT EXISTS `ks_pengusaha` (
  `pengusaha_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_pengusaha` VARCHAR(20) NOT NULL,
  `nama_pengusaha` VARCHAR(150) NOT NULL,
  `no_pendaftaran` VARCHAR(50) NULL DEFAULT NULL,
  `pegawai_hubungan` VARCHAR(100) NULL DEFAULT NULL,
  `no_telefon` VARCHAR(20) NULL DEFAULT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`pengusaha_id`),
  UNIQUE INDEX `uq_ks_pengusaha_kod` (`kod_pengusaha`),
  CONSTRAINT `fk_ks_pengusaha_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `ks_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akaun pengguna ISISA yang mewakili pengusaha (biasanya peranan USERS, jenis Kontraktor).
-- Pengguna yang ada di sini hanya melihat dan menghantar rekod pengusahanya sendiri.
CREATE TABLE IF NOT EXISTS `ks_pengguna_pengusaha` (
  `users_id` INT UNSIGNED NOT NULL,
  `pengusaha_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`users_id`),
  INDEX `idx_ks_pp_pengusaha` (`pengusaha_id`),
  CONSTRAINT `fk_ks_pp_user` FOREIGN KEY (`users_id`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ks_pp_pengusaha` FOREIGN KEY (`pengusaha_id`) REFERENCES `ks_pengusaha` (`pengusaha_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ks_pp_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Penerimaan bahan di pusat pengumpulan (satu rekod bagi satu tempoh data)
CREATE TABLE IF NOT EXISTS `ks_penerimaan` (
  `penerimaan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_rujukan` VARCHAR(30) NULL DEFAULT NULL,
  `tarikh` DATE NOT NULL COMMENT 'Tempoh data: dari',
  `tempoh_tamat` DATE NULL DEFAULT NULL COMMENT 'Tempoh data: hingga (kosong = satu hari)',
  `pusat_id` INT UNSIGNED NOT NULL,
  `pengusaha_id` INT UNSIGNED NOT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Kawasan asal bahan',
  `kategori_kutipan` VARCHAR(40) NULL DEFAULT NULL,
  `no_kenderaan` VARCHAR(20) NULL DEFAULT NULL,
  `no_tiket_timbang` VARCHAR(40) NULL DEFAULT NULL,
  `no_rumah` VARCHAR(150) NULL DEFAULT NULL,
  `jenis_data` ENUM('Sebenar','Anggaran') NOT NULL DEFAULT 'Sebenar',
  `status` ENUM('Draf','Dihantar','Disahkan','Perlu Pembetulan') NOT NULL DEFAULT 'Draf',
  `tarikh_dihantar` DATETIME NULL DEFAULT NULL COMMENT 'Kali pertama dihantar (untuk status Lewat)',
  `catatan` TEXT NULL DEFAULT NULL,
  `ulasan_semakan` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Sebab dikembalikan untuk pembetulan',
  `disahkan_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `disahkan_pada` DATETIME NULL DEFAULT NULL,
  `dicipta_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dicipta_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dikemaskini_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dikemaskini_pada` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`penerimaan_id`),
  UNIQUE INDEX `uq_ks_penerimaan_ruj` (`no_rujukan`),
  INDEX `idx_ks_penerimaan_tarikh` (`tarikh`),
  INDEX `idx_ks_penerimaan_status` (`status`),
  CONSTRAINT `fk_ks_penerimaan_pusat` FOREIGN KEY (`pusat_id`) REFERENCES `ks_pusat` (`pusat_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_penerimaan_pengusaha` FOREIGN KEY (`pengusaha_id`) REFERENCES `ks_pengusaha` (`pengusaha_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_penerimaan_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `ks_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_penerimaan_sah` FOREIGN KEY (`disahkan_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_penerimaan_cipta` FOREIGN KEY (`dicipta_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_penerimaan_kemaskini` FOREIGN KEY (`dikemaskini_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Berat setiap bahan dalam satu penerimaan
CREATE TABLE IF NOT EXISTS `ks_penerimaan_item` (
  `item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `penerimaan_id` INT UNSIGNED NOT NULL,
  `bahan_id` INT UNSIGNED NOT NULL,
  `berat_diterima_kg` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`item_id`),
  INDEX `idx_ks_item_penerimaan` (`penerimaan_id`),
  CONSTRAINT `fk_ks_item_penerimaan` FOREIGN KEY (`penerimaan_id`) REFERENCES `ks_penerimaan` (`penerimaan_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ks_item_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `ks_jenis_bahan` (`bahan_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lampiran penerimaan (resit / tiket timbang / laporan asal). Fail dalam storage/uploads/kitar-semula/
CREATE TABLE IF NOT EXISTS `ks_dokumen` (
  `dokumen_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `penerimaan_id` INT UNSIGNED NOT NULL,
  `jenis` VARCHAR(30) NOT NULL,
  `nama_asal` VARCHAR(200) NOT NULL,
  `nama_simpan` VARCHAR(80) NOT NULL,
  `mime` VARCHAR(60) NOT NULL,
  `saiz_bait` INT UNSIGNED NOT NULL,
  `dimuat_naik_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dimuat_naik_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`dokumen_id`),
  INDEX `idx_ks_dokumen_penerimaan` (`penerimaan_id`),
  CONSTRAINT `fk_ks_dokumen_penerimaan` FOREIGN KEY (`penerimaan_id`) REFERENCES `ks_penerimaan` (`penerimaan_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ks_dokumen_user` FOREIGN KEY (`dimuat_naik_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Output & jualan: bahan yang dijual kepada MBSA (satu bil bagi satu pusat + bahan)
CREATE TABLE IF NOT EXISTS `ks_output` (
  `output_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_rujukan` VARCHAR(30) NULL DEFAULT NULL,
  `tarikh` DATE NOT NULL,
  `pusat_id` INT UNSIGNED NOT NULL,
  `pengusaha_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pengusaha yang menghantar (kosong = dimasukkan oleh JKAKS)',
  `bahan_id` INT UNSIGNED NOT NULL,
  `berat_kg` DECIMAL(12,2) NOT NULL,
  `jumlah_rm` DECIMAL(12,2) NULL DEFAULT NULL,
  `no_dokumen` VARCHAR(50) NULL DEFAULT NULL COMMENT 'No. bil / invois',
  `jenis_data` ENUM('Sebenar','Anggaran') NOT NULL DEFAULT 'Sebenar',
  `status` ENUM('Draf','Dihantar','Disahkan','Perlu Pembetulan') NOT NULL DEFAULT 'Draf',
  `tarikh_dihantar` DATETIME NULL DEFAULT NULL,
  `catatan` TEXT NULL DEFAULT NULL,
  `ulasan_semakan` VARCHAR(255) NULL DEFAULT NULL,
  `disahkan_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `disahkan_pada` DATETIME NULL DEFAULT NULL,
  `dicipta_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dicipta_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dikemaskini_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dikemaskini_pada` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`output_id`),
  UNIQUE INDEX `uq_ks_output_ruj` (`no_rujukan`),
  INDEX `idx_ks_output_tarikh` (`tarikh`),
  CONSTRAINT `fk_ks_output_pusat` FOREIGN KEY (`pusat_id`) REFERENCES `ks_pusat` (`pusat_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_output_pengusaha` FOREIGN KEY (`pengusaha_id`) REFERENCES `ks_pengusaha` (`pengusaha_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_output_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `ks_jenis_bahan` (`bahan_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_output_sah` FOREIGN KEY (`disahkan_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_output_cipta` FOREIGN KEY (`dicipta_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_output_kemaskini` FOREIGN KEY (`dikemaskini_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kompaun yang dikeluarkan oleh JKAKS
CREATE TABLE IF NOT EXISTS `ks_kompaun` (
  `kompaun_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_kompaun` VARCHAR(30) NOT NULL,
  `tarikh_kesalahan` DATE NOT NULL,
  `pengusaha_id` INT UNSIGNED NULL DEFAULT NULL,
  `nama_pesalah` VARCHAR(150) NOT NULL,
  `no_pendaftaran` VARCHAR(40) NULL DEFAULT NULL,
  `lokasi` VARCHAR(200) NULL DEFAULT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL,
  `kesalahan` VARCHAR(80) NOT NULL,
  `butiran` TEXT NULL DEFAULT NULL,
  `amaun_rm` DECIMAL(10,2) NOT NULL,
  `tarikh_akhir_bayar` DATE NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Belum dibayar',
  `tarikh_bayar` DATE NULL DEFAULT NULL,
  `amaun_dibayar` DECIMAL(10,2) NULL DEFAULT NULL,
  `no_resit` VARCHAR(40) NULL DEFAULT NULL,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `dikeluarkan_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dicipta_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dikemaskini_pada` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`kompaun_id`),
  UNIQUE INDEX `uq_ks_kompaun_no` (`no_kompaun`),
  CONSTRAINT `fk_ks_kompaun_pengusaha` FOREIGN KEY (`pengusaha_id`) REFERENCES `ks_pengusaha` (`pengusaha_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_kompaun_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `ks_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_kompaun_user` FOREIGN KEY (`dikeluarkan_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lokasi kitar semula untuk peta (daripada "Shah Alam Recycling Map")
CREATE TABLE IF NOT EXISTS `ks_lokasi` (
  `lokasi_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(150) NOT NULL,
  `kategori` VARCHAR(80) NOT NULL,
  `alamat` VARCHAR(255) NULL DEFAULT NULL,
  `keterangan` TEXT NULL DEFAULT NULL,
  `lat` DECIMAL(10,7) NOT NULL,
  `lng` DECIMAL(10,7) NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `dicipta_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lokasi_id`),
  INDEX `idx_ks_lokasi_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jumlah sisa pepejal ke tapak pelupusan sebulan (untuk Kadar Kitar Semula, KKS %)
CREATE TABLE IF NOT EXISTS `ks_sisa_bulanan` (
  `bulan` CHAR(7) NOT NULL COMMENT 'YYYY-MM',
  `sisa_tan` DECIMAL(12,2) NOT NULL,
  `sumber` VARCHAR(150) NULL DEFAULT NULL,
  `dikemaskini_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dikemaskini_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`bulan`),
  CONSTRAINT `fk_ks_sisa_user` FOREIGN KEY (`dikemaskini_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Data rujukan modul Kitar Semula (seksyen, pusat, bahan, pengusaha, lokasi peta).
-- Jalankan selepas ks_kitar_semula.sql. INSERT IGNORE: selamat dijalankan semula.

INSERT IGNORE INTO `ks_seksyen` (`seksyen_id`, `kod_seksyen`, `nama_kawasan`, `zon_pentadbiran`) VALUES
  ('1', 'S2', 'Seksyen 2', 'Zon 1'),
  ('2', 'S7', 'Seksyen 7', 'Zon 1'),
  ('3', 'S9', 'Seksyen 9', 'Zon 1'),
  ('4', 'S13', 'Seksyen 13', 'Zon 2'),
  ('5', 'S18', 'Seksyen 18', 'Zon 2'),
  ('6', 'S24', 'Seksyen 24', 'Zon 3'),
  ('7', 'U2', 'Seksyen U2 (TTDI Jaya)', 'Zon 4'),
  ('8', 'U5', 'Seksyen U5 (Subang Bestari)', 'Zon 4'),
  ('9', 'U10', 'Seksyen U10 (Puncak Perdana)', 'Zon 5'),
  ('10', 'U12', 'Seksyen U12 (Cahaya SPK)', 'Zon 5'),
  ('11', 'U13', 'Seksyen U13 (Setia Alam)', 'Zon 6'),
  ('12', 'S32', 'Seksyen 32 (Bukit Rimau)', 'Zon 3');

INSERT IGNORE INTO `ks_pusat` (`pusat_id`, `kod_pusat`, `nama_pusat`, `seksyen_id`, `alamat`, `no_telefon`, `kapasiti_tan`, `status_operasi`) VALUES
  ('1', 'PKS-01', 'Pusat Kitar Semula Seksyen 7', '2', 'Jalan Plumbum, Seksyen 7', '03-55101111', '40.00', 'Beroperasi'),
  ('2', 'PKS-02', 'Pusat Pengumpulan Kitar Semula Seksyen 13', '4', 'Persiaran Kayangan, Seksyen 13', '03-55102222', '25.00', 'Beroperasi'),
  ('3', 'PKS-03', 'Pusat Kitar Semula Setia Alam', '11', 'Setia Alam, Seksyen U13', '03-33413333', '30.00', 'Beroperasi'),
  ('4', 'PKS-04', 'Pusat Pengumpulan Puncak Perdana', '9', 'Puncak Perdana, Seksyen U10', '03-60214444', '15.00', 'Ditutup Sementara');

INSERT IGNORE INTO `ks_jenis_bahan` (`bahan_id`, `kod_bahan`, `nama_bahan`, `faktor_co2`, `aktif`) VALUES
  ('1', 'KRT', 'Kertas', '1.000', '1'),
  ('2', 'PLS', 'Plastik', '1.500', '1'),
  ('3', 'KCA', 'Kaca', '0.300', '1'),
  ('4', 'LGM', 'Logam', '4.000', '1'),
  ('5', 'TKS', 'Tekstil', '3.000', '1'),
  ('6', 'EWS', 'E-Waste', '1.000', '1'),
  ('7', 'MMT', 'Minyak Masak Terpakai', '2.500', '1'),
  ('8', 'LLN', 'Lain-lain', '0.500', '1');

INSERT IGNORE INTO `ks_pengusaha` (`pengusaha_id`, `kod_pengusaha`, `nama_pengusaha`, `no_pendaftaran`, `pegawai_hubungan`, `no_telefon`, `seksyen_id`, `aktif`) VALUES
  ('1', 'PGT-001', 'Unit Operasi Kitar Semula MBSA', 'MBSA-OPS-01', 'En. Rahim', '03-55105000', '2', '1'),
  ('2', 'PGT-002', 'Alam Flora Sdn Bhd (Kontrak Kitar Semula)', 'KTR/MBSA/2025/011', 'Pn. Salmah', '03-55106000', NULL, '1'),
  ('3', 'PGT-003', 'Syarikat Hijau Lestari Enterprise', 'KTR/MBSA/2025/027', 'En. Faizal', '012-3456789', '5', '1'),
  ('4', 'PGT-004', 'Persatuan Penduduk Seksyen 7', 'PPS7-2019', 'En. Kamal', '013-2223344', '2', '1'),
  ('5', 'PGT-005', 'Program Trash to Cash SK Seksyen 13', 'SKS13-T2C', 'Cikgu Aminah', '019-8887766', '4', '1'),
  ('6', 'PGT-006', 'Pasaraya Setia City', 'SSM 201501012345', 'En. Lim', '03-33429999', '11', '1'),
  ('7', 'PGT-007', 'Kompleks PKNS Shah Alam', 'SSM 197401000111', 'Pn. Rozita', '03-55137777', '1', '1'),
  ('8', 'PGT-008', 'Rukun Tetangga Seksyen U10', 'RT-U10-08', 'En. Hassan', '017-6655443', '9', '1');

-- Lokasi daripada Google My Maps "Shah Alam Recycling Map"
INSERT IGNORE INTO `ks_lokasi` (`lokasi_id`, `nama`, `kategori`, `alamat`, `keterangan`, `lat`, `lng`, `aktif`) VALUES
  ('1', 'Seksyen 2 - Pusat Kitar Semula Komuniti', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Zulkefli - 012-3534897', '3.0726877', '101.5109776', '1'),
  ('2', 'Seksyen 6 - Buy Back MBSA Recycle', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Zahid - 011-21433496', '3.0815454', '101.5088721', '1'),
  ('3', 'Seksyen U13 - Setia Alam Recycling Centre MBSA', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Puan Nurlisa - 013-3454557', '3.0998267', '101.4580874', '1'),
  ('4', 'Seksyen U2 - MBSA Recycling Centre', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Puan Nurlisa - 013-3454557', '3.1072775', '101.5597796', '1'),
  ('5', 'Seksyen U5 - Recycling Centre MBSA', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Puan Nurlisa - 013-3454557', '3.1598927', '101.5499264', '1'),
  ('6', 'Pusat Kitar Semula MBSA Seksyen 25 (Tzu Chi)', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'MBSA & Tzu Chi Mr Low - 012-7705202', '3.0309606', '101.5301404', '1'),
  ('7', 'KPT Recycle (Buy Back Bulky)', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Panel Rasmi Kitar Semula MBSA', '3.0254373', '101.4923782', '1'),
  ('8', 'MBSA U1 Recycling Centre', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Hafizi 010-4257338', '3.0809090', '101.5604259', '1'),
  ('9', 'MBSA U20 Recycling Centre', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Hariz Zakaria - 019-9152735', '3.2103294', '101.5615508', '1'),
  ('10', 'Pusat Pembelajaran Kitar Semula Kota Kemuning', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'MBSA & Tzu Chi (Puan Chew - 019-3251209)', '3.0059814', '101.5387501', '1'),
  ('11', 'Pusat Kitar Semula Komuniti Surau Al-Husna', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Mazlan Idrus - 012-2848084', '3.0554667', '101.5361672', '1'),
  ('12', 'Anjung Kitar Semula Komuniti Jalan Tuntung Seksyen 20', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Puan Nurlisa - 013-3454557', '3.0524539', '101.5378604', '1'),
  ('13', 'Pusat Kitar Semula Gerai U10 MBSA', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Syahmi - 010-2189497', '3.1336064', '101.4921808', '1'),
  ('14', 'Kabin Kitar Semula Tradisi Kampung Bukit Naga', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Abdurrahman - Persatuan Penduduk Bukit Naga\n016-3917882', '3.0047501', '101.5062512', '1'),
  ('15', 'Kabin Kitar Semula Tradisi Desa Impian Seksyen U17', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Encik Ahmad - 019-552 0240', '3.2175560', '101.5019720', '1'),
  ('16', 'Kabin Kitar Semula Seksyen 11', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Encik Satari - 60 19-346 5288', '3.0762462', '101.5303098', '1'),
  ('17', 'Pusat Kitar Semula Komuniti Bukit Jelutong', 'Pusat Kitar Semula (PKS) MBSA', NULL, NULL, '3.1145163', '101.5251319', '1'),
  ('18', 'Pusat Kitar Semula MBSA Seksyen 36', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Drop Off', '3.0344340', '101.4721692', '1'),
  ('19', 'Pusat Kitar Semula Komuniti Seksyen 24', 'Pusat Kitar Semula (PKS) MBSA', NULL, NULL, '3.0419960', '101.5227807', '1'),
  ('20', 'Pusat Kitar Semula Komuniti Seksyen 7', 'Pusat Kitar Semula (PKS) MBSA', NULL, NULL, '3.0810155', '101.4987907', '1'),
  ('21', 'Pusat Kitar Semula Komuniti Seksyen 30', 'Pusat Kitar Semula (PKS) MBSA', NULL, 'Jalan Universiti, Jalan Kebun\nMat Zin - 0192127442', '2.9619821', '101.5304299', '1'),
  ('22', 'Jalan 3/13B - PASS Bin Point', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0764301', '101.5097601', '1'),
  ('23', 'Jalan Sungai Congkak 32/47', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '2.9936964', '101.5280870', '1'),
  ('24', 'Jalan Bunga Buah 27/38', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.0161289', '101.5662281', '1'),
  ('25', 'Jalan Sungai Gapis 27/71', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.0113575', '101.5670411', '1'),
  ('26', 'Jalan Kemuning Permai 33/44', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.0168450', '101.5422285', '1'),
  ('27', 'Jalan Anggerik Tainia 31/112', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '2.9902037', '101.5314089', '1'),
  ('28', 'Jalan Anggerik Aranda', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.0020480', '101.5477455', '1'),
  ('29', 'Jalan Anggerik Doritis 31/124', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '2.9859342', '101.5380718', '1'),
  ('30', 'Jalan SP 2/9', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1529842', '101.5402999', '1'),
  ('31', 'Jalan Alfa U6/2', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1415652', '101.5262250', '1'),
  ('32', 'Jalan Matahari U5/102', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1674464', '101.5458574', '1'),
  ('33', 'Jalan Pluto U5/138', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1636129', '101.5373982', '1'),
  ('34', 'Jalan Ilham U2/14', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.0999178', '101.5544855', '1'),
  ('35', 'Jalan Pelapik U8/46', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1150499', '101.5257437', '1'),
  ('36', 'Jalan Jendela U8/20', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1094452', '101.5327760', '1'),
  ('37', 'Jalan Ungu U9/27', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1299677', '101.5173640', '1'),
  ('38', 'Jalan Bukit Badak', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1486962', '101.5303926', '1'),
  ('39', 'Jalan SP 1/2', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1550128', '101.5383891', '1'),
  ('40', 'Jalan Sastera U2/1', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.1026112', '101.5534638', '1'),
  ('41', 'Jalan Sungai Klang 32/1A', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '2.9816174', '101.5173434', '1'),
  ('42', 'Jalan Bazar U8/99', 'Recycle Drop Off Bin (Charity)', NULL, 'CRC BOX - 017-3638100\nEmail - community@crcbox.com.my', '3.0971248', '101.5392005', '1'),
  ('43', 'Jalan Ria 25/62', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0303725', '101.5351722', '1'),
  ('44', 'Jalan Sepadu 25/123', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0268209', '101.5441985', '1'),
  ('45', 'Jalan Serambi U8/125', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.1038278', '101.5271817', '1'),
  ('46', 'PASS Recycle Bin Point', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.1073126', '101.5357906', '1'),
  ('47', 'Recycle Bin Point', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.1149839', '101.5266913', '1'),
  ('48', 'Recycle Bin Point', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '2.9974834', '101.5261629', '1'),
  ('49', 'Jalan Sungai Burung 32/68 (PASS)', 'Recycle Drop Off Bin (Charity)', NULL, 'Jalan Sungai Burung 32/68\nPertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '2.9999645', '101.5280244', '1'),
  ('50', 'Jalan Setia Indah U13/10 (PASS)', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0992369', '101.4562283', '1'),
  ('51', 'Recycle Bin Point Jalan Anggerik Oncidium 31/71', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '2.9938110', '101.5440442', '1'),
  ('52', 'Recycle Bin Point Persiaran Anggerik Eria', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '2.9887308', '101.5327050', '1'),
  ('53', 'Recycle Bin Point', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0071523', '101.5353989', '1'),
  ('54', 'Recycle Bin Point Jalan Bait U8/1', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0969673', '101.5336418', '1'),
  ('55', 'Recycle Bin Point Jalan Elektron U16/N', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.1529981', '101.5148491', '1'),
  ('56', 'Recycle Bin Point Jalan Juruaudit U1/37', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0812413', '101.5598638', '1'),
  ('57', 'Recycle Bin Point Jalan Novelis U1/86A', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0979923', '101.5632854', '1'),
  ('58', 'Recycle Bin Point Jalan Tun Teja B 35/B', 'Recycle Drop Off Bin (Charity)', NULL, 'Pertubuhan Amal Seri Sinar\n016-9019737\nrecyclecharity.org', '3.0162944', '101.5135907', '1'),
  ('59', 'Pasar Seksyen 6', 'Clothes & Fabric Recycling', NULL, 'Drop Off', '3.0815668', '101.5089164', '1'),
  ('60', 'PKS Pintar Setia Alam', 'Clothes & Fabric Recycling', NULL, NULL, '3.0999338', '101.4581545', '1'),
  ('61', 'PKS Pinggiran Subang Seksyen U5', 'Clothes & Fabric Recycling', NULL, 'Drop Off', '3.1599395', '101.5499184', '1'),
  ('62', 'Jalan Plumbum AC/7AC', 'Clothes & Fabric Recycling', NULL, NULL, '3.0641682', '101.4896103', '1'),
  ('63', 'Jalan Serai Wangi N 16/N', 'Clothes & Fabric Recycling', NULL, NULL, '3.0576912', '101.4894491', '1'),
  ('64', 'PKS Jalan Saujana Indah, Seksyen U2', 'Clothes & Fabric Recycling', NULL, NULL, '3.1072929', '101.5597789', '1'),
  ('65', 'Jaya Grocer Eco Ardence - Used Cloth Drop Off', 'Clothes & Fabric Recycling', NULL, NULL, '3.0951126', '101.4806898', '1'),
  ('66', 'Gamuda Walk Mall - Used Cloth Drop Off', 'Clothes & Fabric Recycling', NULL, NULL, '3.0005954', '101.5335162', '1'),
  ('67', 'Kota Kemuning Recycle Centre', 'Clothes & Fabric Recycling', NULL, NULL, '3.0059183', '101.5387496', '1'),
  ('68', 'Pakaian Terpakai - Kabin Kitar Semula Seksyen 11', 'Clothes & Fabric Recycling', NULL, '+60 19-346 5288', '3.0763610', '101.5302080', '1'),
  ('69', 'Cloth Bin Jalan Kristal 7/78', 'Clothes & Fabric Recycling', NULL, NULL, '3.0752311', '101.4798770', '1'),
  ('70', 'Cloth Bin Persiaran Kayangan', 'Clothes & Fabric Recycling', NULL, NULL, '3.0709036', '101.4912795', '1'),
  ('71', 'Cloth Bin Seksyen 15 Persiaran Selangor', 'Clothes & Fabric Recycling', NULL, 'Lifeline Clothing Sdn Bhd', '3.0608589', '101.5074750', '1'),
  ('72', 'Cloth Bin MBI', 'Clothes & Fabric Recycling', NULL, NULL, '3.0746219', '101.5179220', '1'),
  ('73', 'Cloth Bin Pangsapuri Seri Mutiara', 'Clothes & Fabric Recycling', NULL, NULL, '3.1293525', '101.4686708', '1'),
  ('74', 'Cloth Bin Pejabat MPP Dewan Paya Jaras', 'Clothes & Fabric Recycling', NULL, NULL, '3.2011441', '101.5456304', '1'),
  ('75', 'Cloth Bin Opposite SK Bukit Jelutong', 'Clothes & Fabric Recycling', NULL, NULL, '3.1069065', '101.5309856', '1'),
  ('76', 'Fabric Recycling Pangsapuri Mentari', 'Clothes & Fabric Recycling', NULL, NULL, '3.1671605', '101.5396492', '1'),
  ('77', 'Cloth Bin Dewan Seri Nilam', 'Clothes & Fabric Recycling', NULL, NULL, '3.1810285', '101.5367229', '1'),
  ('78', 'Cloth Bin Kampong Telok Menegon', 'Clothes & Fabric Recycling', NULL, NULL, '3.0329934', '101.4777080', '1'),
  ('79', 'Cloth Bin Masjid al-Ikhlas', 'Clothes & Fabric Recycling', NULL, NULL, '3.0868001', '101.5449394', '1'),
  ('80', 'Cloth Bin Jalan 13/36', 'Clothes & Fabric Recycling', NULL, NULL, '3.0875838', '101.5481296', '1'),
  ('81', 'Cloth Bin Jalan 13/38', 'Clothes & Fabric Recycling', NULL, NULL, '3.0897235', '101.5449784', '1'),
  ('82', 'Cloth Bin Jalan Tepian 8/2', 'Clothes & Fabric Recycling', NULL, NULL, '3.0901521', '101.5110095', '1'),
  ('83', 'Cloth Bin Jalan Pinang D 18/D', 'Clothes & Fabric Recycling', NULL, NULL, '3.0444758', '101.5167828', '1'),
  ('84', 'Gas Malaysia Shah Alam', 'Clothes & Fabric Recycling', NULL, 'Pakaian Terpakai', '3.0811742', '101.5395356', '1'),
  ('85', 'Jabatan Alam Sekitar Negeri Selangor', 'Clothes & Fabric Recycling', NULL, 'Tong Pakaian Terpakai', '3.0833162', '101.5256079', '1'),
  ('86', 'Fabric Recycling Jalan Selar 17/26', 'Clothes & Fabric Recycling', NULL, 'Lifeline Clothing - Zaki 01135284915', '3.0442527', '101.5061647', '1'),
  ('87', 'Fabric Recycling Jalan Bidai U8/21', 'Clothes & Fabric Recycling', NULL, NULL, '3.1040088', '101.5224358', '1'),
  ('88', 'Used Cooking Oil (RM) Seksyen 6', 'Minyak Masak Terpakai', NULL, NULL, '3.0815775', '101.5088453', '1'),
  ('89', 'Used Cooking Oil (RM) Seksyen 17', 'Minyak Masak Terpakai', NULL, NULL, '3.0472381', '101.5035398', '1'),
  ('90', 'Used Cooking Oil Drop Off', 'Minyak Masak Terpakai', NULL, NULL, '3.1599382', '101.5498553', '1'),
  ('91', 'Fathopes Energy Sdn Bhd', 'Minyak Masak Terpakai', NULL, NULL, '3.1418396', '101.5392264', '1'),
  ('92', 'Drop Off/Voucher', 'Minyak Masak Terpakai', NULL, NULL, '3.0728055', '101.5110447', '1'),
  ('93', 'Kiosk Pintar (RM) Minyak Masak Terpakai', 'Minyak Masak Terpakai', NULL, '♻️✨ Hai warga SHAH ALAM!!!\nBerita baik – KIOSK PINTAR MINYAK MASAK TERPAKAI OIL2WANG YANG PERTAMA DI SHAH ALAM\n🔰Mula Operasi: 25 OGOS 2025\nMudah je nak guna👇\n1️⃣ Muat turun apps OIL2WANG dan daftar: https://play.google.com/store/apps/details?id=com.patsber.oil2wang\n2️⃣ Imbas kod QR di Kiosk\n3️⃣ Tuang minyak masak terpakai\n4️⃣ Tutup Pintu & bayaran akan dimasukkan ke Akaun anda.\nCara Penggunaan Kiosk Oil2Wang:\n📌https://youtu.be/S5FVOI_K1nc (B.Melayu)\n📌https://youtu.be/SKNTloF_vIM (English)\n———————————————————\n💰Harga Belian Minyak Masak Terpakai: RM2.50 bagi setiap (Kg)\n“Tuang Sisa Minyak,Wang Masuk Akaun”\n———————————————————\nLokasi Kiosk Oil2Wang\n📍Wisma MBSA\nTingkat G (Loading Bay)\nWaktu Operasi : Waktu Pejabat\n📍Pusat Kitar Semula Komuniti\nSeksyen 2\nWaktu Operasi : 24 JAM\n📍Pusat Kitar Semula Komuniti\nSeksyen U13 (Setia Alam)\nWaktu Operasi : 24 JAM\n———————————————————\n☎️ Oil2Wang Hotline - 012 8107987\n*untuk maklumat & pertanyaan\n♻️Jom sama-sama kita memanafaatkan kemudahan ini & menjaga kelestarian alam sekitar serta jana pendapatan 🫶🌍', '3.0998087', '101.4580430', '1'),
  ('94', 'Kiosk Pintar (RM) Minyak Masak Terpakai', 'Minyak Masak Terpakai', NULL, '♻️✨ Hai warga SHAH ALAM!!!\nBerita baik – KIOSK PINTAR MINYAK MASAK TERPAKAI OIL2WANG YANG PERTAMA DI SHAH ALAM\n🔰Mula Operasi: 25 OGOS 2025\nMudah je nak guna👇\n1️⃣ Muat turun apps OIL2WANG dan daftar: https://play.google.com/store/apps/details?id=com.patsber.oil2wang\n2️⃣ Imbas kod QR di Kiosk\n3️⃣ Tuang minyak masak terpakai\n4️⃣ Tutup Pintu & bayaran akan dimasukkan ke Akaun anda.\nCara Penggunaan Kiosk Oil2Wang:\n📌https://youtu.be/S5FVOI_K1nc (B.Melayu)\n📌https://youtu.be/SKNTloF_vIM (English)\n———————————————————\n💰Harga Belian Minyak Masak Terpakai: RM2.50 bagi setiap (Kg)\n“Tuang Sisa Minyak,Wang Masuk Akaun”\n———————————————————\nLokasi Kiosk Oil2Wang\n📍Wisma MBSA\nTingkat G (Loading Bay)\nWaktu Operasi : Waktu Pejabat\n📍Pusat Kitar Semula Komuniti\nSeksyen 2\nWaktu Operasi : 24 JAM\n📍Pusat Kitar Semula Komuniti\nSeksyen U13 (Setia Alam)\nWaktu Operasi : 24 JAM\n———————————————————\n☎️ Oil2Wang Hotline - 012 8107987\n*untuk maklumat & pertanyaan\n♻️Jom sama-sama kita memanafaatkan kemudahan ini & menjaga kelestarian alam sekitar serta jana pendapatan 🫶🌍', '3.0727373', '101.5112614', '1'),
  ('95', 'Kiosk Pintar (RM) Minyak Masak Terpakai', 'Minyak Masak Terpakai', NULL, '♻️✨ Hai warga SHAH ALAM!!!\nBerita baik – KIOSK PINTAR MINYAK MASAK TERPAKAI OIL2WANG YANG PERTAMA DI SHAH ALAM\n🔰Mula Operasi: 25 OGOS 2025\nMudah je nak guna👇\n1️⃣ Muat turun apps OIL2WANG dan daftar: https://play.google.com/store/apps/details?id=com.patsber.oil2wang\n2️⃣ Imbas kod QR di Kiosk\n3️⃣ Tuang minyak masak terpakai\n4️⃣ Tutup Pintu & bayaran akan dimasukkan ke Akaun anda.\nCara Penggunaan Kiosk Oil2Wang:\n📌https://youtu.be/S5FVOI_K1nc (B.Melayu)\n📌https://youtu.be/SKNTloF_vIM (English)\n———————————————————\n💰Harga Belian Minyak Masak Terpakai: RM2.50 bagi setiap (Kg)\n“Tuang Sisa Minyak,Wang Masuk Akaun”\n———————————————————\nLokasi Kiosk Oil2Wang\n📍Wisma MBSA\nTingkat G (Loading Bay)\nWaktu Operasi : Waktu Pejabat\n📍Pusat Kitar Semula Komuniti\nSeksyen 2\nWaktu Operasi : 24 JAM\n📍Pusat Kitar Semula Komuniti\nSeksyen U13 (Setia Alam)\nWaktu Operasi : 24 JAM\n———————————————————\n☎️ Oil2Wang Hotline - 012 8107987\n*untuk maklumat & pertanyaan\n♻️Jom sama-sama kita memanafaatkan kemudahan ini & menjaga kelestarian alam sekitar serta jana pendapatan 🫶🌍', '3.0736311', '101.5191495', '1'),
  ('96', 'U13 Food Waste Drop Off / Pengumpulan Sisa Makanan', 'Pusat Kompos Sisa Makanan', NULL, 'Pusat Kitar Semula Pintar Seksyen U13', '3.0998669', '101.4581571', '1'),
  ('97', 'U5 Food Waste Drop Off', 'Pusat Kompos Sisa Makanan', NULL, NULL, '3.1598846', '101.5498567', '1'),
  ('98', 'Pusat Kompos Pasar Seksyen 16', 'Pusat Kompos Sisa Makanan', NULL, 'Puan Asikin - 013-2028399', '3.0558108', '101.5062156', '1'),
  ('99', 'Pusat Kompos Pasar Seksyen 6', 'Pusat Kompos Sisa Makanan', NULL, 'Puan Asikin - 013-2028399', '3.0820542', '101.5084832', '1'),
  ('100', 'U2 Food Waste Drop Off', 'Pusat Kompos Sisa Makanan', NULL, NULL, '3.1072850', '101.5597872', '1'),
  ('101', 'Pusat Pemprosesan Sisa Makanan Black Soldier Fly', 'Pusat Kompos Sisa Makanan', NULL, 'Puan Asikin - 013-2028399', '3.0727235', '101.5112286', '1'),
  ('102', 'T-POT ELECTRICAL & ELECTRONICS SDN BHD', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.0059166', '101.4993053', '1'),
  ('103', 'Scrap Computer Trading Sdn Bhd', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.0613825', '101.5339097', '1'),
  ('104', 'Pusat Kitar Semula Pintar Seksyen U13 (MBSA)', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.0998267', '101.4580874', '1'),
  ('105', 'Pusat Kitar Semula MBSA Seksyen 2', 'Sisa Elektrik & Elektronik', NULL, '012-3534897', '3.0726810', '101.5110581', '1'),
  ('106', 'Recycle Drop Off Aeon Mall Bukit Raja', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.0619540', '101.4722891', '1'),
  ('107', 'Jaring Metal Industries Sdn. Bhd', 'Sisa Elektrik & Elektronik', NULL, NULL, '2.9846560', '101.5064836', '1'),
  ('108', 'Paka Recycle Sdn. Bhd.', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.0079355', '101.5103073', '1'),
  ('109', 'Pusat Kitar Semula MBSA Seksyen U2', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.1067526', '101.5600371', '1'),
  ('110', 'Pusat Kitar Semula MBSA Seksyen U5 Shah Alam', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.1601085', '101.5497067', '1'),
  ('111', 'Sri Muda MBSA Tzu Chi Recycling Centre', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.0312553', '101.5305927', '1'),
  ('112', 'Pusat Kitar Semula Komuniti Bukit Jelutong', 'Sisa Elektrik & Elektronik', NULL, NULL, '3.1145163', '101.5251319', '1'),
  ('113', 'Komuniti Tanjung Api Api', 'Kitar Semula Komuniti/Strata', NULL, 'Mat Zin Karim - 019-2127442', '2.9591332', '101.5317895', '1'),
  ('114', 'Masjid Alam Impian', 'Kitar Semula Komuniti/Strata', NULL, 'Program: Kempen Kitar Semula\nTempat : Tempat Letak Kereta MAI, No 2 Jalan Tun Teja 35/1, Alam Impian, Seksyen 35, 40470 SHAH ALAM\nMasa: :\t8 .00 am– 3.00 pm\nTarikh program:\n13 dan 14 hb. Mac 2021\n3 dan 4 hb. April 2021\n1 dan 2 hb. May 2021\n5 dan 6 hb. Jun 2021\n3 dan 4 hb. Julai 2021\n7 dan 8 hb. Ogos 2021\n4 dan 5 hb. September 2021\n2 dan 3 hb. Oktober 2021\n6 dan 7 hb. November 2021\n4 dan 5 hb. Disember 2021', '3.0261801', '101.5179185', '1'),
  ('115', 'Kitar Semula Strata MBSA & Nestle', 'Kitar Semula Komuniti/Strata', NULL, 'Blok 43 - 46, Jalan Bayam Merah 24/2\nHubungi: Izzul (013-308 1404)', '3.0422276', '101.5215571', '1'),
  ('116', 'Pangsapuri Lili - Kitar Semula Strata', 'Kitar Semula Komuniti/Strata', NULL, 'Program Kitar Strata Lembaga Perumahan & Hartanah Selangor', '3.1690884', '101.5152914', '1'),
  ('117', 'Pangsapuri Teratai - Kitar Semula Strata', 'Kitar Semula Komuniti/Strata', NULL, 'Program Kitar Strata Lembaga Perumahan & Hartanah Selangor', '3.1726109', '101.5150158', '1'),
  ('118', 'Pangsapuri Melati - Kitar Semula Strata', 'Kitar Semula Komuniti/Strata', NULL, 'Program Kitar Strata Lembaga Perumahan & Hartanah Selangor', '3.1697175', '101.5171755', '1'),
  ('119', 'Flat Proton TBC - Kitar Semula Strata', 'Kitar Semula Komuniti/Strata', NULL, 'Program Kitar Strata Lembaga Perumahan & Hartanah Selangor', '3.0229200', '101.5702870', '1'),
  ('120', 'Pangsapuri Rimau Indah - Kitar Semula Strata', 'Kitar Semula Komuniti/Strata', NULL, 'Program Kitar Strata Lembaga Perumahan & Hartanah Selangor', '2.9995412', '101.5208486', '1'),
  ('121', 'Apartment Belaian Bayu', 'Kitar Semula Komuniti/Strata', NULL, NULL, '3.0414550', '101.5176892', '1'),
  ('122', 'Kitar Semula Strata MBSA - Nestle', 'Kitar Semula Komuniti/Strata', NULL, 'Collection by KPT Recycles - 016-2108965', '3.0476393', '101.5233855', '1'),
  ('123', 'U2 Glass Bottle Collection', 'Botol Kaca/ Glass Bottles', NULL, NULL, '3.1071805', '101.5598141', '1'),
  ('124', 'U5 Glass Bottles Drop Off', 'Botol Kaca/ Glass Bottles', NULL, NULL, '3.1599717', '101.5498916', '1'),
  ('125', 'U13 Glass Bottles Drop Off', 'Botol Kaca/ Glass Bottles', NULL, NULL, '3.0998304', '101.4581336', '1'),
  ('126', 'Tzu Chi Glass Bottle Recycling', 'Botol Kaca/ Glass Bottles', NULL, NULL, '3.0055955', '101.5382822', '1'),
  ('127', 'Reading Hut/ Pondok Bacaan Tetrapak', 'Kotak Minuman Tetrapak', NULL, NULL, '3.0728437', '101.5111489', '1'),
  ('128', 'Tetrapak Bin U13 Setia Alam', 'Kotak Minuman Tetrapak', NULL, NULL, '3.0999164', '101.4581115', '1'),
  ('129', 'Tetrapak Bin U2 Shah Alam', 'Kotak Minuman Tetrapak', NULL, NULL, '3.1072440', '101.5597702', '1'),
  ('130', 'Tetrapak Bin U5 Bandar Pinggiran Subang', 'Kotak Minuman Tetrapak', NULL, 'Pusat Kitar Semula MBSA U5', '3.1598786', '101.5498982', '1'),
  ('131', 'Tetrapak Bin Section 31 (Tzu Chi)', 'Kotak Minuman Tetrapak', NULL, NULL, '3.0059814', '101.5387501', '1'),
  ('132', 'Tetrapak Bin Seksyen 6 (Pasar)', 'Kotak Minuman Tetrapak', NULL, NULL, '3.0816062', '101.5090166', '1'),
  ('133', 'Laman Upcycle - SK Bukit Rahman Putra', 'Sekolah/Institusi/Industri', NULL, NULL, '3.2278917', '101.5524124', '1'),
  ('134', 'Laman Upcycle - Sekolah Agama Menengah Paya Jaras (SEMAJU)', 'Sekolah/Institusi/Industri', NULL, NULL, '3.2099016', '101.5024504', '1'),
  ('135', 'Laman Upcycle - SJKT Bukit Darah', 'Sekolah/Institusi/Industri', NULL, NULL, '3.2200141', '101.5037551', '1'),
  ('136', 'Laman Upcycle - SK Merbau Sempak', 'Sekolah/Institusi/Industri', NULL, NULL, '3.2173857', '101.5125641', '1'),
  ('137', 'Laman Upcycle - SMK Subang', 'Sekolah/Institusi/Industri', NULL, NULL, '3.1522287', '101.5285541', '1'),
  ('138', 'Laman Upcycle - Sekolah Kebangsaan Bukit Jelutong', 'Sekolah/Institusi/Industri', NULL, NULL, '3.1069035', '101.5312473', '1'),
  ('139', 'Laman Upcycle - SK Alam Megah 3', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0022700', '101.5673800', '1'),
  ('140', 'Laman Upcycle - SK Bukit Kemuning (2)', 'Sekolah/Institusi/Industri', NULL, NULL, '2.9836495', '101.5412074', '1'),
  ('141', 'Laman Upcycle - Sekolah Kebangsaan Taman Sri Muda 2', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0336370', '101.5370932', '1'),
  ('142', 'Laman Upcycle - SMK Seksyen 19', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0511791', '101.5330115', '1'),
  ('143', 'Laman Upcycle - SK Seksyen 19', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0526400', '101.5262302', '1'),
  ('144', 'Laman Upcycle - SMK Seksyen 24 (2)', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0369869', '101.5170122', '1'),
  ('145', 'Laman Upcycle - SK Padang Jawa', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0531524', '101.4910412', '1'),
  ('146', 'Laman Upcycle - SMK Seksyen 11', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0734416', '101.5295003', '1'),
  ('147', 'Laman Upcycle - SMK Seksyen 9', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0888724', '101.5220692', '1'),
  ('148', 'Laman Upcycle - SK Seksyen 9', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0865639', '101.5226906', '1'),
  ('149', 'Laman Upcycle - SJKT Ladang Midlands', 'Sekolah/Institusi/Industri', NULL, NULL, '3.0684045', '101.4872872', '1');


