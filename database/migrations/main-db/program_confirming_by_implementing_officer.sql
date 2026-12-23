-- Program Dan Aktiviti: pengesahan pegawai pelaksana (Bahagian B, B6). Satu baris bagi setiap program.
-- Nama dan jawatan pegawai tidak disimpan di sini: ia diambil daripada users melalui program_officer_id.
-- Perlu dijalankan selepas program_basic_info, ref_status dan users.
CREATE TABLE IF NOT EXISTS `program_confirming_by_implementing_officer` (
  `program_confirming_by_implementing_officer_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_officer_declaration` INT UNSIGNED NULL DEFAULT NULL COMMENT 'ref_status: akuan pegawai pelaksana, Ya (18) = ditanda / Tidak (20) = tidak ditanda',
  `program_officer_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'users: pegawai yang mengesahkan dan menghantar laporan',
  `program_report_submitted_at` DATETIME NULL DEFAULT NULL COMMENT 'Masa laporan dihantar. NULL = belum dihantar, selepas diisi laporan dikunci',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_confirming_by_implementing_officer_id`),
  UNIQUE INDEX `idx_program_confirming_by_implementing_officer_program` (`program_basic_info_id`),
  INDEX `idx_program_confirming_by_implementing_officer_declaration` (`program_officer_declaration`),
  INDEX `idx_program_confirming_by_implementing_officer_officer` (`program_officer_id`),
  INDEX `idx_program_confirming_by_implementing_officer_created_by` (`created_by`),
  INDEX `idx_program_confirming_by_implementing_officer_updated_by` (`updated_by`),

  -- Apabila program dipadam, pengesahannya dipadam sekali
  CONSTRAINT `fk_program_confirming_by_implementing_officer_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_confirming_by_implementing_officer_declaration`
    FOREIGN KEY (`program_officer_declaration`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_program_confirming_by_implementing_officer_officer`
    FOREIGN KEY (`program_officer_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_confirming_by_implementing_officer_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_confirming_by_implementing_officer_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
