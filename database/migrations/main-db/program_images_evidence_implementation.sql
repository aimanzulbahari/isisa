-- Program Dan Aktiviti: gambar dan bukti pelaksanaan (Bahagian B, B4). Satu baris bagi setiap gambar.
-- Fail gambar disimpan dalam folder, database hanya simpan lokasinya. Perlu dijalankan selepas program_basic_info dan users.
CREATE TABLE IF NOT EXISTS `program_images_evidence_implementation` (
  `program_images_evidence_implementation_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `program_image_path` VARCHAR(255) NOT NULL COMMENT 'Lokasi fail gambar',
  `program_image_caption` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Keterangan gambar',
  `program_image_taken_at` DATETIME NULL DEFAULT NULL COMMENT 'Tarikh dan masa gambar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_images_evidence_implementation_id`),
  INDEX `idx_program_images_evidence_implementation_program` (`program_basic_info_id`),
  INDEX `idx_program_images_evidence_implementation_created_by` (`created_by`),
  INDEX `idx_program_images_evidence_implementation_updated_by` (`updated_by`),

  -- Apabila program dipadam, rekod gambarnya dipadam sekali
  CONSTRAINT `fk_program_images_evidence_implementation_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_images_evidence_implementation_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_images_evidence_implementation_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
