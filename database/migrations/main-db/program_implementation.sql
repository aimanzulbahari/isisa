-- Program Dan Aktiviti: pelaksanaan sebenar (Bahagian B, tab 1, 2, 3 dan 5). Satu baris bagi setiap program.
-- Perlu dijalankan selepas program_basic_info, ref_status dan users.
CREATE TABLE IF NOT EXISTS `program_implementation` (
  `program_implementation_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `actual_date` DATE NULL DEFAULT NULL COMMENT 'Tarikh sebenar',
  `actual_time_start` TIME NULL DEFAULT NULL COMMENT 'Masa mula sebenar',
  `actual_time_end` TIME NULL DEFAULT NULL COMMENT 'Masa tamat sebenar',
  `actual_location` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Lokasi sebenar',
  `actual_participants` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Jumlah peserta sebenar',
  `actual_summary` TEXT NULL DEFAULT NULL COMMENT 'Ringkasan pelaksanaan sebenar',
  `objective_achieved` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Objektif tercapai: Ya (18) / Sebahagian (19) / Tidak (20)',
  `report_declaration` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Akuan pegawai pelaksana',
  `submitted_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pegawai yang menghantar laporan',
  `submitted_at` DATETIME NULL DEFAULT NULL COMMENT 'NULL = masih draf',
  `ref_status_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Status sebenar: Selesai / Ditangguhkan / Dibatalkan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_implementation_id`),
  UNIQUE KEY `idx_program_implementation_program` (`program_basic_info_id`),
  INDEX `idx_program_implementation_status` (`ref_status_id`),
  INDEX `idx_program_implementation_objective` (`objective_achieved`),
  INDEX `idx_program_implementation_submitted_by` (`submitted_by`),
  INDEX `idx_program_implementation_created_by` (`created_by`),
  INDEX `idx_program_implementation_updated_by` (`updated_by`),

  CONSTRAINT `fk_program_implementation_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_implementation_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE,

  CONSTRAINT `fk_program_implementation_objective`
    FOREIGN KEY (`objective_achieved`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE,

  CONSTRAINT `fk_program_implementation_submitted_by`
    FOREIGN KEY (`submitted_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_implementation_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_implementation_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
