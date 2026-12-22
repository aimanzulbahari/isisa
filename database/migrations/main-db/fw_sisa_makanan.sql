-- =====================================================================
-- Pengurusan Sisa > Sisa Makanan (MyModules/Waste-Management/Food-Waste)
-- Jadual utama modul Sisa Makanan dan Kompos. Semua jadual bermula dengan fw_.
-- Jalankan selepas main-db/jadual_dikongsi.sql dan reference/fw_rujukan.sql.
-- Selamat dijalankan semula (IF NOT EXISTS).
--
-- Turutan (jadual dirujuk mesti wujud dahulu):
--   fw_field_staff, fw_premise, fw_compost_machine,
--   fw_receipt, fw_receipt_reject_reason, fw_receipt_photo,
--   fw_collection, fw_review_log,
--   fw_composting, fw_composting_receipt,
--   fw_compost_request, fw_stock_movement, fw_quality_test,
--   fw_action
--
-- Nilai yang DIKIRA dan tidak disimpan:
--   - purata berat kutipan premis (C1.7): daripada fw_collection yang Disahkan
--   - kadar hasil (C4.6): composting_output_kg / composting_input_kg
--   - baki stok pusat: kompos keluar (fw_composting) + pelarasan IN
--                      - pergerakan OUT (fw_stock_movement)
-- No. rujukan (*_reference_no) dijana oleh aplikasi; format belum muktamad.
-- =====================================================================
SET NAMES utf8mb4;

