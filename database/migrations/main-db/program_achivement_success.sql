-- Program Dan Aktiviti: pencapaian dan keberhasilan program (Bahagian B, B3). Satu baris bagi setiap program.
-- Perlu dijalankan selepas program_basic_info, ref_status dan users.
CREATE TABLE IF NOT EXISTS `program_achivement_success` (
  `program_achivement_success_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_objective_achieved` INT UNSIGNED NULL DEFAULT NULL COMMENT 'ref_status: objektif tercapai, Ya (18) / Sebahagian (19) / Tidak (20)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_achivement_success_id`),
  UNIQUE INDEX `idx_program_achivement_success_program` (`program_basic_info_id`),
  INDEX `idx_program_achivement_success_objective` (`program_objective_achieved`),
  INDEX `idx_program_achivement_success_created_by` (`created_by`),
  INDEX `idx_program_achivement_success_updated_by` (`updated_by`),

  -- Apabila program dipadam, pencapaiannya dipadam sekali
  CONSTRAINT `fk_program_achivement_success_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_achivement_success_objective`
    FOREIGN KEY (`program_objective_achieved`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_program_achivement_success_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_achivement_success_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
