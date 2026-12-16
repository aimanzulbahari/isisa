-- Program Dan Aktiviti: penglibatan sebenar setiap agensi / rakan strategik (Bahagian B, B2). Satu program boleh ada banyak baris.
-- Perlu dijalankan selepas program_basic_info, program_partnership_agency dan users.
CREATE TABLE IF NOT EXISTS `program_implementation_details_agency` (
  `program_implementation_details_agency_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_partnership_agency_id` BIGINT UNSIGNED NOT NULL COMMENT 'Agensi yang dirancang',
  `actual_involvement` TEXT NULL DEFAULT NULL COMMENT 'Penglibatan sebenar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_implementation_details_agency_id`),
  UNIQUE KEY `idx_program_implementation_details_agency_partner` (`program_partnership_agency_id`),
  INDEX `idx_program_implementation_details_agency_program` (`program_basic_info_id`),
  INDEX `idx_program_implementation_details_agency_created_by` (`created_by`),
  INDEX `idx_program_implementation_details_agency_updated_by` (`updated_by`),

  CONSTRAINT `fk_program_implementation_details_agency_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_implementation_details_agency_partner`
    FOREIGN KEY (`program_partnership_agency_id`)
    REFERENCES `program_partnership_agency` (`program_partnership_agency_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_implementation_details_agency_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_implementation_details_agency_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
