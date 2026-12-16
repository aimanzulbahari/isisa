-- Program Dan Aktiviti: butiran pelaksanaan program (Bahagian B, B2). Satu baris bagi setiap program.
-- Perlu dijalankan selepas program_basic_info dan users.
CREATE TABLE IF NOT EXISTS `program_implementation_details` (
  `program_implementation_details_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_summary_implementation` TEXT NULL DEFAULT NULL COMMENT 'Ringkasan pelaksanaan sebenar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_implementation_details_id`),
  UNIQUE INDEX `idx_program_implementation_details_program` (`program_basic_info_id`),
  INDEX `idx_program_implementation_details_created_by` (`created_by`),
  INDEX `idx_program_implementation_details_updated_by` (`updated_by`),

  -- Apabila program dipadam, butiran pelaksanaannya dipadam sekali
  CONSTRAINT `fk_program_implementation_details_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_implementation_details_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_implementation_details_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
