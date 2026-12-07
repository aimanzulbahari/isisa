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
