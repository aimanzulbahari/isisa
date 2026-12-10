-- ISISA database backup
-- Database : isisa_db
-- Created  : 2026-12-10 17:56:27

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- ----------------------------
-- Table: announcement
-- ----------------------------
DROP TABLE IF EXISTS `announcement`;
CREATE TABLE `announcement` (
  `announcement_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `announcement_title` varchar(255) NOT NULL,
  `announcement_type_id` int(10) unsigned NOT NULL,
  `announcement_description` text DEFAULT NULL,
  `announcement_start_date` datetime NOT NULL COMMENT 'Pengumuman mula dipaparkan',
  `announcement_end_date` datetime DEFAULT NULL COMMENT 'Pengumuman tamat dipaparkan (NULL = tiada tarikh tamat)',
  `announcement_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`announcement_id`),
  KEY `idx_announcement_title` (`announcement_title`),
  KEY `idx_announcement_type` (`announcement_type_id`),
  KEY `idx_announcement_status` (`announcement_status_id`),
  KEY `idx_announcement_dates` (`announcement_start_date`,`announcement_end_date`),
  KEY `idx_announcement_created_by` (`created_by`),
  KEY `idx_announcement_updated_by` (`updated_by`),
  CONSTRAINT `fk_announcement_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_announcement_status` FOREIGN KEY (`announcement_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_announcement_type` FOREIGN KEY (`announcement_type_id`) REFERENCES `ref_announcement_type` (`ref_announcement_type_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_announcement_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_announcement_dates` CHECK (`announcement_end_date` is null or `announcement_end_date` >= `announcement_start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `announcement` (`announcement_id`, `announcement_title`, `announcement_type_id`, `announcement_description`, `announcement_start_date`, `announcement_end_date`, `announcement_status_id`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
('1', 'Selamat Datang Ke Informasi Sisa Shah Alam (ISISA)', '1', 'Selamat Datang Ke Portal Sistem Informasi Sisa Shah Alam (ISISA) Jabatan Kesihatan Dan Kelestarian Sisa (JKAKS). Tujuan Portal Ini Dibangunkan Adalah Bertujuan Untuk Sebagai Pusat Data Bersepadu Untuk Semua Jenis Sisa Yang Ada Di Shah Alam.', '2026-12-08 00:00:00', '2026-12-30 23:59:59', '1', '2026-12-08 14:34:57', '2026-12-08 14:34:57', '1', '1');

-- ----------------------------
-- Table: audits
-- ----------------------------
DROP TABLE IF EXISTS `audits`;
CREATE TABLE `audits` (
  `audit_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `event` varchar(50) NOT NULL COMMENT 'Contoh: CREATED, UPDATED, DELETED, RESTORED',
  `auditable_type` varchar(150) NOT NULL COMMENT 'Nama jadual atau model yang terlibat',
  `auditable_id` bigint(20) unsigned NOT NULL COMMENT 'ID rekod yang diubah',
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Nilai data sebelum perubahan' CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Nilai data selepas perubahan' CHECK (json_valid(`new_values`)),
  `url` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`audit_id`),
  KEY `idx_audits_user_id` (`user_id`),
  KEY `idx_audits_auditable` (`auditable_type`,`auditable_id`),
  KEY `idx_audits_event` (`event`),
  KEY `idx_audits_created_at` (`created_at`),
  CONSTRAINT `fk_audits_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=252 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audits` (`audit_id`, `user_id`, `event`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `url`, `ip_address`, `user_agent`, `created_at`, `updated_at`) VALUES
('1', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-20 18:20:20', '2026-11-20 18:20:20'),
('2', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-20 18:21:11', '2026-11-20 18:21:11'),
('3', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-20 18:22:07', '2026-11-20 18:22:07'),
('4', '1', 'CREATED', 'data_backup', '1', NULL, '{\"data_backup_code\":\"BKP-20261120-183420\",\"data_backup_name\":\"FRIDAY_BACKUP\",\"file_path\":\"BKP-20261120-183420.sql\",\"file_size\":42121,\"status_id\":3}', 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-20 18:34:20', '2026-11-20 18:34:20'),
('5', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-21 14:28:40', '2026-11-21 14:28:40'),
('6', NULL, 'LOGIN_FAILED', 'users', '1', NULL, '{\"myID\":\"010605100717\",\"reason\":\"Wrong password\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-23 08:28:09', '2026-11-23 08:28:09'),
('7', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-23 08:28:16', '2026-11-23 08:28:16'),
('8', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-23 08:32:31', '2026-11-23 08:32:31'),
('9', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-23 13:24:42', '2026-11-23 13:24:42'),
('10', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-23 14:12:23', '2026-11-23 14:12:23'),
('11', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-23 15:03:12', '2026-11-23 15:03:12'),
('12', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-23 15:03:22', '2026-11-23 15:03:22'),
('13', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 08:59:45', '2026-11-25 08:59:45'),
('14', '1', 'CREATED', 'ref_section', '1', NULL, '{\"ref_department_id\":15,\"ref_section_code\":\"SPP\",\"ref_section_name\":\"SEKSYEN PENTADBIRAN DAN PEROLEHAN\",\"ref_section_description\":\"N\\/A\",\"ref_status_id\":1}', 'http://localhost/isisa/Management/Wisma/Section', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 10:32:38', '2026-11-25 10:32:38'),
('15', '1', 'CREATED', 'ref_section', '2', NULL, '{\"ref_department_id\":15,\"ref_section_code\":\"SPPS\",\"ref_section_name\":\"SEKSYEN PEMBANGUNAN DAN PENYELENGGARAAN SISTEM\",\"ref_section_description\":\"N\\/A\",\"ref_status_id\":1}', 'http://localhost/isisa/Management/Wisma/Section', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 10:32:56', '2026-11-25 10:32:56'),
('16', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 10:33:13', '2026-11-25 10:33:13'),
('17', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 10:42:12', '2026-11-25 10:42:12'),
('18', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 10:43:44', '2026-11-25 10:43:44'),
('19', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 10:44:46', '2026-11-25 10:44:46'),
('20', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 18:26:37', '2026-12-01 18:26:37'),
('21', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 18:30:44', '2026-12-01 18:30:44'),
('22', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 09:58:37', '2026-12-02 09:58:37'),
('23', '1', 'UPDATED', 'ref_section', '2', '{\"ref_unit_name\":null}', '{\"ref_unit_name\":\"test\"}', 'http://localhost/isisa/Management/Wisma/Section', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 11:15:16', '2026-12-02 11:15:16'),
('24', '1', 'CREATED', 'data_backup', '2', NULL, '{\"data_backup_code\":\"BKP-20261202-111758\",\"data_backup_name\":\"WEDNESDAY_BACKUP\",\"file_path\":\"BKP-20261202-111758.sql\",\"file_size\":55762,\"status_id\":3}', 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 11:17:58', '2026-12-02 11:17:58'),
('25', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 12:25:41', '2026-12-02 12:25:41'),
('26', '1', 'UPDATED', 'ref_division', '4', '{\"ref_division_code\":\"BI\"}', '{\"ref_division_code\":\"INTEGRITI\"}', 'http://localhost/isisa/Management/Wisma/Division', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 12:26:15', '2026-12-02 12:26:15'),
('27', '1', 'CREATED', 'ref_branch', '8', NULL, '{\"ref_branch_code\":\"HQ\",\"ref_branch_description\":\"Ibu Pejabat Majlis Bandaraya Shah Alam\",\"ref_status_id\":1}', 'http://localhost/isisa/Management/Wisma/Branch', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 12:26:35', '2026-12-02 12:26:35'),
('28', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 12:31:32', '2026-12-02 12:31:32'),
('29', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 14:23:54', '2026-12-02 14:23:54'),
('36', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 16:47:10', '2026-12-02 16:47:10'),
('37', '1', 'CREATE_FAILED', 'program_basic_info', '0', NULL, '{\"reason\":\"Masa Tamat mestilah selepas Masa Mula.\",\"nama_program\":\"program testing\"}', 'http://localhost/isisa/Broadcast/Program-Activity/New', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:35:32', '2026-12-02 17:35:32'),
('38', '1', 'CREATED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\",\"nama_program\":\"program testing\",\"kategori_program\":1,\"tarikh_program\":\"2026-12-02\",\"masa_mula\":\"09:00\",\"masa_tamat\":\"13:00\",\"lokasi_program\":\"mbsa\",\"bahagian_unit\":\"unit promosi\",\"pegawai_penyelaras\":\"test\",\"pegawai_pelaksana\":\"test\",\"kumpulan_sasaran\":1,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"150\",\"agensi\":[{\"nama_agensi\":\"majlis rakyat malaysia\",\"rakan_strategik\":\"asics\",\"peranan\":\"taida\",\"penglibatan\":\"tiada\"}],\"objektif\":[{\"objektif_program\":\"test\"},{\"objektif_program\":\"test\"},{\"objektif_program\":\"test\"}],\"sinopsis_program\":\"test sinopsis\",\"aktiviti\":[{\"pengisian_aktiviti\":\"dada\"},{\"pengisian_aktiviti\":\"dada\"},{\"pengisian_aktiviti\":\"da\"}],\"anggaran_perbelanjaan\":\"150000\",\"sumber_peruntukan\":\"mbpj\",\"status_kelulusan\":11}', 'http://localhost/isisa/Broadcast/Program-Activity/New', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:35:46', '2026-12-02 17:35:46'),
('43', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":1}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:47:25', '2026-12-02 17:47:25'),
('44', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:47:34', '2026-12-02 17:47:34'),
('47', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":1}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:51:27', '2026-12-02 17:51:27'),
('48', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:51:29', '2026-12-02 17:51:29'),
('49', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:51:35', '2026-12-02 17:51:35'),
('50', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":1}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:51:37', '2026-12-02 17:51:37'),
('51', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":1}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:51:55', '2026-12-02 17:51:55'),
('52', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:52:05', '2026-12-02 17:52:05'),
('53', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:53:51', '2026-12-02 17:53:51'),
('54', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:54:12', '2026-12-02 17:54:12'),
('55', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:54:42', '2026-12-02 17:54:42'),
('56', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:54:45', '2026-12-02 17:54:45'),
('59', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:56:29', '2026-12-02 17:56:29'),
('60', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":1}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 17:56:34', '2026-12-02 17:56:34'),
('61', '1', 'CREATED', 'program_basic_info', '52', NULL, '{\"program_reference_no\":\"JKAKS\\/PROMOSI\\/2026\\/0002\",\"nama_program\":\"test\",\"kategori_program\":3,\"tarikh_program\":\"2026-12-05\",\"masa_mula\":\"08:00\",\"masa_tamat\":\"15:00\",\"lokasi_program\":\"teadada\",\"bahagian_unit\":\"unit promosi\",\"pegawai_penyelaras\":\"dada\",\"pegawai_pelaksana\":\"dada\",\"kumpulan_sasaran\":4,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"560\",\"agensi\":[{\"nama_agensi\":\"dada\",\"rakan_strategik\":\"da\",\"peranan\":\"ada\",\"penglibatan\":\"ada\"}],\"objektif\":[{\"objektif_program\":\"dadada\"}],\"sinopsis_program\":\"dada\",\"aktiviti\":[{\"pengisian_aktiviti\":\"dada\"}],\"anggaran_perbelanjaan\":\"4500\",\"sumber_peruntukan\":\"344\",\"status_kelulusan\":11}', 'http://localhost/isisa/Broadcast/Program-Activity/New', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 18:14:02', '2026-12-02 18:14:02'),
('62', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":2}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 18:14:07', '2026-12-02 18:14:07'),
('63', '1', 'PRINTED', 'program_basic_info', '52', NULL, '{\"program_reference_no\":\"JKAKS\\/PROMOSI\\/2026\\/0002\"}', 'http://localhost/isisa/Print/Program?id=52', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 18:14:18', '2026-12-02 18:14:18'),
('64', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":2}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 18:14:26', '2026-12-02 18:14:26'),
('65', '1', 'PRINTED', 'program_basic_info', '52', NULL, '{\"program_reference_no\":\"JKAKS\\/PROMOSI\\/2026\\/0002\"}', 'http://localhost/isisa/Print/Program?id=52', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 18:14:37', '2026-12-02 18:14:37'),
('66', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 09:15:13', '2026-12-03 09:15:13'),
('67', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":54}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 09:42:56', '2026-12-03 09:42:56'),
('68', '1', 'PRINTED', 'program_basic_info', '104', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0052\"}', 'http://localhost/isisa/Print/Program?id=104', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 09:49:21', '2026-12-03 09:49:21'),
('69', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 15:38:43', '2026-12-03 15:38:43'),
('70', '1', 'PRINTED', 'program_basic_info', '104', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0052\"}', 'http://localhost/isisa/Print/Program?id=104', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 16:16:43', '2026-12-03 16:16:43'),
('71', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 10:26:02', '2026-12-07 10:26:02'),
('72', '1', 'PRINTED', 'program_basic_info', '104', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0052\"}', 'http://localhost/isisa/Print/Program?id=104', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 10:30:21', '2026-12-07 10:30:21'),
('73', '1', 'PRINTED_AUDIT', 'audits', '0', NULL, '{\"filters\":[],\"total\":58,\"printed\":58}', 'http://localhost/isisa/Print/Audit', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 10:43:41', '2026-12-07 10:43:41'),
('79', '1', 'PRINTED_AUDIT', 'audits', '0', NULL, '{\"filters\":{\"type\":\"data_backup\"},\"total\":2,\"printed\":2}', 'http://localhost/isisa/Print/Audit?type=data_backup', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 10:44:28', '2026-12-07 10:44:28'),
('80', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 11:13:56', '2026-12-07 11:13:56'),
('81', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 11:24:09', '2026-12-07 11:24:09'),
('82', '1', 'PRINTED', 'program_basic_info', '104', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0052\"}', 'http://localhost/isisa/Print/Program?id=104', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 11:27:28', '2026-12-07 11:27:28'),
('83', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 13:32:31', '2026-12-07 13:32:31'),
('84', '1', 'PRINTED', 'program_basic_info', '104', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0052\"}', 'http://localhost/isisa/Print/Program?id=104', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 13:33:10', '2026-12-07 13:33:10'),
('85', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":54}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 13:34:02', '2026-12-07 13:34:02'),
('86', '1', 'PRINTED', 'program_basic_info', '104', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0052\"}', 'http://localhost/isisa/Print/Program?id=104', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 13:39:23', '2026-12-07 13:39:23'),
('87', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 13:43:45', '2026-12-07 13:43:45'),
('88', NULL, 'LOGIN_FAILED', 'users', '1', NULL, '{\"myID\":\"010605100717\",\"reason\":\"Wrong password\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 14:18:27', '2026-12-07 14:18:27'),
('89', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 14:18:33', '2026-12-07 14:18:33'),
('90', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:05:31', '2026-12-07 15:05:31'),
('91', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:06:11', '2026-12-07 15:06:11'),
('92', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:07:07', '2026-12-07 15:07:07'),
('93', '1', 'PRINTED', 'program_basic_info', '104', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0052\"}', 'http://localhost/isisa/Print/Program?id=104', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:07:16', '2026-12-07 15:07:16'),
('94', '1', 'PRINTED', 'program_basic_info', '104', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0052\"}', 'http://localhost/isisa/Print/Program?id=104', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:08:40', '2026-12-07 15:08:40'),
('95', '1', 'DELETED', 'data_backup', '1', '{\"data_backup_code\":\"BKP-20261120-183420\",\"data_backup_name\":\"FRIDAY_BACKUP\",\"file_path\":\"BKP-20261120-183420.sql\",\"file_size\":42121,\"status_id\":3}', NULL, 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:09:57', '2026-12-07 15:09:57'),
('96', '1', 'DELETED', 'data_backup', '2', '{\"data_backup_code\":\"BKP-20261202-111758\",\"data_backup_name\":\"WEDNESDAY_BACKUP\",\"file_path\":\"BKP-20261202-111758.sql\",\"file_size\":55762,\"status_id\":3}', NULL, 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:11:48', '2026-12-07 15:11:48'),
('97', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":54}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:20:46', '2026-12-07 15:20:46'),
('98', '1', 'CREATED', 'program_basic_info', '107', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0003\",\"nama_program\":\"testing program countdown\",\"kategori_program\":1,\"tarikh_program\":\"2026-12-11\",\"masa_mula\":\"10:00\",\"masa_tamat\":\"17:00\",\"lokasi_program\":\"testing\",\"bahagian_unit\":\"testing\",\"pegawai_penyelaras\":\"testgin\",\"pegawai_pelaksana\":\"tegin\",\"kumpulan_sasaran\":1,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"250\",\"agensi\":[{\"nama_agensi\":\"test\",\"rakan_strategik\":\"tes\",\"peranan\":\"t\",\"penglibatan\":\"te\"}],\"objektif\":[{\"objektif_program\":\"test\"}],\"sinopsis_program\":\"test sinopsis\",\"aktiviti\":[{\"pengisian_aktiviti\":\"dad\"}],\"anggaran_perbelanjaan\":\"34000\",\"sumber_peruntukan\":\"res\",\"status_kelulusan\":11}', 'http://localhost/isisa/Broadcast/Program-Activity/New', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 15:27:40', '2026-12-07 15:27:40'),
('99', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":55}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 16:16:14', '2026-12-07 16:16:14'),
('100', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"total\":55}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 16:34:49', '2026-12-07 16:34:49'),
('102', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":1,\"total\":2}', 'http://localhost/isisa/Print/Program-All?category=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 16:51:56', '2026-12-07 16:51:56'),
('103', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":0,\"total\":55}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 16:52:47', '2026-12-07 16:52:47'),
('109', '1', 'PRINTED_AUDIT', 'audits', '0', NULL, '{\"filters\":[],\"total\":83,\"printed\":83}', 'http://localhost/isisa/Print/Audit', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 17:03:04', '2026-12-07 17:03:04'),
('110', '1', 'PRINTED_AUDIT', 'audits', '0', NULL, '{\"filters\":{\"type\":\"audits\"},\"total\":3,\"printed\":3}', 'http://localhost/isisa/Print/Audit?type=audits', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 17:03:11', '2026-12-07 17:03:11'),
('111', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 17:03:20', '2026-12-07 17:03:20'),
('112', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 17:05:13', '2026-12-07 17:05:13'),
('113', '1', 'PRINTED', 'program_basic_info', '52', NULL, '{\"program_reference_no\":\"JKAKS\\/PROMOSI\\/2026\\/0002\"}', 'http://localhost/isisa/Print/Program?id=52', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 17:05:21', '2026-12-07 17:05:21'),
('115', '1', 'PRINTED', 'program_basic_info', '52', NULL, '{\"program_reference_no\":\"JKAKS\\/PROMOSI\\/2026\\/0002\"}', 'http://localhost/isisa/Print/Program?id=52', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 17:06:48', '2026-12-07 17:06:48'),
('116', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 17:11:11', '2026-12-07 17:11:11'),
('117', NULL, 'LOGIN_FAILED', 'users', '1', NULL, '{\"myID\":\"010605100717\",\"reason\":\"Wrong password\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 08:57:15', '2026-12-08 08:57:15'),
('118', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 08:57:19', '2026-12-08 08:57:19'),
('124', '1', 'CREATED', 'public_holiday', '32', NULL, '{\"public_holiday_name\":\"Hari Krismas\",\"public_holiday_start_date\":\"2026-12-25\",\"public_holiday_end_date\":\"2026-12-25\",\"ref_status_id\":1}', 'http://localhost/isisa/Broadcast/Program-Activity/Public-Holiday', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 09:46:13', '2026-12-08 09:46:13'),
('125', '1', 'UPDATED', 'public_holiday', '32', '{\"ref_status_id\":1}', '{\"ref_status_id\":2}', 'http://localhost/isisa/Broadcast/Program-Activity/Public-Holiday', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 09:49:29', '2026-12-08 09:49:29'),
('126', '1', 'UPDATED', 'public_holiday', '32', '{\"ref_status_id\":2}', '{\"ref_status_id\":1}', 'http://localhost/isisa/Broadcast/Program-Activity/Public-Holiday', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 09:49:33', '2026-12-08 09:49:33'),
('127', '1', 'CREATED', 'data_backup', '3', NULL, '{\"data_backup_code\":\"BKP-20261208-094949\",\"data_backup_name\":\"TUESDAY_BACKUP\",\"file_path\":\"BKP-20261208-094949.sql\",\"file_size\":115282,\"status_id\":3}', 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 09:49:49', '2026-12-08 09:49:49'),
('128', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 10:06:33', '2026-12-08 10:06:33'),
('129', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 11:38:15', '2026-12-08 11:38:15'),
('130', '1', 'UPDATED', 'public_holiday', '32', '{\"public_holiday_name\":\"Hari Krismas\"}', '{\"public_holiday_name\":\"Sambutan Hari Krismas\"}', 'http://localhost/isisa/Broadcast/Program-Activity/Public-Holiday', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 11:42:30', '2026-12-08 11:42:30'),
('131', '1', 'UPDATED', 'ref_role_type', '6', '{\"ref_role_type_description\":\"Penolong Tadbir\"}', '{\"ref_role_type_description\":\"Pembantu Tadbir\"}', 'http://localhost/isisa/Management/Role/Role-Type', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 11:53:49', '2026-12-08 11:53:49'),
('132', '1', 'CREATED', 'data_backup', '4', NULL, '{\"data_backup_code\":\"BKP-20261208-123426\",\"data_backup_name\":\"TUESDAY_BACKUP_1\",\"file_path\":\"BKP-20261208-123426.sql\",\"file_size\":119545,\"status_id\":3}', 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 12:34:26', '2026-12-08 12:34:26'),
('133', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 13:46:49', '2026-12-08 13:46:49'),
('134', '1', 'SCREEN_LOCK', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Lock-Screen', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:05:56', '2026-12-08 14:05:56'),
('135', '1', 'SCREEN_UNLOCK_FAILED', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Lock-Screen', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:09:40', '2026-12-08 14:09:40'),
('136', '1', 'SCREEN_UNLOCK', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Lock-Screen', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:09:45', '2026-12-08 14:09:45'),
('141', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:32:34', '2026-12-08 14:32:34'),
('142', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":0,\"total\":55}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:32:46', '2026-12-08 14:32:46'),
('143', '1', 'PRINTED', 'program_basic_info', '53', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0001\"}', 'http://localhost/isisa/Print/Program?id=53', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:33:01', '2026-12-08 14:33:01'),
('144', '1', 'CREATED', 'announcement', '1', NULL, '{\"announcement_title\":\"Selamat Datang Ke Informasi Sisa Shah Alam (ISISA)\",\"announcement_type_id\":1,\"announcement_description\":\"Selamat Datang Ke Portal Sistem Informasi Sisa Shah Alam (ISISA) Jabatan Kesihatan Dan Kelestarian Sisa (JKAKS). Tujuan Portal Ini Dibangunkan Adalah Bertujuan Untuk Sebagai Pusat Data Bersepadu Untuk Semua Jenis Sisa Yang Ada Di Shah Alam.\",\"announcement_start_date\":\"2026-12-08 00:00:00\",\"announcement_end_date\":\"2026-12-30 23:59:59\",\"announcement_status_id\":1}', 'http://localhost/isisa/Broadcast/Announcement', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:34:58', '2026-12-08 14:34:58'),
('145', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:35:05', '2026-12-08 14:35:05'),
('146', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 14:37:14', '2026-12-08 14:37:14'),
('147', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 15:07:34', '2026-12-08 15:07:34'),
('148', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":0,\"total\":55}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 15:08:02', '2026-12-08 15:08:02'),
('149', '1', 'CREATED', 'data_backup', '5', NULL, '{\"data_backup_code\":\"BKP-20261208-151559\",\"data_backup_name\":\"TUESDAY_BACKUP_2\",\"file_path\":\"BKP-20261208-151559.sql\",\"file_size\":132947,\"status_id\":3}', 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 15:15:59', '2026-12-08 15:15:59'),
('150', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 15:16:10', '2026-12-08 15:16:10'),
('151', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-08 15:38:13', '2026-12-08 15:38:13'),
('152', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 10:04:52', '2026-12-09 10:04:52'),
('162', '1', 'UPDATED', 'ref_program_type', '18', '{\"ref_status_id\":1}', '{\"ref_status_id\":2}', 'http://localhost/isisa/Management/Data-Management/Program-Category', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:11:57', '2026-12-09 11:11:57'),
('163', '1', 'UPDATED', 'ref_program_type', '18', '{\"ref_status_id\":2}', '{\"ref_status_id\":1}', 'http://localhost/isisa/Management/Data-Management/Program-Category', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:12:21', '2026-12-09 11:12:21'),
('164', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:30:13', '2026-12-09 11:30:13'),
('165', '1', 'PRINTED', 'program_basic_info', '55', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0003\"}', 'http://localhost/isisa/Print/Program?id=55', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:48:26', '2026-12-09 11:48:26'),
('166', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 12:31:59', '2026-12-09 12:31:59'),
('167', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 13:05:47', '2026-12-09 13:05:47'),
('168', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 14:19:34', '2026-12-09 14:19:34'),
('169', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 14:47:32', '2026-12-09 14:47:32'),
('170', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 17:16:54', '2026-12-09 17:16:54'),
('171', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 17:25:30', '2026-12-09 17:25:30'),
('172', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 17:31:16', '2026-12-09 17:31:16'),
('173', '1', 'CREATED', 'users', '18', NULL, '{\"myID\":\"010605100818\",\"fullname\":\"PEMBANTU TADBIR\",\"dob\":\"2001-06-05\",\"age\":25,\"email\":\"pembantutadbir@mbsa.gov.my\",\"phone_number\":\"01945678923\",\"office_extension\":\"5539\",\"ref_department_id\":14,\"ref_section_id\":null,\"ref_division_id\":null,\"ref_branch_id\":null,\"ref_role_id\":2,\"ref_role_type_id\":6,\"ref_status_id\":1}', 'http://localhost/isisa/Management/Users/Employee', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 17:32:43', '2026-12-09 17:32:43'),
('174', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 17:53:36', '2026-12-09 17:53:36'),
('175', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:09:28', '2026-12-09 18:09:28'),
('176', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:19:24', '2026-12-09 18:19:24'),
('177', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:20:15', '2026-12-09 18:20:15'),
('178', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:20:43', '2026-12-09 18:20:43'),
('179', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":0,\"total\":55}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:21:29', '2026-12-09 18:21:29'),
('180', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:22:21', '2026-12-09 18:22:21'),
('181', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:23:46', '2026-12-09 18:23:46'),
('182', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:42:45', '2026-12-09 18:42:45'),
('183', '1', 'PRINTED_AUDIT', 'audits', '0', NULL, '{\"filters\":[],\"total\":138,\"printed\":138}', 'http://localhost/isisa/Print/Audit', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 18:47:04', '2026-12-09 18:47:04'),
('184', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:01:12', '2026-12-09 19:01:12'),
('185', '1', 'PRINTED', 'program_basic_info', '52', NULL, '{\"program_reference_no\":\"JKAKS\\/PROMOSI\\/2026\\/0002\"}', 'http://localhost/isisa/Print/Program?id=52', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 19:01:18', '2026-12-09 19:01:18'),
('186', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 20:38:07', '2026-12-09 20:38:07'),
('187', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 21:26:41', '2026-12-09 21:26:41'),
('188', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 21:32:52', '2026-12-09 21:32:52'),
('189', '1', 'CREATED', 'data_backup', '6', NULL, '{\"data_backup_code\":\"BKP-20261209-213302\",\"data_backup_name\":\"WEDNESDAY_BACKUP\",\"file_path\":\"BKP-20261209-213302.sql\",\"file_size\":146864,\"status_id\":3}', 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 21:33:02', '2026-12-09 21:33:02'),
('190', NULL, 'LOGIN_FAILED', 'users', '1', NULL, '{\"myID\":\"010605100717\",\"reason\":\"Wrong password\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:27:32', '2026-12-10 08:27:32'),
('191', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:27:37', '2026-12-10 08:27:37'),
('192', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:33:49', '2026-12-10 08:33:49'),
('193', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:35:17', '2026-12-10 08:35:17'),
('194', '1', 'PRINTED', 'program_basic_info', '1', NULL, '{\"program_reference_no\":\"JKAKS\\/PENDIDIKAN\\/2026\\/0001\"}', 'http://localhost/isisa/Print/Program?id=1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:35:59', '2026-12-10 08:35:59'),
('195', '1', 'PRINTED', 'fw_report', '0', NULL, '{\"report\":\"monthly\",\"month\":\"2026-11\"}', 'http://localhost/isisa/Waste-Management/Food-Waste/Report/Pdf?report=monthly&month=2026-11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 08:48:56', '2026-12-10 08:48:56'),
('196', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:25:54', '2026-12-10 09:25:54'),
('197', '1', 'PRINTED', 'fw_report', '0', NULL, '{\"report\":\"monthly\",\"month\":\"2026-11\"}', 'http://localhost/isisa/Waste-Management/Food-Waste/Report/Pdf?report=monthly&month=2026-11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 09:25:54', '2026-12-10 09:25:54'),
('198', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:25:58', '2026-12-10 11:25:58'),
('199', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:32:17', '2026-12-10 11:32:17'),
('200', '20', 'LOGIN', 'users', '20', NULL, '{\"myID\":\"900101100005\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:32:23', '2026-12-10 11:32:23'),
('201', '20', 'LOGOUT', 'users', '20', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:33:23', '2026-12-10 11:33:23'),
('202', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:33:32', '2026-12-10 11:33:32'),
('203', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:33:47', '2026-12-10 11:33:47'),
('204', '20', 'LOGIN', 'users', '20', NULL, '{\"myID\":\"900101100005\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:33:54', '2026-12-10 11:33:54'),
('205', '20', 'CREATED', 'helpdesk', '1', NULL, '{\"helpdesk_reference_no\":\"ISISA\\/HD\\/2026\\/20\\/00001\",\"helpdesk_type_id\":1,\"helpdesk_severity_id\":1,\"helpdesk_title\":\"test\",\"helpdesk_description\":\"test\",\"helpdesk_attachment\":null,\"status_id\":6}', 'http://localhost/isisa/Helpdesk/List', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:34:08', '2026-12-10 11:34:08'),
('206', '20', 'LOGOUT', 'users', '20', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:34:52', '2026-12-10 11:34:52'),
('207', '21', 'LOGIN', 'users', '21', NULL, '{\"myID\":\"900101100006\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:35:14', '2026-12-10 11:35:14'),
('208', '21', 'LOGOUT', 'users', '21', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:35:25', '2026-12-10 11:35:25'),
('209', '18', 'LOGIN', 'users', '18', NULL, '{\"myID\":\"010605100818\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:35:38', '2026-12-10 11:35:38'),
('210', '18', 'CREATED', 'helpdesk', '2', NULL, '{\"helpdesk_reference_no\":\"ISISA\\/HD\\/2026\\/18\\/00002\",\"helpdesk_type_id\":1,\"helpdesk_severity_id\":1,\"helpdesk_title\":\"dadadad\",\"helpdesk_description\":\"ada\",\"helpdesk_attachment\":null,\"status_id\":6}', 'http://localhost/isisa/Helpdesk/List', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:36:00', '2026-12-10 11:36:00'),
('211', '18', 'LOGOUT', 'users', '18', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:36:52', '2026-12-10 11:36:52'),
('212', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 11:37:00', '2026-12-10 11:37:00'),
('213', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:35:51', '2026-12-10 12:35:51'),
('214', '1', 'CREATED', 'program_basic_info', '110', NULL, '{\"program_reference_no\":\"JKAKS\\/OPS OTS\\/2026\\/0004\",\"nama_program\":\"program testing dropdown\",\"kategori_program\":1,\"tarikh_program\":\"2026-12-18\",\"masa_mula\":\"09:00\",\"masa_tamat\":\"17:00\",\"lokasi_program\":\"Pesiaran Perbandaran, Seksyen 14, 40000 Shah Alam, Selangor\",\"bahagian_unit\":7,\"pegawai_penyelaras\":\"dada\",\"pegawai_pelaksana\":\"test\",\"kumpulan_sasaran\":5,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"450\",\"agensi\":[{\"nama_agensi\":\"tes\",\"rakan_strategik\":\"dada\",\"peranan\":\"da\",\"penglibatan\":\"da\"}],\"objektif\":[{\"objektif_program\":\"dadada\"}],\"sinopsis_program\":\"test sinopsis\",\"aktiviti\":[{\"pengisian_aktiviti\":\"dadad\"}],\"anggaran_perbelanjaan\":\"15000\",\"sumber_peruntukan\":\"dadaa\",\"status_kelulusan\":11}', 'http://localhost/isisa/Broadcast/Program-Activity/New', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:55:40', '2026-12-10 12:55:40'),
('215', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":0,\"total\":56}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:57:31', '2026-12-10 12:57:31'),
('216', '1', 'PRINTED', 'program_basic_info', '101', NULL, '{\"program_reference_no\":\"JKAKS\\/LAIN-LAIN\\/2025\\/0049\"}', 'http://localhost/isisa/Print/Program?id=101', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:57:39', '2026-12-10 12:57:39'),
('217', '1', 'PRINTED', 'program_basic_info', '110', NULL, '{\"program_reference_no\":\"JKAKS\\/OPS OTS\\/2026\\/0004\"}', 'http://localhost/isisa/Print/Program?id=110', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 12:57:55', '2026-12-10 12:57:55'),
('218', '1', 'CREATED', 'data_backup', '7', NULL, '{\"data_backup_code\":\"BKP-20261210-130859\",\"data_backup_name\":\"THURSDAY_BACKUP\",\"file_path\":\"BKP-20261210-130859.sql\",\"file_size\":159737,\"status_id\":3}', 'http://localhost/isisa/Management/System/Backup-Data', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 13:08:59', '2026-12-10 13:08:59'),
('219', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 14:02:48', '2026-12-10 14:02:48'),
('220', '1', 'UPDATED', 'users', '18', '{\"ref_section_id\":null}', '{\"ref_section_id\":1}', 'http://localhost/isisa/Management/Users/Employee', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 14:18:01', '2026-12-10 14:18:01'),
('221', '1', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":0,\"total\":56}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 14:18:42', '2026-12-10 14:18:42'),
('222', '1', 'PRINTED', 'program_basic_info', '110', NULL, '{\"program_reference_no\":\"JKAKS\\/OPS OTS\\/2026\\/0004\"}', 'http://localhost/isisa/Print/Program?id=110', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 14:29:18', '2026-12-10 14:29:18'),
('223', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 14:34:07', '2026-12-10 14:34:07'),
('224', '18', 'LOGIN', 'users', '18', NULL, '{\"myID\":\"010605100818\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 14:34:32', '2026-12-10 14:34:32'),
('225', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 14:35:44', '2026-12-10 14:35:44'),
('226', '18', 'CREATED', 'program_basic_info', '111', NULL, '{\"program_reference_no\":\"JKAKS\\/PASAR\\/2026\\/0005\",\"nama_program\":\"Program Kesedaran Mengenai Penjimatan Air\",\"kategori_program\":9,\"tarikh_program\":\"2026-12-12\",\"masa_mula\":\"09:30\",\"masa_tamat\":\"14:30\",\"lokasi_program\":\"Taman Anggerek Shah Alam\",\"bahagian_unit\":2,\"pegawai_penyelaras\":\"Samad Bin Ah Bao Leng\",\"pegawai_pelaksana\":\"Nurlailin\",\"kumpulan_sasaran\":2,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"340\",\"agensi\":[{\"nama_agensi\":\"Majlis Amanah Rakyat (MARA)\",\"rakan_strategik\":\"The Associates\",\"peranan\":\"Penerangan Air\",\"penglibatan\":\"10 Kali Di Peringkat Dunia\"},{\"nama_agensi\":\"Lembaga Urus Air Selangor (LUAS)\",\"rakan_strategik\":\"The Water\",\"peranan\":\"Penjimatan Air\",\"penglibatan\":\"20 Kali Penglibatan Dunia\"}],\"objektif\":[{\"objektif_program\":\"Penjimatan Air Dikalangan Penduduk\"},{\"objektif_program\":\"Penjimatan Pengunaan Air\"}],\"sinopsis_program\":\"Keterangan Penjimatan Pengunaan Air\",\"aktiviti\":[{\"pengisian_aktiviti\":\"Mudah\"},{\"pengisian_aktiviti\":\"Disisi Harus Ditunaikan\"}],\"anggaran_perbelanjaan\":\"15000\",\"sumber_peruntukan\":\"Duit Rakyat\",\"status_kelulusan\":11}', 'http://localhost/isisa/Broadcast/Program-Activity/New', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 14:39:45', '2026-12-10 14:39:45'),
('227', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 16:56:09', '2026-12-10 16:56:09'),
('228', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 16:57:38', '2026-12-10 16:57:38'),
('229', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 16:59:00', '2026-12-10 16:59:00'),
('230', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:08:04', '2026-12-10 17:08:04'),
('231', '18', 'LOGIN', 'users', '18', NULL, '{\"myID\":\"010605100818\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:08:13', '2026-12-10 17:08:13'),
('234', '18', 'SENT_TO_REVIEWER', 'program_basic_info', '111', '{\"ref_status_id\":11}', '{\"ref_status_id\":21}', 'http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=111&page=6', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:22:40', '2026-12-10 17:22:40'),
('235', '18', 'LOGOUT', 'users', '18', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:23:16', '2026-12-10 17:23:16'),
('236', '20', 'LOGIN', 'users', '20', NULL, '{\"myID\":\"900101100005\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:23:27', '2026-12-10 17:23:27'),
('237', '20', 'LOGOUT', 'users', '20', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:23:37', '2026-12-10 17:23:37'),
('238', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:24:00', '2026-12-10 17:24:00'),
('239', '1', 'LOGOUT', 'users', '1', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:27:12', '2026-12-10 17:27:12'),
('240', '20', 'LOGIN', 'users', '20', NULL, '{\"myID\":\"900101100005\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:27:23', '2026-12-10 17:27:23'),
('241', '20', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":0}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:27:28', '2026-12-10 17:27:28'),
('248', '20', 'PRINTED', 'program_basic_info', '111', NULL, '{\"program_reference_no\":\"JKAKS\\/PASAR\\/2026\\/0005\"}', 'http://localhost/isisa/Print/Program?id=111', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:38:27', '2026-12-10 17:38:27'),
('249', '20', 'PRINTED_ALL', 'program_basic_info', '0', NULL, '{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":1}', 'http://localhost/isisa/Print/Program-All', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:39:00', '2026-12-10 17:39:00'),
('250', '20', 'LOGOUT', 'users', '20', NULL, NULL, 'http://localhost/isisa/Logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:55:51', '2026-12-10 17:55:51'),
('251', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-10 17:56:06', '2026-12-10 17:56:06');

-- ----------------------------
-- Table: data_backup
-- ----------------------------
DROP TABLE IF EXISTS `data_backup`;
CREATE TABLE `data_backup` (
  `data_backup_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `data_backup_code` varchar(50) NOT NULL COMMENT 'Kod unik sandaran',
  `data_backup_name` varchar(255) NOT NULL COMMENT 'Nama sandaran',
  `file_path` varchar(255) NOT NULL COMMENT 'Laluan fail sandaran',
  `file_size` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Saiz fail dalam bait',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`data_backup_id`),
  UNIQUE KEY `idx_data_backup_code` (`data_backup_code`),
  KEY `idx_data_backup_name` (`data_backup_name`),
  KEY `idx_data_backup_status` (`status_id`),
  KEY `idx_data_backup_created_by` (`created_by`),
  KEY `idx_data_backup_updated_by` (`updated_by`),
  KEY `idx_data_backup_created_at` (`created_at`),
  CONSTRAINT `fk_data_backup_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_data_backup_status` FOREIGN KEY (`status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_data_backup_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `data_backup` (`data_backup_id`, `data_backup_code`, `data_backup_name`, `file_path`, `file_size`, `created_at`, `updated_at`, `created_by`, `updated_by`, `status_id`) VALUES
('3', 'BKP-20261208-094949', 'TUESDAY_BACKUP', 'BKP-20261208-094949.sql', '115282', '2026-12-08 09:49:49', '2026-12-08 09:49:49', '1', '1', '3'),
('4', 'BKP-20261208-123426', 'TUESDAY_BACKUP_1', 'BKP-20261208-123426.sql', '119545', '2026-12-08 12:34:26', '2026-12-08 12:34:26', '1', '1', '3'),
('5', 'BKP-20261208-151559', 'TUESDAY_BACKUP_2', 'BKP-20261208-151559.sql', '132947', '2026-12-08 15:15:59', '2026-12-08 15:15:59', '1', '1', '3'),
('6', 'BKP-20261209-213302', 'WEDNESDAY_BACKUP', 'BKP-20261209-213302.sql', '146864', '2026-12-09 21:33:02', '2026-12-09 21:33:02', '1', '1', '3'),
('7', 'BKP-20261210-130859', 'THURSDAY_BACKUP', 'BKP-20261210-130859.sql', '159737', '2026-12-10 13:08:59', '2026-12-10 13:08:59', '1', '1', '3');

-- ----------------------------
-- Table: helpdesk
-- ----------------------------
DROP TABLE IF EXISTS `helpdesk`;
CREATE TABLE `helpdesk` (
  `helpdesk_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `helpdesk_reference_no` varchar(50) NOT NULL COMMENT 'Contoh: ISISA/HD/2026/1/00001',
  `helpdesk_type_id` int(10) unsigned NOT NULL,
  `helpdesk_severity_id` int(10) unsigned NOT NULL,
  `helpdesk_title` varchar(255) NOT NULL,
  `helpdesk_description` text NOT NULL,
  `helpdesk_attachment` varchar(255) DEFAULT NULL COMMENT 'Laluan fail lampiran',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `status_id` int(10) unsigned NOT NULL DEFAULT 6 COMMENT 'ref_status: TICKET_OPEN, TICKET_IN_PROGRESS, ...',
  PRIMARY KEY (`helpdesk_id`),
  UNIQUE KEY `idx_helpdesk_reference_no` (`helpdesk_reference_no`),
  KEY `idx_helpdesk_type` (`helpdesk_type_id`),
  KEY `idx_helpdesk_severity` (`helpdesk_severity_id`),
  KEY `idx_helpdesk_title` (`helpdesk_title`),
  KEY `idx_helpdesk_status` (`status_id`),
  KEY `idx_helpdesk_created_by` (`created_by`),
  KEY `idx_helpdesk_updated_by` (`updated_by`),
  KEY `idx_helpdesk_created_at` (`created_at`),
  CONSTRAINT `fk_helpdesk_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_helpdesk_severity` FOREIGN KEY (`helpdesk_severity_id`) REFERENCES `ref_severity` (`ref_severity_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_helpdesk_status` FOREIGN KEY (`status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_helpdesk_type` FOREIGN KEY (`helpdesk_type_id`) REFERENCES `ref_helpdesk_type` (`ref_helpdesk_type_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_helpdesk_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `helpdesk` (`helpdesk_id`, `helpdesk_reference_no`, `helpdesk_type_id`, `helpdesk_severity_id`, `helpdesk_title`, `helpdesk_description`, `helpdesk_attachment`, `created_at`, `updated_at`, `created_by`, `updated_by`, `status_id`) VALUES
('1', 'ISISA/HD/2026/20/00001', '1', '1', 'test', 'test', NULL, '2026-12-10 11:34:08', '2026-12-10 11:34:08', '20', '20', '6'),
('2', 'ISISA/HD/2026/18/00002', '1', '1', 'dadadad', 'ada', NULL, '2026-12-10 11:36:00', '2026-12-10 11:36:00', '18', '18', '6');

-- ----------------------------
-- Table: login_logs
-- ----------------------------
DROP TABLE IF EXISTS `login_logs`;
CREATE TABLE `login_logs` (
  `login_log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `username_attempted` varchar(150) NOT NULL,
  `ref_status_id` int(10) unsigned NOT NULL,
  `failure_reason` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `device_type` varchar(50) DEFAULT NULL,
  `session_id` varchar(255) DEFAULT NULL,
  `login_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `logout_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`login_log_id`),
  KEY `idx_login_logs_user_id` (`user_id`),
  KEY `idx_login_logs_username` (`username_attempted`),
  KEY `idx_login_logs_status` (`ref_status_id`),
  KEY `idx_login_logs_ip` (`ip_address`),
  KEY `idx_login_logs_login_at` (`login_at`),
  CONSTRAINT `fk_login_logs_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_login_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `login_logs` (`login_log_id`, `user_id`, `username_attempted`, `ref_status_id`, `failure_reason`, `ip_address`, `user_agent`, `device_type`, `session_id`, `login_at`, `logout_at`) VALUES
('1', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'Desktop', 'd6cl6ur7cp4afp2cfb7s83l5ka', '2026-11-20 18:20:20', '2026-11-20 18:21:11'),
('2', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'Desktop', 'jpgu8b06vvuvsmjsl3m82sbqm0', '2026-11-20 18:22:07', NULL),
('3', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'Desktop', 'mogr5f1d72c97vhco6h02jkk3c', '2026-11-21 14:28:40', NULL),
('4', '1', '010605100717', '4', 'Wrong password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'Desktop', 'ien3ergthkevm6jpi5d4cu54ha', '2026-11-23 08:28:09', NULL),
('5', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'Desktop', 'smpg34ah79ttviqjo801k73r5g', '2026-11-23 08:28:16', '2026-11-23 08:32:31'),
('6', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'Desktop', 'vfl244r9snlaeevleq9jcknudb', '2026-11-23 13:24:42', '2026-11-23 14:12:23'),
('7', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'Desktop', 'os3elhvg0mfhdbqb531mq822jb', '2026-11-23 15:03:12', '2026-11-23 15:03:22'),
('8', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '5b5pd9tipoiutankln9ok1gm8q', '2026-11-25 08:59:45', '2026-11-25 10:33:13'),
('9', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'hchlfrp5mmurpnsnnuro2550h8', '2026-11-25 10:42:12', '2026-11-25 10:43:44'),
('10', NULL, '900101145674', '4', 'IC number not found', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '9mmaefaq37dkl8tm8jqab4n77e', '2026-11-25 10:44:38', NULL),
('11', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'i48kjtg259f4jektg518mj4ks3', '2026-11-25 10:44:46', NULL),
('12', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '0luq10dfvfhns0m83ml284iv3a', '2026-12-01 18:26:37', '2026-12-01 18:30:44'),
('13', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'mdcds4e97h5f1hnrhe8fv0k0v2', '2026-12-02 09:58:37', NULL),
('14', NULL, '010605010071', '4', 'IC number not found', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '282qh10m8fp10btunr4hbjorjv', '2026-12-02 12:24:48', NULL),
('15', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'aug13aaf0oqnjf0j61n4uaa5b7', '2026-12-02 12:25:41', '2026-12-02 12:31:32'),
('16', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '67lrbb95redkfqo048drdk7pm8', '2026-12-02 14:23:54', NULL),
('18', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'gq8dc42lm0gietlknv355p281l', '2026-12-02 16:47:10', NULL),
('19', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'iq1bi9sjmmkpu5ba043puct4iu', '2026-12-03 09:15:13', NULL),
('20', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'v1tdvr6jetjmu78sntbd22gj3p', '2026-12-03 15:38:43', NULL),
('21', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'hvor5j2jo073u4gur2okvd5f5q', '2026-12-07 10:26:02', '2026-12-07 11:13:56'),
('22', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'baugrve5p179tc3u2ipoej0tvm', '2026-12-07 11:24:09', NULL),
('23', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'r4clvn46kdns863mraicch5ae7', '2026-12-07 13:32:31', '2026-12-07 13:43:45'),
('24', '1', '010605100717', '4', 'Wrong password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '1qnipg24hqq97fgk760r7j5g2q', '2026-12-07 14:18:27', NULL),
('25', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '5cdr1svqkpbk4avont9fqk7e25', '2026-12-07 14:18:33', NULL),
('26', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'nv61qqjmud2usodbu42g040ku7', '2026-12-07 15:05:31', '2026-12-07 15:06:11'),
('27', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '9g9qna4met3v34rtqfhughs2pf', '2026-12-07 15:07:07', NULL),
('28', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'u0v8ej648rpaonj2uksta8uhuf', '2026-12-07 17:11:11', NULL),
('29', '1', '010605100717', '4', 'Wrong password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'u0v8ej648rpaonj2uksta8uhuf', '2026-12-08 08:57:15', NULL),
('30', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'tcv337bv1cikm612c6751lfbvi', '2026-12-08 08:57:19', NULL),
('31', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'em0u50o4skvd72fnpg4kranu4d', '2026-12-08 11:38:15', NULL),
('32', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'hpsat83d6dk7eg04g9aro1nm82', '2026-12-08 13:46:49', '2026-12-08 14:35:05'),
('33', '1', '010605100717', '4', 'Wrong password (screen lock)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'hpsat83d6dk7eg04g9aro1nm82', '2026-12-08 14:09:40', '2026-12-08 14:35:05'),
('34', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'a2703tuflgpdsgju3955njaru2', '2026-12-08 14:37:14', '2026-12-08 15:16:10'),
('35', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'ac1aigct3l3nbjr892fonbaetk', '2026-12-08 15:38:13', NULL),
('36', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'a44iqmh2v1h5m9uri94f8ig6nt', '2026-12-09 10:04:52', NULL),
('37', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'icef8ugb8nitsbb30mk6ejt388', '2026-12-09 12:31:59', NULL),
('38', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'snu0aae35mk8sfphttv03olnmv', '2026-12-09 13:05:47', NULL),
('39', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 't9da40ip66t2varkfegvi1j5f3', '2026-12-09 14:19:34', NULL),
('40', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'p3pms1j209qoc1ocjq1lnk3p2k', '2026-12-09 14:47:32', NULL),
('41', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '0sqj9serrh33h8o7n72t0nn9hd', '2026-12-09 17:16:54', NULL),
('42', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '966ufjrg48eskgl54156n7p59s', '2026-12-09 17:25:30', '2026-12-09 18:19:24'),
('43', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'sdgaqlcq86o2uack88ngmnjctm', '2026-12-09 18:20:15', NULL),
('44', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '7jli7i60rn8noe0i0k2odhh9o4', '2026-12-09 20:38:07', '2026-12-09 21:26:41'),
('45', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'pmhhbcfjqn36m6aemp1q1fpimn', '2026-12-09 21:32:52', NULL),
('46', '1', '010605100717', '4', 'Wrong password', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 't5m3lpcqrb3bknseptpnv40hvb', '2026-12-10 08:27:32', NULL),
('47', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'ohpiococ89r1kp9rdol0u0kr5i', '2026-12-10 08:27:37', NULL),
('48', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'ml666kvdnkgfb1lv2v3qge79f8', '2026-12-10 09:25:54', NULL),
('49', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'sulhb0f097k26unjd7okjb7oba', '2026-12-10 11:25:58', '2026-12-10 11:32:17'),
('50', '20', '900101100005', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'hh4hf3e351cmgt601oaimlgjs9', '2026-12-10 11:32:23', '2026-12-10 11:33:23'),
('51', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'jrms18c56fej264b2uii7lp4ob', '2026-12-10 11:33:32', '2026-12-10 11:33:47'),
('52', '20', '900101100005', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '1dqnt25magonp3e70ll7j7dd36', '2026-12-10 11:33:54', '2026-12-10 11:34:52'),
('53', '21', '900101100006', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'q64k092r2f9ci9qgaa67oh7t64', '2026-12-10 11:35:14', '2026-12-10 11:35:25'),
('54', '18', '010605100818', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '5luhk8ipc09u4do8e6ssd61ge6', '2026-12-10 11:35:38', '2026-12-10 11:36:52'),
('55', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '7l0julcmo6s33msg2dnec5gu40', '2026-12-10 11:37:00', NULL),
('56', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'ss5sirabnem9s48micj7uj51h8', '2026-12-10 12:35:51', NULL),
('57', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '44646m0a37v99j08gomrfkemrl', '2026-12-10 14:02:48', '2026-12-10 14:34:07'),
('58', '18', '010605100818', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'ss3mo93iiiqgk88e714jhvjus3', '2026-12-10 14:34:32', NULL),
('59', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '5k7r8qpk94gherkfk9un71qv0r', '2026-12-10 14:35:44', NULL),
('60', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '0898an1q5l44urbq9vf4jkqaei', '2026-12-10 16:56:09', '2026-12-10 16:57:38'),
('61', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'p9hesp816t8k8do4uccbti72i1', '2026-12-10 16:59:00', '2026-12-10 17:08:04'),
('62', '18', '010605100818', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '3srgs8saes48rb2g9odgfsg0ql', '2026-12-10 17:08:13', '2026-12-10 17:23:16'),
('63', '20', '900101100005', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'uj78a5s6c05n7ffasc66g5f3jq', '2026-12-10 17:23:27', '2026-12-10 17:23:37'),
('64', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '05lets0n28aba793ombtlogvg6', '2026-12-10 17:24:00', '2026-12-10 17:27:12'),
('65', '20', '900101100005', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'e7a1glcvqncmmb2gfoshd0fl7e', '2026-12-10 17:27:23', '2026-12-10 17:55:51'),
('66', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', '9dmi8qafo0o3shfiptiron0pur', '2026-12-10 17:56:06', NULL);

-- ----------------------------
-- Table: maintenance
-- ----------------------------
DROP TABLE IF EXISTS `maintenance`;
CREATE TABLE `maintenance` (
  `maintenance_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `maintenance_start_date` datetime DEFAULT NULL COMMENT 'Tarikh & masa penyelenggaraan mula',
  `maintenance_end_date` datetime DEFAULT NULL COMMENT 'Tarikh & masa penyelenggaraan tamat',
  `maintenance_officer_id` int(10) unsigned DEFAULT NULL COMMENT 'Pegawai yang bertanggungjawab (users)',
  `maintenance_message` varchar(500) DEFAULT NULL COMMENT 'Mesej dipaparkan kepada pengguna semasa penyelenggaraan',
  `allow_superadmin` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Superadmin (ref_role_id 1) boleh akses',
  `allow_admin` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Admin / Pentadbir (ref_role_id 2) boleh akses',
  `allow_users` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Users / Pengguna (ref_role_id 3) boleh akses',
  `allow_guest` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Guest / Tetamu (ref_role_id 4) boleh akses',
  `allow_reviewer` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Reviewer / Penyemak (ref_role_id 5) boleh akses',
  `allow_approver` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Approver / Pelulus (ref_role_id 6) boleh akses',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `maintenance_status_id` int(10) unsigned NOT NULL DEFAULT 2 COMMENT '1 = Penyelenggaraan Aktif, 2 = Penyelenggaraan Tidak Aktif (bertukar automatik kepada 2 apabila tarikh tamat berlalu)',
  PRIMARY KEY (`maintenance_id`),
  KEY `idx_maintenance_status` (`maintenance_status_id`),
  KEY `idx_maintenance_dates` (`maintenance_start_date`,`maintenance_end_date`),
  KEY `idx_maintenance_officer` (`maintenance_officer_id`),
  KEY `idx_maintenance_created_by` (`created_by`),
  KEY `idx_maintenance_updated_by` (`updated_by`),
  CONSTRAINT `fk_maintenance_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_maintenance_officer` FOREIGN KEY (`maintenance_officer_id`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_maintenance_status` FOREIGN KEY (`maintenance_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_maintenance_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_maintenance_dates` CHECK (`maintenance_end_date` is null or `maintenance_start_date` is null or `maintenance_end_date` >= `maintenance_start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `maintenance` (`maintenance_id`, `maintenance_start_date`, `maintenance_end_date`, `maintenance_officer_id`, `maintenance_message`, `allow_superadmin`, `allow_admin`, `allow_users`, `allow_guest`, `allow_reviewer`, `allow_approver`, `created_at`, `updated_at`, `created_by`, `updated_by`, `maintenance_status_id`) VALUES
('1', NULL, NULL, NULL, NULL, '1', '0', '0', '0', '0', '0', '2026-11-20 18:14:53', '2026-11-20 18:14:53', '1', NULL, '2');

-- ----------------------------
-- Table: program_basic_info
-- ----------------------------
DROP TABLE IF EXISTS `program_basic_info`;
CREATE TABLE `program_basic_info` (
  `program_basic_info_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_reference_no` varchar(50) NOT NULL COMMENT 'No. rujukan program (dijana oleh sistem)',
  `program_name` varchar(255) NOT NULL COMMENT 'Nama program / aktiviti',
  `program_category` int(10) unsigned NOT NULL COMMENT 'ref_program_type',
  `program_date` date NOT NULL,
  `program_time_start` time NOT NULL,
  `program_time_end` time NOT NULL,
  `program_location` varchar(255) NOT NULL,
  `program_division_responsibility_id` int(10) unsigned DEFAULT NULL COMMENT 'ref_section: bahagian / unit bertanggungjawab',
  `program_officer_coordinator` varchar(150) DEFAULT NULL COMMENT 'Pegawai penyelaras',
  `program_officer_executor` varchar(150) DEFAULT NULL COMMENT 'Pegawai pelaksana',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 11 COMMENT 'ref_status: status kelulusan (11 = Dalam Proses)',
  PRIMARY KEY (`program_basic_info_id`),
  UNIQUE KEY `idx_program_basic_info_reference_no` (`program_reference_no`),
  KEY `idx_program_basic_info_name` (`program_name`),
  KEY `idx_program_basic_info_category` (`program_category`),
  KEY `idx_program_basic_info_date` (`program_date`),
  KEY `idx_program_basic_info_status` (`ref_status_id`),
  KEY `idx_program_basic_info_created_by` (`created_by`),
  KEY `idx_program_basic_info_updated_by` (`updated_by`),
  KEY `idx_program_basic_info_division` (`program_division_responsibility_id`),
  CONSTRAINT `fk_program_basic_info_category` FOREIGN KEY (`program_category`) REFERENCES `ref_program_type` (`ref_program_type_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_basic_info_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_basic_info_division` FOREIGN KEY (`program_division_responsibility_id`) REFERENCES `ref_section` (`ref_section_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_basic_info_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_basic_info_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=114 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `program_basic_info` (`program_basic_info_id`, `program_reference_no`, `program_name`, `program_category`, `program_date`, `program_time_start`, `program_time_end`, `program_location`, `program_division_responsibility_id`, `program_officer_coordinator`, `program_officer_executor`, `created_at`, `updated_at`, `created_by`, `updated_by`, `ref_status_id`) VALUES
('1', 'JKAKS/PENDIDIKAN/2026/0001', 'program testing', '18', '2026-12-02', '09:00:00', '13:00:00', 'mbsa', NULL, 'test', 'test', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1', '11'),
('52', 'JKAKS/PROMOSI/2026/0002', 'test', '18', '2026-12-05', '08:00:00', '15:00:00', 'teadada', NULL, 'dada', 'dada', '2026-12-02 18:14:02', '2026-12-02 18:14:02', '1', '1', '11'),
('53', 'JKAKS/LAIN-LAIN/2025/0001', 'Recycle Exchange', '18', '2025-01-11', '09:00:00', '17:00:00', 'Perkarangan Masjid Al Bakri, Kampung Bukit Naga, Seksyen 32', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('54', 'JKAKS/LAIN-LAIN/2025/0002', 'Recycle Exchange', '18', '2025-01-18', '09:00:00', '17:00:00', 'Pusat Kitar Semula Kabin, Surau Kariah Jalan Universiti, Seksyen 30', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('55', 'JKAKS/LAIN-LAIN/2025/0003', 'Recycle Exchange', '18', '2025-02-15', '09:00:00', '17:00:00', 'Dewan Teratai, Seksyen 19', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('56', 'JKAKS/LAIN-LAIN/2025/0004', 'Recycle Exchange', '18', '2025-02-27', '09:00:00', '17:00:00', 'Loading Bay, Wisma MBSA', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('57', 'JKAKS/LAIN-LAIN/2025/0005', 'Recycle Exchange', '18', '2025-05-08', '09:00:00', '17:00:00', 'Pusat Kitar Semula Seksyen U2', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('58', 'JKAKS/LAIN-LAIN/2025/0006', 'Recycle Exchange', '18', '2025-05-28', '09:00:00', '17:00:00', 'Loading Bay, Wisma MBSA', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('59', 'JKAKS/LAIN-LAIN/2025/0007', 'Recycle Exchange', '18', '2025-07-12', '09:00:00', '17:00:00', 'Pusat Kitar Semula Seksyen U13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('60', 'JKAKS/LAIN-LAIN/2025/0008', 'Recycle Exchange', '18', '2025-07-19', '09:00:00', '17:00:00', 'Pusat Kitar Semula Komuniti Seksyen 7', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('61', 'JKAKS/LAIN-LAIN/2025/0009', 'Recycle Exchange', '18', '2025-08-23', '09:00:00', '17:00:00', 'Pusat Ekonomi Kitaran Surau Al-Husna, Seksyen 20', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('62', 'JKAKS/LAIN-LAIN/2025/0010', 'Recycle Exchange', '18', '2025-09-27', '09:00:00', '17:00:00', 'Baitus Salam (WCD), Seksyen 30', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('63', 'JKAKS/LAIN-LAIN/2025/0011', 'Recycle Exchange', '18', '2025-10-11', '09:00:00', '17:00:00', 'Pusat Kitar Semula Seksyen U5', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('64', 'JKAKS/LAIN-LAIN/2025/0012', 'Recycle Exchange', '18', '2025-10-25', '09:00:00', '17:00:00', 'Elmina Lakeside Mall, Seksyen U16', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('65', 'JKAKS/LAIN-LAIN/2025/0013', 'Recycle Exchange', '18', '2025-11-22', '09:00:00', '17:00:00', 'Dewan Bunga Kemboja, Seksyen U11', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('66', 'JKAKS/LAIN-LAIN/2025/0014', 'Program Mini Karnival Kitar Semula Sisa Elektrik-Elektronik (E-Waste) & Pertukaran Memorandum Persefahaman (MoU) Program Kitar Semula Kerjasama MBSA – Nestle – KPT Recycle 2025', '18', '2025-02-15', '09:00:00', '17:00:00', 'Dewan Teratai, Seksyen 19', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('67', 'JKAKS/LAIN-LAIN/2025/0015', 'Bengkel Penyediaan Garis Panduan Pelupusan Sisa Pembinaan / Perobohan untuk Majlis Bandaraya Shah Alam (FGD)', '18', '2025-02-24', '09:00:00', '17:00:00', 'Hotel Grand Paragon, Johor Bahru', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('68', 'JKAKS/LAIN-LAIN/2025/0016', 'Focus Group Discussion Program Sekolah Lestari Shah Alam (SELESA)', '18', '2025-02-28', '09:00:00', '17:00:00', 'MBSACC, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('69', 'JKAKS/LAIN-LAIN/2025/0017', 'Program MySave Food @ Bazar Ramadan MBSA', '18', '2025-03-04', '09:00:00', '17:00:00', 'i- Tapak Bazaar Stadium Seksyen 13, ii- Tapak Bazaar Seksyen 17, iii- Tapak Bazaar Seksyen 19, iv- Tapak Bazaar Seksyen 28, v- Tapak Bazaar Seksyen U16', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('70', 'JKAKS/LAIN-LAIN/2025/0018', 'Majlis Pemakluman Bangunan Kompleks PKNS Sebagai Komuniti Bebas Plastik Sekali Guna 2025', '18', '2025-04-23', '09:00:00', '17:00:00', 'Kompleks PKNS', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('71', 'JKAKS/LAIN-LAIN/2025/0019', 'Hari Terbuka Pusat Kitar Semula Shah Alam', '18', '2025-05-08', '09:00:00', '17:00:00', 'Pusat Kitar Semula Seksyen U2', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('72', 'JKAKS/LAIN-LAIN/2025/0020', 'Taklimat Kitar Semula Komuniti (KIKOM)', '18', '2025-05-24', '09:00:00', '17:00:00', 'MBSACC, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('73', 'JKAKS/LAIN-LAIN/2025/0021', 'Taklimat Pertandingan Sekolah Lestari Shah Alam (SELESA)', '18', '2025-05-26', '09:00:00', '17:00:00', 'MBSACC, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('74', 'JKAKS/LAIN-LAIN/2025/0022', 'Taklimat Pengurangan Sisa dan Pameran EAR Bus', '18', '2025-06-10', '09:00:00', '17:00:00', 'KPJ PharmaServ Alliance', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('75', 'JKAKS/LAIN-LAIN/2025/0023', 'Hari Terbuka Pusat Kitar Semula Shah Alam', '18', '2025-07-12', '09:00:00', '17:00:00', 'Pusat Kitar Semula Seksyen U13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('76', 'JKAKS/LAIN-LAIN/2025/0024', 'Focus Group Discussion Pengurusan Sisa Makanan bagi Sekolah Menengah Berasrama di Shah Alam', '18', '2025-07-16', '09:00:00', '17:00:00', 'MBSACC, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('77', 'JKAKS/LAIN-LAIN/2025/0025', 'Taklimat Amalan Hijau dan Pameran EAR', '18', '2025-07-29', '09:00:00', '17:00:00', 'SJKT Ladang Midlands', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('78', 'JKAKS/LAIN-LAIN/2025/0026', 'Kursus Pengurusan Sisa Terjadual (E-Waste)', '18', '2025-07-31', '09:00:00', '17:00:00', 'MBSACC, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('79', 'JKAKS/LAIN-LAIN/2025/0027', 'Treasure Hunt dan Pameran EAR Program Booknic Kota Kemuning', '18', '2025-08-02', '09:00:00', '17:00:00', 'Gelanggang Bola Keranjang, Taman Tasik Kota Kemuning, Seksyen 31', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('80', 'JKAKS/LAIN-LAIN/2025/0028', 'Taklimat dan Pameran Pengurusan Sisa dan Amalan Hijau', '18', '2025-08-09', '09:00:00', '17:00:00', 'SMJKC Chung Hua, Seksyen 36', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('81', 'JKAKS/LAIN-LAIN/2025/0029', 'Retreat Duta Sifar Sisa Shah Alam 2025', '18', '2025-08-09', '09:00:00', '17:00:00', 'Eco Venture Park', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('82', 'JKAKS/LAIN-LAIN/2025/0030', 'Taklimat Pengurusan Sisa dan Pameran EAR Program Let’s Plogging', '18', '2025-08-16', '09:00:00', '17:00:00', 'Greenview Islamic International School, Seksyen U8', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('83', 'JKAKS/LAIN-LAIN/2025/0031', 'Kursus dan Latihan Kebersihan Tandas & Pameran EAR', '18', '2025-08-20', '09:00:00', '17:00:00', 'Dewan Bankuet, Wisma MBSA', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('84', 'JKAKS/LAIN-LAIN/2025/0032', 'Kursus Kompos & Majlis Lantikan Duta Sifar Sisa Politeknik Shah Alam dan Pameran EAR', '18', '2025-08-27', '09:00:00', '17:00:00', 'Politeknik Sultan Abdul Aziz Shah, Seksyen U1', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('85', 'JKAKS/LAIN-LAIN/2025/0033', 'Pameran EAR bagi Sambutan Hari Ozon Sedunia dan Majlis Pra-Pelancaran Sambutan Hari Alam Sekitar Negeri Selangor', '18', '2025-09-21', '09:00:00', '17:00:00', 'Taman Botani Shah Alam, Seksyen U11', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('86', 'JKAKS/LAIN-LAIN/2025/0034', 'Hari Cuci Malaysia Sempena Sambutan World Clean Up Day 2025', '18', '2025-09-27', '09:00:00', '17:00:00', 'Baitus Salam, Seksyen 30, Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('87', 'JKAKS/LAIN-LAIN/2025/0035', 'Perasmian Pusat Ekonomi Kitaran Seksyen U16', '18', '2025-10-01', '09:00:00', '17:00:00', 'Pusat Ekonomi Kitaran, Seksyen U16 Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('88', 'JKAKS/LAIN-LAIN/2025/0036', 'Shah Alam Urban Forum 2025 - Taklimat komuniti, taklimat circular ekonomi & taklimat rekayu, UPM', '18', '2025-10-14', '09:00:00', '17:00:00', 'MBSACC, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('89', 'JKAKS/LAIN-LAIN/2025/0037', 'Karnival Alam Sekitar (KitarEnd Plastik)', '18', '2025-10-25', '09:00:00', '17:00:00', 'Elmina Lakeside, Seksyen U16', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('90', 'JKAKS/LAIN-LAIN/2025/0038', 'Program Garbage to Garden (G2G) komuniti 2025', '18', '2025-10-26', '09:00:00', '17:00:00', 'Kota Kemuning, Seksyen 31', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('91', 'JKAKS/LAIN-LAIN/2025/0039', 'Pameran EAR di Program Taklimat Kebersihan Kepada Pemilik Premis Makanan, Bengkel, Kedai Cuci Kereta Sekitar Setia Alam', '18', '2025-11-06', '09:00:00', '17:00:00', 'Dewan Sri Gading, Seksyen U13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('92', 'JKAKS/LAIN-LAIN/2025/0040', 'Pameran EAR Sempena Hari Kesihatan, Keselamatan, Sekuriti dan Alam Sekitar (Jemputan Worldwide Holdings Berhad)', '18', '2025-11-14', '09:00:00', '17:00:00', 'Mercu Worldwide, Persiaran Sukan, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('93', 'JKAKS/LAIN-LAIN/2025/0041', 'Karnival Mega Kitar Semula Shah Alam 2025', '18', '2025-11-22', '09:00:00', '17:00:00', 'Dewan Bunga Kemboja, Seksyen U1', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('94', 'JKAKS/LAIN-LAIN/2025/0042', 'Pameran EAR Sempena Hari Apresiasi Kesihatan Persekitaran 2025', '18', '2025-12-02', '09:00:00', '17:00:00', 'Dewan Bankuet 2, MBSACC, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('95', 'JKAKS/LAIN-LAIN/2025/0043', 'Pameran EAR Sempena Majlis Anugerah Tandas Shah Alam & Sambutan Hari Tandas Peringkat Shah Alam', '18', '2025-12-09', '09:00:00', '17:00:00', 'Dewan Bankuet 2, MBSACC, Seksyen 13', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('96', 'JKAKS/LAIN-LAIN/2025/0044', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-01-12', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('97', 'JKAKS/LAIN-LAIN/2025/0045', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-02-09', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('98', 'JKAKS/LAIN-LAIN/2025/0046', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-05-11', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('99', 'JKAKS/LAIN-LAIN/2025/0047', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-06-15', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('100', 'JKAKS/LAIN-LAIN/2025/0048', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-07-13', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('101', 'JKAKS/LAIN-LAIN/2025/0049', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-08-10', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('102', 'JKAKS/LAIN-LAIN/2025/0050', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-09-14', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('103', 'JKAKS/LAIN-LAIN/2025/0051', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-11-09', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('104', 'JKAKS/LAIN-LAIN/2025/0052', 'Pameran EAR Bus Shah Alam Hari Tanpa Kenderaan 2025', '18', '2025-12-14', '09:00:00', '17:00:00', 'Dataran Kemerdekaan Shah Alam', NULL, NULL, NULL, '2026-12-03 09:40:06', '2026-12-03 09:42:01', '1', '1', '11'),
('107', 'JKAKS/PENDIDIKAN/2026/0003', 'testing program countdown', '18', '2026-12-11', '10:00:00', '17:00:00', 'testing', NULL, 'testgin', 'tegin', '2026-12-07 15:27:40', '2026-12-07 15:27:40', '1', '1', '11'),
('110', 'JKAKS/OPS OTS/2026/0004', 'program testing dropdown', '1', '2026-12-18', '09:00:00', '17:00:00', 'Pesiaran Perbandaran, Seksyen 14, 40000 Shah Alam, Selangor', '7', 'dada', 'test', '2026-12-10 12:55:40', '2026-12-10 12:55:40', '1', '1', '11'),
('111', 'JKAKS/PASAR/2026/0005', 'Program Kesedaran Mengenai Penjimatan Air', '9', '2026-12-12', '09:30:00', '14:30:00', 'Taman Anggerek Shah Alam', '2', 'Samad Bin Ah Bao Leng', 'Nurlailin', '2026-12-10 14:39:45', '2026-12-10 17:22:40', '18', '18', '21');

-- ----------------------------
-- Table: program_management_info
-- ----------------------------
DROP TABLE IF EXISTS `program_management_info`;
CREATE TABLE `program_management_info` (
  `program_management_info_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_estimated_expenses` decimal(15,2) DEFAULT NULL COMMENT 'Anggaran perbelanjaan (RM)',
  `program_source_of_allocation` varchar(255) DEFAULT NULL COMMENT 'Sumber peruntukan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_management_info_id`),
  KEY `idx_program_management_info_program` (`program_basic_info_id`),
  KEY `idx_program_management_info_created_by` (`created_by`),
  KEY `idx_program_management_info_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_management_info_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_management_info_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_management_info_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `program_management_info` (`program_management_info_id`, `program_basic_info_id`, `program_estimated_expenses`, `program_source_of_allocation`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
('1', '1', '150000.00', 'mbpj', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('2', '52', '4500.00', '344', '2026-12-02 18:14:02', '2026-12-02 18:14:02', '1', '1'),
('3', '107', '34000.00', 'res', '2026-12-07 15:27:40', '2026-12-07 15:27:40', '1', '1'),
('4', '110', '15000.00', 'dadaa', '2026-12-10 12:55:40', '2026-12-10 12:55:40', '1', '1'),
('5', '111', '15000.00', 'Duit Rakyat', '2026-12-10 14:39:45', '2026-12-10 14:39:45', '18', '18');

-- ----------------------------
-- Table: program_objective
-- ----------------------------
DROP TABLE IF EXISTS `program_objective`;
CREATE TABLE `program_objective` (
  `program_objective_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_objective_info` text NOT NULL COMMENT 'Objektif program',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_objective_id`),
  KEY `idx_program_objective_program` (`program_basic_info_id`),
  KEY `idx_program_objective_created_by` (`created_by`),
  KEY `idx_program_objective_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_objective_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_objective_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_objective_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `program_objective` (`program_objective_id`, `program_basic_info_id`, `program_objective_info`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
('1', '1', 'test', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('2', '1', 'test', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('3', '1', 'test', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('30', '52', 'dadada', '2026-12-02 18:14:02', '2026-12-02 18:14:02', '1', '1'),
('31', '107', 'test', '2026-12-07 15:27:40', '2026-12-07 15:27:40', '1', '1'),
('32', '110', 'dadada', '2026-12-10 12:55:40', '2026-12-10 12:55:40', '1', '1'),
('33', '111', 'Penjimatan Air Dikalangan Penduduk', '2026-12-10 14:39:45', '2026-12-10 14:39:45', '18', '18'),
('34', '111', 'Penjimatan Pengunaan Air', '2026-12-10 14:39:45', '2026-12-10 14:39:45', '18', '18');

-- ----------------------------
-- Table: program_partnership_agency
-- ----------------------------
DROP TABLE IF EXISTS `program_partnership_agency`;
CREATE TABLE `program_partnership_agency` (
  `program_partnership_agency_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_agency_name` varchar(255) NOT NULL COMMENT 'Nama agensi',
  `program_strategic_partner` varchar(255) DEFAULT NULL COMMENT 'Rakan strategik',
  `program_role_description` text DEFAULT NULL COMMENT 'Peranan',
  `program_involvement` text DEFAULT NULL COMMENT 'Penglibatan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_partnership_agency_id`),
  KEY `idx_program_partnership_agency_program` (`program_basic_info_id`),
  KEY `idx_program_partnership_agency_name` (`program_agency_name`),
  KEY `idx_program_partnership_agency_created_by` (`created_by`),
  KEY `idx_program_partnership_agency_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_partnership_agency_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_partnership_agency_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_partnership_agency_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `program_partnership_agency` (`program_partnership_agency_id`, `program_basic_info_id`, `program_agency_name`, `program_strategic_partner`, `program_role_description`, `program_involvement`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
('1', '1', 'majlis rakyat malaysia', 'asics', 'taida', 'tiada', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('28', '52', 'dada', 'da', 'ada', 'ada', '2026-12-02 18:14:02', '2026-12-02 18:14:02', '1', '1'),
('29', '107', 'test', 'tes', 't', 'te', '2026-12-07 15:27:40', '2026-12-07 15:27:40', '1', '1'),
('30', '110', 'tes', 'dada', 'da', 'da', '2026-12-10 12:55:40', '2026-12-10 12:55:40', '1', '1'),
('31', '111', 'Majlis Amanah Rakyat (MARA)', 'The Associates', 'Penerangan Air', '10 Kali Di Peringkat Dunia', '2026-12-10 14:39:45', '2026-12-10 14:39:45', '18', '18'),
('32', '111', 'Lembaga Urus Air Selangor (LUAS)', 'The Water', 'Penjimatan Air', '20 Kali Penglibatan Dunia', '2026-12-10 14:39:45', '2026-12-10 14:39:45', '18', '18');

-- ----------------------------
-- Table: program_summary_planning
-- ----------------------------
DROP TABLE IF EXISTS `program_summary_planning`;
CREATE TABLE `program_summary_planning` (
  `program_summary_planning_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_synopsis` text DEFAULT NULL COMMENT 'Sinopsis / penerangan program',
  `program_planning_activity` text DEFAULT NULL COMMENT 'Pengisian / aktiviti yang dirancang',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_summary_planning_id`),
  KEY `idx_program_summary_planning_program` (`program_basic_info_id`),
  KEY `idx_program_summary_planning_created_by` (`created_by`),
  KEY `idx_program_summary_planning_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_summary_planning_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_summary_planning_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_summary_planning_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `program_summary_planning` (`program_summary_planning_id`, `program_basic_info_id`, `program_synopsis`, `program_planning_activity`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
('1', '1', 'test sinopsis', 'dada', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('2', '1', 'test sinopsis', 'dada', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('3', '1', 'test sinopsis', 'da', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('30', '52', 'dada', 'dada', '2026-12-02 18:14:02', '2026-12-02 18:14:02', '1', '1'),
('31', '107', 'test sinopsis', 'dad', '2026-12-07 15:27:40', '2026-12-07 15:27:40', '1', '1'),
('32', '110', 'test sinopsis', 'dadad', '2026-12-10 12:55:40', '2026-12-10 12:55:40', '1', '1'),
('33', '111', 'Keterangan Penjimatan Pengunaan Air', 'Mudah', '2026-12-10 14:39:45', '2026-12-10 14:39:45', '18', '18'),
('34', '111', 'Keterangan Penjimatan Pengunaan Air', 'Disisi Harus Ditunaikan', '2026-12-10 14:39:45', '2026-12-10 14:39:45', '18', '18');

-- ----------------------------
-- Table: program_target_group
-- ----------------------------
DROP TABLE IF EXISTS `program_target_group`;
CREATE TABLE `program_target_group` (
  `program_target_group_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_target_group` int(10) unsigned NOT NULL COMMENT 'ref_target_group',
  `program_target_group_other` varchar(255) DEFAULT NULL COMMENT 'Teks jika pilih Lain-Lain',
  `program_total_participant` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'Jumlah peserta',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_target_group_id`),
  KEY `idx_program_target_group_program` (`program_basic_info_id`),
  KEY `idx_program_target_group_group` (`program_target_group`),
  KEY `idx_program_target_group_created_by` (`created_by`),
  KEY `idx_program_target_group_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_target_group_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_target_group_group` FOREIGN KEY (`program_target_group`) REFERENCES `ref_target_group` (`ref_target_group_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_target_group_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_target_group_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `program_target_group` (`program_target_group_id`, `program_basic_info_id`, `program_target_group`, `program_target_group_other`, `program_total_participant`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
('1', '1', '1', NULL, '150', '2026-12-02 17:35:46', '2026-12-02 17:35:46', '1', '1'),
('2', '52', '4', NULL, '560', '2026-12-02 18:14:02', '2026-12-02 18:14:02', '1', '1'),
('3', '107', '1', NULL, '250', '2026-12-07 15:27:40', '2026-12-07 15:27:40', '1', '1'),
('4', '110', '5', NULL, '450', '2026-12-10 12:55:40', '2026-12-10 12:55:40', '1', '1'),
('5', '111', '2', NULL, '340', '2026-12-10 14:39:45', '2026-12-10 14:39:45', '18', '18');

-- ----------------------------
-- Table: public_holiday
-- ----------------------------
DROP TABLE IF EXISTS `public_holiday`;
CREATE TABLE `public_holiday` (
  `public_holiday_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `public_holiday_name` varchar(255) NOT NULL,
  `public_holiday_start_date` date NOT NULL COMMENT 'Tarikh cuti mula',
  `public_holiday_end_date` date NOT NULL COMMENT 'Tarikh cuti tamat (sama dengan tarikh mula jika sehari)',
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`public_holiday_id`),
  UNIQUE KEY `uq_public_holiday_date_name` (`public_holiday_start_date`,`public_holiday_name`),
  KEY `idx_public_holiday_dates` (`public_holiday_start_date`,`public_holiday_end_date`),
  KEY `idx_public_holiday_status` (`ref_status_id`),
  KEY `idx_public_holiday_created_by` (`created_by`),
  KEY `idx_public_holiday_updated_by` (`updated_by`),
  CONSTRAINT `fk_public_holiday_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_public_holiday_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_public_holiday_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_public_holiday_dates` CHECK (`public_holiday_end_date` >= `public_holiday_start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `public_holiday` (`public_holiday_id`, `public_holiday_name`, `public_holiday_start_date`, `public_holiday_end_date`, `ref_status_id`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
('1', 'Tahun Baharu 2026', '2026-01-01', '2026-01-01', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('2', 'Hari Thaipusam', '2026-02-01', '2026-02-01', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('3', 'Cuti Ganti Hari Thaipusam', '2026-02-02', '2026-02-02', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('4', 'Tahun Baharu Cina', '2026-02-17', '2026-02-17', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('5', 'Tahun Baharu Cina (Hari Kedua)', '2026-02-18', '2026-02-18', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('6', 'Hari Nuzul Al-Quran', '2026-03-07', '2026-03-07', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('7', 'Hari Raya Aidilfitri', '2026-03-21', '2026-03-21', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('8', 'Hari Raya Aidilfitri (Hari Kedua)', '2026-03-22', '2026-03-22', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('9', 'Cuti Ganti Hari Raya Aidilfitri', '2026-03-23', '2026-03-23', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('10', 'Hari Pekerja', '2026-05-01', '2026-05-01', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('11', 'Hari Raya Aidiladha (Haji)', '2026-05-27', '2026-05-27', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('12', 'Hari Wesak', '2026-05-31', '2026-05-31', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('13', 'Hari Keputeraan Rasmi YDP Agong', '2026-06-01', '2026-06-01', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('14', 'Cuti Ganti Hari Wesak (bertindih pada 1 Jun)', '2026-06-02', '2026-06-02', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('15', 'Awal Muharram (Maal Hijrah)', '2026-06-17', '2026-06-17', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('16', 'Maulidur Rasul', '2026-08-25', '2026-08-25', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('17', 'Hari Kebangsaan', '2026-08-31', '2026-08-31', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('18', 'Cuti Peristiwa Khas (Juara Keseluruhan SUKMA XXII)', '2026-09-01', '2026-09-01', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('19', 'Hari Malaysia', '2026-09-16', '2026-09-16', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('20', 'Sambutan Jubli Perak Pemerintahan Sultan Selangor', '2026-10-25', '2026-10-25', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('21', 'Cuti Ganti Sambutan Jubli Perak Sultan Selangor', '2026-10-26', '2026-10-26', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('22', 'Hari Deepavali', '2026-11-08', '2026-11-08', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('23', 'Cuti Ganti Hari Deepavali', '2026-11-09', '2026-11-09', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('24', 'Hari Keputeraan Sultan Selangor', '2026-12-11', '2026-12-11', '1', '2026-12-08 13:44:26', '2026-12-08 13:44:26', '1', '1'),
('25', 'Sambutan Hari Krismas', '2026-12-25', '2026-12-25', '1', '2026-12-08 09:46:13', '2026-12-08 11:42:30', '1', '1'),
('26', 'Tahun Baharu 2027', '2027-01-01', '2027-01-01', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('27', 'Hari Thaipusam', '2027-01-22', '2027-01-22', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('28', 'Tahun Baharu Cina', '2027-02-06', '2027-02-06', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('29', 'Tahun Baharu Cina (Hari Kedua)', '2027-02-07', '2027-02-07', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('30', 'Cuti Ganti Tahun Baharu Cina', '2027-02-08', '2027-02-08', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('31', 'Hari Nuzul Al-Quran', '2027-02-24', '2027-02-24', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('32', 'Hari Raya Aidilfitri', '2027-03-10', '2027-03-10', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('33', 'Hari Raya Aidilfitri (Hari Kedua)', '2027-03-11', '2027-03-11', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('34', 'Hari Pekerja', '2027-05-01', '2027-05-01', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('35', 'Hari Raya Aidiladha (Haji)', '2027-05-17', '2027-05-17', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('36', 'Hari Wesak', '2027-05-20', '2027-05-20', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('37', 'Awal Muharram (Maal Hijrah)', '2027-06-06', '2027-06-06', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('38', 'Hari Keputeraan Rasmi YDP Agong', '2027-06-07', '2027-06-07', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('39', 'Cuti Ganti Awal Muharram (bertindih pada 7 Jun)', '2027-06-08', '2027-06-08', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('40', 'Maulidur Rasul', '2027-08-15', '2027-08-15', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('41', 'Cuti Ganti Maulidur Rasul', '2027-08-16', '2027-08-16', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('42', 'Hari Kebangsaan', '2027-08-31', '2027-08-31', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('43', 'Hari Malaysia', '2027-09-16', '2027-09-16', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('44', 'Hari Deepavali', '2027-10-28', '2027-10-28', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('45', 'Hari Keputeraan Sultan Selangor', '2027-12-11', '2027-12-11', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1'),
('46', 'Hari Krismas', '2027-12-25', '2027-12-25', '1', '2026-12-08 13:46:23', '2026-12-08 13:46:23', '1', '1');

-- ----------------------------
-- Table: ref_announcement_type
-- ----------------------------
DROP TABLE IF EXISTS `ref_announcement_type`;
CREATE TABLE `ref_announcement_type` (
  `ref_announcement_type_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_announcement_type_code` varchar(50) NOT NULL,
  `ref_announcement_type_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_announcement_type_id`),
  UNIQUE KEY `idx_ref_announcement_type_code` (`ref_announcement_type_code`),
  KEY `idx_ref_announcement_type_description` (`ref_announcement_type_description`),
  KEY `idx_ref_announcement_type_status` (`ref_status_id`),
  KEY `idx_ref_announcement_type_created_by` (`created_by`),
  CONSTRAINT `fk_ref_announcement_type_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_announcement_type` (`ref_announcement_type_id`, `ref_announcement_type_code`, `ref_announcement_type_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'GENERAL', 'Umum', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1');

-- ----------------------------
-- Table: ref_branch
-- ----------------------------
DROP TABLE IF EXISTS `ref_branch`;
CREATE TABLE `ref_branch` (
  `ref_branch_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_branch_code` varchar(50) NOT NULL,
  `ref_branch_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_branch_id`),
  UNIQUE KEY `idx_ref_branch_code` (`ref_branch_code`),
  KEY `idx_ref_branch_description` (`ref_branch_description`),
  KEY `idx_ref_branch_status` (`ref_status_id`),
  KEY `idx_ref_branch_created_by` (`created_by`),
  CONSTRAINT `fk_ref_branch_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_branch` (`ref_branch_id`, `ref_branch_code`, `ref_branch_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'PCSB', 'Pejabat Cawangan Sungai Buloh', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('2', 'PCKK', 'Pejabat Cawangan Kota Kemuning', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('3', 'PCSA', 'Pejabat Cawangan Setia Alam', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('8', 'HQ', 'Ibu Pejabat Majlis Bandaraya Shah Alam', '2026-12-02 12:26:35', '1', '2026-12-02 12:26:35', '1', '1');

-- ----------------------------
-- Table: ref_department
-- ----------------------------
DROP TABLE IF EXISTS `ref_department`;
CREATE TABLE `ref_department` (
  `ref_department_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_department_code` varchar(50) NOT NULL,
  `ref_department_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_department_id`),
  UNIQUE KEY `idx_ref_department_code` (`ref_department_code`),
  KEY `idx_ref_department_description` (`ref_department_description`),
  KEY `idx_ref_department_status` (`ref_status_id`),
  KEY `idx_ref_department_created_by` (`created_by`),
  CONSTRAINT `fk_ref_department_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_department` (`ref_department_id`, `ref_department_code`, `ref_department_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'PDB', 'Pejabat Datuk Bandar', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('2', 'PTDB', 'Pejabat Timbalan Datuk Bandar', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('3', 'JKP', 'Jabatan Khidmat Pengurusan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('4', 'JKW', 'Jabatan Kewangan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('5', 'JPPH', 'Jabatan Penilaian Dan Pengurusan Harta', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('6', 'JKT', 'Jabatan Kejuruteraan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('7', 'JPR', 'Jabatan Perancangan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('8', 'JLS', 'Jabatan Landskap', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('9', 'JPL', 'Jabatan Pelesenan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('10', 'JKPS', 'Jabatan Kesihatan Persekitaran', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('11', 'JBG', 'Jabatan Bangunan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('12', 'JPK', 'Jabatan Pembangunan Komuniti', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('13', 'JPKU', 'Jabatan Penguatkuasaan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('14', 'JKAKS', 'Jabatan Kebersihan Awam & Kelestarian Sisa', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('15', 'JDTM', 'Jabatan Digital & Teknologi Maklumat', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('16', 'JKPA', 'Jabatan Korporat & Perhubungan Awam', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('17', 'JPU', 'Jabatan Perundangan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('18', 'JKUB', 'Jabatan Kontrak & Ukur Bahan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('19', 'JPB', 'Jabatan Pengangkutan Bandar', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1');

-- ----------------------------
-- Table: ref_division
-- ----------------------------
DROP TABLE IF EXISTS `ref_division`;
CREATE TABLE `ref_division` (
  `ref_division_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_division_code` varchar(50) NOT NULL,
  `ref_division_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_division_id`),
  UNIQUE KEY `idx_ref_division_code` (`ref_division_code`),
  KEY `idx_ref_division_description` (`ref_division_description`),
  KEY `idx_ref_division_status` (`ref_status_id`),
  KEY `idx_ref_division_created_by` (`created_by`),
  CONSTRAINT `fk_ref_division_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_division` (`ref_division_id`, `ref_division_code`, `ref_division_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'BAD', 'Bahagian Audit Dalam', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('2', 'COB', 'Bahagian Pesuruhjaya Bangunan (COB)', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('3', 'OSC', 'Bahagian Pusat Setempat (OSC)', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('4', 'INTEGRITI', 'Bahagian Integriti', '2026-11-20 18:11:45', '1', '2026-12-02 12:26:15', '1', '1');

-- ----------------------------
-- Table: ref_file_type
-- ----------------------------
DROP TABLE IF EXISTS `ref_file_type`;
CREATE TABLE `ref_file_type` (
  `ref_file_type_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_file_type_code` varchar(50) NOT NULL,
  `ref_file_type_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_file_type_id`),
  UNIQUE KEY `idx_ref_file_type_code` (`ref_file_type_code`),
  KEY `idx_ref_file_type_description` (`ref_file_type_description`),
  KEY `idx_ref_file_type_status` (`ref_status_id`),
  KEY `idx_ref_file_type_created_by` (`created_by`),
  CONSTRAINT `fk_ref_file_type_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_file_type` (`ref_file_type_id`, `ref_file_type_code`, `ref_file_type_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'PDF', 'Portable Document Format (.pdf)', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('2', 'DOCX', 'Microsoft Word Document (.docx)', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('3', 'XLSX', 'Microsoft Excel Spreadsheet (.xlsx)', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('4', 'JPG', 'JPEG Image (.jpg)', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('5', 'PNG', 'Portable Network Graphics (.png)', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1');

-- ----------------------------
-- Table: ref_helpdesk_type
-- ----------------------------
DROP TABLE IF EXISTS `ref_helpdesk_type`;
CREATE TABLE `ref_helpdesk_type` (
  `ref_helpdesk_type_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_helpdesk_type_code` varchar(50) NOT NULL,
  `ref_helpdesk_type_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_helpdesk_type_id`),
  UNIQUE KEY `idx_ref_helpdesk_type_code` (`ref_helpdesk_type_code`),
  KEY `idx_ref_helpdesk_type_description` (`ref_helpdesk_type_description`),
  KEY `idx_ref_helpdesk_type_status` (`ref_status_id`),
  KEY `idx_ref_helpdesk_type_created_by` (`created_by`),
  CONSTRAINT `fk_ref_helpdesk_type_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_helpdesk_type` (`ref_helpdesk_type_id`, `ref_helpdesk_type_code`, `ref_helpdesk_type_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'SYSTEM', 'Sistem', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1');

-- ----------------------------
-- Table: ref_no_counters
-- ----------------------------
DROP TABLE IF EXISTS `ref_no_counters`;
CREATE TABLE `ref_no_counters` (
  `prefix` varchar(30) NOT NULL COMMENT 'Contoh: ISISA/HD',
  `year` smallint(5) unsigned NOT NULL,
  `last_no` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`prefix`,`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_no_counters` (`prefix`, `year`, `last_no`, `updated_at`) VALUES
('ISISA/HD', '2026', '2', '2026-12-10 11:36:00'),
('ISISA/PROG', '2025', '52', '2026-12-03 09:40:06'),
('ISISA/PROG', '2026', '5', '2026-12-10 14:39:45');

-- ----------------------------
-- Table: ref_program_type
-- ----------------------------
DROP TABLE IF EXISTS `ref_program_type`;
CREATE TABLE `ref_program_type` (
  `ref_program_type_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_program_type_code` varchar(50) NOT NULL,
  `ref_program_type_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_program_type_id`),
  UNIQUE KEY `idx_ref_program_type_code` (`ref_program_type_code`),
  KEY `idx_ref_program_type_description` (`ref_program_type_description`),
  KEY `idx_ref_program_type_status` (`ref_status_id`),
  KEY `idx_ref_program_type_created_by` (`created_by`),
  CONSTRAINT `fk_ref_program_type_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_program_type` (`ref_program_type_id`, `ref_program_type_code`, `ref_program_type_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'OPS_OTS', 'OPS OTS', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('2', 'OPS_TASKFORCE', 'OPS TASKFORCE', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('3', 'OPS_PEMBERSIHAN', 'OPS PEMBERSIHAN', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('4', 'SPC_RORO', 'SPC RORO', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('5', 'HCM', 'HCM', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('6', 'KOMPOS', 'KOMPOS', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('7', 'TANDAS', 'TANDAS', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('8', 'GERAI', 'GERAI', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('9', 'PASAR', 'PASAR', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('10', 'REX', 'REX', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('11', 'KIKOM', 'KIKOM', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('12', 'SELESA', 'SELESA', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('13', 'KARNIVAL', 'KARNIVAL', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('14', 'HTPKS', 'HTPKS', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('15', 'KBPSG', 'KBPSG', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('16', 'PAKSI', 'PAKSI', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('17', 'EAR', 'EAR', '2026-12-09 11:07:48', '1', '2026-12-09 11:07:48', '1', '1'),
('18', 'OTHERS', 'LAIN-LAIN', '2026-12-09 11:07:48', '1', '2026-12-09 11:12:21', '1', '1');

-- ----------------------------
-- Table: ref_role
-- ----------------------------
DROP TABLE IF EXISTS `ref_role`;
CREATE TABLE `ref_role` (
  `ref_role_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_role_code` varchar(50) NOT NULL,
  `ref_role_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_role_id`),
  UNIQUE KEY `idx_ref_role_code` (`ref_role_code`),
  KEY `idx_ref_role_description` (`ref_role_description`),
  KEY `idx_ref_role_status` (`ref_status_id`),
  KEY `idx_ref_role_created_by` (`created_by`),
  CONSTRAINT `fk_ref_role_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_role` (`ref_role_id`, `ref_role_code`, `ref_role_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'SUPERADMIN', 'Superadmin', '2026-11-20 18:11:44', '1', '2026-11-20 18:11:44', NULL, '1'),
('2', 'ADMIN', 'Pentadbir', '2026-11-20 18:11:44', '1', '2026-11-20 18:11:44', NULL, '1'),
('3', 'USERS', 'Pengguna', '2026-11-20 18:11:44', '1', '2026-11-20 18:11:44', NULL, '1'),
('4', 'GUEST', 'Tetamu', '2026-11-20 18:11:44', '1', '2026-11-20 18:11:44', NULL, '1'),
('5', 'REVIEWER', 'Penyemak', '2026-11-20 18:11:44', '1', '2026-11-20 18:11:44', NULL, '1'),
('6', 'APPROVER', 'Pelulus', '2026-11-20 18:11:44', '1', '2026-11-20 18:11:44', NULL, '1');

-- ----------------------------
-- Table: ref_role_type
-- ----------------------------
DROP TABLE IF EXISTS `ref_role_type`;
CREATE TABLE `ref_role_type` (
  `ref_role_type_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_role_type_code` varchar(50) NOT NULL,
  `ref_role_type_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_role_type_id`),
  UNIQUE KEY `idx_ref_role_type_code` (`ref_role_type_code`),
  KEY `idx_ref_role_type_description` (`ref_role_type_description`),
  KEY `idx_ref_role_type_status` (`ref_status_id`),
  KEY `idx_ref_role_type_created_by` (`created_by`),
  CONSTRAINT `fk_ref_role_type_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_role_type` (`ref_role_type_id`, `ref_role_type_code`, `ref_role_type_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'DIRECTOR', 'Pengarah', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('2', 'DEPUTY_DIRECTOR', 'Timbalan Pengarah', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('3', 'ASSISTANT_DIRECTOR', 'Penolong Pengarah', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('4', 'OFFICER', 'Pegawai', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('5', 'ASSISTANT_OFFICER', 'Penolong Pegawai', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('6', 'ADMINISTRATIVE_ASSISTANT', 'Pembantu Tadbir', '2026-11-20 18:11:45', '1', '2026-12-08 11:53:49', '1', '1'),
('7', 'CONTRACTOR', 'Kontraktor', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1');

-- ----------------------------
-- Table: ref_section
-- ----------------------------
DROP TABLE IF EXISTS `ref_section`;
CREATE TABLE `ref_section` (
  `ref_section_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_department_id` int(10) unsigned NOT NULL,
  `ref_section_code` varchar(50) NOT NULL,
  `ref_section_name` varchar(255) NOT NULL COMMENT 'Nama seksyen',
  `ref_unit_name` varchar(255) DEFAULT NULL COMMENT 'Nama unit (pilihan)',
  `ref_section_description` varchar(300) DEFAULT NULL COMMENT 'Keterangan seksyen (textarea popup Tambah Seksyen)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_section_id`),
  UNIQUE KEY `idx_ref_section_code` (`ref_section_code`),
  KEY `idx_ref_section_department` (`ref_department_id`),
  KEY `idx_ref_section_status` (`ref_status_id`),
  KEY `idx_ref_section_created_by` (`created_by`),
  KEY `idx_ref_section_name` (`ref_section_name`),
  KEY `idx_ref_section_unit` (`ref_unit_name`),
  CONSTRAINT `fk_ref_section_department` FOREIGN KEY (`ref_department_id`) REFERENCES `ref_department` (`ref_department_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ref_section_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_section` (`ref_section_id`, `ref_department_id`, `ref_section_code`, `ref_section_name`, `ref_unit_name`, `ref_section_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', '14', 'JKAKS-01', 'Seksyen Pentadbiran Dan Kewangan', NULL, NULL, '2026-12-10 12:38:31', '1', '2026-12-10 12:38:31', '1', '1'),
('2', '14', 'JKAKS-02', 'Seksyen Perancangan Dan Operasi', NULL, NULL, '2026-12-10 12:38:31', '1', '2026-12-10 12:38:31', '1', '1'),
('3', '14', 'JKAKS-03', 'Seksyen Penguatkuasaan Kebersihan Bandar', NULL, NULL, '2026-12-10 12:38:31', '1', '2026-12-10 12:38:31', '1', '1'),
('4', '14', 'JKAKS-04', 'Seksyen Kemudahan Dan Pengurangan Sisa Pepejal', NULL, NULL, '2026-12-10 12:38:31', '1', '2026-12-10 12:38:31', '1', '1'),
('5', '14', 'JKAKS-05', 'Seksyen Kawalan Dan Penguatkuasaan Sisa Binaan Dan Sampah Haram', NULL, NULL, '2026-12-10 12:38:31', '1', '2026-12-10 12:38:31', '1', '1'),
('6', '14', 'JKAKS-06', 'Seksyen Kawalan Alam Sekitar', NULL, NULL, '2026-12-10 12:38:31', '1', '2026-12-10 12:38:31', '1', '1'),
('7', '14', 'JKAKS-07', 'Unit Promosi & Kesedaran Kelestarian', NULL, NULL, '2026-12-10 12:38:31', '1', '2026-12-10 12:38:31', '1', '1');

-- ----------------------------
-- Table: ref_severity
-- ----------------------------
DROP TABLE IF EXISTS `ref_severity`;
CREATE TABLE `ref_severity` (
  `ref_severity_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_severity_code` varchar(50) NOT NULL,
  `ref_severity_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_severity_id`),
  UNIQUE KEY `idx_ref_severity_code` (`ref_severity_code`),
  KEY `idx_ref_severity_description` (`ref_severity_description`),
  KEY `idx_ref_severity_status` (`ref_status_id`),
  KEY `idx_ref_severity_created_by` (`created_by`),
  CONSTRAINT `fk_ref_severity_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_severity` (`ref_severity_id`, `ref_severity_code`, `ref_severity_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'LOW', 'Rendah', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('2', 'MEDIUM', 'Sederhana', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('3', 'HIGH', 'Tinggi', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('4', 'CRITICAL', 'Kritikal', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1');

-- ----------------------------
-- Table: ref_states
-- ----------------------------
DROP TABLE IF EXISTS `ref_states`;
CREATE TABLE `ref_states` (
  `ref_state_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_state_code` varchar(50) NOT NULL,
  `ref_state_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_state_id`),
  UNIQUE KEY `idx_ref_state_code` (`ref_state_code`),
  KEY `idx_ref_state_description` (`ref_state_description`),
  KEY `idx_ref_state_status` (`ref_status_id`),
  KEY `idx_ref_state_created_by` (`created_by`),
  CONSTRAINT `fk_ref_state_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_states` (`ref_state_id`, `ref_state_code`, `ref_state_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'JHR', 'Johor', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('2', 'KDH', 'Kedah', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('3', 'KTN', 'Kelantan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('4', 'MLK', 'Melaka', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('5', 'NSN', 'Negeri Sembilan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('6', 'PHG', 'Pahang', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('7', 'PRK', 'Perak', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('8', 'PLS', 'Perlis', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('9', 'PNG', 'Pulau Pinang', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('10', 'SGR', 'Selangor', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('11', 'TRG', 'Terengganu', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('12', 'KUL', 'Wilayah Persekutuan Kuala Lumpur', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('13', 'PJY', 'Wilayah Persekutuan Putrajaya', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('14', 'SBH', 'Sabah', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('15', 'SWK', 'Sarawak', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1'),
('16', 'LBN', 'Wilayah Persekutuan Labuan', '2026-11-20 18:11:45', '1', '2026-11-20 18:11:45', NULL, '1');

-- ----------------------------
-- Table: ref_status
-- ----------------------------
DROP TABLE IF EXISTS `ref_status`;
CREATE TABLE `ref_status` (
  `ref_status_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_status_code` varchar(50) NOT NULL,
  `ref_status_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ref_status_id`),
  UNIQUE KEY `idx_ref_status_code` (`ref_status_code`),
  KEY `idx_ref_status_description` (`ref_status_description`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_status` (`ref_status_id`, `ref_status_code`, `ref_status_description`, `created_at`, `updated_at`) VALUES
('1', 'ACTIVE', 'Aktif', '2026-11-20 18:11:44', '2026-11-20 18:22:43'),
('2', 'NOT_ACTIVE', 'Tidak Aktif', '2026-11-20 18:11:44', '2026-11-20 18:22:43'),
('3', 'SUCCESS', 'Berjaya', '2026-11-20 18:11:44', '2026-11-20 18:22:43'),
('4', 'FAILED', 'Gagal', '2026-11-20 18:11:44', '2026-11-20 18:22:43'),
('5', 'LOCKED', 'Dikunci', '2026-11-20 18:11:44', '2026-11-20 18:22:43'),
('6', 'TICKET_OPEN', 'Dibuka', '2026-11-20 18:11:44', '2026-11-20 18:11:44'),
('7', 'TICKET_IN_PROGRESS', 'Dalam Tindakan', '2026-11-20 18:11:44', '2026-11-20 18:11:44'),
('8', 'TICKET_ON_HOLD', 'Ditangguhkan', '2026-11-20 18:11:44', '2026-11-20 18:11:44'),
('9', 'TICKET_TRANSFERRED', 'Dipindahkan', '2026-11-20 18:11:44', '2026-11-20 18:11:44'),
('10', 'TICKET_CLOSED', 'Ditutup', '2026-11-20 18:11:44', '2026-11-20 18:11:44'),
('11', 'IN_PROGRESS', 'Dalam Proses', '2026-12-02 16:55:55', '2026-12-02 16:55:55'),
('12', 'APPROVED', 'Diluluskan', '2026-12-02 16:55:55', '2026-12-02 16:55:55'),
('13', 'NOT_APPROVED', 'Tidak Diluluskan', '2026-12-02 16:55:55', '2026-12-02 16:55:55'),
('14', 'CANCELLED', 'Dibatalkan', '2026-12-08 15:14:16', '2026-12-08 15:14:16'),
('15', 'POSTPONED', 'Ditangguhkan', '2026-12-08 15:14:16', '2026-12-08 15:14:16'),
('16', 'COMPLETED', 'Selesai', '2026-12-08 15:14:16', '2026-12-08 15:14:16'),
('17', 'NOT_IMPLEMENTED', 'Tidak Dilaksanakan', '2026-12-10 10:57:49', '2026-12-10 10:57:49'),
('18', 'YES', 'Ya', '2026-12-10 10:57:49', '2026-12-10 10:57:49'),
('19', 'PARTIAL', 'Sebahagian', '2026-12-10 10:57:49', '2026-12-10 10:57:49'),
('20', 'NO', 'Tidak', '2026-12-10 10:57:49', '2026-12-10 10:57:49'),
('21', 'SENT_TO_REVIEWER', 'Hantar Kepada Penyemak', '2026-12-10 17:10:22', '2026-12-10 17:10:49'),
('22', 'SENT_TO_APPROVER', 'Hantar Kepada Pelulus', '2026-12-10 17:10:22', '2026-12-10 17:10:49'),
('23', 'ACCEPTED', 'Terima', '2026-12-10 17:43:03', '2026-12-10 17:43:03'),
('24', 'REJECTED', 'Tolak', '2026-12-10 17:43:03', '2026-12-10 17:43:03');

-- ----------------------------
-- Table: ref_target_group
-- ----------------------------
DROP TABLE IF EXISTS `ref_target_group`;
CREATE TABLE `ref_target_group` (
  `ref_target_group_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_target_group_code` varchar(50) NOT NULL,
  `ref_target_group_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`ref_target_group_id`),
  UNIQUE KEY `idx_ref_target_group_code` (`ref_target_group_code`),
  KEY `idx_ref_target_group_description` (`ref_target_group_description`),
  KEY `idx_ref_target_group_status` (`ref_status_id`),
  KEY `idx_ref_target_group_created_by` (`created_by`),
  CONSTRAINT `fk_ref_target_group_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ref_target_group` (`ref_target_group_id`, `ref_target_group_code`, `ref_target_group_description`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', 'COMMUNITY', 'Komuniti', '2026-11-25 11:15:26', '1', '2026-11-25 11:15:26', NULL, '1'),
('2', 'STUDENT', 'Pelajar', '2026-11-25 11:15:26', '1', '2026-11-25 11:15:26', NULL, '1'),
('3', 'GOVERNMENT_AGENCY', 'Agensi Kerajaan', '2026-11-25 11:15:26', '1', '2026-11-25 11:15:26', NULL, '1'),
('4', 'PRIVATE', 'Swasta', '2026-11-25 11:15:26', '1', '2026-11-25 11:15:26', NULL, '1'),
('5', 'NGO', 'NGO', '2026-11-25 11:15:26', '1', '2026-11-25 11:15:26', NULL, '1'),
('6', 'OTHERS', 'Lain-Lain', '2026-11-25 11:15:26', '1', '2026-11-25 11:15:26', NULL, '1');

-- ----------------------------
-- Table: sessions
-- ----------------------------
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `session_id` varchar(255) NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(10) unsigned NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`session_id`),
  KEY `idx_sessions_user_id` (`user_id`),
  KEY `idx_sessions_last_activity` (`last_activity`),
  KEY `idx_sessions_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------
-- Table: system_info
-- ----------------------------
DROP TABLE IF EXISTS `system_info`;
CREATE TABLE `system_info` (
  `system_info_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `system_name` varchar(150) NOT NULL,
  `system_short_name` varchar(50) DEFAULT NULL,
  `system_version` varchar(20) NOT NULL DEFAULT '1.0.0',
  `organization_name` varchar(255) NOT NULL,
  `system_department` int(10) unsigned DEFAULT NULL,
  `support_email` varchar(150) DEFAULT NULL,
  `support_phone` varchar(50) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `agency_logo_path` varchar(255) DEFAULT NULL,
  `copyright_text` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`system_info_id`),
  KEY `idx_system_info_department` (`system_department`),
  KEY `idx_system_info_created_by` (`created_by`),
  CONSTRAINT `fk_system_info_department` FOREIGN KEY (`system_department`) REFERENCES `ref_department` (`ref_department_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `system_info` (`system_info_id`, `system_name`, `system_short_name`, `system_version`, `organization_name`, `system_department`, `support_email`, `support_phone`, `logo_path`, `agency_logo_path`, `copyright_text`, `created_at`, `created_by`, `updated_at`, `updated_by`) VALUES
('1', 'Informasi Sisa Shah Alam', 'ISISA', '1.0.0', 'Majlis Bandaraya Shah Alam', '14', 'sisapepejal@mbsa.gov.my', NULL, NULL, NULL, NULL, '2026-12-10 08:39:07', NULL, '2026-12-10 08:39:07', NULL);

-- ----------------------------
-- Table: users
-- ----------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `users_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `myID` varchar(20) NOT NULL COMMENT 'IC Number (contoh: 900101105544)',
  `fullname` varchar(255) NOT NULL,
  `dob` date DEFAULT NULL COMMENT 'Tarikh lahir diekstrak daripada myID',
  `age` tinyint(3) unsigned DEFAULT NULL COMMENT 'Umur dikira secara automatik',
  `ref_role_id` int(10) unsigned NOT NULL,
  `ref_role_type_id` int(10) unsigned DEFAULT NULL,
  `ref_department_id` int(10) unsigned DEFAULT NULL,
  `ref_branch_id` int(10) unsigned DEFAULT NULL,
  `ref_division_id` int(10) unsigned DEFAULT NULL,
  `ref_section_id` int(10) unsigned DEFAULT NULL,
  `position` varchar(150) DEFAULT NULL COMMENT 'Jawatan pengguna (contoh: Pegawai Kesihatan Persekitaran)',
  `phone_number` varchar(20) DEFAULT NULL,
  `office_extension` varchar(20) DEFAULT NULL COMMENT 'Sambungan telefon pejabat',
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` int(10) unsigned DEFAULT NULL,
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`users_id`),
  UNIQUE KEY `idx_users_myID` (`myID`),
  UNIQUE KEY `idx_users_email` (`email`),
  KEY `idx_users_fullname` (`fullname`),
  KEY `idx_users_role` (`ref_role_id`),
  KEY `idx_users_role_type` (`ref_role_type_id`),
  KEY `idx_users_department` (`ref_department_id`),
  KEY `idx_users_branch` (`ref_branch_id`),
  KEY `idx_users_division` (`ref_division_id`),
  KEY `idx_users_section` (`ref_section_id`),
  KEY `idx_users_status` (`ref_status_id`),
  KEY `idx_users_created_by` (`created_by`),
  CONSTRAINT `fk_users_branch` FOREIGN KEY (`ref_branch_id`) REFERENCES `ref_branch` (`ref_branch_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_users_department` FOREIGN KEY (`ref_department_id`) REFERENCES `ref_department` (`ref_department_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_users_division` FOREIGN KEY (`ref_division_id`) REFERENCES `ref_division` (`ref_division_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_users_role` FOREIGN KEY (`ref_role_id`) REFERENCES `ref_role` (`ref_role_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_users_role_type` FOREIGN KEY (`ref_role_type_id`) REFERENCES `ref_role_type` (`ref_role_type_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_users_section` FOREIGN KEY (`ref_section_id`) REFERENCES `ref_section` (`ref_section_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_users_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`users_id`, `myID`, `fullname`, `dob`, `age`, `ref_role_id`, `ref_role_type_id`, `ref_department_id`, `ref_branch_id`, `ref_division_id`, `ref_section_id`, `position`, `phone_number`, `office_extension`, `email`, `password`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', '010605100717', 'SUPERADMIN ISISA', '2001-01-01', '25', '1', '5', '15', NULL, NULL, NULL, 'Pentadbir Sistem', '0355196402', NULL, 'sisapepejal@mbsa.gov.my', '$2y$10$D9Yb1dJ05naDgW65UbM2JutYI75N0pCxYQxtFBCzmszHPUEutHBI.', '2026-11-20 18:11:45', '1', '2026-12-09 18:41:41', NULL, '1'),
('18', '010605100818', 'PEMBANTU TADBIR', '2001-06-05', '25', '2', '6', '14', NULL, NULL, '1', 'Pembantu Tadbir N1', '01945678923', '5539', 'pembantutadbir@mbsa.gov.my', '$2y$10$HzMsIlROhW5aqcvkeVbKzerBD73307q5Zg05FFnmurltX3HA5yh4G', '2026-12-09 17:32:43', '1', '2026-12-10 14:43:41', '1', '1'),
('20', '900101100005', 'PENGGUNA REVIEWER', '1990-01-01', '36', '5', NULL, NULL, NULL, NULL, NULL, 'Penolong Pegawai Kesihatan Persekitaran U5', NULL, NULL, 'reviewer@isisa.test', '$2y$10$B82y5BRnq7OVjvBqlxsyBeAZrQ3yrix0wCtYpBdA0bTeZlm.e401W', '2026-12-10 11:31:26', NULL, '2026-12-10 14:43:41', NULL, '1'),
('21', '900101100006', 'PENGGUNA APPROVER', '1990-01-01', '36', '6', NULL, NULL, NULL, NULL, NULL, '	Penolong Pengarah', NULL, NULL, 'approver@isisa.test', '$2y$10$xULMVOGtp/0IIFZf/FYIyOcLZpIKdebhEr.jQydr75k5YBfEXkaHS', '2026-12-10 11:31:26', NULL, '2026-12-10 14:43:41', NULL, '1');

SET FOREIGN_KEY_CHECKS = 1;
