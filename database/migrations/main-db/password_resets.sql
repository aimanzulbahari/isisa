-- Lupa Kata Laluan: satu baris bagi setiap pautan reset yang dihantar.
-- Perlu dijalankan selepas users.
-- Token sebenar hanya ada dalam emel; database simpan hash (SHA-256) sahaja.
CREATE TABLE IF NOT EXISTS `password_resets` (
  `password_reset_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `users_id` INT UNSIGNED NOT NULL COMMENT 'users',
  `token_hash` CHAR(64) NOT NULL COMMENT 'SHA-256 bagi token dalam pautan emel',
  `expires_at` DATETIME NOT NULL COMMENT 'Pautan tidak sah selepas masa ini',
  `used_at` DATETIME NULL DEFAULT NULL COMMENT 'NULL = belum digunakan',
  `ip_address` VARCHAR(45) NULL DEFAULT NULL COMMENT 'Alamat IP yang meminta',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

-- Primary Key, Indexing & Foreign Key

PRIMARY KEY (`password_reset_id`),
  UNIQUE KEY `idx_password_resets_token` (`token_hash`),
  INDEX `idx_password_resets_user` (`users_id`),

  CONSTRAINT `fk_password_resets_user`
    FOREIGN KEY (`users_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;