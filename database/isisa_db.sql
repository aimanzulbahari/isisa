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
    ('TICKET_IN_PROGRESS', 'Dalam Tindakan'), -- ID: 7
    ('TICKET_ON_HOLD', 'Ditangguhkan'), -- ID: 8
    ('TICKET_TRANSFERRED', 'Dipindahkan'), -- ID: 9
    ('TICKET_CLOSED', 'Ditutup'), -- ID: 10
    ('IN_PROGRESS', 'Dalam Proses'), -- ID: 11
    ('APPROVED', 'Diluluskan'), -- ID: 12
    ('NOT_APPROVED', 'Tidak Diluluskan'); -- ID: 13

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
VALUES
    ('SUPERADMIN', 'Superadmin', 1, 1),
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
VALUES
    ('DIRECTOR', 'Pengarah', 1, 1),
    ('DEPUTY_DIRECTOR', 'Timbalan Pengarah', 1, 1),
    ('ASSISTANT_DIRECTOR', 'Penolong Pengarah', 1, 1),
    ('OFFICER', 'Pegawai', 1, 1),
    ('ASSISTANT_OFFICER', 'Penolong Pegawai', 1, 1),
    ('ADMINISTRATIVE_ASSISTANT', 'Penolong Tadbir', 1, 1),
    ('CONTRACTOR', 'Kontraktor', 1, 1);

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
VALUES
    ('LOW', 'Rendah', 1, 1),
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
VALUES
    ('GENERAL', 'Umum', 1, 1);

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
VALUES
    ('SYSTEM', 'Sistem', 1, 1);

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
    ('EDUCATION', 'Pendidikan', 1, 1),
    ('AWARENESS', 'Kesedaran', 1, 1),
    ('PROMOTION', 'Promosi', 1, 1),
    ('RECYCLING', 'Kitar Semula', 1, 1),
    ('CLEANLINESS', 'Kebersihan', 1, 1),
    ('SUSTAINABILITY', 'Kelestarian', 1, 1),
    ('OTHERS', 'Lain-Lain', 1, 1);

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
VALUES
    ('COMMUNITY', 'Komuniti', 1, 1),
    ('STUDENT', 'Pelajar', 1, 1),
    ('GOVERNMENT_AGENCY', 'Agensi Kerajaan', 1, 1),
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
SET @col_office_ext := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'office_extension'
);
SET @col_office_ext_sql := IF(@col_office_ext = 0,
    'ALTER TABLE `users` ADD COLUMN `office_extension` VARCHAR(20) NULL DEFAULT NULL COMMENT ''Sambungan telefon pejabat'' AFTER `phone_number`',
    'SELECT ''users.office_extension already exists'' AS info');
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
  INDEX `idx_audits_auditable` (`auditable_type`, `auditable_id`),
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
SET @fk_audits_user := (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'audits' AND CONSTRAINT_NAME = 'fk_audits_user'
);
SET @fk_audits_sql := IF(@fk_audits_user = 0,
    'ALTER TABLE `audits` ADD CONSTRAINT `fk_audits_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL',
    'SELECT ''fk_audits_user already exists'' AS info');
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
  INDEX `idx_announcement_dates` (`announcement_start_date`, `announcement_end_date`),
  INDEX `idx_announcement_created_by` (`created_by`),
  INDEX `idx_announcement_updated_by` (`updated_by`),

