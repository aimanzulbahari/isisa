-- ISISA database backup
-- Database : isisa_db
-- Created  : 2026-12-14 16:03:30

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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audits` (`audit_id`, `user_id`, `event`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `url`, `ip_address`, `user_agent`, `created_at`, `updated_at`) VALUES
('1', '1', 'LOGIN', 'users', '1', NULL, '{\"myID\":\"010605100717\"}', 'http://localhost/isisa/Login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-14 16:03:09', '2026-12-14 16:03:09');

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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `data_backup` (`data_backup_id`, `data_backup_code`, `data_backup_name`, `file_path`, `file_size`, `created_at`, `updated_at`, `created_by`, `updated_by`, `status_id`) VALUES
('3', 'BKP-20261208-094949', 'TUESDAY_BACKUP', 'BKP-20261208-094949.sql', '115282', '2026-12-08 09:49:49', '2026-12-08 09:49:49', '1', '1', '3'),
('4', 'BKP-20261208-123426', 'TUESDAY_BACKUP_1', 'BKP-20261208-123426.sql', '119545', '2026-12-08 12:34:26', '2026-12-08 12:34:26', '1', '1', '3'),
('5', 'BKP-20261208-151559', 'TUESDAY_BACKUP_2', 'BKP-20261208-151559.sql', '132947', '2026-12-08 15:15:59', '2026-12-08 15:15:59', '1', '1', '3'),
('6', 'BKP-20261209-213302', 'WEDNESDAY_BACKUP', 'BKP-20261209-213302.sql', '146864', '2026-12-09 21:33:02', '2026-12-09 21:33:02', '1', '1', '3'),
('7', 'BKP-20261210-130859', 'THURSDAY_BACKUP', 'BKP-20261210-130859.sql', '159737', '2026-12-10 13:08:59', '2026-12-10 13:08:59', '1', '1', '3'),
('8', 'BKP-20261210-175627', 'THURSDAY_BACKUP_1', 'BKP-20261210-175627.sql', '172623', '2026-12-10 17:56:27', '2026-12-10 17:56:27', '1', '1', '3');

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
('1', 'ISISA/HD/2026/20/00001', '1', '1', 'test', 'test', NULL, '2026-12-10 11:34:08', '2026-12-10 11:34:08', NULL, NULL, '6'),
('2', 'ISISA/HD/2026/18/00002', '1', '1', 'dadadad', 'ada', NULL, '2026-12-10 11:36:00', '2026-12-10 11:36:00', NULL, NULL, '6');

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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `login_logs` (`login_log_id`, `user_id`, `username_attempted`, `ref_status_id`, `failure_reason`, `ip_address`, `user_agent`, `device_type`, `session_id`, `login_at`, `logout_at`) VALUES
('1', '1', '010605100717', '3', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Desktop', 'q7df5pied8hsiijre2l7clbnto', '2026-12-14 16:03:09', NULL);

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------
-- Table: program_implementation
-- ----------------------------
DROP TABLE IF EXISTS `program_implementation`;
CREATE TABLE `program_implementation` (
  `program_implementation_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `actual_date` date DEFAULT NULL COMMENT 'Tarikh sebenar',
  `actual_time_start` time DEFAULT NULL COMMENT 'Masa mula sebenar',
  `actual_time_end` time DEFAULT NULL COMMENT 'Masa tamat sebenar',
  `actual_location` varchar(255) DEFAULT NULL COMMENT 'Lokasi sebenar',
  `actual_participants` int(10) unsigned DEFAULT NULL COMMENT 'Jumlah peserta sebenar',
  `actual_summary` text DEFAULT NULL COMMENT 'Ringkasan pelaksanaan sebenar',
  `objective_achieved` int(10) unsigned DEFAULT NULL COMMENT 'Objektif tercapai: Ya (18) / Sebahagian (19) / Tidak (20)',
  `report_declaration` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Akuan pegawai pelaksana',
  `submitted_by` int(10) unsigned DEFAULT NULL COMMENT 'Pegawai yang menghantar laporan',
  `submitted_at` datetime DEFAULT NULL COMMENT 'NULL = masih draf',
  `ref_status_id` int(10) unsigned DEFAULT NULL COMMENT 'Status sebenar: Selesai / Ditangguhkan / Dibatalkan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_implementation_id`),
  UNIQUE KEY `idx_program_implementation_program` (`program_basic_info_id`),
  KEY `idx_program_implementation_status` (`ref_status_id`),
  KEY `idx_program_implementation_submitted_by` (`submitted_by`),
  KEY `idx_program_implementation_created_by` (`created_by`),
  KEY `idx_program_implementation_updated_by` (`updated_by`),
  KEY `idx_program_implementation_objective` (`objective_achieved`),
  CONSTRAINT `fk_program_implementation_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_objective` FOREIGN KEY (`objective_achieved`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------
-- Table: program_implementation_activity
-- ----------------------------
DROP TABLE IF EXISTS `program_implementation_activity`;
CREATE TABLE `program_implementation_activity` (
  `program_implementation_activity_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_summary_planning_id` bigint(20) unsigned NOT NULL COMMENT 'Aktiviti yang dirancang',
  `ref_status_id` int(10) unsigned DEFAULT NULL COMMENT 'Status aktiviti: Selesai (16) / Tidak Dilaksanakan (17)',
  `activity_note` text DEFAULT NULL COMMENT 'Catatan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_implementation_activity_id`),
  UNIQUE KEY `idx_program_implementation_activity_planning` (`program_summary_planning_id`),
  KEY `idx_program_implementation_activity_program` (`program_basic_info_id`),
  KEY `idx_program_implementation_activity_status` (`ref_status_id`),
  KEY `idx_program_implementation_activity_created_by` (`created_by`),
  KEY `idx_program_implementation_activity_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_implementation_activity_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_activity_planning` FOREIGN KEY (`program_summary_planning_id`) REFERENCES `program_summary_planning` (`program_summary_planning_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_activity_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_activity_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_activity_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------
-- Table: program_implementation_agency
-- ----------------------------
DROP TABLE IF EXISTS `program_implementation_agency`;
CREATE TABLE `program_implementation_agency` (
  `program_implementation_agency_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_partnership_agency_id` bigint(20) unsigned NOT NULL COMMENT 'Agensi yang dirancang',
  `actual_involvement` text DEFAULT NULL COMMENT 'Penglibatan sebenar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_implementation_agency_id`),
  UNIQUE KEY `idx_program_implementation_agency_partner` (`program_partnership_agency_id`),
  KEY `idx_program_implementation_agency_program` (`program_basic_info_id`),
  KEY `idx_program_implementation_agency_created_by` (`created_by`),
  KEY `idx_program_implementation_agency_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_implementation_agency_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_agency_partner` FOREIGN KEY (`program_partnership_agency_id`) REFERENCES `program_partnership_agency` (`program_partnership_agency_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_agency_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_agency_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------
-- Table: program_implementation_photo
-- ----------------------------
DROP TABLE IF EXISTS `program_implementation_photo`;
CREATE TABLE `program_implementation_photo` (
  `program_implementation_photo_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `photo_path` varchar(255) NOT NULL COMMENT 'Lokasi fail gambar',
  `photo_caption` varchar(255) DEFAULT NULL COMMENT 'Keterangan gambar',
  `photo_taken_at` datetime DEFAULT NULL COMMENT 'Tarikh dan masa gambar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_implementation_photo_id`),
  KEY `idx_program_implementation_photo_program` (`program_basic_info_id`),
  KEY `idx_program_implementation_photo_created_by` (`created_by`),
  KEY `idx_program_implementation_photo_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_implementation_photo_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_photo_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_photo_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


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
('ISISA/HD', '2026', '2', '2026-12-10 11:36:00');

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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`users_id`, `myID`, `fullname`, `dob`, `age`, `ref_role_id`, `ref_role_type_id`, `ref_department_id`, `ref_branch_id`, `ref_division_id`, `ref_section_id`, `position`, `phone_number`, `office_extension`, `email`, `password`, `created_at`, `created_by`, `updated_at`, `updated_by`, `ref_status_id`) VALUES
('1', '010605100717', 'SUPERADMIN ISISA', '2001-01-01', '25', '1', '5', '15', NULL, NULL, NULL, 'Pentadbir Sistem', '0355196402', NULL, 'sisapepejal@mbsa.gov.my', '$2y$10$D9Yb1dJ05naDgW65UbM2JutYI75N0pCxYQxtFBCzmszHPUEutHBI.', '2026-11-20 18:11:45', '1', '2026-12-09 18:41:41', NULL, '1');

SET FOREIGN_KEY_CHECKS = 1;