-- --------------------------------------------------------------------------
-- 1. fw_field_staff: petugas lapangan di pusat kompos (C3.9, D13)
--    Senarai nama diurus pentadbir; users_id diisi jika petugas ada akaun.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_field_staff` (
  `fw_field_staff_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `staff_name` VARCHAR(255) NOT NULL,
  `facility_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pusat kompos tempat bertugas; NULL jika boleh bertugas di mana-mana pusat',
  `users_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Akaun sistem, jika ada',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_field_staff_id`),
  INDEX `idx_fw_field_staff_facility` (`facility_id`),
  INDEX `idx_fw_field_staff_user` (`users_id`),
  INDEX `idx_fw_field_staff_status` (`ref_status_id`),

  CONSTRAINT `fk_fw_field_staff_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_field_staff_user`
    FOREIGN KEY (`users_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_field_staff_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 2. fw_premise: premis dalam program (C1)
--    ref_status_id: APPLIED (Dimohon), ACTIVE (Aktif), NOT_ACTIVE (Tidak aktif)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_premise` (
  `fw_premise_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `premise_reference_no` VARCHAR(30) NOT NULL COMMENT 'ID premis (C1.1); contoh sementara PRM-000123',
  `premise_name` VARCHAR(255) NOT NULL COMMENT 'C1.2',
  `ref_fw_premise_type_id` INT UNSIGNED NOT NULL COMMENT 'C1.3',
  `premise_type_other` VARCHAR(150) NULL DEFAULT NULL COMMENT 'Wajib jika jenis Lain-lain',
  `ref_area_section_id` INT UNSIGNED NOT NULL COMMENT 'Seksyen kawasan (C1.4)',
  `contractor_company_id` INT UNSIGNED NOT NULL COMMENT 'Kontraktor kutipan (C1.5)',
  `facility_id` INT UNSIGNED NOT NULL COMMENT 'Pusat kompos (C1.6)',
  `premise_applied_date` DATE NULL DEFAULT NULL COMMENT 'Tarikh permohonan, bagi premis baharu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'C1.8',

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_premise_id`),
  UNIQUE INDEX `idx_fw_premise_reference_no` (`premise_reference_no`),
  INDEX `idx_fw_premise_name` (`premise_name`),
  INDEX `idx_fw_premise_type` (`ref_fw_premise_type_id`),
  INDEX `idx_fw_premise_area_section` (`ref_area_section_id`),
  INDEX `idx_fw_premise_contractor` (`contractor_company_id`),
  INDEX `idx_fw_premise_facility` (`facility_id`),
  INDEX `idx_fw_premise_status` (`ref_status_id`),
  INDEX `idx_fw_premise_created_by` (`created_by`),
  INDEX `idx_fw_premise_updated_by` (`updated_by`),

  CONSTRAINT `fk_fw_premise_type`
    FOREIGN KEY (`ref_fw_premise_type_id`)
    REFERENCES `ref_fw_premise_type` (`ref_fw_premise_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_premise_area_section`
    FOREIGN KEY (`ref_area_section_id`)
    REFERENCES `ref_area_section` (`ref_area_section_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_premise_contractor`
    FOREIGN KEY (`contractor_company_id`)
    REFERENCES `contractor_company` (`contractor_company_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_premise_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_premise_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_premise_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_premise_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 3. fw_compost_machine: inventori mesin kompos (URS H2.3; 9 pusat, 10 mesin)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_compost_machine` (
  `fw_compost_machine_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `machine_code` VARCHAR(30) NOT NULL COMMENT 'Contoh: M01',
  `facility_id` INT UNSIGNED NOT NULL,
  `machine_model` VARCHAR(150) NULL DEFAULT NULL COMMENT 'Jenama / model',
  `machine_capacity_kg` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Kapasiti sehari (kg)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'ACTIVE / NOT_ACTIVE',

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_compost_machine_id`),
  UNIQUE INDEX `idx_fw_compost_machine_code` (`machine_code`),
  INDEX `idx_fw_compost_machine_facility` (`facility_id`),
  INDEX `idx_fw_compost_machine_status` (`ref_status_id`),

  CONSTRAINT `fk_fw_compost_machine_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_compost_machine_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 4. fw_receipt: penerimaan sisa di pusat kompos, oleh petugas pusat (C3)
--    Satu rekod bagi setiap kontraktor yang menghantar ke pusat pada hari itu.
--    ref_status_id: UNDER_REVIEW, NEEDS_CORRECTION, VERIFIED (D1); ditetapkan aplikasi.
--    Disokong = peringkat 1 (Penyelia zon); Disahkan = peringkat 2 (Ketua Unit) (D2).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_receipt` (
  `fw_receipt_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_reference_no` VARCHAR(30) NOT NULL COMMENT 'C3.1; contoh sementara TRM-2026-00456',
  `receipt_date` DATE NOT NULL COMMENT 'C3.2; tarikh sahaja',
  `facility_id` INT UNSIGNED NOT NULL COMMENT 'Pusat kompos (C3.3)',
  `contractor_company_id` INT UNSIGNED NOT NULL COMMENT 'Kontraktor penghantar (C3.4)',
  `receipt_weight_kg` DECIMAL(10,2) NOT NULL COMMENT 'Berat diterima (C3.5)',
  `receipt_rejected_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Berat ditolak (C3.6)',
  `receipt_reject_reason_other` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Jika sebab Lain-lain (C3.7)',
  `receipt_difference_note` TEXT NULL DEFAULT NULL COMMENT 'Wajib jika beza dengan jumlah kutipan melebihi RECEIPT_DIFF_PCT (C3.8)',
  `fw_field_staff_id` INT UNSIGNED NOT NULL COMMENT 'Diterima oleh (C3.9)',
  `receipt_ticket_no` VARCHAR(50) NULL DEFAULT NULL COMMENT 'No. tiket timbang (C3.12). Borang menolak tiket berulang di pusat yang sama; rekod lama yang berulang ditanda untuk semakan, jadi indeks ini tidak UNIQUE',
  `receipt_acknowledged_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pengakuan kontraktor (C3.11); makluman sahaja',
  `receipt_acknowledged_at` DATETIME NULL DEFAULT NULL,
  `receipt_supported_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Peringkat 1: Penyelia zon',
  `receipt_supported_at` DATETIME NULL DEFAULT NULL,
  `receipt_verified_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Peringkat 2: Ketua Unit',
  `receipt_verified_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL COMMENT 'UNDER_REVIEW / NEEDS_CORRECTION / VERIFIED',

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_receipt_id`),
  UNIQUE INDEX `idx_fw_receipt_reference_no` (`receipt_reference_no`),
  INDEX `idx_fw_receipt_ticket` (`facility_id`, `receipt_ticket_no`),
  INDEX `idx_fw_receipt_match` (`facility_id`, `contractor_company_id`, `receipt_date`),
  INDEX `idx_fw_receipt_date` (`receipt_date`),
  INDEX `idx_fw_receipt_contractor` (`contractor_company_id`),
  INDEX `idx_fw_receipt_staff` (`fw_field_staff_id`),
  INDEX `idx_fw_receipt_acknowledged_by` (`receipt_acknowledged_by`),
  INDEX `idx_fw_receipt_supported_by` (`receipt_supported_by`),
  INDEX `idx_fw_receipt_verified_by` (`receipt_verified_by`),
  INDEX `idx_fw_receipt_status` (`ref_status_id`),
  INDEX `idx_fw_receipt_created_by` (`created_by`),
  INDEX `idx_fw_receipt_updated_by` (`updated_by`),

  CONSTRAINT `chk_fw_receipt_weight`
    CHECK (`receipt_weight_kg` > 0),

  CONSTRAINT `chk_fw_receipt_rejected`
    CHECK (`receipt_rejected_kg` >= 0 AND `receipt_rejected_kg` <= `receipt_weight_kg`),

  CONSTRAINT `fk_fw_receipt_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_receipt_contractor`
    FOREIGN KEY (`contractor_company_id`)
    REFERENCES `contractor_company` (`contractor_company_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_receipt_staff`
    FOREIGN KEY (`fw_field_staff_id`)
    REFERENCES `fw_field_staff` (`fw_field_staff_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_receipt_acknowledged_by`
    FOREIGN KEY (`receipt_acknowledged_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_receipt_supported_by`
    FOREIGN KEY (`receipt_supported_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_receipt_verified_by`
    FOREIGN KEY (`receipt_verified_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_receipt_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_receipt_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_receipt_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 5. fw_receipt_reject_reason: sebab ditolak (kotak semak, boleh lebih daripada satu; C3.7)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_receipt_reject_reason` (
  `fw_receipt_id` BIGINT UNSIGNED NOT NULL,
  `ref_fw_reject_reason_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_receipt_id`, `ref_fw_reject_reason_id`),
  INDEX `idx_fw_receipt_reject_reason_reason` (`ref_fw_reject_reason_id`),

  CONSTRAINT `fk_fw_receipt_reject_reason_receipt`
    FOREIGN KEY (`fw_receipt_id`)
    REFERENCES `fw_receipt` (`fw_receipt_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_fw_receipt_reject_reason_reason`
    FOREIGN KEY (`ref_fw_reject_reason_id`)
    REFERENCES `ref_fw_reject_reason` (`ref_fw_reject_reason_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 6. fw_receipt_photo: gambar di pusat (C3.10; JPG/PNG, maksimum PHOTO_MAX_MB)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_receipt_photo` (
  `fw_receipt_photo_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fw_receipt_id` BIGINT UNSIGNED NOT NULL,
  `photo_file_path` VARCHAR(255) NOT NULL COMMENT 'Laluan fail dalam storan pelayan',
  `photo_file_name` VARCHAR(255) NOT NULL COMMENT 'Nama asal fail',
  `photo_file_size` INT UNSIGNED NOT NULL COMMENT 'Saiz dalam bait',
  `photo_mime_type` VARCHAR(50) NOT NULL COMMENT 'image/jpeg atau image/png',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_receipt_photo_id`),
  INDEX `idx_fw_receipt_photo_receipt` (`fw_receipt_id`),
  INDEX `idx_fw_receipt_photo_created_by` (`created_by`),

  CONSTRAINT `fk_fw_receipt_photo_receipt`
    FOREIGN KEY (`fw_receipt_id`)
    REFERENCES `fw_receipt` (`fw_receipt_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_fw_receipt_photo_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 7. fw_collection: kutipan sisa makanan oleh kontraktor (C2)
--    ref_status_id: UNDER_REVIEW, NEEDS_CORRECTION, VERIFIED (D1); ditetapkan aplikasi.
--    Rekod berganda (premis + tarikh) ialah amaran, bukan sekatan, jadi indeks biasa (D4).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_collection` (
  `fw_collection_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `collection_reference_no` VARCHAR(30) NOT NULL COMMENT 'C2.1; contoh sementara KUT-2026-01234',
  `collection_date` DATE NOT NULL COMMENT 'C2.2',
  `fw_premise_id` BIGINT UNSIGNED NOT NULL COMMENT 'C2.3',
  `contractor_company_id` INT UNSIGNED NOT NULL COMMENT 'C2.4; daripada akaun kontraktor',
  `vehicle_id` INT UNSIGNED NOT NULL COMMENT 'C2.5; berat tidak melebihi kapasiti kenderaan',
  `collection_weight_kg` DECIMAL(10,2) NOT NULL COMMENT 'C2.6',
  `collection_is_estimated` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'C2.7: 0 = Ditimbang, 1 = Anggaran',
  `collection_bin_count` SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Bilangan tong (C2.8)',
  `facility_id` INT UNSIGNED NOT NULL COMMENT 'Pusat kompos destinasi (C2.9); lalai daripada premis',
  `collection_note` TEXT NULL DEFAULT NULL COMMENT 'C2.10; wajib jika berat luar biasa',
  `collection_submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Tarikh dihantar (C2.11)',
  `collection_is_late` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Lewat mengikut COLLECTION_DEADLINE_DAYS semasa dihantar (D22)',
  `fw_receipt_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Penerimaan yang dipadankan (pusat + kontraktor + tarikh); NULL = belum diterima',
  `collection_supported_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Peringkat 1: Penyelia zon',
  `collection_supported_at` DATETIME NULL DEFAULT NULL,
  `collection_verified_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Peringkat 2: Ketua Unit',
  `collection_verified_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL COMMENT 'UNDER_REVIEW / NEEDS_CORRECTION / VERIFIED',

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_collection_id`),
  UNIQUE INDEX `idx_fw_collection_reference_no` (`collection_reference_no`),
  INDEX `idx_fw_collection_premise_date` (`fw_premise_id`, `collection_date`),
  INDEX `idx_fw_collection_match` (`facility_id`, `contractor_company_id`, `collection_date`),
  INDEX `idx_fw_collection_date` (`collection_date`),
  INDEX `idx_fw_collection_contractor` (`contractor_company_id`),
  INDEX `idx_fw_collection_vehicle` (`vehicle_id`),
  INDEX `idx_fw_collection_receipt` (`fw_receipt_id`),
  INDEX `idx_fw_collection_supported_by` (`collection_supported_by`),
  INDEX `idx_fw_collection_verified_by` (`collection_verified_by`),
  INDEX `idx_fw_collection_status` (`ref_status_id`),
  INDEX `idx_fw_collection_created_by` (`created_by`),
  INDEX `idx_fw_collection_updated_by` (`updated_by`),

  CONSTRAINT `chk_fw_collection_weight`
    CHECK (`collection_weight_kg` > 0),

  CONSTRAINT `fk_fw_collection_premise`
    FOREIGN KEY (`fw_premise_id`)
    REFERENCES `fw_premise` (`fw_premise_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_collection_contractor`
    FOREIGN KEY (`contractor_company_id`)
    REFERENCES `contractor_company` (`contractor_company_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_collection_vehicle`
    FOREIGN KEY (`vehicle_id`)
    REFERENCES `vehicle` (`vehicle_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_collection_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_collection_receipt`
    FOREIGN KEY (`fw_receipt_id`)
    REFERENCES `fw_receipt` (`fw_receipt_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_collection_supported_by`
    FOREIGN KEY (`collection_supported_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_collection_verified_by`
    FOREIGN KEY (`collection_verified_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_collection_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_collection_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_collection_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 8. fw_review_log: sejarah tindakan semakan bagi kutipan dan penerimaan (D2, D3, D19)
--    Rekod ditambah sahaja, tidak diubah. Mengikut corak jadual audits
--    (jenis rekod + ID rekod), jadi tiada foreign key kepada rekod itu.
--    Perubahan medan selepas Disahkan tetap direkod dalam jadual audits.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_review_log` (
  `fw_review_log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_record_type` VARCHAR(20) NOT NULL COMMENT 'COLLECTION atau RECEIPT',
  `review_record_id` BIGINT UNSIGNED NOT NULL COMMENT 'fw_collection_id atau fw_receipt_id',
  `review_level` TINYINT UNSIGNED NOT NULL COMMENT '1 = Penyelia zon, 2 = Ketua Unit',
  `review_action` VARCHAR(20) NOT NULL COMMENT 'SUPPORT (sokong), RETURN (kembalikan), VERIFY (sahkan)',
  `review_note` TEXT NULL DEFAULT NULL COMMENT 'Wajib jika RETURN; dihantar kepada pengisi (D19)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Penyemak',

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_review_log_id`),
  INDEX `idx_fw_review_log_record` (`review_record_type`, `review_record_id`),
  INDEX `idx_fw_review_log_created_by` (`created_by`),

  CONSTRAINT `chk_fw_review_log_type`
    CHECK (`review_record_type` IN ('COLLECTION', 'RECEIPT')),

  CONSTRAINT `chk_fw_review_log_level`
    CHECK (`review_level` IN (1, 2)),

  CONSTRAINT `chk_fw_review_log_action`
    CHECK (`review_action` IN ('SUPPORT', 'RETURN', 'VERIFY')),

  CONSTRAINT `fk_fw_review_log_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 9. fw_composting: kelompok pengkomposan dalam mesin (C4)
--    Tidak melalui semakan penyelia. ref_status_id: COMPOST_PROCESSING,
--    COMPOST_READY, COMPOST_PACKING, COMPOST_DISTRIBUTION (C4.7).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_composting` (
  `fw_composting_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `composting_reference_no` VARCHAR(30) NOT NULL COMMENT 'C4.1; contoh sementara KMP-2026-0130',
  `facility_id` INT UNSIGNED NOT NULL COMMENT 'Pusat kompos (C4.2)',
  `fw_compost_machine_id` INT UNSIGNED NOT NULL COMMENT 'Mesin (C4.2)',
  `composting_start_date` DATE NOT NULL COMMENT 'C4.3',
  `composting_end_date` DATE NULL DEFAULT NULL COMMENT 'Tarikh siap',
  `composting_input_kg` DECIMAL(10,2) NOT NULL COMMENT 'C4.4; jumlah berat bersih penerimaan dipilih, tidak ditaip',
  `composting_output_kg` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Berat kompos keluar (C4.5); tidak melebihi sisa dimasukkan',
  `composting_note` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL COMMENT 'COMPOST_PROCESSING / COMPOST_READY / COMPOST_PACKING / COMPOST_DISTRIBUTION',

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_composting_id`),
  UNIQUE INDEX `idx_fw_composting_reference_no` (`composting_reference_no`),
  INDEX `idx_fw_composting_facility_date` (`facility_id`, `composting_start_date`),
  INDEX `idx_fw_composting_machine` (`fw_compost_machine_id`),
  INDEX `idx_fw_composting_status` (`ref_status_id`),
  INDEX `idx_fw_composting_created_by` (`created_by`),
  INDEX `idx_fw_composting_updated_by` (`updated_by`),

  CONSTRAINT `chk_fw_composting_input`
    CHECK (`composting_input_kg` > 0),

  CONSTRAINT `chk_fw_composting_output`
    CHECK (`composting_output_kg` IS NULL OR (`composting_output_kg` >= 0 AND `composting_output_kg` <= `composting_input_kg`)),

  CONSTRAINT `chk_fw_composting_dates`
    CHECK (`composting_end_date` IS NULL OR `composting_end_date` >= `composting_start_date`),

  CONSTRAINT `fk_fw_composting_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_composting_machine`
    FOREIGN KEY (`fw_compost_machine_id`)
    REFERENCES `fw_compost_machine` (`fw_compost_machine_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_composting_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_composting_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_composting_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 10. fw_composting_receipt: penerimaan yang dimasukkan ke kelompok (Lampiran A)
--     Satu penerimaan masuk satu kelompok sahaja (andaian mockup).
--     net_kg disimpan pada masa itu; sama ada pindaan penerimaan mengubahnya ialah F17.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_composting_receipt` (
  `fw_composting_id` BIGINT UNSIGNED NOT NULL,
  `fw_receipt_id` BIGINT UNSIGNED NOT NULL,
  `composting_receipt_net_kg` DECIMAL(10,2) NOT NULL COMMENT 'Berat diterima tolak berat ditolak',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_composting_id`, `fw_receipt_id`),
  UNIQUE INDEX `idx_fw_composting_receipt_receipt` (`fw_receipt_id`),

  CONSTRAINT `fk_fw_composting_receipt_composting`
    FOREIGN KEY (`fw_composting_id`)
    REFERENCES `fw_composting` (`fw_composting_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

  CONSTRAINT `fk_fw_composting_receipt_receipt`
    FOREIGN KEY (`fw_receipt_id`)
    REFERENCES `fw_receipt` (`fw_receipt_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 11. fw_compost_request: permohonan kompos oleh komuniti dan MPP (C6)
--     ref_status_id: REQUEST_NEW (Mohon), REQUEST_SENT (Hantar), REQUEST_DONE (Selesai).
--     Apabila Selesai, aplikasi mencipta fw_stock_movement (Agihan percuma).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_compost_request` (
  `fw_compost_request_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_reference_no` VARCHAR(30) NOT NULL COMMENT 'C6.1; contoh sementara MHN-2026-0012',
  `request_date` DATE NOT NULL,
  `request_applicant_name` VARCHAR(255) NOT NULL COMMENT 'Pemohon (C6.2)',
  `ref_fw_applicant_type_id` INT UNSIGNED NOT NULL COMMENT 'Jenis pemohon (C6.2)',
  `request_applicant_type_other` VARCHAR(150) NULL DEFAULT NULL COMMENT 'Jika jenis Lain-lain',
  `request_quantity_kg` DECIMAL(10,2) NOT NULL COMMENT 'C6.3',
  `request_needed_date` DATE NOT NULL COMMENT 'C6.4',
  `request_memo_text` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Keterangan ringkas memo / surat (sementara muat naik fail belum dibina)',
  `request_memo_path` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Memo / surat PDF (C6.5)',
  `request_note` TEXT NULL DEFAULT NULL COMMENT 'Catatan pegawai',
  `facility_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pusat yang membekalkan; diisi semasa Hantar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL COMMENT 'REQUEST_NEW / REQUEST_SENT / REQUEST_DONE (C6.6)',

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_compost_request_id`),
  UNIQUE INDEX `idx_fw_compost_request_reference_no` (`request_reference_no`),
  INDEX `idx_fw_compost_request_date` (`request_date`),
  INDEX `idx_fw_compost_request_applicant_type` (`ref_fw_applicant_type_id`),
  INDEX `idx_fw_compost_request_facility` (`facility_id`),
  INDEX `idx_fw_compost_request_status` (`ref_status_id`),
  INDEX `idx_fw_compost_request_created_by` (`created_by`),
  INDEX `idx_fw_compost_request_updated_by` (`updated_by`),

  CONSTRAINT `chk_fw_compost_request_quantity`
    CHECK (`request_quantity_kg` > 0),

  CONSTRAINT `fk_fw_compost_request_applicant_type`
    FOREIGN KEY (`ref_fw_applicant_type_id`)
    REFERENCES `ref_fw_applicant_type` (`ref_fw_applicant_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_compost_request_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_compost_request_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_compost_request_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_compost_request_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 12. fw_stock_movement: stok dan agihan kompos mengikut berat bagi setiap pusat (C5)
--     OUT bagi jualan, agihan percuma dan guna dalaman; IN atau OUT bagi pelarasan (F20).
--     Kompos keluar daripada mesin menambah stok terus (fw_composting), bukan di sini.
--     Berat OUT tidak boleh melebihi baki stok pusat: disemak aplikasi (D4).
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_stock_movement` (
  `fw_stock_movement_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_reference_no` VARCHAR(30) NOT NULL COMMENT 'C5.1; contoh sementara STK-2026-0211',
  `facility_id` INT UNSIGNED NOT NULL COMMENT 'Pusat kompos',
  `ref_fw_stock_movement_type_id` INT UNSIGNED NOT NULL COMMENT 'C5.2',
  `stock_date` DATE NOT NULL COMMENT 'C5.3',
  `stock_direction` VARCHAR(3) NOT NULL DEFAULT 'OUT' COMMENT 'OUT; IN hanya bagi pelarasan',
  `stock_weight_kg` DECIMAL(10,2) NOT NULL COMMENT 'C5.4',
  `stock_recipient` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Penerima (C5.5)',
  `stock_sale_value_rm` DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'Wajib jika Jualan (C5.6)',
  `stock_receipt_no` VARCHAR(50) NULL DEFAULT NULL COMMENT 'No. resit (C5.7; format F10)',
  `stock_event_note` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nota acara, jika agihan percuma (C5.8)',
  `stock_adjustment_reason` TEXT NULL DEFAULT NULL COMMENT 'Wajib bagi pelarasan',
  `fw_compost_request_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT 'Permohonan yang dipenuhi, jika ada',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_stock_movement_id`),
  UNIQUE INDEX `idx_fw_stock_movement_reference_no` (`stock_reference_no`),
  INDEX `idx_fw_stock_movement_facility_date` (`facility_id`, `stock_date`),
  INDEX `idx_fw_stock_movement_type` (`ref_fw_stock_movement_type_id`),
  INDEX `idx_fw_stock_movement_request` (`fw_compost_request_id`),
  INDEX `idx_fw_stock_movement_status` (`ref_status_id`),
  INDEX `idx_fw_stock_movement_created_by` (`created_by`),
  INDEX `idx_fw_stock_movement_updated_by` (`updated_by`),

  CONSTRAINT `chk_fw_stock_movement_weight`
    CHECK (`stock_weight_kg` > 0),

  CONSTRAINT `chk_fw_stock_movement_direction`
    CHECK (`stock_direction` IN ('IN', 'OUT')),

  CONSTRAINT `fk_fw_stock_movement_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_stock_movement_type`
    FOREIGN KEY (`ref_fw_stock_movement_type_id`)
    REFERENCES `ref_fw_stock_movement_type` (`ref_fw_stock_movement_type_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_stock_movement_request`
    FOREIGN KEY (`fw_compost_request_id`)
    REFERENCES `fw_compost_request` (`fw_compost_request_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_stock_movement_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_stock_movement_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_stock_movement_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 13. fw_quality_test: ujian kualiti kompos, rekod pilihan (C7)
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_quality_test` (
  `fw_quality_test_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `quality_reference_no` VARCHAR(30) NOT NULL COMMENT 'Contoh sementara UJI-2026-0058',
  `facility_id` INT UNSIGNED NOT NULL COMMENT 'Pusat kompos (C7.1)',
  `quality_sample_date` DATE NOT NULL COMMENT 'Tarikh sampel (C7.1)',
  `quality_result_date` DATE NULL DEFAULT NULL COMMENT 'Tarikh keputusan',
  `quality_lab_name` VARCHAR(150) NOT NULL DEFAULT 'SIRIM' COMMENT 'C7.2: SIRIM atau makmal lain',
  `quality_moisture_pct` DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'Kelembapan (%)',
  `quality_organic_matter_pct` DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'Bahan organik (%)',
  `quality_ph` DECIMAL(4,2) NULL DEFAULT NULL,
  `quality_cn_ratio` DECIMAL(6,2) NULL DEFAULT NULL COMMENT 'Nisbah C/N',
  `quality_nitrogen_pct` DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'N (%)',
  `quality_phosphorus_pct` DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'P (%)',
  `quality_potassium_pct` DECIMAL(5,2) NULL DEFAULT NULL COMMENT 'K (%)',
  `quality_passed` TINYINT(1) NOT NULL COMMENT 'C7.4: 1 = Lulus, 0 = Gagal',
  `quality_report_path` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Laporan makmal PDF (C7.5)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_quality_test_id`),
  UNIQUE INDEX `idx_fw_quality_test_reference_no` (`quality_reference_no`),
  INDEX `idx_fw_quality_test_facility_date` (`facility_id`, `quality_sample_date`),
  INDEX `idx_fw_quality_test_status` (`ref_status_id`),
  INDEX `idx_fw_quality_test_created_by` (`created_by`),
  INDEX `idx_fw_quality_test_updated_by` (`updated_by`),

  CONSTRAINT `chk_fw_quality_test_ph`
    CHECK (`quality_ph` IS NULL OR (`quality_ph` >= 0 AND `quality_ph` <= 14)),

  CONSTRAINT `fk_fw_quality_test_facility`
    FOREIGN KEY (`facility_id`)
    REFERENCES `facility` (`facility_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_quality_test_status`
    FOREIGN KEY (`ref_status_id`)
    REFERENCES `ref_status` (`ref_status_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  CONSTRAINT `fk_fw_quality_test_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_quality_test_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- 14. fw_action: tindakan susulan bagi halaman Maklum Balas Tindakan
--    (ditambah 18 Disember 2026, mengikut kod portal Food-Waste/Action)
--    Perkara itu sendiri TIDAK disimpan: ia dikira daripada rekod setiap kali
--    halaman dibuka, jadi ia hilang sendiri apabila puncanya dibetulkan.
--    Jadual ini hanya menyimpan susulan pegawai: siapa mengambil, siapa
--    menandakan Selesai, catatan dan bila. Satu baris bagi setiap perkara
--    (action_alert_key); jika perkara dibuka semula, baris yang sama dikemas kini
--    dan catatan lama disimpan dalam action_previous_note.
--    Tiada baris = status Baharu.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fw_action` (
  `fw_action_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `action_alert_key` VARCHAR(150) NOT NULL COMMENT 'Kunci perkara: jenis + rekod, contoh RECEIPT_DIFF:TRM-2026-0012',
  `action_type` VARCHAR(30) NOT NULL COMMENT 'Jenis perkara (14 jenis dalam FwActionModel)',
  `action_status` VARCHAR(20) NOT NULL DEFAULT 'IN_PROGRESS' COMMENT 'IN_PROGRESS (Dalam tindakan) atau DONE (Selesai)',
  `users_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pegawai yang mengambil perkara',
  `action_taken_at` DATETIME NULL DEFAULT NULL,
  `action_done_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pegawai yang menandakan Selesai',
  `action_done_at` DATETIME NULL DEFAULT NULL,
  `action_note` TEXT NULL DEFAULT NULL COMMENT 'Wajib apabila ditandakan Selesai',
  `action_record_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Bilangan rekod semasa Selesai; jika bertambah, perkara dibuka semula',
  `action_previous_note` TEXT NULL DEFAULT NULL COMMENT 'Catatan Selesai yang lalu apabila perkara dibuka semula',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,

-- Primary Key, Indexing & Foreign Key
PRIMARY KEY (`fw_action_id`),
  UNIQUE INDEX `idx_fw_action_alert_key` (`action_alert_key`),
  INDEX `idx_fw_action_status` (`action_status`),
  INDEX `idx_fw_action_users` (`users_id`),
  INDEX `idx_fw_action_done_by` (`action_done_by`),

  CONSTRAINT `chk_fw_action_status`
    CHECK (`action_status` IN ('IN_PROGRESS', 'DONE')),

  CONSTRAINT `fk_fw_action_users`
    FOREIGN KEY (`users_id`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_action_done_by`
    FOREIGN KEY (`action_done_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_action_created_by`
    FOREIGN KEY (`created_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

  CONSTRAINT `fk_fw_action_updated_by`
    FOREIGN KEY (`updated_by`)
    REFERENCES `users` (`users_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