-- Foreign Keys
  CONSTRAINT `fk_announcement_type`
    FOREIGN KEY (`announcement_type_id`)
    REFERENCES `ref_announcement_type` (`ref_announcement_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_announcement_status`
    FOREIGN KEY (`announcement_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_announcement_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_announcement_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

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
  INDEX `idx_maintenance_dates` (`maintenance_start_date`, `maintenance_end_date`),
  INDEX `idx_maintenance_officer` (`maintenance_officer_id`),
  INDEX `idx_maintenance_created_by` (`created_by`),
  INDEX `idx_maintenance_updated_by` (`updated_by`),

-- Foreign Keys
  CONSTRAINT `fk_maintenance_status`
    FOREIGN KEY (`maintenance_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_maintenance_officer`
    FOREIGN KEY (`maintenance_officer_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_maintenance_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_maintenance_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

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
INSERT IGNORE INTO `users` (
    `users_id`, `myID`, `fullname`, `dob`, `age`,
    `ref_role_id`, `email`, `password`, `created_by`, `ref_status_id`
)
VALUES (
    1,
    '010605100717',
    'Superadmin ISISA',
    '2001-01-01',
    TIMESTAMPDIFF(YEAR, '2001-01-01', CURDATE()),
    (SELECT `ref_role_id` FROM `ref_role` WHERE `ref_role_code` = 'SUPERADMIN'),
    'superadmin@isisa.local',
    '$2y$10$D9Yb1dJ05naDgW65UbM2JutYI75N0pCxYQxtFBCzmszHPUEutHBI.',  -- password hash only (the password itself is never stored)
    1,
    (SELECT `ref_status_id` FROM `ref_status` WHERE `ref_status_code` = 'ACTIVE')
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
PRIMARY KEY (`program_partnership_agency_id`),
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


-- ==========================================================================
-- 9. Modul Sisa Industri (PAKSI · MBSA)   (database/industrial_waste_schema.sql)
--    Perlu dijalankan selepas ref_status, ref_file_type dan users.
-- ==========================================================================

-- --------------------------------------------------------------------------
-- 9.1 ref_mbsa_seksyen (Seksyen 1–36 & Seksyen U1–U20)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_mbsa_seksyen` (
  `ref_mbsa_seksyen_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_mbsa_seksyen_code` VARCHAR(50) NOT NULL,
  `ref_mbsa_seksyen_description` VARCHAR(100) NOT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`ref_mbsa_seksyen_id`),
  UNIQUE INDEX `idx_ref_mbsa_seksyen_code` (`ref_mbsa_seksyen_code`),
  UNIQUE INDEX `idx_ref_mbsa_seksyen_desc` (`ref_mbsa_seksyen_description`),
  INDEX `idx_ref_mbsa_seksyen_sort` (`sort_order`),
  INDEX `idx_ref_mbsa_seksyen_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_mbsa_seksyen_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_mbsa_seksyen` (`ref_mbsa_seksyen_code`, `ref_mbsa_seksyen_description`, `sort_order`, `created_by`, `ref_status_id`) VALUES
  ('SEKSYEN_01', 'Seksyen 1', 1, 1, 1),
  ('SEKSYEN_02', 'Seksyen 2', 2, 1, 1),
  ('SEKSYEN_03', 'Seksyen 3', 3, 1, 1),
  ('SEKSYEN_04', 'Seksyen 4', 4, 1, 1),
  ('SEKSYEN_05', 'Seksyen 5', 5, 1, 1),
  ('SEKSYEN_06', 'Seksyen 6', 6, 1, 1),
  ('SEKSYEN_07', 'Seksyen 7', 7, 1, 1),
  ('SEKSYEN_08', 'Seksyen 8', 8, 1, 1),
  ('SEKSYEN_09', 'Seksyen 9', 9, 1, 1),
  ('SEKSYEN_10', 'Seksyen 10', 10, 1, 1),
  ('SEKSYEN_11', 'Seksyen 11', 11, 1, 1),
  ('SEKSYEN_12', 'Seksyen 12', 12, 1, 1),
  ('SEKSYEN_13', 'Seksyen 13', 13, 1, 1),
  ('SEKSYEN_14', 'Seksyen 14', 14, 1, 1),
  ('SEKSYEN_15', 'Seksyen 15', 15, 1, 1),
  ('SEKSYEN_16', 'Seksyen 16', 16, 1, 1),
  ('SEKSYEN_17', 'Seksyen 17', 17, 1, 1),
  ('SEKSYEN_18', 'Seksyen 18', 18, 1, 1),
  ('SEKSYEN_19', 'Seksyen 19', 19, 1, 1),
  ('SEKSYEN_20', 'Seksyen 20', 20, 1, 1),
  ('SEKSYEN_21', 'Seksyen 21', 21, 1, 1),
  ('SEKSYEN_22', 'Seksyen 22', 22, 1, 1),
  ('SEKSYEN_23', 'Seksyen 23', 23, 1, 1),
  ('SEKSYEN_24', 'Seksyen 24', 24, 1, 1),
  ('SEKSYEN_25', 'Seksyen 25', 25, 1, 1),
  ('SEKSYEN_26', 'Seksyen 26', 26, 1, 1),
  ('SEKSYEN_27', 'Seksyen 27', 27, 1, 1),
  ('SEKSYEN_28', 'Seksyen 28', 28, 1, 1),
  ('SEKSYEN_29', 'Seksyen 29', 29, 1, 1),
  ('SEKSYEN_30', 'Seksyen 30', 30, 1, 1),
  ('SEKSYEN_31', 'Seksyen 31', 31, 1, 1),
  ('SEKSYEN_32', 'Seksyen 32', 32, 1, 1),
  ('SEKSYEN_33', 'Seksyen 33', 33, 1, 1),
  ('SEKSYEN_34', 'Seksyen 34', 34, 1, 1),
  ('SEKSYEN_35', 'Seksyen 35', 35, 1, 1),
  ('SEKSYEN_36', 'Seksyen 36', 36, 1, 1),
  ('SEKSYEN_U01', 'Seksyen U1', 101, 1, 1),
  ('SEKSYEN_U02', 'Seksyen U2', 102, 1, 1),
  ('SEKSYEN_U03', 'Seksyen U3', 103, 1, 1),
  ('SEKSYEN_U04', 'Seksyen U4', 104, 1, 1),
  ('SEKSYEN_U05', 'Seksyen U5', 105, 1, 1),
  ('SEKSYEN_U06', 'Seksyen U6', 106, 1, 1),
  ('SEKSYEN_U07', 'Seksyen U7', 107, 1, 1),
  ('SEKSYEN_U08', 'Seksyen U8', 108, 1, 1),
  ('SEKSYEN_U09', 'Seksyen U9', 109, 1, 1),
  ('SEKSYEN_U10', 'Seksyen U10', 110, 1, 1),
  ('SEKSYEN_U11', 'Seksyen U11', 111, 1, 1),
  ('SEKSYEN_U12', 'Seksyen U12', 112, 1, 1),
  ('SEKSYEN_U13', 'Seksyen U13', 113, 1, 1),
  ('SEKSYEN_U14', 'Seksyen U14', 114, 1, 1),
  ('SEKSYEN_U15', 'Seksyen U15', 115, 1, 1),
  ('SEKSYEN_U16', 'Seksyen U16', 116, 1, 1),
  ('SEKSYEN_U17', 'Seksyen U17', 117, 1, 1),
  ('SEKSYEN_U18', 'Seksyen U18', 118, 1, 1),
  ('SEKSYEN_U19', 'Seksyen U19', 119, 1, 1),
  ('SEKSYEN_U20', 'Seksyen U20', 120, 1, 1);

-- --------------------------------------------------------------------------
-- 9.2 ref_paksi_business_type (Kod 01 – 46 Jenis Perniagaan / Aktiviti)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_paksi_business_type` (
  `ref_paksi_business_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_paksi_business_type_code` VARCHAR(10) NOT NULL,
  `ref_paksi_business_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`ref_paksi_business_type_id`),
  UNIQUE INDEX `idx_ref_paksi_business_code` (`ref_paksi_business_type_code`),
  UNIQUE INDEX `idx_ref_paksi_business_desc` (`ref_paksi_business_type_description`),
  INDEX `idx_ref_paksi_business_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_paksi_business_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_paksi_business_type` (`ref_paksi_business_type_code`, `ref_paksi_business_type_description`, `created_by`, `ref_status_id`) VALUES
  ('01', '01 - INDUSTRI ELEKTRIK', 1, 1),
  ('02', '02 - INDUSTRI PLASTIK', 1, 1),
  ('03', '03 - INDUSTRI GETAH', 1, 1),
  ('04', '04 - INDUSTRI LOGAM', 1, 1),
  ('05', '05 - INDUSTRI BAHAN KIMIA', 1, 1),
  ('06', '06 - INDUSTRI MAKANAN', 1, 1),
  ('07', '07 - INDUSTRI BENGKEL JENTERA', 1, 1),
  ('08', '08 - INDUSTRI KAYU / PAPAN', 1, 1),
  ('09', '09 - INDUSTRI KEJURUTERAAN', 1, 1),
  ('10', '10 - INDUSTRI MINUMAN', 1, 1),
  ('11', '11 - INDUSTRI PEMBUNGKUSAN', 1, 1),
  ('12', '12 - TRADING', 1, 1),
  ('13', '13 - INDUSTRI FARMASI', 1, 1),
  ('14', '14 - INDUSTRI KACA', 1, 1),
  ('15', '15 - PAMERAN RUANG PAMERAN', 1, 1),
  ('16', '16 - INDUSTRI BARANGAN KULIT', 1, 1),
  ('17', '17 - INDUSTRI BARANGAN BAYI', 1, 1),
  ('18', '18 - INDUSTRI PEMBINAAN', 1, 1),
  ('19', '19 - INDUSTRI TEKSTIL', 1, 1),
  ('20', '20 - MEMBUAT BARANGAN KECANTIKAN', 1, 1),
  ('21', '21 - INDUSTRI TELEKOMUNIKASI', 1, 1),
  ('22', '22 - INDUSTRI PERCETAKAN', 1, 1),
  ('23', '23 - INDUSTRI TEMBAKAU', 1, 1),
  ('24', '24 - INDUSTRI BAHAN LUSUH', 1, 1),
  ('25', '25 - INDUSTRI KENDERAAN', 1, 1),
  ('26', '26 - INDUSTRI PERSIAPAN HASIL DAGING', 1, 1),
  ('27', '27 - LESEN INDUSTRI KENDERAAN', 1, 1),
  ('28', '28 - INDUSTRI MEMBUAT KASUT', 1, 1),
  ('29', '29 - INDUSTRI PERABOT', 1, 1),
  ('30', '30 - INDUSTRI PENYELIDIKAN', 1, 1),
  ('31', '31 - INDUSTRI PENGANGKUTAN / KURIOR', 1, 1),
  ('32', '32 - INDUSTRI PERTANIAN / PENTERNAKAN', 1, 1),
  ('33', '33 - INDUSTRI KERTAS', 1, 1),
  ('34', '34 - INDUSTRI MAKANAN HAIWAN', 1, 1),
  ('35', '35 - INDUSTRI KOMPONEN KENDERAAN', 1, 1),
  ('36', '36 - INDUSTRI ELEKTRONIK', 1, 1),
  ('37', '37 - INDUSTRI PERALATAN RUMAHTANGGA', 1, 1),
  ('38', '38 - PERKHIDMATAN TAYAR', 1, 1),
  ('39', '39 - INDUSTRI MINYAK / GAS / CECAIR', 1, 1),
  ('40', '40 - INDUSTRI KONTRAKTOR', 1, 1),
  ('41', '41 - INDUSTRI PERALATAN PERKHEMAHAN', 1, 1),
  ('42', '42 - PELBAGAI LESEN INDUSTRI', 1, 1),
  ('43', '43 - INDUSTRI PERGUDANGAN / LOGISTIK', 1, 1),
  ('44', '44 - INDUSTRI SIMEN / KONKRIT', 1, 1),
  ('45', '45 - INDUSTRI KIMPALAN / FABRIKASI', 1, 1),
  ('46', '46 - LAIN-LAIN INDUSTRI', 1, 1);

-- --------------------------------------------------------------------------
-- 9.3 ref_paksi_waste_type (Jenis Sisa Industri)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_paksi_waste_type` (
  `ref_paksi_waste_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_paksi_waste_type_code` VARCHAR(50) NOT NULL,
  `ref_paksi_waste_type_description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`ref_paksi_waste_type_id`),
  UNIQUE INDEX `idx_ref_paksi_waste_code` (`ref_paksi_waste_type_code`),
  UNIQUE INDEX `idx_ref_paksi_waste_desc` (`ref_paksi_waste_type_description`),
  INDEX `idx_ref_paksi_waste_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_paksi_waste_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_paksi_waste_type` (`ref_paksi_waste_type_code`, `ref_paksi_waste_type_description`, `created_by`, `ref_status_id`) VALUES
  ('KERTAS_KADBOD', 'Kertas & Kadbod', 1, 1),
  ('PLASTIK', 'Plastik Industri / Pembungkusan', 1, 1),
  ('LOGAM_SKRAP', 'Logam & Besi Skrap', 1, 1),
  ('KAYU_PALET', 'Kayu & Palet', 1, 1),
  ('KACA', 'Kaca', 1, 1),
  ('MAKANAN_ORGANIK', 'Sisa Makanan & Organik', 1, 1),
  ('TEKSTIL_GETAH', 'Sisa Tekstil & Getah', 1, 1),
  ('PEPEJAL_AM', 'Sisa Pepejal Industri Am', 1, 1),
  ('LAIN_LAIN', 'Lain-lain', 1, 1);

-- --------------------------------------------------------------------------
-- 9.4 ref_paksi_collection_freq (Kekerapan Kutipan)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ref_paksi_collection_freq` (
  `ref_paksi_collection_freq_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_paksi_collection_freq_code` VARCHAR(50) NOT NULL,
  `ref_paksi_collection_freq_description` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`ref_paksi_collection_freq_id`),
  UNIQUE INDEX `idx_ref_paksi_freq_code` (`ref_paksi_collection_freq_code`),
  UNIQUE INDEX `idx_ref_paksi_freq_desc` (`ref_paksi_collection_freq_description`),
  INDEX `idx_ref_paksi_freq_status` (`ref_status_id`),

  CONSTRAINT `fk_ref_paksi_freq_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `ref_paksi_collection_freq` (`ref_paksi_collection_freq_code`, `ref_paksi_collection_freq_description`, `created_by`, `ref_status_id`) VALUES
  ('HARIAN', 'Harian', 1, 1),
  ('3X_SEMINGGU', '3 Kali Seminggu', 1, 1),
  ('MINGGUAN', 'Mingguan', 1, 1),
  ('2_MINGGU', 'Dua Minggu Sekali', 1, 1),
  ('BULANAN', 'Bulanan', 1, 1),
  ('ATAS_PERMINTAAN', 'Atas Permintaan', 1, 1);

-- --------------------------------------------------------------------------
-- 9.5 paksi_contractor (Panel Kontraktor Sisa Industri)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `paksi_contractor` (
  `paksi_contractor_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contractor_reference_no` VARCHAR(50) NOT NULL COMMENT 'cth: PKSI-2026-001',
  `contractor_name` VARCHAR(255) NOT NULL,
  `contractor_address` VARCHAR(500) NOT NULL,
  `ref_mbsa_seksyen_id` INT UNSIGNED NOT NULL,
  `paksi_appointment_date` DATE NOT NULL COMMENT 'Tarikh lantikan PAKSI',
  `certificate_file_name` VARCHAR(255) NULL DEFAULT NULL,
  `certificate_file_path` VARCHAR(255) NULL DEFAULT NULL,
  `ref_file_type_id` INT UNSIGNED NULL DEFAULT NULL,
  `file_registration_no` VARCHAR(100) NOT NULL COMMENT 'No. pendaftaran fail',
  `industrial_license_no` VARCHAR(100) NOT NULL COMMENT 'No. lesen industri',
  `waste_disposal_license_no` VARCHAR(100) NOT NULL COMMENT 'No. lesen buang sampah',
  `ssm_no` VARCHAR(100) NOT NULL COMMENT 'No. SSM',
  `total_lorry` INT UNSIGNED NOT NULL DEFAULT 1,
  `total_factory` INT UNSIGNED NOT NULL DEFAULT 0,
  `reporting_officer_name` VARCHAR(150) NOT NULL,
  `reporting_officer_phone` VARCHAR(30) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`paksi_contractor_id`),
  UNIQUE INDEX `idx_paksi_contractor_ref` (`contractor_reference_no`),
  INDEX `idx_paksi_contractor_seksyen` (`ref_mbsa_seksyen_id`),
  INDEX `idx_paksi_contractor_ssm` (`ssm_no`),
  INDEX `idx_paksi_contractor_created_by` (`created_by`),
  INDEX `idx_paksi_contractor_status` (`ref_status_id`),

  CONSTRAINT `fk_paksi_contractor_seksyen`
    FOREIGN KEY (`ref_mbsa_seksyen_id`) REFERENCES `ref_mbsa_seksyen` (`ref_mbsa_seksyen_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_paksi_contractor_file_type`
    FOREIGN KEY (`ref_file_type_id`) REFERENCES `ref_file_type` (`ref_file_type_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_contractor_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_contractor_updated_by`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_contractor_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 9.6 paksi_contractor_lorry (Slot Dinamik No. Plat Lori)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `paksi_contractor_lorry` (
  `paksi_contractor_lorry_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `paksi_contractor_id` BIGINT UNSIGNED NOT NULL,
  `lorry_plate_no` VARCHAR(30) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`paksi_contractor_lorry_id`),
  INDEX `idx_paksi_lorry_contractor` (`paksi_contractor_id`),
  INDEX `idx_paksi_lorry_plate` (`lorry_plate_no`),
  INDEX `idx_paksi_lorry_status` (`ref_status_id`),

  CONSTRAINT `fk_paksi_lorry_contractor`
    FOREIGN KEY (`paksi_contractor_id`) REFERENCES `paksi_contractor` (`paksi_contractor_id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_paksi_lorry_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 9.7 paksi_industry (Maklumat Industri di bawah Perkhidmatan PAKSI)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `paksi_industry` (
  `paksi_industry_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `industry_reference_no` VARCHAR(50) NOT NULL COMMENT 'cth: IND-2026-001',
  `paksi_contractor_id` BIGINT UNSIGNED NOT NULL,
  `industry_name` VARCHAR(255) NOT NULL,
  `industry_address` VARCHAR(500) NOT NULL,
  `ref_mbsa_seksyen_id` INT UNSIGNED NOT NULL,
  `reporting_date` DATE NOT NULL,
  `ref_paksi_business_type_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`paksi_industry_id`),
  UNIQUE INDEX `idx_paksi_industry_ref` (`industry_reference_no`),
  INDEX `idx_paksi_industry_contractor` (`paksi_contractor_id`),
  INDEX `idx_paksi_industry_seksyen` (`ref_mbsa_seksyen_id`),
  INDEX `idx_paksi_industry_business` (`ref_paksi_business_type_id`),
  INDEX `idx_paksi_industry_created_by` (`created_by`),
  INDEX `idx_paksi_industry_status` (`ref_status_id`),

  CONSTRAINT `fk_paksi_industry_contractor`
    FOREIGN KEY (`paksi_contractor_id`) REFERENCES `paksi_contractor` (`paksi_contractor_id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_paksi_industry_seksyen`
    FOREIGN KEY (`ref_mbsa_seksyen_id`) REFERENCES `ref_mbsa_seksyen` (`ref_mbsa_seksyen_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_paksi_industry_business`
    FOREIGN KEY (`ref_paksi_business_type_id`) REFERENCES `ref_paksi_business_type` (`ref_paksi_business_type_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_paksi_industry_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_industry_updated_by`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_industry_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 9.8 paksi_waste_report (Rekod Jenis & Kuantiti Sisa Industri)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `paksi_waste_report` (
  `paksi_waste_report_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_reference_no` VARCHAR(50) NOT NULL COMMENT 'cth: SISA-2026-001',
  `paksi_contractor_id` BIGINT UNSIGNED NOT NULL,
  `paksi_industry_id` BIGINT UNSIGNED NOT NULL,
  `ref_mbsa_seksyen_id` INT UNSIGNED NOT NULL,
  `report_date` DATE NOT NULL,
  `ref_paksi_waste_type_id` INT UNSIGNED NOT NULL,
  `waste_type_other` VARCHAR(255) NULL DEFAULT NULL,
  `quantity_metric_ton` DECIMAL(12, 3) NOT NULL COMMENT 'Unit Tan Metrik sahaja',
  `ref_paksi_collection_freq_id` INT UNSIGNED NOT NULL,
  `disposal_site_name` VARCHAR(255) NOT NULL,
  `disposal_site_address` VARCHAR(500) NOT NULL,
  `remarks` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`paksi_waste_report_id`),
  UNIQUE INDEX `idx_paksi_report_ref` (`report_reference_no`),
  INDEX `idx_paksi_report_contractor` (`paksi_contractor_id`),
  INDEX `idx_paksi_report_industry` (`paksi_industry_id`),
  INDEX `idx_paksi_report_seksyen` (`ref_mbsa_seksyen_id`),
  INDEX `idx_paksi_report_date` (`report_date`),
  INDEX `idx_paksi_report_created_by` (`created_by`),
  INDEX `idx_paksi_report_status` (`ref_status_id`),

  CONSTRAINT `fk_paksi_report_contractor`
    FOREIGN KEY (`paksi_contractor_id`) REFERENCES `paksi_contractor` (`paksi_contractor_id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_paksi_report_industry`
    FOREIGN KEY (`paksi_industry_id`) REFERENCES `paksi_industry` (`paksi_industry_id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_paksi_report_seksyen`
    FOREIGN KEY (`ref_mbsa_seksyen_id`) REFERENCES `ref_mbsa_seksyen` (`ref_mbsa_seksyen_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_paksi_report_waste_type`
    FOREIGN KEY (`ref_paksi_waste_type_id`) REFERENCES `ref_paksi_waste_type` (`ref_paksi_waste_type_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_paksi_report_freq`
    FOREIGN KEY (`ref_paksi_collection_freq_id`) REFERENCES `ref_paksi_collection_freq` (`ref_paksi_collection_freq_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_paksi_report_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_report_updated_by`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_report_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 9.9 paksi_waste_receipt (Slot Dinamik Resit Pelupusan)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `paksi_waste_receipt` (
  `paksi_waste_receipt_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `paksi_waste_report_id` BIGINT UNSIGNED NOT NULL,
  `receipt_no` VARCHAR(100) NOT NULL,
  `receipt_date` DATE NOT NULL,
  `attachment_file_name` VARCHAR(255) NULL DEFAULT NULL,
  `attachment_file_path` VARCHAR(255) NULL DEFAULT NULL,
  `ref_file_type_id` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

  PRIMARY KEY (`paksi_waste_receipt_id`),
  INDEX `idx_paksi_receipt_report` (`paksi_waste_report_id`),
  INDEX `idx_paksi_receipt_no` (`receipt_no`),
  INDEX `idx_paksi_receipt_status` (`ref_status_id`),

  CONSTRAINT `fk_paksi_receipt_report`
    FOREIGN KEY (`paksi_waste_report_id`) REFERENCES `paksi_waste_report` (`paksi_waste_report_id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_paksi_receipt_file_type`
    FOREIGN KEY (`ref_file_type_id`) REFERENCES `ref_file_type` (`ref_file_type_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_receipt_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_paksi_receipt_status`
    FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
