-- Cipta jadual ref_section
CREATE TABLE `ref_section` (
  `ref_section_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ref_department_id` INT UNSIGNED NOT NULL,
  `ref_section_code` VARCHAR(50) NOT NULL,
  `ref_section_name` VARCHAR(255) NOT NULL COMMENT 'Nama seksyen',
  `ref_unit_name` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nama unit (pilihan)',
  `ref_section_description` VARCHAR(300) NULL DEFAULT NULL COMMENT 'Keterangan seksyen (textarea popup Tambah Seksyen)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Keys

PRIMARY KEY (`ref_section_id`),
  UNIQUE INDEX `idx_ref_section_code` (`ref_section_code`),
  INDEX `idx_ref_section_department` (`ref_department_id`),
  INDEX `idx_ref_section_name` (`ref_section_name`),
  INDEX `idx_ref_section_unit` (`ref_unit_name`),
  INDEX `idx_ref_section_status` (`ref_status_id`),
  INDEX `idx_ref_section_created_by` (`created_by`),
  
  CONSTRAINT `fk_ref_section_department` 
    FOREIGN KEY (`ref_department_id`) 
    REFERENCES `ref_department` (`ref_department_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT,

  CONSTRAINT `fk_ref_section_status` 
    FOREIGN KEY (`ref_status_id`) 
    REFERENCES `ref_status` (`ref_status_id`) 
    ON UPDATE CASCADE 
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seksyen bagi jabatan JKAKS. Perlu dijalankan selepas ref_department dan users.
INSERT INTO `ref_section` (`ref_department_id`, `ref_section_code`, `ref_section_name`, `created_by`, `updated_by`)
SELECT d.`ref_department_id`, t.`code`, t.`name`, 1, 1
FROM `ref_department` d
JOIN (
    SELECT 'JKAKS-01' AS `code`, 'Seksyen Pentadbiran Dan Kewangan' AS `name` UNION ALL
    SELECT 'JKAKS-02' AS `code`, 'Seksyen Perancangan Dan Operasi' UNION ALL
    SELECT 'JKAKS-03' AS `code`, 'Seksyen Penguatkuasaan Kebersihan Bandar' UNION ALL
    SELECT 'JKAKS-04' AS `code`, 'Seksyen Kemudahan Dan Pengurangan Sisa Pepejal' UNION ALL
    SELECT 'JKAKS-05' AS `code`, 'Seksyen Kawalan Dan Penguatkuasaan Sisa Binaan Dan Sampah Haram' UNION ALL
    SELECT 'JKAKS-06' AS `code`, 'Seksyen Kawalan Alam Sekitar' UNION ALL
    SELECT 'JKAKS-07' AS `code`, 'Unit Promosi & Kesedaran Kelestarian'
) t
WHERE d.`ref_department_code` = 'JKAKS';
