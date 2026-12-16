-- Program Dan Aktiviti: maklumat sebenar program (Bahagian B, B1). Satu baris bagi setiap program.
-- Perlu dijalankan selepas program_basic_info, ref_status dan users.
CREATE TABLE IF NOT EXISTS `program_actual_information` (
  `program_actual_information_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_actual_date` DATE NULL DEFAULT NULL COMMENT 'Tarikh sebenar',
  `program_actual_start_time` TIME NULL DEFAULT NULL COMMENT 'Masa mula sebenar',
  `program_actual_end_time` TIME NULL DEFAULT NULL COMMENT 'Masa tamat sebenar',
  `program_actual_location` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Lokasi sebenar',
  `program_actual_status` INT UNSIGNED NULL DEFAULT NULL COMMENT 'ref_status: status sebenar (Selesai / Ditangguhkan / Dibatalkan)',
  `program_actual_participant` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Jumlah peserta sebenar',
  `program_actual_target_and_attendance` DECIMAL(6,2) NULL DEFAULT NULL COMMENT 'Perbezaan sasaran dan kehadiran (%): sebenar / sasaran x 100',
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'ref_status: status rekod (1 = Aktif)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_actual_information_id`),
  UNIQUE INDEX `idx_program_actual_information_program` (`program_basic_info_id`),
  INDEX `idx_program_actual_information_date` (`program_actual_date`),
  INDEX `idx_program_actual_information_actual_status` (`program_actual_status`),
  INDEX `idx_program_actual_information_status` (`ref_status_id`),
  INDEX `idx_program_actual_information_created_by` (`created_by`),
  INDEX `idx_program_actual_information_updated_by` (`updated_by`),

  -- Apabila program dipadam, maklumat sebenarnya dipadam sekali
  CONSTRAINT `fk_program_actual_information_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_actual_information_actual_status`
    FOREIGN KEY (`program_actual_status`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_program_actual_information_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_program_actual_information_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_actual_information_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
