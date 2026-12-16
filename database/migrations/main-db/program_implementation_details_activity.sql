-- Program Dan Aktiviti: status pelaksanaan setiap aktiviti yang dirancang (Bahagian B, B2). Satu program boleh ada banyak baris.
-- Perlu dijalankan selepas program_basic_info, program_summary_planning, ref_status dan users.
CREATE TABLE IF NOT EXISTS `program_implementation_details_activity` (
  `program_implementation_details_activity_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_summary_planning_id` BIGINT UNSIGNED NOT NULL COMMENT 'Aktiviti yang dirancang',
  `ref_status_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Status aktiviti: Selesai (16) / Tidak Dilaksanakan (17)',
  `activity_note` TEXT NULL DEFAULT NULL COMMENT 'Catatan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_implementation_details_activity_id`),
  UNIQUE KEY `idx_program_implementation_details_activity_planning` (`program_summary_planning_id`),
  INDEX `idx_program_implementation_details_activity_program` (`program_basic_info_id`),
  INDEX `idx_program_implementation_details_activity_status` (`ref_status_id`),
  INDEX `idx_program_implementation_details_activity_created_by` (`created_by`),
  INDEX `idx_program_implementation_details_activity_updated_by` (`updated_by`),

  CONSTRAINT `fk_program_implementation_details_activity_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_implementation_details_activity_planning`
    FOREIGN KEY (`program_summary_planning_id`)
    REFERENCES `program_summary_planning` (`program_summary_planning_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_implementation_details_activity_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE,

  CONSTRAINT `fk_program_implementation_details_activity_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_implementation_details_activity_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
