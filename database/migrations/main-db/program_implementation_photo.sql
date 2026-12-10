-- Program Dan Aktiviti: gambar dan bukti pelaksanaan (Bahagian B, tab 4). Satu baris bagi setiap gambar.
-- Fail disimpan dalam folder, database hanya simpan lokasinya. Perlu dijalankan selepas program_basic_info dan users.
CREATE TABLE IF NOT EXISTS `program_implementation_photo` (
  `program_implementation_photo_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` BIGINT UNSIGNED NOT NULL COMMENT 'program_basic_info',
  `photo_path` VARCHAR(255) NOT NULL COMMENT 'Lokasi fail gambar',
  `photo_caption` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Keterangan gambar',
  `photo_taken_at` DATETIME NULL DEFAULT NULL COMMENT 'Tarikh dan masa gambar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`program_implementation_photo_id`),
  INDEX `idx_program_implementation_photo_program` (`program_basic_info_id`),
  INDEX `idx_program_implementation_photo_created_by` (`created_by`),
  INDEX `idx_program_implementation_photo_updated_by` (`updated_by`),

  CONSTRAINT `fk_program_implementation_photo_program`
    FOREIGN KEY (`program_basic_info_id`)
    REFERENCES `program_basic_info` (`program_basic_info_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_program_implementation_photo_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_program_implementation_photo_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
