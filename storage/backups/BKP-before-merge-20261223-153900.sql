-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: isisa_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `isisa_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `isisa_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `isisa_db`;

--
-- Table structure for table `announcement`
--

DROP TABLE IF EXISTS `announcement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcement`
--

LOCK TABLES `announcement` WRITE;
/*!40000 ALTER TABLE `announcement` DISABLE KEYS */;
INSERT INTO `announcement` VALUES (1,'Selamat Datang Ke Informasi Sisa Shah Alam (ISISA)',1,'Selamat Datang Ke Portal Sistem Informasi Sisa Shah Alam (ISISA) Jabatan Kesihatan Dan Kelestarian Sisa (JKAKS). Tujuan Portal Ini Dibangunkan Adalah Bertujuan Untuk Sebagai Pusat Data Bersepadu Untuk Semua Jenis Sisa Yang Ada Di Shah Alam.','2026-12-08 00:00:00','2026-12-30 23:59:59',1,'2026-12-08 06:34:57','2026-12-08 06:34:57',1,1);
/*!40000 ALTER TABLE `announcement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audits`
--

DROP TABLE IF EXISTS `audits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=267 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audits`
--

LOCK TABLES `audits` WRITE;
/*!40000 ALTER TABLE `audits` DISABLE KEYS */;
INSERT INTO `audits` VALUES (1,1,'LOGIN','users',1,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:03:09','2026-12-14 08:03:09'),(2,1,'CREATED','data_backup',9,NULL,'{\"data_backup_code\":\"BKP-20261214-160330\",\"data_backup_name\":\"MONDAY_FRESH_BACKUP_1\",\"file_path\":\"BKP-20261214-160330.sql\",\"file_size\":79218,\"status_id\":3}','http://localhost/isisa/Management/System/Backup-Data','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:03:30','2026-12-14 08:03:30'),(3,1,'CREATE_FAILED','users',0,NULL,'{\"reason\":\"No. Kad Pengenalan 010605-10-0717 sudah wujud.\",\"myID\":\"010605100717\",\"fullname\":\"AHMAD AIMAN BIN ZULBAHARI\",\"email\":\"aiman.zulbahari@mbsa.gov.my\"}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:04:36','2026-12-14 08:04:36'),(4,1,'CREATED','users',2,NULL,'{\"myID\":\"010605100717\",\"fullname\":\"AHMAD AIMAN BIN ZULBAHARI\",\"dob\":\"2001-06-05\",\"age\":25,\"email\":\"aiman.zulbahari@mbsa.gov.my\",\"phone_number\":\"0193608709\",\"office_extension\":\"1615\",\"position\":\"Penolong Pegawai Teknologi Maklumat FA5\",\"ref_department_id\":15,\"ref_section_id\":null,\"ref_division_id\":null,\"ref_branch_id\":null,\"ref_role_id\":1,\"ref_role_type_id\":5,\"ref_status_id\":1}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:18:45','2026-12-14 08:18:45'),(5,1,'CREATE_FAILED','users',0,NULL,'{\"reason\":\"No. Kad Pengenalan 010605-10-0717 sudah wujud.\",\"myID\":\"010605100717\",\"fullname\":\"AHMAD AIMAN BIN ZULBAHARI\",\"email\":\"aiman.zulbahari@mbsa.gov.my\"}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:18:46','2026-12-14 08:18:46'),(6,1,'LOGIN','users',1,NULL,'{\"myID\":\"010305100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:33:02','2026-12-14 08:33:02'),(7,1,'CREATED','users',2,NULL,'{\"myID\":\"010605100717\",\"fullname\":\"AHMAD AIMAN BIN ZULBAHARI\",\"dob\":\"2001-06-05\",\"age\":25,\"email\":\"aiman.zulbahari@mbsa.gov.my\",\"phone_number\":\"0193608709\",\"office_extension\":\"1615\",\"position\":null,\"ref_department_id\":15,\"ref_section_id\":null,\"ref_division_id\":null,\"ref_branch_id\":8,\"ref_role_id\":1,\"ref_role_type_id\":5,\"ref_status_id\":1}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:33:51','2026-12-14 08:33:51'),(8,1,'CREATED','users',3,NULL,'{\"myID\":\"010605100717\",\"fullname\":\"AHMAD AIMAN BIN ZULBAHARI\",\"dob\":\"2001-06-05\",\"age\":25,\"email\":\"aiman.zulbahari@mbsa.gov.my\",\"phone_number\":\"0193608709\",\"office_extension\":\"1615\",\"position\":null,\"ref_department_id\":15,\"ref_section_id\":null,\"ref_division_id\":null,\"ref_branch_id\":8,\"ref_role_id\":1,\"ref_role_type_id\":5,\"ref_status_id\":1}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:40:18','2026-12-14 08:40:18'),(9,1,'LOGOUT','users',1,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:42:00','2026-12-14 08:42:00'),(10,1,'LOGOUT','users',1,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:49:08','2026-12-14 08:49:08'),(11,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 08:49:22','2026-12-14 08:49:22'),(12,3,'LOGOUT','users',3,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:08:31','2026-12-14 09:08:31'),(13,NULL,'PASSWORD_RESET_REQUESTED','users',3,NULL,NULL,'http://localhost/isisa/Forgot-Password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:08:43','2026-12-14 09:08:43'),(14,NULL,'PASSWORD_RESET','users',3,NULL,NULL,'http://localhost/isisa/Reset-Password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:09:05','2026-12-14 09:09:05'),(15,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:09:22','2026-12-14 09:09:22'),(16,3,'CREATED','users',4,NULL,'{\"myID\":\"010403100717\",\"fullname\":\"SITI NUR AZYAN BINTI AZHAR\",\"dob\":\"2001-04-03\",\"age\":25,\"email\":\"azyanazhar@mbsa.gov.my\",\"phone_number\":\"0156708091\",\"office_extension\":null,\"position\":null,\"ref_department_id\":14,\"ref_section_id\":7,\"ref_division_id\":null,\"ref_branch_id\":8,\"ref_role_id\":5,\"ref_role_type_id\":5,\"ref_status_id\":1}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:16:02','2026-12-14 09:16:02'),(17,3,'UPDATED','users',4,'{\"position\":null}','{\"position\":\"Penolong Pegawai Kesihatan Persekitaran U5\"}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:16:44','2026-12-14 09:16:44'),(18,3,'CREATED','users',5,NULL,'{\"myID\":\"010706100718\",\"fullname\":\"NORLAILIN AIMI BINTI MOHAMED SHOIB\",\"dob\":\"2001-07-06\",\"age\":25,\"email\":\"norlailin@mbsa.gov.my\",\"phone_number\":\"0135608709\",\"office_extension\":null,\"position\":null,\"ref_department_id\":14,\"ref_section_id\":6,\"ref_division_id\":null,\"ref_branch_id\":null,\"ref_role_id\":6,\"ref_role_type_id\":2,\"ref_status_id\":1}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:17:43','2026-12-14 09:17:43'),(19,3,'CREATED','users',6,NULL,'{\"myID\":\"010507100918\",\"fullname\":\"TESTING PEMBANTU TADBIR\",\"dob\":\"2001-05-07\",\"age\":25,\"email\":\"testingpembantutadbir@mbsa.gov.my\",\"phone_number\":\"0145067089\",\"office_extension\":null,\"position\":\"Pembantu Tadbir N1\",\"ref_department_id\":14,\"ref_section_id\":3,\"ref_division_id\":null,\"ref_branch_id\":8,\"ref_role_id\":2,\"ref_role_type_id\":6,\"ref_status_id\":1}','http://localhost/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:18:42','2026-12-14 09:18:42'),(20,3,'LOGOUT','users',3,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:19:00','2026-12-14 09:19:00'),(21,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:19:15','2026-12-14 09:19:15'),(22,6,'CREATED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\",\"nama_program\":\"testing isi borang sebagai pembantu tadbir\",\"kategori_program\":4,\"tarikh_program\":\"2026-12-15\",\"masa_mula\":\"08:00\",\"masa_tamat\":\"12:00\",\"lokasi_program\":\"Taman Anggerik\",\"bahagian_unit\":6,\"pegawai_penyelaras\":\"Pembantu Tadbir\",\"pegawai_pelaksana\":\"NORLAILIN AIMI BINTI MOHAMED SHOIB\",\"kumpulan_sasaran\":5,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"450\",\"agensi\":[{\"nama_agensi\":\"Majlis Bandaraya Subang Jaya\",\"rakan_strategik\":\"\",\"peranan\":\"\",\"penglibatan\":\"\"},{\"nama_agensi\":\"Majlis Perbandaran Sepang\",\"rakan_strategik\":\"\",\"peranan\":\"\",\"penglibatan\":\"\"},{\"nama_agensi\":\"Majlis Amanah Rakyat\",\"rakan_strategik\":\"\",\"peranan\":\"\",\"penglibatan\":\"\"}],\"objektif\":[{\"objektif_program\":\"Bandar Bersih Lestari\"}],\"sinopsis_program\":\"tiada\",\"aktiviti\":[{\"pengisian_aktiviti\":\"testing\"}],\"anggaran_perbelanjaan\":\"45000\",\"sumber_peruntukan\":\"Bajet Jabatan\",\"status_kelulusan\":11}','http://localhost/isisa/Broadcast/Program-Activity/New','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:21:37','2026-12-14 09:21:37'),(23,6,'SENT_TO_REVIEWER','program_basic_info',1,'{\"ref_status_id\":11}','{\"ref_status_id\":21}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:21:53','2026-12-14 09:21:53'),(24,6,'LOGOUT','users',6,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:22:01','2026-12-14 09:22:01'),(25,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:22:32','2026-12-14 09:22:32'),(26,4,'SENT_TO_APPROVER','program_basic_info',1,'{\"ref_status_id\":21}','{\"ref_status_id\":22}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:22:40','2026-12-14 09:22:40'),(27,4,'LOGOUT','users',4,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:23:01','2026-12-14 09:23:01'),(28,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:23:19','2026-12-14 09:23:19'),(29,5,'APPROVED','program_basic_info',1,'{\"ref_status_id\":22}','{\"ref_status_id\":12}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:23:27','2026-12-14 09:23:27'),(30,5,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://localhost/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:23:53','2026-12-14 09:23:53'),(31,5,'LOGOUT','users',5,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:24:06','2026-12-14 09:24:06'),(32,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:24:21','2026-12-14 09:24:21'),(33,6,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://localhost/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:24:56','2026-12-14 09:24:56'),(34,6,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://localhost/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:28:00','2026-12-14 09:28:00'),(35,6,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://localhost/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:29:17','2026-12-14 09:29:17'),(36,6,'PRINTED_ALL','program_basic_info',0,NULL,'{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":1}','http://localhost/isisa/Print/Program-All','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:29:23','2026-12-14 09:29:23'),(37,6,'LOGOUT','users',6,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-14 09:29:32','2026-12-14 09:29:32'),(38,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 03:04:26','2026-12-15 03:04:26'),(39,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-15 03:59:06','2026-12-15 03:59:06'),(40,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 04:46:24','2026-12-15 04:46:24'),(42,3,'REPORT_SUBMITTED','program_basic_info',1,NULL,'{\"actual_date\":\"2026-12-15\",\"actual_time_start\":\"08:00\",\"actual_time_end\":\"12:00\",\"actual_location\":\"Taman Anggerik\",\"actual_status\":16,\"actual_participants\":\"459\",\"actual_summary\":\"dada\",\"objective_achieved\":18,\"report_declaration\":1,\"activity\":{\"1\":{\"status\":16,\"note\":\"dada\"}},\"agency\":{\"1\":\"dada\",\"2\":\"dada\",\"3\":\"dada\"},\"photos_added\":6}','http://localhost/isisa/Broadcast/Program-Activity/Edit?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 04:57:31','2026-12-15 04:57:31'),(43,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:05:25','2026-12-15 06:05:25'),(45,3,'LOGOUT','users',3,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:07:01','2026-12-15 06:07:01'),(46,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:07:24','2026-12-15 06:07:24'),(47,6,'CREATED','program_basic_info',2,NULL,'{\"program_reference_no\":\"JKAKS\\/HTPKS\\/2026\\/0002\",\"nama_program\":\"program testing\",\"kategori_program\":14,\"tarikh_program\":\"2026-12-15\",\"masa_mula\":\"14:07\",\"masa_tamat\":\"15:08\",\"lokasi_program\":\"dadada\",\"bahagian_unit\":1,\"pegawai_penyelaras\":\"dadad\",\"pegawai_pelaksana\":\"adada\",\"kumpulan_sasaran\":4,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"100\",\"agensi\":[{\"nama_agensi\":\"dada\",\"rakan_strategik\":\"dad\",\"peranan\":\"ada\",\"penglibatan\":\"dada\"}],\"objektif\":[{\"objektif_program\":\"adada\"}],\"sinopsis_program\":\"dada\",\"aktiviti\":[{\"pengisian_aktiviti\":\"dada\"}],\"anggaran_perbelanjaan\":\"45000\",\"sumber_peruntukan\":\"\",\"status_kelulusan\":11}','http://localhost/isisa/Broadcast/Program-Activity/New','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:08:54','2026-12-15 06:08:54'),(48,6,'PRINTED','program_basic_info',2,NULL,'{\"program_reference_no\":\"JKAKS\\/HTPKS\\/2026\\/0002\"}','http://localhost/isisa/Print/Program?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:09:10','2026-12-15 06:09:10'),(49,6,'LOGOUT','users',6,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:09:39','2026-12-15 06:09:39'),(50,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:09:49','2026-12-15 06:09:49'),(51,4,'LOGOUT','users',4,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:09:58','2026-12-15 06:09:58'),(52,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:10:04','2026-12-15 06:10:04'),(53,6,'SENT_TO_REVIEWER','program_basic_info',2,'{\"ref_status_id\":11}','{\"ref_status_id\":21}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:10:08','2026-12-15 06:10:08'),(54,6,'LOGOUT','users',6,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:10:16','2026-12-15 06:10:16'),(55,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:10:22','2026-12-15 06:10:22'),(56,4,'SENT_TO_APPROVER','program_basic_info',2,'{\"ref_status_id\":21}','{\"ref_status_id\":22}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:10:30','2026-12-15 06:10:30'),(57,4,'LOGOUT','users',4,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:11:11','2026-12-15 06:11:11'),(58,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:11:18','2026-12-15 06:11:18'),(59,5,'APPROVED','program_basic_info',2,'{\"ref_status_id\":22}','{\"ref_status_id\":12}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:11:26','2026-12-15 06:11:26'),(60,5,'LOGOUT','users',5,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:11:35','2026-12-15 06:11:35'),(61,NULL,'LOGIN_FAILED','users',6,NULL,'{\"myID\":\"010507100918\",\"reason\":\"Wrong password\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:11:44','2026-12-15 06:11:44'),(62,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 06:11:49','2026-12-15 06:11:49'),(63,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (X11; Linux x86_64; rv:162.0) Gecko/20100101 Firefox/162.0','2026-12-15 07:32:55','2026-12-15 07:32:55'),(64,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 OPR/141.0.0.0','2026-12-15 07:35:23','2026-12-15 07:35:23'),(65,NULL,'LOGIN_FAILED','users',2,NULL,'{\"myID\":\"010506100717\",\"reason\":\"Wrong password\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','2026-12-15 07:36:16','2026-12-15 07:36:16'),(66,NULL,'LOGIN_FAILED','users',2,NULL,'{\"myID\":\"010506100717\",\"reason\":\"Wrong password\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','2026-12-15 07:36:38','2026-12-15 07:36:38'),(67,3,'UPDATED','users',2,'{\"dob\":\"2001-06-05\",\"password_changed\":null}','{\"dob\":\"2001-05-06\",\"password_changed\":true}','http://legume-improper-blurb.ngrok-free.dev/isisa/Management/Users/Employee','::1','Mozilla/5.0 (X11; Linux x86_64; rv:162.0) Gecko/20100101 Firefox/162.0','2026-12-15 07:36:58','2026-12-15 07:36:58'),(68,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 07:37:00','2026-12-15 07:37:00'),(69,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (X11; Linux x86_64; rv:162.0) Gecko/20100101 Firefox/162.0','2026-12-15 07:37:17','2026-12-15 07:37:17'),(70,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 07:37:20','2026-12-15 07:37:20'),(71,2,'LOGIN','users',2,NULL,'{\"myID\":\"010506100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (X11; Linux x86_64; rv:162.0) Gecko/20100101 Firefox/162.0','2026-12-15 07:37:25','2026-12-15 07:37:25'),(72,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:162.0) Gecko/20100101 Firefox/162.0','2026-12-15 07:39:15','2026-12-15 07:39:15'),(73,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 08:05:57','2026-12-15 08:05:57'),(74,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-15 08:10:33','2026-12-15 08:10:33'),(75,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-16 03:32:19','2026-12-16 03:32:19'),(76,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 01:54:40','2026-12-17 01:54:40'),(77,3,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 01:55:35','2026-12-17 01:55:35'),(78,3,'PRINTED','program_basic_info',2,NULL,'{\"program_reference_no\":\"JKAKS\\/HTPKS\\/2026\\/0002\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 01:55:50','2026-12-17 01:55:50'),(79,3,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 01:55:57','2026-12-17 01:55:57'),(80,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 01:56:07','2026-12-17 01:56:07'),(81,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:30:47','2026-12-17 06:30:47'),(82,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:31:00','2026-12-17 06:31:00'),(83,2,'LOGIN','users',2,NULL,'{\"myID\":\"010506100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:34:55','2026-12-17 06:34:55'),(84,2,'LOGOUT','users',2,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:35:03','2026-12-17 06:35:03'),(85,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:35:10','2026-12-17 06:35:10'),(86,3,'UPDATED','users',2,'{\"myID\":\"010506100717\",\"dob\":\"2001-05-06\",\"age\":25}','{\"myID\":\"850516105825\",\"dob\":\"1985-05-16\",\"age\":41}','http://legume-improper-blurb.ngrok-free.dev/isisa/Management/Users/Employee','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:35:20','2026-12-17 06:35:20'),(87,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:35:28','2026-12-17 06:35:28'),(88,2,'LOGIN','users',2,NULL,'{\"myID\":\"850516105825\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:35:33','2026-12-17 06:35:33'),(89,2,'LOGIN','users',2,NULL,'{\"myID\":\"850516105825\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.6 Safari/605.1.15','2026-12-17 06:35:39','2026-12-17 06:35:39'),(90,2,'LOGOUT','users',2,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:35:59','2026-12-17 06:35:59'),(91,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:36:07','2026-12-17 06:36:07'),(92,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 06:36:27','2026-12-17 06:36:27'),(93,2,'LOGOUT','users',2,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.6 Safari/605.1.15','2026-12-17 06:44:31','2026-12-17 06:44:31'),(94,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 07:41:13','2026-12-17 07:41:13'),(95,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 07:47:15','2026-12-17 07:47:15'),(96,NULL,'LOGIN_FAILED','users',3,NULL,'{\"myID\":\"010605100717\",\"reason\":\"Wrong password\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 07:50:55','2026-12-17 07:50:55'),(97,NULL,'LOGIN_FAILED','users',3,NULL,'{\"myID\":\"010605100717\",\"reason\":\"Wrong password\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 07:51:00','2026-12-17 07:51:00'),(98,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 07:51:08','2026-12-17 07:51:08'),(99,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:00:21','2026-12-17 08:00:21'),(100,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:04:35','2026-12-17 08:04:35'),(101,6,'CREATED','program_basic_info',3,NULL,'{\"program_reference_no\":\"JKAKS\\/OPS OTS\\/2026\\/0003\",\"nama_program\":\"testing papar program pada home page\",\"kategori_program\":1,\"tarikh_program\":\"2026-12-25\",\"masa_mula\":\"08:30\",\"masa_tamat\":\"13:00\",\"lokasi_program\":\"Pusat Konvesyen Majlis Bandaraya Shah Alam\",\"bahagian_unit\":6,\"pegawai_penyelaras\":\"Testing\",\"pegawai_pelaksana\":\"Testing\",\"kumpulan_sasaran\":1,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"340\",\"agensi\":[{\"nama_agensi\":\"dada\",\"rakan_strategik\":\"dad\",\"peranan\":\"dada\",\"penglibatan\":\"ad\"}],\"objektif\":[{\"objektif_program\":\"dada\"}],\"sinopsis_program\":\"dada\",\"aktiviti\":[{\"pengisian_aktiviti\":\"adada\"}],\"anggaran_perbelanjaan\":\"45000\",\"sumber_peruntukan\":\"daada\",\"status_kelulusan\":11}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/New','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:05:54','2026-12-17 08:05:54'),(102,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:06:06','2026-12-17 08:06:06'),(103,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:06:26','2026-12-17 08:06:26'),(104,4,'LOGOUT','users',4,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:06:32','2026-12-17 08:06:32'),(105,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:06:39','2026-12-17 08:06:39'),(106,6,'SENT_TO_REVIEWER','program_basic_info',3,'{\"ref_status_id\":11}','{\"ref_status_id\":21}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:06:45','2026-12-17 08:06:45'),(107,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:06:51','2026-12-17 08:06:51'),(108,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:07:00','2026-12-17 08:07:00'),(109,4,'SENT_TO_APPROVER','program_basic_info',3,'{\"ref_status_id\":21}','{\"ref_status_id\":22}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:07:10','2026-12-17 08:07:10'),(110,4,'LOGOUT','users',4,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:07:15','2026-12-17 08:07:15'),(111,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:07:25','2026-12-17 08:07:25'),(112,5,'APPROVED','program_basic_info',3,'{\"ref_status_id\":22}','{\"ref_status_id\":12}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:07:31','2026-12-17 08:07:31'),(113,5,'LOGOUT','users',5,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-17 08:07:48','2026-12-17 08:07:48'),(114,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 01:38:56','2026-12-21 01:38:56'),(115,3,'LOGOUT','users',3,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 01:45:11','2026-12-21 01:45:11'),(116,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 02:21:38','2026-12-21 02:21:38'),(117,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 03:07:26','2026-12-21 03:07:26'),(118,3,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://localhost/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 03:41:04','2026-12-21 03:41:04'),(120,3,'REPORT_SUBMITTED','program_basic_info',2,NULL,'{\"actual_date\":\"2026-12-15\",\"actual_time_start\":\"14:30\",\"actual_time_end\":\"17:00\",\"actual_location\":\"testing hantar laporan selepas kemaskini\",\"actual_status\":16,\"actual_participants\":\"450\",\"actual_summary\":\"testing hantar laporan\",\"objective_achieved\":18,\"report_declaration\":1,\"activity\":{\"2\":{\"status\":16,\"note\":\"tiada\"}},\"agency\":{\"4\":\"tiada\"},\"photos_added\":6}','http://localhost/isisa/Broadcast/Program-Activity/Edit?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 04:12:53','2026-12-21 04:12:53'),(123,3,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://localhost/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 05:02:44','2026-12-21 05:02:44'),(124,3,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://localhost/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 05:03:49','2026-12-21 05:03:49'),(125,3,'REPORT_APPROVED','program_basic_info',1,'{\"ref_status_id\":25}','{\"ref_status_id\":26}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 05:04:27','2026-12-21 05:04:27'),(126,3,'PRINTED','program_basic_info',1,NULL,'{\"program_reference_no\":\"JKAKS\\/SPC RORO\\/2026\\/0001\"}','http://localhost/isisa/Print/Program?id=1','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 05:04:33','2026-12-21 05:04:33'),(127,3,'REPORT_APPROVED','program_basic_info',2,'{\"ref_status_id\":25}','{\"ref_status_id\":26}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 05:04:56','2026-12-21 05:04:56'),(128,3,'PRINTED','program_basic_info',2,NULL,'{\"program_reference_no\":\"JKAKS\\/HTPKS\\/2026\\/0002\"}','http://localhost/isisa/Print/Program?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 05:04:58','2026-12-21 05:04:58'),(129,3,'PRINTED','program_basic_info',2,NULL,'{\"program_reference_no\":\"JKAKS\\/HTPKS\\/2026\\/0002\"}','http://localhost/isisa/Print/Program?id=2','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 05:05:06','2026-12-21 05:05:06'),(130,3,'LOGOUT','users',3,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 05:05:41','2026-12-21 05:05:41'),(131,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:34:23','2026-12-21 06:34:23'),(132,6,'CREATED','program_basic_info',4,NULL,'{\"program_reference_no\":\"JKAKS\\/REX\\/2026\\/0004\",\"nama_program\":\"RECYCLE EXCHANGE\",\"kategori_program\":10,\"tarikh_program\":\"2026-12-23\",\"masa_mula\":\"09:00\",\"masa_tamat\":\"12:00\",\"lokasi_program\":\"LOADING BAY, TINGKAT G, WISMA MBSA\",\"bahagian_unit\":4,\"pegawai_penyelaras\":\"PN NUR DINI\",\"pegawai_pelaksana\":\"PN NURLISA\",\"kumpulan_sasaran\":3,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"50\",\"agensi\":[{\"nama_agensi\":\"FATHOPES\",\"rakan_strategik\":\"\",\"peranan\":\"PANEL KUTIPAN MINYAK MASAK\",\"penglibatan\":\"\"},{\"nama_agensi\":\"MURUGIYAH\",\"rakan_strategik\":\"\",\"peranan\":\"PANEL KUTIPAN KITAR SEMULA\",\"penglibatan\":\"\"}],\"objektif\":[{\"objektif_program\":\"MENGGALAKKAN AMALAN KITAR SEMULA\"},{\"objektif_program\":\"MENINGKATKAN HASIL KITAR SEMULA\"}],\"sinopsis_program\":\"PROGRAM PERTUKARAN BARANGAN KITAR SEMULA DENGAN BAUCER BELI BELAH 99 SPEEDMART. SASARAN PENYERTAAN PROGRAM ADALAH KEPADA KAKITANGAN MBSA.\",\"aktiviti\":[{\"pengisian_aktiviti\":\"PERTUKARAN BARANGAN KITAR SEMULA\"}],\"anggaran_perbelanjaan\":\"\",\"sumber_peruntukan\":\"\",\"status_kelulusan\":11}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/New','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:42:56','2026-12-21 06:42:56'),(133,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:43:39','2026-12-21 06:43:39'),(134,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:43:54','2026-12-21 06:43:54'),(135,4,'LOGOUT','users',4,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:45:08','2026-12-21 06:45:08'),(136,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:45:24','2026-12-21 06:45:24'),(137,5,'LOGOUT','users',5,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:46:40','2026-12-21 06:46:40'),(138,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:47:32','2026-12-21 06:47:32'),(139,6,'SENT_TO_REVIEWER','program_basic_info',4,'{\"ref_status_id\":11}','{\"ref_status_id\":21}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:48:14','2026-12-21 06:48:14'),(140,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:48:57','2026-12-21 06:48:57'),(141,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:49:11','2026-12-21 06:49:11'),(142,4,'LOGOUT','users',4,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:51:31','2026-12-21 06:51:31'),(143,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:51:50','2026-12-21 06:51:50'),(144,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:52:35','2026-12-21 06:52:35'),(145,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 06:52:44','2026-12-21 06:52:44'),(146,5,'LOGOUT','users',5,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:16:54','2026-12-21 07:16:54'),(147,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:17:07','2026-12-21 07:17:07'),(148,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:17:23','2026-12-21 07:17:23'),(149,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:17:35','2026-12-21 07:17:35'),(150,4,'SENT_TO_APPROVER','program_basic_info',4,'{\"ref_status_id\":21}','{\"ref_status_id\":22}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:18:19','2026-12-21 07:18:19'),(151,4,'LOGOUT','users',4,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:18:43','2026-12-21 07:18:43'),(152,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:18:59','2026-12-21 07:18:59'),(153,5,'APPROVED','program_basic_info',4,'{\"ref_status_id\":22}','{\"ref_status_id\":12}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:19:15','2026-12-21 07:19:15'),(154,5,'LOGOUT','users',5,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:19:31','2026-12-21 07:19:31'),(155,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:19:49','2026-12-21 07:19:49'),(156,6,'REPORT_SUBMITTED','program_basic_info',4,NULL,'{\"actual_date\":\"2026-12-23\",\"actual_time_start\":\"09:00\",\"actual_time_end\":\"12:00\",\"actual_location\":\"LOADING BAY, TINGKAT G, WISMA MBSA\",\"actual_status\":16,\"actual_participants\":\"50\",\"actual_summary\":\"program kutipan telah dilaksanakan dengan jumlah berat 12345kg\",\"objective_achieved\":18,\"report_declaration\":1,\"activity\":{\"4\":{\"status\":16,\"note\":\"\"}},\"agency\":{\"6\":\"panel kutipan minyak masak\",\"7\":\"panel kutipan kitar semula\"},\"photos_added\":6}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/Edit?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:26:52','2026-12-21 07:26:52'),(157,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:27:14','2026-12-21 07:27:14'),(158,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:28:01','2026-12-21 07:28:01'),(159,5,'REPORT_APPROVED','program_basic_info',4,'{\"ref_status_id\":25}','{\"ref_status_id\":26}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:28:43','2026-12-21 07:28:43'),(160,5,'PRINTED','program_basic_info',4,NULL,'{\"program_reference_no\":\"JKAKS\\/REX\\/2026\\/0004\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:28:59','2026-12-21 07:28:59'),(161,5,'PRINTED','program_basic_info',4,NULL,'{\"program_reference_no\":\"JKAKS\\/REX\\/2026\\/0004\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:29:24','2026-12-21 07:29:24'),(162,5,'PRINTED_ALL','program_basic_info',0,NULL,'{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":4}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program-All','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:30:28','2026-12-21 07:30:28'),(163,5,'LOGOUT','users',5,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:32:28','2026-12-21 07:32:28'),(164,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:35:15','2026-12-21 07:35:15'),(165,4,'CREATED','program_basic_info',5,NULL,'{\"program_reference_no\":\"JKAKS\\/EAR\\/2026\\/0005\",\"nama_program\":\"PAMERAN EAR\",\"kategori_program\":17,\"tarikh_program\":\"2026-12-25\",\"masa_mula\":\"09:00\",\"masa_tamat\":\"15:35\",\"lokasi_program\":\"MBSACC\",\"bahagian_unit\":7,\"pegawai_penyelaras\":\"AZYAN\",\"pegawai_pelaksana\":\"AZYAN\",\"kumpulan_sasaran\":1,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"50\",\"agensi\":[],\"objektif\":[{\"objektif_program\":\"MENINGKATKAN KESEDARAN\"}],\"sinopsis_program\":\"PAMERAN\",\"aktiviti\":[{\"pengisian_aktiviti\":\"KUIZ\"}],\"anggaran_perbelanjaan\":\"\",\"sumber_peruntukan\":\"\",\"status_kelulusan\":11}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/New','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:37:04','2026-12-21 07:37:04'),(166,4,'SENT_TO_APPROVER','program_basic_info',5,'{\"ref_status_id\":11}','{\"ref_status_id\":22}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:37:32','2026-12-21 07:37:32'),(167,4,'LOGOUT','users',4,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:37:56','2026-12-21 07:37:56'),(168,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:38:08','2026-12-21 07:38:08'),(169,5,'APPROVED','program_basic_info',5,'{\"ref_status_id\":22}','{\"ref_status_id\":12}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:38:36','2026-12-21 07:38:36'),(170,5,'LOGOUT','users',5,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:44:14','2026-12-21 07:44:14'),(171,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:44:58','2026-12-21 07:44:58'),(172,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:47:55','2026-12-21 07:47:55'),(173,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 07:59:12','2026-12-21 07:59:12'),(174,NULL,'LOGIN_FAILED','users',3,NULL,'{\"myID\":\"010605100717\",\"reason\":\"Wrong password\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 08:38:17','2026-12-21 08:38:17'),(175,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 08:38:23','2026-12-21 08:38:23'),(176,3,'PRINTED','program_basic_info',4,NULL,'{\"program_reference_no\":\"JKAKS\\/REX\\/2026\\/0004\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 08:43:00','2026-12-21 08:43:00'),(177,3,'PRINTED','program_basic_info',4,NULL,'{\"program_reference_no\":\"JKAKS\\/REX\\/2026\\/0004\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=4','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-21 08:43:10','2026-12-21 08:43:10'),(178,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 01:56:01','2026-12-22 01:56:01'),(179,3,'PRINTED','program_basic_info',5,NULL,'{\"program_reference_no\":\"JKAKS\\/EAR\\/2026\\/0005\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:07:33','2026-12-22 02:07:33'),(180,3,'LOGOUT','users',3,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:15:37','2026-12-22 02:15:37'),(181,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:15:51','2026-12-22 02:15:51'),(182,6,'CREATED','program_basic_info',6,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0006\",\"nama_program\":\"Testing ISIS PROGRAM ISISA\",\"kategori_program\":5,\"tarikh_program\":\"2026-12-23\",\"masa_mula\":\"10:00\",\"masa_tamat\":\"12:00\",\"lokasi_program\":\"DEWAN BANQUET MBSA\",\"bahagian_unit\":6,\"pegawai_penyelaras\":\"Ahmad Aiman\",\"pegawai_pelaksana\":\"Nurlailin\",\"kumpulan_sasaran\":2,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"340\",\"agensi\":[{\"nama_agensi\":\"Majlis Amanah Rakyat (MARA)\",\"peranan\":\"TIADA\"},{\"nama_agensi\":\"TEKUN\",\"peranan\":\"TIADA\"},{\"nama_agensi\":\"Majlis Perbandaran Sepang\",\"peranan\":\"TIADA\"}],\"objektif\":[{\"objektif_program\":\"HIJAU\"},{\"objektif_program\":\"KUNING\"},{\"objektif_program\":\"OREN\"}],\"sinopsis_program\":\"TIADA SINOPSIS\",\"aktiviti\":[{\"pengisian_aktiviti\":\"TIADA SINOPSIS\"},{\"pengisian_aktiviti\":\"SAYA MALAS TULIS SINOPSIS\"}],\"anggaran_perbelanjaan\":\"30000\",\"sumber_peruntukan\":\"TEKUN NASIONAL\",\"status_kelulusan\":11}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/New','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:20:28','2026-12-22 02:20:28'),(183,6,'SENT_TO_REVIEWER','program_basic_info',6,'{\"ref_status_id\":11}','{\"ref_status_id\":21}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:36:19','2026-12-22 02:36:19'),(184,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:36:27','2026-12-22 02:36:27'),(185,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:36:55','2026-12-22 02:36:55'),(186,6,'PRINTED','program_basic_info',6,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0006\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:48:35','2026-12-22 02:48:35'),(187,6,'PRINTED','program_basic_info',6,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0006\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:48:53','2026-12-22 02:48:53'),(188,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:48:59','2026-12-22 02:48:59'),(189,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:49:12','2026-12-22 02:49:12'),(190,4,'SENT_TO_APPROVER','program_basic_info',6,'{\"ref_status_id\":21}','{\"ref_status_id\":22}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:49:34','2026-12-22 02:49:34'),(191,4,'PRINTED','program_basic_info',6,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0006\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:50:27','2026-12-22 02:50:27'),(192,4,'LOGOUT','users',4,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:50:30','2026-12-22 02:50:30'),(193,NULL,'LOGIN_FAILED','users',5,NULL,'{\"myID\":\"010706100718\",\"reason\":\"Wrong password\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:50:37','2026-12-22 02:50:37'),(194,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:50:47','2026-12-22 02:50:47'),(195,5,'APPROVED','program_basic_info',6,'{\"ref_status_id\":22}','{\"ref_status_id\":12}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:50:59','2026-12-22 02:50:59'),(196,5,'PRINTED','program_basic_info',6,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0006\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program?id=6','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:51:15','2026-12-22 02:51:15'),(197,5,'LOGOUT','users',5,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:51:29','2026-12-22 02:51:29'),(198,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 02:52:03','2026-12-22 02:52:03'),(199,6,'PRINTED_ALL','program_basic_info',0,NULL,'{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":6}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program-All','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 03:32:40','2026-12-22 03:32:40'),(200,6,'PRINTED_ALL','program_basic_info',0,NULL,'{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":6}','http://legume-improper-blurb.ngrok-free.dev/isisa/Print/Program-All','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 03:33:03','2026-12-22 03:33:03'),(209,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 04:16:58','2026-12-22 04:16:58'),(210,6,'REPORT_DRAFT_SAVED','program_basic_info',5,NULL,'{\"actual_date\":\"2026-12-25\",\"actual_time_start\":\"09:00\",\"actual_time_end\":\"15:35\",\"actual_location\":\"MBSACC\",\"actual_status\":0,\"actual_participants\":\"\",\"actual_summary\":\"\",\"objective_achieved\":0,\"report_declaration\":0,\"activity\":{\"5\":{\"status\":16,\"note\":\"\"}},\"agency\":[],\"photos_removed\":0,\"photos_added\":0}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/Edit?id=5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 04:17:08','2026-12-22 04:17:08'),(211,6,'REPORT_DRAFT_SAVED','program_basic_info',5,NULL,'{\"actual_date\":\"2026-12-25\",\"actual_time_start\":\"09:00\",\"actual_time_end\":\"15:35\",\"actual_location\":\"MBSACC\",\"actual_status\":0,\"actual_participants\":\"\",\"actual_summary\":\"\",\"objective_achieved\":0,\"report_declaration\":0,\"activity\":{\"5\":{\"status\":16,\"note\":\"\"}},\"agency\":[],\"photos_removed\":0,\"photos_added\":0}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/Edit?id=5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 04:17:32','2026-12-22 04:17:32'),(212,6,'REPORT_DRAFT_SAVED','program_basic_info',5,NULL,'{\"actual_date\":\"2026-12-25\",\"actual_time_start\":\"09:00\",\"actual_time_end\":\"15:35\",\"actual_location\":\"MBSACC\",\"actual_status\":0,\"actual_participants\":\"\",\"actual_summary\":\"\",\"objective_achieved\":0,\"report_declaration\":0,\"activity\":{\"5\":{\"status\":16,\"note\":\"\"}},\"agency\":[],\"photos_removed\":0,\"photos_added\":0}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/Edit?id=5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 04:17:49','2026-12-22 04:17:49'),(213,6,'REPORT_DRAFT_SAVED','program_basic_info',5,NULL,'{\"actual_date\":\"2026-12-25\",\"actual_time_start\":\"09:00\",\"actual_time_end\":\"15:35\",\"actual_location\":\"MBSACC\",\"actual_status\":0,\"actual_participants\":\"\",\"actual_summary\":\"\",\"objective_achieved\":0,\"report_declaration\":0,\"activity\":{\"5\":{\"status\":16,\"note\":\"\"}},\"agency\":[],\"photos_removed\":0,\"photos_added\":0}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/Edit?id=5','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 04:18:26','2026-12-22 04:18:26'),(214,6,'LOGOUT','users',6,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 04:39:46','2026-12-22 04:39:46'),(215,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:11:56','2026-12-22 06:11:56'),(222,6,'LOGOUT','users',6,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:34:56','2026-12-22 06:34:56'),(223,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:35:02','2026-12-22 06:35:02'),(224,3,'LOGOUT','users',3,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:36:39','2026-12-22 06:36:39'),(225,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:36:48','2026-12-22 06:36:48'),(226,6,'CREATED','program_basic_info',7,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0007\",\"nama_program\":\"TESTING SIMPAN PROGRAM\",\"kategori_program\":5,\"tarikh_program\":\"2026-12-23\",\"masa_mula\":\"10:00\",\"masa_tamat\":\"12:00\",\"lokasi_program\":\"TESTING\",\"bahagian_unit\":1,\"pegawai_penyelaras\":\"DADA\",\"pegawai_pelaksana\":\"TEST\",\"kumpulan_sasaran\":1,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"300\",\"agensi\":[{\"nama_agensi\":\"DADA\",\"peranan\":\"DADA\"}],\"objektif\":[{\"objektif_program\":\"DADA\"}],\"sinopsis_program\":\"DAADA\",\"aktiviti\":[{\"pengisian_aktiviti\":\"DADA\"}],\"anggaran_perbelanjaan\":\"45000\",\"sumber_peruntukan\":\"DADA\",\"status_kelulusan\":0}','http://localhost/isisa/Broadcast/Program-Activity/New','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:37:42','2026-12-22 06:37:42'),(227,6,'LOGOUT','users',6,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:40:14','2026-12-22 06:40:14'),(228,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:40:25','2026-12-22 06:40:25'),(229,4,'LOGOUT','users',4,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:41:02','2026-12-22 06:41:02'),(230,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:41:10','2026-12-22 06:41:10'),(231,6,'SENT_TO_REVIEWER','program_basic_info',7,'{\"ref_status_id\":11}','{\"ref_status_id\":21}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:42:53','2026-12-22 06:42:53'),(232,6,'LOGOUT','users',6,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:43:21','2026-12-22 06:43:21'),(233,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:43:28','2026-12-22 06:43:28'),(234,4,'SENT_TO_APPROVER','program_basic_info',7,'{\"ref_status_id\":21}','{\"ref_status_id\":22}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:43:34','2026-12-22 06:43:34'),(235,4,'LOGOUT','users',4,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:44:33','2026-12-22 06:44:33'),(236,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:44:48','2026-12-22 06:44:48'),(237,5,'APPROVED','program_basic_info',7,'{\"ref_status_id\":22}','{\"ref_status_id\":12}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:44:57','2026-12-22 06:44:57'),(238,5,'LOGOUT','users',5,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:46:41','2026-12-22 06:46:41'),(239,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:46:48','2026-12-22 06:46:48'),(240,6,'REPORT_SUBMITTED','program_basic_info',7,NULL,'{\"actual_date\":\"2026-12-23\",\"actual_time_start\":\"10:00\",\"actual_time_end\":\"14:00\",\"actual_location\":\"TESTING MASA\",\"actual_status\":16,\"actual_participants\":\"450\",\"actual_summary\":\"dadad\",\"objective_achieved\":18,\"report_declaration\":1,\"activity\":{\"8\":{\"status\":16,\"note\":\"dada\"}},\"agency\":{\"12\":\"DADA\"},\"photos_removed\":0,\"photos_added\":6}','http://localhost/isisa/Broadcast/Program-Activity/Edit?id=7&status=12','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:48:32','2026-12-22 06:48:32'),(241,6,'LOGOUT','users',6,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:48:50','2026-12-22 06:48:50'),(242,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:49:09','2026-12-22 06:49:09'),(243,6,'LOGIN','users',6,NULL,'{\"myID\":\"010507100918\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:49:50','2026-12-22 06:49:50'),(244,4,'REPORT_REVIEWED','program_basic_info',7,'{\"ref_status_id\":25}','{\"ref_status_id\":28}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:54:29','2026-12-22 06:54:29'),(245,4,'LOGOUT','users',4,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:54:51','2026-12-22 06:54:51'),(246,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:55:00','2026-12-22 06:55:00'),(247,4,'LOGOUT','users',4,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:56:03','2026-12-22 06:56:03'),(248,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://localhost/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:56:10','2026-12-22 06:56:10'),(249,5,'PRINTED','program_basic_info',7,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0007\"}','http://localhost/isisa/Print/Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:56:21','2026-12-22 06:56:21'),(250,5,'REPORT_APPROVED','program_basic_info',7,'{\"ref_status_id\":28}','{\"ref_status_id\":26}','http://localhost/isisa/Broadcast/Program-Activity/View-Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:56:32','2026-12-22 06:56:32'),(251,5,'PRINTED','program_basic_info',7,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0007\"}','http://localhost/isisa/Print/Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:56:36','2026-12-22 06:56:36'),(252,5,'PRINTED','program_basic_info',7,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0007\"}','http://localhost/isisa/Print/Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:56:41','2026-12-22 06:56:41'),(253,5,'PRINTED','program_basic_info',7,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0007\"}','http://localhost/isisa/Print/Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 06:56:54','2026-12-22 06:56:54'),(254,5,'PRINTED','program_basic_info',3,NULL,'{\"program_reference_no\":\"JKAKS\\/OPS OTS\\/2026\\/0003\"}','http://localhost/isisa/Print/Program?id=3','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:20:27','2026-12-22 07:20:27'),(255,5,'PRINTED','program_basic_info',7,NULL,'{\"program_reference_no\":\"JKAKS\\/HCM\\/2026\\/0007\"}','http://localhost/isisa/Print/Program?id=7','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:20:31','2026-12-22 07:20:31'),(256,5,'PRINTED_ALL','program_basic_info',0,NULL,'{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":7}','http://localhost/isisa/Print/Program-All','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:22:03','2026-12-22 07:22:03'),(257,5,'PRINTED_ALL','program_basic_info',0,NULL,'{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":7}','http://localhost/isisa/Print/Program-All','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:23:37','2026-12-22 07:23:37'),(258,5,'PRINTED_ALL','program_basic_info',0,NULL,'{\"q\":\"\",\"status\":0,\"category\":0,\"section\":0,\"total\":7}','http://localhost/isisa/Print/Program-All','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:28:34','2026-12-22 07:28:34'),(259,5,'LOGOUT','users',5,NULL,NULL,'http://localhost/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:29:02','2026-12-22 07:29:02'),(260,4,'LOGIN','users',4,NULL,'{\"myID\":\"010403100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:31:28','2026-12-22 07:31:28'),(261,4,'CREATED','program_basic_info',8,NULL,'{\"program_reference_no\":\"JKAKS\\/EAR\\/2026\\/0008\",\"nama_program\":\"PAMERAN EAR\",\"kategori_program\":17,\"tarikh_program\":\"2026-12-31\",\"masa_mula\":\"09:00\",\"masa_tamat\":\"12:00\",\"lokasi_program\":\"HOTEL\",\"bahagian_unit\":7,\"pegawai_penyelaras\":\"AZYAN\",\"pegawai_pelaksana\":\"AZYAN\",\"kumpulan_sasaran\":1,\"kumpulan_sasaran_lain\":\"\",\"jumlah_peserta\":\"30\",\"agensi\":[],\"objektif\":[{\"objektif_program\":\"MENINGKATKAN KESEDARAN\"}],\"sinopsis_program\":\"PAMERAN DAN TAKLIMAT\",\"aktiviti\":[{\"pengisian_aktiviti\":\"PAMERAN\"},{\"pengisian_aktiviti\":\"TAKLIMAT\"}],\"anggaran_perbelanjaan\":\"\",\"sumber_peruntukan\":\"\",\"status_kelulusan\":0}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/New','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:34:07','2026-12-22 07:34:07'),(262,4,'SENT_TO_APPROVER','program_basic_info',8,'{\"ref_status_id\":11}','{\"ref_status_id\":22}','http://legume-improper-blurb.ngrok-free.dev/isisa/Broadcast/Program-Activity/View-Program?id=8','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:34:23','2026-12-22 07:34:23'),(263,4,'LOGOUT','users',4,NULL,NULL,'http://legume-improper-blurb.ngrok-free.dev/isisa/Logout','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:34:41','2026-12-22 07:34:41'),(264,5,'LOGIN','users',5,NULL,'{\"myID\":\"010706100718\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-22 07:34:55','2026-12-22 07:34:55'),(265,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-23 06:18:11','2026-12-23 06:18:11'),(266,3,'LOGIN','users',3,NULL,'{\"myID\":\"010605100717\"}','http://legume-improper-blurb.ngrok-free.dev/isisa/Login','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','2026-12-23 07:37:20','2026-12-23 07:37:20');
/*!40000 ALTER TABLE `audits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `data_backup`
--

DROP TABLE IF EXISTS `data_backup`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `data_backup`
--

LOCK TABLES `data_backup` WRITE;
/*!40000 ALTER TABLE `data_backup` DISABLE KEYS */;
INSERT INTO `data_backup` VALUES (3,'BKP-20261208-094949','TUESDAY_BACKUP','BKP-20261208-094949.sql',115282,'2026-12-08 01:49:49','2026-12-08 01:49:49',1,1,3),(4,'BKP-20261208-123426','TUESDAY_BACKUP_1','BKP-20261208-123426.sql',119545,'2026-12-08 04:34:26','2026-12-08 04:34:26',1,1,3),(5,'BKP-20261208-151559','TUESDAY_BACKUP_2','BKP-20261208-151559.sql',132947,'2026-12-08 07:15:59','2026-12-08 07:15:59',1,1,3),(6,'BKP-20261209-213302','WEDNESDAY_BACKUP','BKP-20261209-213302.sql',146864,'2026-12-09 13:33:02','2026-12-09 13:33:02',1,1,3),(7,'BKP-20261210-130859','THURSDAY_BACKUP','BKP-20261210-130859.sql',159737,'2026-12-10 05:08:59','2026-12-10 05:08:59',1,1,3),(8,'BKP-20261210-175627','THURSDAY_BACKUP_1','BKP-20261210-175627.sql',172623,'2026-12-10 09:56:27','2026-12-10 09:56:27',1,1,3),(9,'BKP-20261214-160330','MONDAY_FRESH_BACKUP_1','BKP-20261214-160330.sql',79218,'2026-12-14 08:03:30','2026-12-14 08:03:30',1,1,3);
/*!40000 ALTER TABLE `data_backup` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `helpdesk`
--

DROP TABLE IF EXISTS `helpdesk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `helpdesk`
--

LOCK TABLES `helpdesk` WRITE;
/*!40000 ALTER TABLE `helpdesk` DISABLE KEYS */;
INSERT INTO `helpdesk` VALUES (1,'ISISA/HD/2026/20/00001',1,1,'test','test',NULL,'2026-12-10 03:34:08','2026-12-10 03:34:08',NULL,NULL,6),(2,'ISISA/HD/2026/18/00002',1,1,'dadadad','ada',NULL,'2026-12-10 03:36:00','2026-12-10 03:36:00',NULL,NULL,6);
/*!40000 ALTER TABLE `helpdesk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_logs`
--

DROP TABLE IF EXISTS `login_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_logs`
--

LOCK TABLES `login_logs` WRITE;
/*!40000 ALTER TABLE `login_logs` DISABLE KEYS */;
INSERT INTO `login_logs` VALUES (1,1,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','q7df5pied8hsiijre2l7clbnto','2026-12-14 08:03:09','2026-12-14 08:42:00'),(2,1,'010305100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','18hcec5fndeftvd0110ibt8lgu','2026-12-14 08:33:02','2026-12-14 08:49:08'),(3,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','t6k14gb5otvm5ufgiqgr4btci0','2026-12-14 08:49:22','2026-12-14 09:08:31'),(4,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','j59e5013l9dlkudsag5s34nhoo','2026-12-14 09:09:22','2026-12-14 09:19:00'),(5,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','hpikhjvvj5srdiktr8r26b3qr6','2026-12-14 09:19:15','2026-12-14 09:22:01'),(6,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','jbf4mlttulavp56e7ct5kgd3hg','2026-12-14 09:22:32','2026-12-14 09:23:01'),(7,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','6pcsvgo6mgc45khtlhtrt200gt','2026-12-14 09:23:19','2026-12-14 09:24:06'),(8,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','vscgbac25uqdbebedknt6ugl59','2026-12-14 09:24:21','2026-12-14 09:29:32'),(9,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','kl48k8lo7dtkhefpe6v73ttsci','2026-12-15 03:04:26',NULL),(10,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','Desktop','tv19ncrjef1vrc31n6j6cej9pv','2026-12-15 03:59:06',NULL),(11,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','nrbchmdqdefsccb95nin8kv2c2','2026-12-15 04:46:24',NULL),(12,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','7r1f9v9irkeovrrdpqhsl07ooj','2026-12-15 06:05:25','2026-12-15 06:07:01'),(13,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','03c0f63jf8or8qalso0gbgsctb','2026-12-15 06:07:24','2026-12-15 06:09:39'),(14,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','v2ntv5igennbls086k87igckk1','2026-12-15 06:09:49','2026-12-15 06:09:58'),(15,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','72k12j4badtjimvls1252479fa','2026-12-15 06:10:04','2026-12-15 06:10:16'),(16,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','cm2be8m623p6v5bjab1049hpfs','2026-12-15 06:10:22','2026-12-15 06:11:11'),(17,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','art5s25q73antsf8n7inb16ht9','2026-12-15 06:11:18','2026-12-15 06:11:35'),(18,6,'010507100918',4,'Wrong password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','sqkjs8ircskv0rl6n39ki8mfk4','2026-12-15 06:11:44',NULL),(19,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','mmnavj0qndd3h2n0koa1f44ohp','2026-12-15 06:11:49',NULL),(20,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (X11; Linux x86_64; rv:162.0) Gecko/20100101 Firefox/162.0','Desktop','gqh3qev0qiget0ds5e1tgn9ig1','2026-12-15 07:32:55','2026-12-15 07:37:17'),(21,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 OPR/141.0.0.0','Desktop','kviuqgcus9bice62nlg555ael6','2026-12-15 07:35:23',NULL),(22,2,'010506100717',4,'Wrong password','::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','Mobile','n5fipe1bov2kprcuthhpiudkl7','2026-12-15 07:36:16',NULL),(23,2,'010506100717',4,'Wrong password','::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','Mobile','n5fipe1bov2kprcuthhpiudkl7','2026-12-15 07:36:38',NULL),(24,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','l4sch8h648mnd6pa2g8q5cu3eo','2026-12-15 07:37:00',NULL),(25,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','ed1asrjt7mv354p7fe328e7ij5','2026-12-15 07:37:20',NULL),(26,2,'010506100717',3,NULL,'::1','Mozilla/5.0 (X11; Linux x86_64; rv:162.0) Gecko/20100101 Firefox/162.0','Desktop','q6h27k7ojq57m9d7bm1tg3uat2','2026-12-15 07:37:25',NULL),(27,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:162.0) Gecko/20100101 Firefox/162.0','Desktop','8ssugc2l3f597cqrrb1g1pu68t','2026-12-15 07:39:15',NULL),(28,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','0ne1gpktvetkc6dk4d23hk7utg','2026-12-15 08:05:57',NULL),(29,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','esna06cuth29ne5rhmr273tose','2026-12-15 08:10:33',NULL),(30,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','Desktop','kp08v9fg8mm1hc7vm0qhdi0c54','2026-12-16 03:32:19',NULL),(31,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','3u5avvvjjcunc2r8gdf2d0nuoj','2026-12-17 01:54:40','2026-12-17 01:56:07'),(32,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','egqedgtk8f594gcofl5rjk76bg','2026-12-17 06:30:47','2026-12-17 06:31:00'),(33,NULL,'850516105825',4,'IC number not found','::1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.6 Safari/605.1.15','Desktop','b3612k54e0t1r616c5mmkl0ae1','2026-12-17 06:33:15',NULL),(34,NULL,'850516105825',4,'IC number not found','::1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.6 Safari/605.1.15','Desktop','b3612k54e0t1r616c5mmkl0ae1','2026-12-17 06:33:58',NULL),(35,2,'010506100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','7aiq5818kivhv9qndgq31rioa7','2026-12-17 06:34:55','2026-12-17 06:35:03'),(36,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','i2jjfl62pf9pg7l5afnciij1nl','2026-12-17 06:35:10','2026-12-17 06:35:28'),(37,2,'850516105825',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','ku4gnr56o2cb4niq1d61rgpspn','2026-12-17 06:35:33','2026-12-17 06:35:59'),(38,2,'850516105825',3,NULL,'::1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.6 Safari/605.1.15','Desktop','q2al83jpkbk9jqfsd2lq32ubtp','2026-12-17 06:35:39','2026-12-17 06:44:31'),(39,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','cfe1nqb6ke4oadrccjbm4moovk','2026-12-17 06:36:07','2026-12-17 06:36:27'),(40,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','sl9fbe0vd8oa4na1m05ts8jfot','2026-12-17 07:41:13','2026-12-17 07:47:15'),(41,3,'010605100717',4,'Wrong password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','ag9781h47k50dsj2mhsfdehd69','2026-12-17 07:50:55',NULL),(42,3,'010605100717',4,'Wrong password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','ag9781h47k50dsj2mhsfdehd69','2026-12-17 07:51:00',NULL),(43,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','mqpa9klej49s8ecm4j20kgo7kv','2026-12-17 07:51:08','2026-12-17 08:00:21'),(44,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','j2ft8favb3j0k1atc9o7gml9jh','2026-12-17 08:04:35','2026-12-17 08:06:06'),(45,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','91b2i8c6rjcf8pca5n9h7pmg1c','2026-12-17 08:06:26','2026-12-17 08:06:32'),(46,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','7og7dfb0hpdv06aef6067c9non','2026-12-17 08:06:39','2026-12-17 08:06:51'),(47,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','41kqrqgonjqvpkr5510f7s3poa','2026-12-17 08:07:00','2026-12-17 08:07:15'),(48,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','14nq6dnongi92s6k4pedkbvdi7','2026-12-17 08:07:25','2026-12-17 08:07:48'),(49,NULL,'900101145674',4,'IC number not found','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','nt7emqhtvus7fupok2ml9t7e9h','2026-12-21 01:38:48',NULL),(50,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','d1s7d7bju1n53ugj5ugr9bttb1','2026-12-21 01:38:56','2026-12-21 01:45:11'),(51,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','m64fvube56urspoas7cgjnbvqv','2026-12-21 02:21:38',NULL),(52,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','km9as0ch8hcg560m1e3mt50cpn','2026-12-21 03:07:26','2026-12-21 05:05:41'),(53,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','qu1mluso482srraaj3jurjhv9l','2026-12-21 06:34:23','2026-12-21 06:43:39'),(54,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','lseijtieo4cg9dumsg47oc5dqj','2026-12-21 06:43:54','2026-12-21 06:45:08'),(55,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','4rno5bk1dld2srkl90g41p2joi','2026-12-21 06:45:24','2026-12-21 06:46:40'),(56,NULL,'010506100717',4,'IC number not found','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','22gck6vhf2ae2tfbptb27v5ak9','2026-12-21 06:46:56',NULL),(57,NULL,'010506100717',4,'IC number not found','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','22gck6vhf2ae2tfbptb27v5ak9','2026-12-21 06:47:11',NULL),(58,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','84nrr1iuh2ctq8igbecgde98vf','2026-12-21 06:47:32','2026-12-21 06:48:57'),(59,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','qg8bn1o037lhtcv3dqrj845sm1','2026-12-21 06:49:11','2026-12-21 06:51:31'),(60,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','strmflvsl3cld3lr4ndn2csqjk','2026-12-21 06:51:50','2026-12-21 06:52:35'),(61,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','d9499309tdppil7217saia7cl5','2026-12-21 06:52:44','2026-12-21 07:16:54'),(62,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','3cuvcns84e2r3k1rtohgcosi82','2026-12-21 07:17:07','2026-12-21 07:17:23'),(63,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','pc5fljv6md13mpdcna2vu6rmuc','2026-12-21 07:17:35','2026-12-21 07:18:43'),(64,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','q9ao5p6s937u2bujvdq5ofk8lu','2026-12-21 07:18:59','2026-12-21 07:19:31'),(65,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','4q21q0bhaf03gdm6fb9odqdceo','2026-12-21 07:19:49','2026-12-21 07:27:14'),(66,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','r6t790e7b49g198kbep3tet6s1','2026-12-21 07:28:01','2026-12-21 07:32:28'),(67,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','dfhg27mk3d6eb5q4o2n5g47kgh','2026-12-21 07:35:15','2026-12-21 07:37:56'),(68,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','fnhafi42iccveuqp7103u1o6gn','2026-12-21 07:38:08','2026-12-21 07:44:14'),(69,NULL,'010506100717',4,'IC number not found','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','uqpk9aa6utjed3ai1psic9leak','2026-12-21 07:44:29',NULL),(70,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','407r773nu40vsmla46aqmsdtap','2026-12-21 07:44:58','2026-12-21 07:47:55'),(71,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','13lr5qh84aisj4vtk475fvauj8','2026-12-21 07:59:12',NULL),(72,3,'010605100717',4,'Wrong password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','af25ulgej9lt53cva582g4gjq5','2026-12-21 08:38:17',NULL),(73,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','n5kia8b8bemltmhnhut7gu2nhd','2026-12-21 08:38:23',NULL),(74,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','enam1u9hl69dkl6mk59i8jsepk','2026-12-22 01:56:01','2026-12-22 02:15:37'),(75,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','7irepdjl3l7sapjs60k3ttt2rh','2026-12-22 02:15:51','2026-12-22 02:36:27'),(76,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','rs2qr5hjd7bi9vl7lpgnh9jabs','2026-12-22 02:36:55','2026-12-22 02:48:59'),(77,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','sdhedck3opbuj4ibd6j5o4mr94','2026-12-22 02:49:12','2026-12-22 02:50:30'),(78,5,'010706100718',4,'Wrong password','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','pan4n8buk3mqc5k7ku4qf3d6dv','2026-12-22 02:50:37',NULL),(79,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','8ca2ss0bsm7v0jc3veffb6i7l5','2026-12-22 02:50:47','2026-12-22 02:51:29'),(80,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','36eigc3cadpccqdimpmut1n9jl','2026-12-22 02:52:03',NULL),(81,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','tcbpavtlts5bvfq6nflsb7p0bs','2026-12-22 04:16:58','2026-12-22 04:39:46'),(82,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','0p6pld3hkturlt462db8h5nsqi','2026-12-22 06:11:56','2026-12-22 06:34:56'),(83,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','230m1l4m6rnd2hlhcq9f3c6sje','2026-12-22 06:35:02','2026-12-22 06:36:39'),(84,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','vr5b6ctl221d3uo8toqsedthg0','2026-12-22 06:36:48','2026-12-22 06:40:14'),(85,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','lih8k1d5o1ja37pmq5v9p0rp1v','2026-12-22 06:40:25','2026-12-22 06:41:02'),(86,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','nhvaoi6mqrs67atouir3asq4st','2026-12-22 06:41:10','2026-12-22 06:43:21'),(87,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','ka2t0rbuijeo2tp8v46e2ccola','2026-12-22 06:43:28','2026-12-22 06:44:33'),(88,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','td8tvlh5431fe92j3ukeu6vjod','2026-12-22 06:44:48','2026-12-22 06:46:41'),(89,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','af8t2mldoa9fas8ba60mcets04','2026-12-22 06:46:48','2026-12-22 06:48:50'),(90,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','5k8qoma42b5bkkjbptq14dmve8','2026-12-22 06:49:09','2026-12-22 06:54:51'),(91,6,'010507100918',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','su966a5vi7vc7ujjjnoeh0duff','2026-12-22 06:49:50',NULL),(92,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','b4ra7ng52f1igu7i1aoab4a4bt','2026-12-22 06:55:00','2026-12-22 06:56:03'),(93,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','rfdkcup18v64a0s3k31inpgcd3','2026-12-22 06:56:10','2026-12-22 07:29:02'),(94,4,'010403100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','egv23hi9srjg2tce2h2qc19551','2026-12-22 07:31:28','2026-12-22 07:34:41'),(95,5,'010706100718',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','19bdgu8ghmk2i72gfjamm3uiep','2026-12-22 07:34:55',NULL),(96,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','6kuv18t1j6jhftg23tj1mk4t6h','2026-12-23 06:18:11',NULL),(97,3,'010605100717',3,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','Desktop','e51rpvc7f4utk9j4bp23lh1coo','2026-12-23 07:37:20',NULL);
/*!40000 ALTER TABLE `login_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `maintenance`
--

DROP TABLE IF EXISTS `maintenance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `maintenance`
--

LOCK TABLES `maintenance` WRITE;
/*!40000 ALTER TABLE `maintenance` DISABLE KEYS */;
INSERT INTO `maintenance` VALUES (1,NULL,NULL,NULL,NULL,1,0,0,0,0,0,'2026-11-20 10:14:53','2026-11-20 10:14:53',1,NULL,2);
/*!40000 ALTER TABLE `maintenance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_resets` (
  `password_reset_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `users_id` int(10) unsigned NOT NULL COMMENT 'users',
  `token_hash` char(64) NOT NULL COMMENT 'SHA-256 bagi token dalam pautan emel',
  `expires_at` datetime NOT NULL COMMENT 'Pautan tidak sah selepas masa ini',
  `used_at` datetime DEFAULT NULL COMMENT 'NULL = belum digunakan',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'Alamat IP yang meminta',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`password_reset_id`),
  UNIQUE KEY `idx_password_resets_token` (`token_hash`),
  KEY `idx_password_resets_user` (`users_id`),
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`users_id`) REFERENCES `users` (`users_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
INSERT INTO `password_resets` VALUES (1,3,'fce555dd6ae5d3d94751812f5a5aba94fa05a272a19687a86795d456c55de30e','2026-12-14 17:38:40','2026-12-14 17:09:04','::1','2026-12-14 09:08:40');
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_achivement_success`
--

DROP TABLE IF EXISTS `program_achivement_success`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_achivement_success` (
  `program_achivement_success_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_objective_achieved` int(10) unsigned DEFAULT NULL COMMENT 'ref_status: objektif tercapai, Ya (18) / Sebahagian (19) / Tidak (20)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_achivement_success_id`),
  UNIQUE KEY `idx_program_achivement_success_program` (`program_basic_info_id`),
  KEY `idx_program_achivement_success_objective` (`program_objective_achieved`),
  KEY `idx_program_achivement_success_created_by` (`created_by`),
  KEY `idx_program_achivement_success_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_achivement_success_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_achivement_success_objective` FOREIGN KEY (`program_objective_achieved`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_achivement_success_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_achivement_success_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_achivement_success`
--

LOCK TABLES `program_achivement_success` WRITE;
/*!40000 ALTER TABLE `program_achivement_success` DISABLE KEYS */;
INSERT INTO `program_achivement_success` VALUES (1,1,18,'2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(8,2,18,'2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(9,4,18,'2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(10,5,NULL,'2026-12-22 04:17:08','2026-12-22 04:17:08',6,6),(11,7,18,'2026-12-22 06:48:32','2026-12-22 06:48:32',6,6);
/*!40000 ALTER TABLE `program_achivement_success` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_actual_information`
--

DROP TABLE IF EXISTS `program_actual_information`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_actual_information` (
  `program_actual_information_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_actual_date` date DEFAULT NULL COMMENT 'Tarikh sebenar',
  `program_actual_start_time` time DEFAULT NULL COMMENT 'Masa mula sebenar',
  `program_actual_end_time` time DEFAULT NULL COMMENT 'Masa tamat sebenar',
  `program_actual_location` varchar(255) DEFAULT NULL COMMENT 'Lokasi sebenar',
  `program_actual_status` int(10) unsigned DEFAULT NULL COMMENT 'ref_status: status sebenar (Selesai / Ditangguhkan / Dibatalkan)',
  `program_actual_participant` int(10) unsigned DEFAULT NULL COMMENT 'Jumlah peserta sebenar',
  `program_actual_target_and_attendance` decimal(6,2) DEFAULT NULL COMMENT 'Perbezaan sasaran dan kehadiran (%): sebenar / sasaran x 100',
  `ref_status_id` int(10) unsigned NOT NULL DEFAULT 1 COMMENT 'ref_status: status rekod (1 = Aktif)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_actual_information_id`),
  UNIQUE KEY `idx_program_actual_information_program` (`program_basic_info_id`),
  KEY `idx_program_actual_information_date` (`program_actual_date`),
  KEY `idx_program_actual_information_actual_status` (`program_actual_status`),
  KEY `idx_program_actual_information_status` (`ref_status_id`),
  KEY `idx_program_actual_information_created_by` (`created_by`),
  KEY `idx_program_actual_information_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_actual_information_actual_status` FOREIGN KEY (`program_actual_status`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_actual_information_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_actual_information_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_actual_information_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_actual_information_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_actual_information`
--

LOCK TABLES `program_actual_information` WRITE;
/*!40000 ALTER TABLE `program_actual_information` DISABLE KEYS */;
INSERT INTO `program_actual_information` VALUES (1,1,'2026-12-15','08:00:00','12:00:00','Taman Anggerik',16,459,102.00,26,'2026-12-15 04:57:31','2026-12-21 05:04:27',3,3),(8,2,'2026-12-15','14:30:00','17:00:00','testing hantar laporan selepas kemaskini',16,450,450.00,26,'2026-12-21 04:12:53','2026-12-21 05:04:56',3,3),(9,4,'2026-12-23','09:00:00','12:00:00','LOADING BAY, TINGKAT G, WISMA MBSA',16,50,100.00,26,'2026-12-21 07:26:52','2026-12-21 07:28:43',6,5),(10,5,'2026-12-25','09:00:00','15:35:00','MBSACC',NULL,NULL,NULL,27,'2026-12-22 04:17:08','2026-12-22 04:17:08',6,6),(11,7,'2026-12-23','10:00:00','14:00:00','TESTING MASA',16,450,150.00,26,'2026-12-22 06:48:32','2026-12-22 06:56:32',6,5);
/*!40000 ALTER TABLE `program_actual_information` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_basic_info`
--

DROP TABLE IF EXISTS `program_basic_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_basic_info`
--

LOCK TABLES `program_basic_info` WRITE;
/*!40000 ALTER TABLE `program_basic_info` DISABLE KEYS */;
INSERT INTO `program_basic_info` VALUES (1,'JKAKS/SPC RORO/2026/0001','testing isi borang sebagai pembantu tadbir',4,'2026-12-15','08:00:00','12:00:00','Taman Anggerik',6,'Pembantu Tadbir','NORLAILIN AIMI BINTI MOHAMED SHOIB','2026-12-14 09:21:37','2026-12-14 09:23:27',6,5,12),(2,'JKAKS/HTPKS/2026/0002','program testing',14,'2026-12-15','14:07:00','15:08:00','dadada',1,'dadad','adada','2026-12-15 06:08:54','2026-12-15 06:11:26',6,5,12),(3,'JKAKS/OPS OTS/2026/0003','testing papar program pada home page',1,'2026-12-25','08:30:00','13:00:00','Pusat Konvesyen Majlis Bandaraya Shah Alam',6,'Testing','Testing','2026-12-17 08:05:54','2026-12-17 08:07:31',6,5,12),(4,'JKAKS/REX/2026/0004','RECYCLE EXCHANGE',10,'2026-12-23','09:00:00','12:00:00','LOADING BAY, TINGKAT G, WISMA MBSA',4,'PN NUR DINI','PN NURLISA','2026-12-21 06:42:56','2026-12-21 07:19:15',6,5,12),(5,'JKAKS/EAR/2026/0005','PAMERAN EAR',17,'2026-12-25','09:00:00','15:35:00','MBSACC',7,'AZYAN','AZYAN','2026-12-21 07:37:04','2026-12-21 07:38:36',4,5,12),(6,'JKAKS/HCM/2026/0006','Testing ISIS PROGRAM ISISA',5,'2026-12-23','10:00:00','12:00:00','DEWAN BANQUET MBSA',6,'Ahmad Aiman','Nurlailin','2026-12-22 02:20:28','2026-12-22 02:50:59',6,5,12),(7,'JKAKS/HCM/2026/0007','TESTING SIMPAN PROGRAM',5,'2026-12-23','10:00:00','12:00:00','TESTING',1,'DADA','TEST','2026-12-22 06:37:42','2026-12-22 06:44:57',6,5,12),(8,'JKAKS/EAR/2026/0008','PAMERAN EAR',17,'2026-12-31','09:00:00','12:00:00','HOTEL',7,'AZYAN','AZYAN','2026-12-22 07:34:07','2026-12-22 07:34:23',4,4,22);
/*!40000 ALTER TABLE `program_basic_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_confirming_by_implementing_officer`
--

DROP TABLE IF EXISTS `program_confirming_by_implementing_officer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_confirming_by_implementing_officer` (
  `program_confirming_by_implementing_officer_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_officer_declaration` int(10) unsigned DEFAULT NULL COMMENT 'ref_status: akuan pegawai pelaksana, Ya (18) = ditanda / Tidak (20) = tidak ditanda',
  `program_officer_id` int(10) unsigned DEFAULT NULL COMMENT 'users: pegawai yang mengesahkan dan menghantar laporan',
  `program_report_submitted_at` datetime DEFAULT NULL COMMENT 'Masa laporan dihantar. NULL = belum dihantar, selepas diisi laporan dikunci',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_confirming_by_implementing_officer_id`),
  UNIQUE KEY `idx_program_confirming_by_implementing_officer_program` (`program_basic_info_id`),
  KEY `idx_program_confirming_by_implementing_officer_declaration` (`program_officer_declaration`),
  KEY `idx_program_confirming_by_implementing_officer_officer` (`program_officer_id`),
  KEY `idx_program_confirming_by_implementing_officer_created_by` (`created_by`),
  KEY `idx_program_confirming_by_implementing_officer_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_confirming_by_implementing_officer_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_confirming_by_implementing_officer_declaration` FOREIGN KEY (`program_officer_declaration`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_confirming_by_implementing_officer_officer` FOREIGN KEY (`program_officer_id`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_confirming_by_implementing_officer_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_confirming_by_implementing_officer_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_confirming_by_implementing_officer`
--

LOCK TABLES `program_confirming_by_implementing_officer` WRITE;
/*!40000 ALTER TABLE `program_confirming_by_implementing_officer` DISABLE KEYS */;
INSERT INTO `program_confirming_by_implementing_officer` VALUES (1,1,18,3,'2026-12-15 12:57:31','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(8,2,18,3,'2026-12-21 12:12:53','2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(9,4,18,6,'2026-12-21 15:26:52','2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(10,5,20,NULL,NULL,'2026-12-22 04:17:08','2026-12-22 04:17:08',6,6),(11,7,18,6,'2026-12-22 14:48:32','2026-12-22 06:48:32','2026-12-22 06:48:32',6,6);
/*!40000 ALTER TABLE `program_confirming_by_implementing_officer` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_images_evidence_implementation`
--

DROP TABLE IF EXISTS `program_images_evidence_implementation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_images_evidence_implementation` (
  `program_images_evidence_implementation_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_image_path` varchar(255) NOT NULL COMMENT 'Lokasi fail gambar',
  `program_image_caption` varchar(255) DEFAULT NULL COMMENT 'Keterangan gambar',
  `program_image_taken_at` datetime DEFAULT NULL COMMENT 'Tarikh dan masa gambar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_images_evidence_implementation_id`),
  KEY `idx_program_images_evidence_implementation_program` (`program_basic_info_id`),
  KEY `idx_program_images_evidence_implementation_created_by` (`created_by`),
  KEY `idx_program_images_evidence_implementation_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_images_evidence_implementation_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_images_evidence_implementation_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_images_evidence_implementation_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_images_evidence_implementation`
--

LOCK TABLES `program_images_evidence_implementation` WRITE;
/*!40000 ALTER TABLE `program_images_evidence_implementation` DISABLE KEYS */;
INSERT INTO `program_images_evidence_implementation` VALUES (1,1,'event/3/20261215-7449c9baef3fd5cb.png','dada','2026-12-15 12:57:00','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(2,1,'event/3/20261215-cce5be0fd1e7cdb9.png','dada','2026-12-17 12:57:00','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(3,1,'event/3/20261215-dbb3a733c6d12f8c.png','dadad','2026-12-17 15:57:00','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(4,1,'event/3/20261215-aedc745077a6dd18.png','dada','2026-12-31 12:01:00','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(5,1,'event/3/20261215-6f043ba5b82279d6.png','dada','2026-12-17 12:00:00','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(6,1,'event/3/20261215-0d13436c41820c9c.png','dadda','2026-12-22 12:01:00','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(11,2,'event/3/20261221-f6a45a2fef66ad43.png','test 1',NULL,'2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(12,2,'event/3/20261221-884e74e31a024c58.png','test 2',NULL,'2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(13,2,'event/3/20261221-e53f2085bea4e65b.png','test 3',NULL,'2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(14,2,'event/3/20261221-eb37ef397cd6e994.png','test 4',NULL,'2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(15,2,'event/3/20261221-a310910b05895c42.png','test 5',NULL,'2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(16,2,'event/3/20261221-2fc90873cf296b36.png','test 6',NULL,'2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(17,4,'event/6/20261221-bac25ff92167cc61.jpg','kutipan minyak masak','2026-12-24 15:24:00','2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(18,4,'event/6/20261221-2980643db397e26a.png','h',NULL,'2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(19,4,'event/6/20261221-d2e1732e1d5600f1.png','e',NULL,'2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(20,4,'event/6/20261221-8cb159658163f60e.png','e',NULL,'2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(21,4,'event/6/20261221-2549268accccb50c.jpg','g',NULL,'2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(22,4,'event/6/20261221-d25288ea4494196e.png','re',NULL,'2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(23,7,'event/6/20261222-f6c648c921add98d.png',NULL,NULL,'2026-12-22 06:48:32','2026-12-22 06:48:32',6,6),(24,7,'event/6/20261222-79f250f4b4e3d248.png',NULL,NULL,'2026-12-22 06:48:32','2026-12-22 06:48:32',6,6),(25,7,'event/6/20261222-df203e265b57fc4c.png',NULL,NULL,'2026-12-22 06:48:32','2026-12-22 06:48:32',6,6),(26,7,'event/6/20261222-e46b08b2d1939975.png',NULL,NULL,'2026-12-22 06:48:32','2026-12-22 06:48:32',6,6),(27,7,'event/6/20261222-70834688582ecc01.png',NULL,NULL,'2026-12-22 06:48:32','2026-12-22 06:48:32',6,6),(28,7,'event/6/20261222-2a929ef21cdbb548.png',NULL,NULL,'2026-12-22 06:48:32','2026-12-22 06:48:32',6,6);
/*!40000 ALTER TABLE `program_images_evidence_implementation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_implementation_details`
--

DROP TABLE IF EXISTS `program_implementation_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_implementation_details` (
  `program_implementation_details_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_summary_implementation` text DEFAULT NULL COMMENT 'Ringkasan pelaksanaan sebenar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_implementation_details_id`),
  UNIQUE KEY `idx_program_implementation_details_program` (`program_basic_info_id`),
  KEY `idx_program_implementation_details_created_by` (`created_by`),
  KEY `idx_program_implementation_details_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_implementation_details_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_implementation_details`
--

LOCK TABLES `program_implementation_details` WRITE;
/*!40000 ALTER TABLE `program_implementation_details` DISABLE KEYS */;
INSERT INTO `program_implementation_details` VALUES (1,1,'dada','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(8,2,'testing hantar laporan','2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(9,4,'program kutipan telah dilaksanakan dengan jumlah berat 12345kg','2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(10,5,NULL,'2026-12-22 04:17:08','2026-12-22 04:17:08',6,6),(11,7,'dadad','2026-12-22 06:48:32','2026-12-22 06:48:32',6,6);
/*!40000 ALTER TABLE `program_implementation_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_implementation_details_activity`
--

DROP TABLE IF EXISTS `program_implementation_details_activity`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_implementation_details_activity` (
  `program_implementation_details_activity_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_summary_planning_id` bigint(20) unsigned NOT NULL COMMENT 'Aktiviti yang dirancang',
  `ref_status_id` int(10) unsigned DEFAULT NULL COMMENT 'Status aktiviti: Selesai (16) / Tidak Dilaksanakan (17)',
  `activity_note` text DEFAULT NULL COMMENT 'Catatan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_implementation_details_activity_id`),
  UNIQUE KEY `idx_program_implementation_details_activity_planning` (`program_summary_planning_id`),
  KEY `idx_program_implementation_details_activity_program` (`program_basic_info_id`),
  KEY `idx_program_implementation_details_activity_status` (`ref_status_id`),
  KEY `idx_program_implementation_details_activity_created_by` (`created_by`),
  KEY `idx_program_implementation_details_activity_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_implementation_details_activity_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_activity_planning` FOREIGN KEY (`program_summary_planning_id`) REFERENCES `program_summary_planning` (`program_summary_planning_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_activity_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_activity_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_activity_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_implementation_details_activity`
--

LOCK TABLES `program_implementation_details_activity` WRITE;
/*!40000 ALTER TABLE `program_implementation_details_activity` DISABLE KEYS */;
INSERT INTO `program_implementation_details_activity` VALUES (1,1,1,16,'dada','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(4,2,2,16,'tiada','2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(5,4,4,16,NULL,'2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(6,5,5,16,NULL,'2026-12-22 04:17:08','2026-12-22 04:17:08',6,6),(10,7,8,16,'dada','2026-12-22 06:48:32','2026-12-22 06:48:32',6,6);
/*!40000 ALTER TABLE `program_implementation_details_activity` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_implementation_details_agency`
--

DROP TABLE IF EXISTS `program_implementation_details_agency`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_implementation_details_agency` (
  `program_implementation_details_agency_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_partnership_agency_id` bigint(20) unsigned NOT NULL COMMENT 'Agensi yang dirancang',
  `actual_involvement` text DEFAULT NULL COMMENT 'Penglibatan sebenar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`program_implementation_details_agency_id`),
  UNIQUE KEY `idx_program_implementation_details_agency_partner` (`program_partnership_agency_id`),
  KEY `idx_program_implementation_details_agency_program` (`program_basic_info_id`),
  KEY `idx_program_implementation_details_agency_created_by` (`created_by`),
  KEY `idx_program_implementation_details_agency_updated_by` (`updated_by`),
  CONSTRAINT `fk_program_implementation_details_agency_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_agency_partner` FOREIGN KEY (`program_partnership_agency_id`) REFERENCES `program_partnership_agency` (`program_partnership_agency_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_agency_program` FOREIGN KEY (`program_basic_info_id`) REFERENCES `program_basic_info` (`program_basic_info_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_program_implementation_details_agency_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_implementation_details_agency`
--

LOCK TABLES `program_implementation_details_agency` WRITE;
/*!40000 ALTER TABLE `program_implementation_details_agency` DISABLE KEYS */;
INSERT INTO `program_implementation_details_agency` VALUES (1,1,1,'dada','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(2,1,2,'dada','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(3,1,3,'dada','2026-12-15 04:57:31','2026-12-15 04:57:31',3,3),(6,2,4,'tiada','2026-12-21 04:12:53','2026-12-21 04:12:53',3,3),(7,4,6,'panel kutipan minyak masak','2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(8,4,7,'panel kutipan kitar semula','2026-12-21 07:26:52','2026-12-21 07:26:52',6,6),(9,7,12,'DADA','2026-12-22 06:48:32','2026-12-22 06:48:32',6,6);
/*!40000 ALTER TABLE `program_implementation_details_agency` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_management_info`
--

DROP TABLE IF EXISTS `program_management_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_management_info`
--

LOCK TABLES `program_management_info` WRITE;
/*!40000 ALTER TABLE `program_management_info` DISABLE KEYS */;
INSERT INTO `program_management_info` VALUES (1,1,45000.00,'Bajet Jabatan','2026-12-14 09:21:37','2026-12-14 09:21:37',6,6),(2,2,45000.00,NULL,'2026-12-15 06:08:54','2026-12-15 06:08:54',6,6),(3,3,45000.00,'daada','2026-12-17 08:05:54','2026-12-17 08:05:54',6,6),(4,6,30000.00,'TEKUN NASIONAL','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(5,7,45000.00,'DADA','2026-12-22 06:37:42','2026-12-22 06:37:42',6,6);
/*!40000 ALTER TABLE `program_management_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_objective`
--

DROP TABLE IF EXISTS `program_objective`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_objective`
--

LOCK TABLES `program_objective` WRITE;
/*!40000 ALTER TABLE `program_objective` DISABLE KEYS */;
INSERT INTO `program_objective` VALUES (1,1,'Bandar Bersih Lestari','2026-12-14 09:21:37','2026-12-14 09:21:37',6,6),(2,2,'adada','2026-12-15 06:08:54','2026-12-15 06:08:54',6,6),(3,3,'dada','2026-12-17 08:05:54','2026-12-17 08:05:54',6,6),(4,4,'MENGGALAKKAN AMALAN KITAR SEMULA','2026-12-21 06:42:56','2026-12-21 06:42:56',6,6),(5,4,'MENINGKATKAN HASIL KITAR SEMULA','2026-12-21 06:42:56','2026-12-21 06:42:56',6,6),(6,5,'MENINGKATKAN KESEDARAN','2026-12-21 07:37:04','2026-12-21 07:37:04',4,4),(7,6,'HIJAU','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(8,6,'KUNING','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(9,6,'OREN','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(10,7,'DADA','2026-12-22 06:37:42','2026-12-22 06:37:42',6,6),(11,8,'MENINGKATKAN KESEDARAN','2026-12-22 07:34:07','2026-12-22 07:34:07',4,4);
/*!40000 ALTER TABLE `program_objective` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_partnership_agency`
--

DROP TABLE IF EXISTS `program_partnership_agency`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_partnership_agency` (
  `program_partnership_agency_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_basic_info_id` bigint(20) unsigned NOT NULL COMMENT 'program_basic_info',
  `program_agency_name` varchar(255) NOT NULL COMMENT 'Nama agensi',
  `program_role_description` text DEFAULT NULL COMMENT 'Peranan',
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
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_partnership_agency`
--

LOCK TABLES `program_partnership_agency` WRITE;
/*!40000 ALTER TABLE `program_partnership_agency` DISABLE KEYS */;
INSERT INTO `program_partnership_agency` VALUES (1,1,'Majlis Bandaraya Subang Jaya',NULL,'2026-12-14 09:21:37','2026-12-14 09:21:37',6,6),(2,1,'Majlis Perbandaran Sepang',NULL,'2026-12-14 09:21:37','2026-12-14 09:21:37',6,6),(3,1,'Majlis Amanah Rakyat',NULL,'2026-12-14 09:21:37','2026-12-14 09:21:37',6,6),(4,2,'dada','ada','2026-12-15 06:08:54','2026-12-15 06:08:54',6,6),(5,3,'dada','dada','2026-12-17 08:05:54','2026-12-17 08:05:54',6,6),(6,4,'FATHOPES','PANEL KUTIPAN MINYAK MASAK','2026-12-21 06:42:56','2026-12-21 06:42:56',6,6),(7,4,'MURUGIYAH','PANEL KUTIPAN KITAR SEMULA','2026-12-21 06:42:56','2026-12-21 06:42:56',6,6),(9,6,'Majlis Amanah Rakyat (MARA)','TIADA','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(10,6,'TEKUN','TIADA','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(11,6,'Majlis Perbandaran Sepang','TIADA','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(12,7,'DADA','DADA','2026-12-22 06:37:42','2026-12-22 06:37:42',6,6);
/*!40000 ALTER TABLE `program_partnership_agency` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_summary_planning`
--

DROP TABLE IF EXISTS `program_summary_planning`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_summary_planning`
--

LOCK TABLES `program_summary_planning` WRITE;
/*!40000 ALTER TABLE `program_summary_planning` DISABLE KEYS */;
INSERT INTO `program_summary_planning` VALUES (1,1,'tiada','testing','2026-12-14 09:21:37','2026-12-14 09:21:37',6,6),(2,2,'dada','dada','2026-12-15 06:08:54','2026-12-15 06:08:54',6,6),(3,3,'dada','adada','2026-12-17 08:05:54','2026-12-17 08:05:54',6,6),(4,4,'PROGRAM PERTUKARAN BARANGAN KITAR SEMULA DENGAN BAUCER BELI BELAH 99 SPEEDMART. SASARAN PENYERTAAN PROGRAM ADALAH KEPADA KAKITANGAN MBSA.','PERTUKARAN BARANGAN KITAR SEMULA','2026-12-21 06:42:56','2026-12-21 06:42:56',6,6),(5,5,'PAMERAN','KUIZ','2026-12-21 07:37:04','2026-12-21 07:37:04',4,4),(6,6,'TIADA SINOPSIS','TIADA SINOPSIS','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(7,6,'TIADA SINOPSIS','SAYA MALAS TULIS SINOPSIS','2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(8,7,'DAADA','DADA','2026-12-22 06:37:42','2026-12-22 06:37:42',6,6),(9,8,'PAMERAN DAN TAKLIMAT','PAMERAN','2026-12-22 07:34:07','2026-12-22 07:34:07',4,4),(10,8,'PAMERAN DAN TAKLIMAT','TAKLIMAT','2026-12-22 07:34:07','2026-12-22 07:34:07',4,4);
/*!40000 ALTER TABLE `program_summary_planning` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_target_group`
--

DROP TABLE IF EXISTS `program_target_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_target_group`
--

LOCK TABLES `program_target_group` WRITE;
/*!40000 ALTER TABLE `program_target_group` DISABLE KEYS */;
INSERT INTO `program_target_group` VALUES (1,1,5,NULL,450,'2026-12-14 09:21:37','2026-12-14 09:21:37',6,6),(2,2,4,NULL,100,'2026-12-15 06:08:54','2026-12-15 06:08:54',6,6),(3,3,1,NULL,340,'2026-12-17 08:05:54','2026-12-17 08:05:54',6,6),(4,4,3,NULL,50,'2026-12-21 06:42:56','2026-12-21 06:42:56',6,6),(5,5,1,NULL,50,'2026-12-21 07:37:04','2026-12-21 07:37:04',4,4),(6,6,2,NULL,340,'2026-12-22 02:20:28','2026-12-22 02:20:28',6,6),(7,7,1,NULL,300,'2026-12-22 06:37:42','2026-12-22 06:37:42',6,6),(8,8,1,NULL,30,'2026-12-22 07:34:07','2026-12-22 07:34:07',4,4);
/*!40000 ALTER TABLE `program_target_group` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `public_holiday`
--

DROP TABLE IF EXISTS `public_holiday`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `public_holiday`
--

LOCK TABLES `public_holiday` WRITE;
/*!40000 ALTER TABLE `public_holiday` DISABLE KEYS */;
INSERT INTO `public_holiday` VALUES (1,'Tahun Baharu 2026','2026-01-01','2026-01-01',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(2,'Hari Thaipusam','2026-02-01','2026-02-01',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(3,'Cuti Ganti Hari Thaipusam','2026-02-02','2026-02-02',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(4,'Tahun Baharu Cina','2026-02-17','2026-02-17',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(5,'Tahun Baharu Cina (Hari Kedua)','2026-02-18','2026-02-18',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(6,'Hari Nuzul Al-Quran','2026-03-07','2026-03-07',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(7,'Hari Raya Aidilfitri','2026-03-21','2026-03-21',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(8,'Hari Raya Aidilfitri (Hari Kedua)','2026-03-22','2026-03-22',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(9,'Cuti Ganti Hari Raya Aidilfitri','2026-03-23','2026-03-23',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(10,'Hari Pekerja','2026-05-01','2026-05-01',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(11,'Hari Raya Aidiladha (Haji)','2026-05-27','2026-05-27',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(12,'Hari Wesak','2026-05-31','2026-05-31',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(13,'Hari Keputeraan Rasmi YDP Agong','2026-06-01','2026-06-01',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(14,'Cuti Ganti Hari Wesak (bertindih pada 1 Jun)','2026-06-02','2026-06-02',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(15,'Awal Muharram (Maal Hijrah)','2026-06-17','2026-06-17',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(16,'Maulidur Rasul','2026-08-25','2026-08-25',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(17,'Hari Kebangsaan','2026-08-31','2026-08-31',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(18,'Cuti Peristiwa Khas (Juara Keseluruhan SUKMA XXII)','2026-09-01','2026-09-01',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(19,'Hari Malaysia','2026-09-16','2026-09-16',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(20,'Sambutan Jubli Perak Pemerintahan Sultan Selangor','2026-10-25','2026-10-25',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(21,'Cuti Ganti Sambutan Jubli Perak Sultan Selangor','2026-10-26','2026-10-26',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(22,'Hari Deepavali','2026-11-08','2026-11-08',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(23,'Cuti Ganti Hari Deepavali','2026-11-09','2026-11-09',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(24,'Hari Keputeraan Sultan Selangor','2026-12-11','2026-12-11',1,'2026-12-08 05:44:26','2026-12-08 05:44:26',1,1),(25,'Sambutan Hari Krismas','2026-12-25','2026-12-25',1,'2026-12-08 01:46:13','2026-12-08 03:42:30',1,1),(26,'Tahun Baharu 2027','2027-01-01','2027-01-01',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(27,'Hari Thaipusam','2027-01-22','2027-01-22',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(28,'Tahun Baharu Cina','2027-02-06','2027-02-06',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(29,'Tahun Baharu Cina (Hari Kedua)','2027-02-07','2027-02-07',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(30,'Cuti Ganti Tahun Baharu Cina','2027-02-08','2027-02-08',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(31,'Hari Nuzul Al-Quran','2027-02-24','2027-02-24',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(32,'Hari Raya Aidilfitri','2027-03-10','2027-03-10',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(33,'Hari Raya Aidilfitri (Hari Kedua)','2027-03-11','2027-03-11',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(34,'Hari Pekerja','2027-05-01','2027-05-01',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(35,'Hari Raya Aidiladha (Haji)','2027-05-17','2027-05-17',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(36,'Hari Wesak','2027-05-20','2027-05-20',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(37,'Awal Muharram (Maal Hijrah)','2027-06-06','2027-06-06',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(38,'Hari Keputeraan Rasmi YDP Agong','2027-06-07','2027-06-07',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(39,'Cuti Ganti Awal Muharram (bertindih pada 7 Jun)','2027-06-08','2027-06-08',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(40,'Maulidur Rasul','2027-08-15','2027-08-15',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(41,'Cuti Ganti Maulidur Rasul','2027-08-16','2027-08-16',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(42,'Hari Kebangsaan','2027-08-31','2027-08-31',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(43,'Hari Malaysia','2027-09-16','2027-09-16',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(44,'Hari Deepavali','2027-10-28','2027-10-28',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(45,'Hari Keputeraan Sultan Selangor','2027-12-11','2027-12-11',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1),(46,'Hari Krismas','2027-12-25','2027-12-25',1,'2026-12-08 05:46:23','2026-12-08 05:46:23',1,1);
/*!40000 ALTER TABLE `public_holiday` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_announcement_type`
--

DROP TABLE IF EXISTS `ref_announcement_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_announcement_type`
--

LOCK TABLES `ref_announcement_type` WRITE;
/*!40000 ALTER TABLE `ref_announcement_type` DISABLE KEYS */;
INSERT INTO `ref_announcement_type` VALUES (1,'GENERAL','Umum','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1);
/*!40000 ALTER TABLE `ref_announcement_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_branch`
--

DROP TABLE IF EXISTS `ref_branch`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_branch`
--

LOCK TABLES `ref_branch` WRITE;
/*!40000 ALTER TABLE `ref_branch` DISABLE KEYS */;
INSERT INTO `ref_branch` VALUES (1,'PCSB','Pejabat Cawangan Sungai Buloh','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(2,'PCKK','Pejabat Cawangan Kota Kemuning','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(3,'PCSA','Pejabat Cawangan Setia Alam','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(8,'HQ','Ibu Pejabat Majlis Bandaraya Shah Alam','2026-12-02 04:26:35',1,'2026-12-02 04:26:35',1,1);
/*!40000 ALTER TABLE `ref_branch` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_department`
--

DROP TABLE IF EXISTS `ref_department`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_department`
--

LOCK TABLES `ref_department` WRITE;
/*!40000 ALTER TABLE `ref_department` DISABLE KEYS */;
INSERT INTO `ref_department` VALUES (1,'PDB','Pejabat Datuk Bandar','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(2,'PTDB','Pejabat Timbalan Datuk Bandar','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(3,'JKP','Jabatan Khidmat Pengurusan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(4,'JKW','Jabatan Kewangan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(5,'JPPH','Jabatan Penilaian Dan Pengurusan Harta','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(6,'JKT','Jabatan Kejuruteraan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(7,'JPR','Jabatan Perancangan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(8,'JLS','Jabatan Landskap','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(9,'JPL','Jabatan Pelesenan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(10,'JKPS','Jabatan Kesihatan Persekitaran','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(11,'JBG','Jabatan Bangunan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(12,'JPK','Jabatan Pembangunan Komuniti','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(13,'JPKU','Jabatan Penguatkuasaan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(14,'JKAKS','Jabatan Kebersihan Awam & Kelestarian Sisa','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(15,'JDTM','Jabatan Digital & Teknologi Maklumat','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(16,'JKPA','Jabatan Korporat & Perhubungan Awam','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(17,'JPU','Jabatan Perundangan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(18,'JKUB','Jabatan Kontrak & Ukur Bahan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(19,'JPB','Jabatan Pengangkutan Bandar','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1);
/*!40000 ALTER TABLE `ref_department` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_division`
--

DROP TABLE IF EXISTS `ref_division`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_division`
--

LOCK TABLES `ref_division` WRITE;
/*!40000 ALTER TABLE `ref_division` DISABLE KEYS */;
INSERT INTO `ref_division` VALUES (1,'BAD','Bahagian Audit Dalam','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(2,'COB','Bahagian Pesuruhjaya Bangunan (COB)','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(3,'OSC','Bahagian Pusat Setempat (OSC)','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(4,'INTEGRITI','Bahagian Integriti','2026-11-20 10:11:45',1,'2026-12-02 04:26:15',1,1);
/*!40000 ALTER TABLE `ref_division` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_file_type`
--

DROP TABLE IF EXISTS `ref_file_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_file_type`
--

LOCK TABLES `ref_file_type` WRITE;
/*!40000 ALTER TABLE `ref_file_type` DISABLE KEYS */;
INSERT INTO `ref_file_type` VALUES (1,'PDF','Portable Document Format (.pdf)','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(2,'DOCX','Microsoft Word Document (.docx)','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(3,'XLSX','Microsoft Excel Spreadsheet (.xlsx)','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(4,'JPG','JPEG Image (.jpg)','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(5,'PNG','Portable Network Graphics (.png)','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1);
/*!40000 ALTER TABLE `ref_file_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_helpdesk_type`
--

DROP TABLE IF EXISTS `ref_helpdesk_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_helpdesk_type`
--

LOCK TABLES `ref_helpdesk_type` WRITE;
/*!40000 ALTER TABLE `ref_helpdesk_type` DISABLE KEYS */;
INSERT INTO `ref_helpdesk_type` VALUES (1,'SYSTEM','Sistem','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1);
/*!40000 ALTER TABLE `ref_helpdesk_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_no_counters`
--

DROP TABLE IF EXISTS `ref_no_counters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_no_counters` (
  `prefix` varchar(30) NOT NULL COMMENT 'Contoh: ISISA/HD',
  `year` smallint(5) unsigned NOT NULL,
  `last_no` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`prefix`,`year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_no_counters`
--

LOCK TABLES `ref_no_counters` WRITE;
/*!40000 ALTER TABLE `ref_no_counters` DISABLE KEYS */;
INSERT INTO `ref_no_counters` VALUES ('ISISA/HD',2026,2,'2026-12-10 03:36:00'),('ISISA/PROG',2026,8,'2026-12-22 07:34:07');
/*!40000 ALTER TABLE `ref_no_counters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_program_type`
--

DROP TABLE IF EXISTS `ref_program_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_program_type`
--

LOCK TABLES `ref_program_type` WRITE;
/*!40000 ALTER TABLE `ref_program_type` DISABLE KEYS */;
INSERT INTO `ref_program_type` VALUES (1,'OPS_OTS','OPS OTS','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(2,'OPS_TASKFORCE','OPS TASKFORCE','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(3,'OPS_PEMBERSIHAN','OPS PEMBERSIHAN','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(4,'SPC_RORO','SPC RORO','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(5,'HCM','HCM','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(6,'KOMPOS','KOMPOS','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(7,'TANDAS','TANDAS','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(8,'GERAI','GERAI','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(9,'PASAR','PASAR','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(10,'REX','REX','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(11,'KIKOM','KIKOM','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(12,'SELESA','SELESA','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(13,'KARNIVAL','KARNIVAL','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(14,'HTPKS','HTPKS','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(15,'KBPSG','KBPSG','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(16,'PAKSI','PAKSI','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(17,'EAR','EAR','2026-12-09 03:07:48',1,'2026-12-09 03:07:48',1,1),(18,'OTHERS','LAIN-LAIN','2026-12-09 03:07:48',1,'2026-12-09 03:12:21',1,1);
/*!40000 ALTER TABLE `ref_program_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_role`
--

DROP TABLE IF EXISTS `ref_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_role`
--

LOCK TABLES `ref_role` WRITE;
/*!40000 ALTER TABLE `ref_role` DISABLE KEYS */;
INSERT INTO `ref_role` VALUES (1,'SUPERADMIN','Superadmin','2026-11-20 10:11:44',1,'2026-11-20 10:11:44',NULL,1),(2,'ADMIN','Pentadbir','2026-11-20 10:11:44',1,'2026-11-20 10:11:44',NULL,1),(3,'USERS','Pengguna','2026-11-20 10:11:44',1,'2026-11-20 10:11:44',NULL,1),(4,'GUEST','Tetamu','2026-11-20 10:11:44',1,'2026-11-20 10:11:44',NULL,1),(5,'REVIEWER','Penyemak','2026-11-20 10:11:44',1,'2026-11-20 10:11:44',NULL,1),(6,'APPROVER','Pelulus','2026-11-20 10:11:44',1,'2026-11-20 10:11:44',NULL,1);
/*!40000 ALTER TABLE `ref_role` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_role_type`
--

DROP TABLE IF EXISTS `ref_role_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_role_type`
--

LOCK TABLES `ref_role_type` WRITE;
/*!40000 ALTER TABLE `ref_role_type` DISABLE KEYS */;
INSERT INTO `ref_role_type` VALUES (1,'DIRECTOR','Pengarah','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(2,'DEPUTY_DIRECTOR','Timbalan Pengarah','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(3,'ASSISTANT_DIRECTOR','Penolong Pengarah','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(4,'OFFICER','Pegawai','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(5,'ASSISTANT_OFFICER','Penolong Pegawai','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(6,'ADMINISTRATIVE_ASSISTANT','Pembantu Tadbir','2026-11-20 10:11:45',1,'2026-12-08 03:53:49',1,1),(7,'CONTRACTOR','Kontraktor','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1);
/*!40000 ALTER TABLE `ref_role_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_section`
--

DROP TABLE IF EXISTS `ref_section`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_section`
--

LOCK TABLES `ref_section` WRITE;
/*!40000 ALTER TABLE `ref_section` DISABLE KEYS */;
INSERT INTO `ref_section` VALUES (1,14,'JKAKS-01','Seksyen Pentadbiran Dan Kewangan',NULL,NULL,'2026-12-10 04:38:31',1,'2026-12-10 04:38:31',1,1),(2,14,'JKAKS-02','Seksyen Perancangan Dan Operasi',NULL,NULL,'2026-12-10 04:38:31',1,'2026-12-10 04:38:31',1,1),(3,14,'JKAKS-03','Seksyen Penguatkuasaan Kebersihan Bandar',NULL,NULL,'2026-12-10 04:38:31',1,'2026-12-10 04:38:31',1,1),(4,14,'JKAKS-04','Seksyen Kemudahan Dan Pengurangan Sisa Pepejal',NULL,NULL,'2026-12-10 04:38:31',1,'2026-12-10 04:38:31',1,1),(5,14,'JKAKS-05','Seksyen Kawalan Dan Penguatkuasaan Sisa Binaan Dan Sampah Haram',NULL,NULL,'2026-12-10 04:38:31',1,'2026-12-10 04:38:31',1,1),(6,14,'JKAKS-06','Seksyen Kawalan Alam Sekitar',NULL,NULL,'2026-12-10 04:38:31',1,'2026-12-10 04:38:31',1,1),(7,14,'JKAKS-07','Unit Promosi & Kesedaran Kelestarian',NULL,NULL,'2026-12-10 04:38:31',1,'2026-12-10 04:38:31',1,1);
/*!40000 ALTER TABLE `ref_section` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_severity`
--

DROP TABLE IF EXISTS `ref_severity`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_severity`
--

LOCK TABLES `ref_severity` WRITE;
/*!40000 ALTER TABLE `ref_severity` DISABLE KEYS */;
INSERT INTO `ref_severity` VALUES (1,'LOW','Rendah','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(2,'MEDIUM','Sederhana','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(3,'HIGH','Tinggi','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(4,'CRITICAL','Kritikal','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1);
/*!40000 ALTER TABLE `ref_severity` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_states`
--

DROP TABLE IF EXISTS `ref_states`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_states`
--

LOCK TABLES `ref_states` WRITE;
/*!40000 ALTER TABLE `ref_states` DISABLE KEYS */;
INSERT INTO `ref_states` VALUES (1,'JHR','Johor','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(2,'KDH','Kedah','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(3,'KTN','Kelantan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(4,'MLK','Melaka','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(5,'NSN','Negeri Sembilan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(6,'PHG','Pahang','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(7,'PRK','Perak','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(8,'PLS','Perlis','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(9,'PNG','Pulau Pinang','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(10,'SGR','Selangor','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(11,'TRG','Terengganu','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(12,'KUL','Wilayah Persekutuan Kuala Lumpur','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(13,'PJY','Wilayah Persekutuan Putrajaya','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(14,'SBH','Sabah','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(15,'SWK','Sarawak','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1),(16,'LBN','Wilayah Persekutuan Labuan','2026-11-20 10:11:45',1,'2026-11-20 10:11:45',NULL,1);
/*!40000 ALTER TABLE `ref_states` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_status`
--

DROP TABLE IF EXISTS `ref_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ref_status` (
  `ref_status_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ref_status_code` varchar(50) NOT NULL,
  `ref_status_description` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ref_status_id`),
  UNIQUE KEY `idx_ref_status_code` (`ref_status_code`),
  KEY `idx_ref_status_description` (`ref_status_description`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_status`
--

LOCK TABLES `ref_status` WRITE;
/*!40000 ALTER TABLE `ref_status` DISABLE KEYS */;
INSERT INTO `ref_status` VALUES (1,'ACTIVE','Aktif','2026-11-20 10:11:44','2026-11-20 10:22:43'),(2,'NOT_ACTIVE','Tidak Aktif','2026-11-20 10:11:44','2026-11-20 10:22:43'),(3,'SUCCESS','Berjaya','2026-11-20 10:11:44','2026-11-20 10:22:43'),(4,'FAILED','Gagal','2026-11-20 10:11:44','2026-11-20 10:22:43'),(5,'LOCKED','Dikunci','2026-11-20 10:11:44','2026-11-20 10:22:43'),(6,'TICKET_OPEN','Dibuka','2026-11-20 10:11:44','2026-11-20 10:11:44'),(7,'TICKET_IN_PROGRESS','Dalam Tindakan','2026-11-20 10:11:44','2026-11-20 10:11:44'),(8,'TICKET_ON_HOLD','Ditangguhkan','2026-11-20 10:11:44','2026-11-20 10:11:44'),(9,'TICKET_TRANSFERRED','Dipindahkan','2026-11-20 10:11:44','2026-11-20 10:11:44'),(10,'TICKET_CLOSED','Ditutup','2026-11-20 10:11:44','2026-11-20 10:11:44'),(11,'IN_PROGRESS','Dalam Proses','2026-12-02 08:55:55','2026-12-02 08:55:55'),(12,'APPROVED','Diluluskan','2026-12-02 08:55:55','2026-12-02 08:55:55'),(13,'NOT_APPROVED','Tidak Diluluskan','2026-12-02 08:55:55','2026-12-02 08:55:55'),(14,'CANCELLED','Dibatalkan','2026-12-08 07:14:16','2026-12-08 07:14:16'),(15,'POSTPONED','Ditangguhkan','2026-12-08 07:14:16','2026-12-08 07:14:16'),(16,'COMPLETED','Selesai','2026-12-08 07:14:16','2026-12-08 07:14:16'),(17,'NOT_IMPLEMENTED','Tidak Dilaksanakan','2026-12-10 02:57:49','2026-12-10 02:57:49'),(18,'YES','Ya','2026-12-10 02:57:49','2026-12-10 02:57:49'),(19,'PARTIAL','Sebahagian','2026-12-10 02:57:49','2026-12-10 02:57:49'),(20,'NO','Tidak','2026-12-10 02:57:49','2026-12-10 02:57:49'),(21,'SENT_TO_REVIEWER','Hantar Kepada Penyemak','2026-12-10 09:10:22','2026-12-10 09:10:49'),(22,'SENT_TO_APPROVER','Hantar Kepada Pelulus','2026-12-10 09:10:22','2026-12-10 09:10:49'),(23,'ACCEPTED','Terima','2026-12-10 09:43:03','2026-12-10 09:43:03'),(24,'REJECTED','Tolak','2026-12-10 09:43:03','2026-12-10 09:43:03'),(25,'REPORT_UPDATED','Laporan Dikemaskini','2026-12-21 03:30:46','2026-12-21 03:30:46'),(26,'REPORT_APPROVED','Laporan Diluluskan','2026-12-21 03:30:46','2026-12-21 03:30:46'),(27,'DRAFT','Draf','2026-12-21 08:48:22','2026-12-21 08:48:22'),(28,'REPORT_REVIEW','Laporan Disemak','2026-12-22 06:19:54','2026-12-22 06:19:54');
/*!40000 ALTER TABLE `ref_status` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ref_target_group`
--

DROP TABLE IF EXISTS `ref_target_group`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ref_target_group`
--

LOCK TABLES `ref_target_group` WRITE;
/*!40000 ALTER TABLE `ref_target_group` DISABLE KEYS */;
INSERT INTO `ref_target_group` VALUES (1,'COMMUNITY','Komuniti','2026-11-25 03:15:26',1,'2026-11-25 03:15:26',NULL,1),(2,'STUDENT','Pelajar','2026-11-25 03:15:26',1,'2026-11-25 03:15:26',NULL,1),(3,'GOVERNMENT_AGENCY','Agensi Kerajaan','2026-11-25 03:15:26',1,'2026-11-25 03:15:26',NULL,1),(4,'PRIVATE','Swasta','2026-11-25 03:15:26',1,'2026-11-25 03:15:26',NULL,1),(5,'NGO','NGO','2026-11-25 03:15:26',1,'2026-11-25 03:15:26',NULL,1),(6,'OTHERS','Lain-Lain','2026-11-25 03:15:26',1,'2026-11-25 03:15:26',NULL,1);
/*!40000 ALTER TABLE `ref_target_group` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('0ne1gpktvetkc6dk4d23hk7utg',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"0f55843a64d8c9068a9647700b5bb6b07156e49e598a4c1dd97cf928efaa28c1\";csrf_time|i:1797321950;user_id|i:3;login_time|i:1797321957;last_activity|i:1797321957;',1797321957,'2026-12-15 10:05:57','2026-12-15 08:05:57'),('0sqj9serrh33h8o7n72t0nn9hd',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"91d27f9e0576e18c50314182222029b61814bb61ce43cf902c3ab955e834252f\";csrf_time|i:1796807779;user_id|i:1;login_time|i:1796807814;last_activity|i:1796807876;',1796807876,'2026-12-09 11:17:56','2026-12-09 09:16:54'),('1agind71ia4ppo4ihpjid1pm27',NULL,'::1','curl/8.17.0','intended_url|s:50:\"/isisa/Waste-Management/Food-Waste/Composting/List\";',1796866920,'2026-12-10 03:42:00','2026-12-10 01:42:00'),('1bo7pg4b2vsv1ohs2jngakrdu1',NULL,'::1','curl/8.17.0','',1796866920,'2026-12-10 03:42:00','2026-12-10 01:42:00'),('1ks98ui4m85jtqihlptl5vdvrh',NULL,'::1','curl/8.17.0','debug_writes|a:1:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 14:33:44\";}}}csrf_token|s:64:\"7b00b98537f5d787f2b9feaabd7b2345505e81f76ae4b2bfd351402160ede022\";csrf_time|i:1797921224;',1797921224,'2026-12-22 08:33:44','2026-12-22 06:33:44'),('2am58cl2g029u5ni40p41reocu',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','debug_writes|a:2:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:29:02\";}}i:1;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:30:28\";}}}csrf_token|s:64:\"0c6ffbbb148f18e517e0dde55f54f44cf547fb1e0e6d3a85034fc6be580d351e\";csrf_time|i:1797924542;',1797924628,'2026-12-22 09:30:28','2026-12-22 07:29:02'),('2sblgtup78k7fihql5jt9j0i4g',NULL,'::1','curl/8.17.0','intended_url|s:46:\"/isisa/Waste-Management/Food-Waste/Review/List\";',1796866920,'2026-12-10 03:42:00','2026-12-10 01:42:00'),('315goguiepcqbbppdb6vt7s8hs',NULL,'::1','curl/8.17.0','csrf_token|s:64:\"066b6c86e893d39b3682cdf4de136165bab9fb1b6986d38780719a45249aeb3e\";csrf_time|i:1796820396;',1796820396,'2026-12-09 14:46:36','2026-12-09 12:46:36'),('379s1ddtdjpbijuuql67f7idf6',NULL,'::1','WhatsApp/2.23.20.0','csrf_token|s:64:\"5f02f8cc88331e79f1d0c1b16103b35b13a3eda2f3235f3da40af3f7b26a8e45\";csrf_time|i:1797320016;',1797320016,'2026-12-15 09:33:36','2026-12-15 07:33:36'),('3p46n6e00au94k7ifvmatuf5lf',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','csrf_token|s:64:\"d4fa4a6bcf934f5d6e662eef044a7b8e437d18015ba8d714138fc6e28387eaba\";csrf_time|i:1797494868;',1797495326,'2026-12-17 10:15:26','2026-12-17 08:07:48'),('3qgopkpef28jp56vj9fh3j83c3',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','',1798011434,'2026-12-23 09:37:14','2026-12-22 07:39:30'),('3r2fucdpce09foeou0c2ekepvf',NULL,'::1','curl/8.17.0','',1797829414,'2026-12-21 07:03:34','2026-12-21 05:03:34'),('3umd6d8o8bv6l462qdgs9lllpc',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/19.39161.4 Chrome/156.0.8078.129 Safari/537.36 MSIX','intended_url|s:44:\"/isisa/Broadcast/Program-Activity/Photo?id=3\";csrf_token|s:64:\"16022dedafe6b2d7c804a21d8017d52f988882b8e4a56d8a0ce41c850f461302\";csrf_time|i:1797829319;',1797829319,'2026-12-21 07:01:59','2026-12-21 02:04:45'),('43ir1j8al6prgta05h26nvfiqf',NULL,'::1','curl/8.17.0','',1796866920,'2026-12-10 03:42:00','2026-12-10 01:42:00'),('4am1n2btijcb9qkfpqcojqik7e',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','debug_writes|a:1:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:30:02\";}}}csrf_token|s:64:\"34c24a7fb079d685bac8309ac3a049164ddffac17e4693e61949f4a84d1484a0\";csrf_time|i:1797924602;',1797924602,'2026-12-22 09:30:02','2026-12-22 07:30:02'),('4gg9qrko0uf8cbf3t5pug85euq',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"475ccff24c43b73c0a8f535e28bd58e6f587a3781aa1fee993747a11c75dd846\";csrf_time|i:1796896618;',1796896618,'2026-12-10 11:56:58','2026-12-10 09:56:58'),('4laocmolk6qaop95kt4e1ig98s',NULL,'::1','curl/8.17.0','csrf_token|s:64:\"510166ba4a3a26b718d0e860d2ef50d79b21950bda18b89c00998f0fec166f6d\";csrf_time|i:1797238993;',1797238993,'2026-12-14 11:03:13','2026-12-14 09:03:13'),('4ldp29d8tu8thom4uhre4rr70a',NULL,'::1','curl/8.17.0','',1796821102,'2026-12-09 14:58:22','2026-12-09 12:58:22'),('4qn9h6n0ftedgchlugovqdk93f',NULL,'::1','WhatsApp/2.2649.103 W','csrf_token|s:64:\"deb0a03de01ea3dcd195d8c6e6d59302bf0f31979b42cb8273935ef7d7511daa\";csrf_time|i:1797830298;',1797830298,'2026-12-21 07:18:18','2026-12-21 05:18:18'),('5h5g31jc208jg2ohdcemc5hc8p',NULL,'::1','curl/8.17.0','intended_url|s:44:\"/isisa/Broadcast/Program-Activity/Photo?id=1\";',1797234543,'2026-12-14 09:49:03','2026-12-14 07:49:03'),('5k7r8qpk94gherkfk9un71qv0r',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"579512906a4b5452ec396572351cdaf0efbd13e91c996f1e458d63bf16134dc6\";csrf_time|i:1796884538;user_id|i:1;login_time|i:1796884544;last_activity|i:1796884547;',1796884547,'2026-12-10 08:35:47','2026-12-10 06:35:44'),('5qa2a06b3l81o8oocjlnrcfut1',NULL,'::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','',1797391845,'2026-12-16 05:30:45','2026-12-16 03:30:45'),('6bcpnk5fq54menihcpm51tmlnf',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','',1797472472,'2026-12-17 03:54:32','2026-12-17 01:54:32'),('7cr0a269mlpug7ae86q0mau6cp',NULL,'::1','curl/8.17.0','forgot_flash|a:3:{s:4:\"type\";s:6:\"danger\";s:7:\"message\";s:60:\"Pautan tidak sah atau telah luput. Sila minta pautan baharu.\";s:9:\"old_email\";s:0:\"\";}',1797239131,'2026-12-14 11:05:31','2026-12-14 09:05:31'),('892boncsf84af4ogm3d2bn57os',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','',1797904554,'2026-12-22 03:55:54','2026-12-22 01:55:53'),('8l6b35uvor342idqq3fg8rpgf9',NULL,'::1','WhatsApp/2.23.20.0','',1797320028,'2026-12-15 09:33:48','2026-12-15 07:33:48'),('8ssugc2l3f597cqrrb1g1pu68t',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:162.0) Gecko/20100101 Firefox/162.0','csrf_token|s:64:\"cc326dc13ebdfc2a51800833c3ce77b818d47eea52aa8e79eea872c0ad5b7922\";csrf_time|i:1797320215;user_id|i:3;login_time|i:1797320355;last_activity|i:1797320494;',1797320494,'2026-12-15 09:41:34','2026-12-15 07:39:15'),('ahkpei8nfpga6ln9dknhkt9vn1',NULL,'::1','Mozilla/5.0 (iPhone; CPU iPhone OS 18_7 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.6 Mobile/15E148 Safari/604.1','',1797391875,'2026-12-16 05:31:15','2026-12-16 03:31:15'),('bd0b6tk4u03rtjvp5pmce8mb2v',NULL,'::1','Mozilla/5.0 (iPhone; CPU iPhone OS 27_2_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/159.0.8154.57 Mobile/15E148 Safari/604.1','debug_writes|a:1:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:52:59\";}}}csrf_token|s:64:\"ef82e967945e3ce8daa1715c8c436b0f0434dc6792eea81872471a5015fb5ca9\";csrf_time|i:1797925979;',1797925979,'2026-12-22 09:52:59','2026-12-22 07:52:59'),('c5i6l9upg3vi0s70fabmnpvigr',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','csrf_token|s:64:\"da7ed7e9e54b71ee086c406c73fecb43eaa5f5b75c083a33cc6317f0b5c1a4a2\";csrf_time|i:1797307109;',1797307109,'2026-12-15 05:58:29','2026-12-15 03:58:29'),('d6uddkofhojohda9ek2lqq3mrb',NULL,'::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','csrf_token|s:64:\"2d2965251005fe84acfa16107f4c27876e4593ffc4e36ae8f2e18a993ed529cb\";csrf_time|i:1797393875;',1797393878,'2026-12-16 06:04:38','2026-12-16 04:04:35'),('d8ohhmhjcp9pj7u279gqfvqbn6',NULL,'::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','',1797391806,'2026-12-16 05:30:06','2026-12-16 03:30:06'),('dg2cnsht9gusu277l04mgab2ob',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','debug_writes|a:1:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 16:09:39\";}}}csrf_token|s:64:\"e84bc0399e7d53068a7b3bed7c235d6a307eb6af35bceb9bf9cf2a360af14555\";csrf_time|i:1797926979;',1797926979,'2026-12-22 10:09:39','2026-12-22 08:09:39'),('e51rpvc7f4utk9j4bp23lh1coo',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','csrf_token|s:64:\"75f5aab1273d663a562a40b38c25c12daccea5651c88eae677e89676b6713dba\";csrf_time|i:1798009209;user_id|i:3;login_time|i:1798011440;last_activity|i:1798011455;debug_writes|a:1:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-23 15:37:35\";}}}',1798011455,'2026-12-23 09:37:35','2026-12-23 07:37:20'),('ed1asrjt7mv354p7fe328e7ij5',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"0af8488298177c064eba14b6e2ec80f5e55c89b07e421b34d9073fb075a746c0\";csrf_time|i:1797320154;user_id|i:3;login_time|i:1797320240;last_activity|i:1797320498;',1797320498,'2026-12-15 09:41:38','2026-12-15 07:37:20'),('egrlbbb98o01alf781ktum8tt4',NULL,'::1','curl/8.17.0','intended_url|s:45:\"/isisa/Waste-Management/Food-Waste/Stock/List\";',1796866920,'2026-12-10 03:42:00','2026-12-10 01:42:00'),('emk8ugfogv5epoh5mc4td6c254',NULL,'::1','curl/8.17.0','intended_url|s:47:\"/isisa/Waste-Management/Food-Waste/Premise/List\";',1796821102,'2026-12-09 14:58:22','2026-12-09 12:58:22'),('esna06cuth29ne5rhmr273tose',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"7cbad82c00791e55071f5e4100851069628f2ca674f71c66b72e1e4141812cef\";csrf_time|i:1797322227;user_id|i:3;login_time|i:1797322233;last_activity|i:1797323158;',1797323158,'2026-12-15 10:25:58','2026-12-15 08:10:33'),('evnf8p9150ac87idfc4vpsff4d',NULL,'::1','curl/8.17.0','intended_url|s:50:\"/isisa/Waste-Management/Food-Waste/Collection/List\";',1796821462,'2026-12-09 15:04:22','2026-12-09 13:04:22'),('f7pkluhj5fmu7d0hk420bjvtog',NULL,'::1','curl/8.17.0','',1797826129,'2026-12-21 06:08:49','2026-12-21 04:08:49'),('fbndgp215frg2g78pmn10ekemr',NULL,'::1','WhatsApp/2.23.20.0','',1797320016,'2026-12-15 09:33:36','2026-12-15 07:33:36'),('fero5v811j9nkofs5ht31571dq',NULL,'::1','Mozilla/5.0 (iPhone; CPU iPhone OS 27_2_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/159.0.8154.57 Mobile/15E148 Safari/604.1','debug_writes|a:1:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:52:59\";}}}csrf_token|s:64:\"dc62ef4e790e30804a2b9c295631fe3ac08e64104611cbaceb394edd5c35bf16\";csrf_time|i:1797925979;',1797925979,'2026-12-22 09:52:59','2026-12-22 07:52:59'),('g982hm0289qgenmca6o48ssr7h',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','csrf_token|s:64:\"bf06d1b704ba7f3d49ada242abb64174a4497277acaed700e96c2172149e304d\";csrf_time|i:1797829541;',1797829541,'2026-12-21 07:05:41','2026-12-21 05:05:41'),('gbu5t2rekvk5q0glu2i7n8ssjh',NULL,'::1','curl/8.17.0','',1796866920,'2026-12-10 03:42:00','2026-12-10 01:42:00'),('h63g4oildqnolnpll09oktt2ov',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/19.28495.1 Chrome/156.0.8078.129 Safari/537.36 MSIX','',1797495055,'2026-12-17 10:10:55','2026-12-17 08:10:55'),('ihqa44lqe7ni4tll7vsgc1q1g7',NULL,'::1','curl/8.17.0','intended_url|s:47:\"/isisa/Waste-Management/Food-Waste/Receipt/List\";',1796866920,'2026-12-10 03:42:00','2026-12-10 01:42:00'),('jrgbitnc8ilngk3u983rl8fqpl',NULL,'::1','curl/8.17.0','intended_url|s:44:\"/isisa/Broadcast/Program-Activity/Edit?id=53\";',1796813492,'2026-12-09 12:51:32','2026-12-09 10:51:32'),('kgptpcdp39qinivb9bcbim3kb3',NULL,'::1','curl/8.17.0','',1797494430,'2026-12-17 10:00:30','2026-12-17 08:00:30'),('ki4g84oi71oh2e7aehms1jaegd',NULL,'::1','curl/8.17.0','',1797921224,'2026-12-22 08:33:44','2026-12-22 06:33:44'),('kl48k8lo7dtkhefpe6v73ttsci',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"7cd6ec2fe9368e9d6f9b903716f7fbde3a0f1007a24335bfef302ca83c61895d\";csrf_time|i:1797303860;user_id|i:3;login_time|i:1797303866;last_activity|i:1797305469;',1797305469,'2026-12-15 05:31:09','2026-12-15 03:04:26'),('knrvgh6cv06on7qiqpsr2kj3bp',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','csrf_token|s:64:\"0fcf68db174e0e750025667a7f2bbe6046e32da55a37aae69e5aa4adb66b74c9\";csrf_time|i:1797914386;',1797914386,'2026-12-22 06:39:46','2026-12-22 04:39:46'),('kp08v9fg8mm1hc7vm0qhdi0c54',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"47588f068ef07bc4a6d75dd0941c1eb5ff33d4cf2feb96efb717071f0df73a88\";csrf_time|i:1797391918;user_id|i:3;login_time|i:1797391939;last_activity|i:1797391953;',1797391953,'2026-12-16 05:32:33','2026-12-16 03:32:19'),('kviuqgcus9bice62nlg555ael6',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 OPR/141.0.0.0','csrf_token|s:64:\"c97589fbb03fe2928fe9a46b3d933ea4ba8c8af6c1bf85c4f89ddb3dc9fbb59f\";csrf_time|i:1797320108;user_id|i:3;login_time|i:1797320123;last_activity|i:1797320431;',1797320431,'2026-12-15 09:40:31','2026-12-15 07:35:23'),('l4sch8h648mnd6pa2g8q5cu3eo',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"5bbbfd4dd4669828dbb229177b69d3f4c1b341ddd356df4e0fee08aab403228e\";csrf_time|i:1797320175;user_id|i:3;login_time|i:1797320220;last_activity|i:1797320433;',1797320433,'2026-12-15 09:40:33','2026-12-15 07:37:00'),('l67q46nrnns9tfkd3hvhuciihe',NULL,'::1','curl/8.17.0','',1796821462,'2026-12-09 15:04:22','2026-12-09 13:04:22'),('mc6ek9eccij5drur97lk8q528t',NULL,'::1','curl/8.17.0','csrf_token|s:64:\"ad9e8cb984b63f48ea12c7dde5fe14df9b7674265f2ffee036f290ec9e9a66dd\";csrf_time|i:1796809902;',1796809902,'2026-12-09 11:51:42','2026-12-09 09:51:42'),('n5fipe1bov2kprcuthhpiudkl7',NULL,'::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','csrf_token|s:64:\"55ad375654b4ad4692a3f09ced2101bbe4a281eee47d551e2e445616017243ad\";csrf_time|i:1797320117;',1797320198,'2026-12-15 09:36:38','2026-12-15 07:35:16'),('n5kia8b8bemltmhnhut7gu2nhd',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','intended_url|s:36:\"/isisa/Management/System/Backup-Data\";csrf_token|s:64:\"496f9d102f40bc83b90e7e436f7240552ea19735def52b0f2f92b06cd2508d04\";csrf_time|i:1797899149;',1797899149,'2026-12-22 02:25:49','2026-12-21 08:38:23'),('n6c3ev59uppn1l2g8c834hnief',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"7cdfaf9fbd2d2ff5506de0f2e4db4ddbb78ab902c6abae81bd37e899275a1fbd\";csrf_time|i:1797240573;',1797240573,'2026-12-14 11:29:33','2026-12-14 09:29:32'),('oqvluvodk0t49jn4cch3krdcoc',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/19.9903.1 Chrome/156.0.8078.129 Safari/537.36 MSIX','intended_url|s:44:\"/isisa/Broadcast/Program-Activity/Photo?id=6\";csrf_token|s:64:\"d446fdf7221659464c3e20e527d0e8b96085182b06897e7730bbddb9ba2bb4bd\";csrf_time|i:1797314757;',1797314758,'2026-12-15 08:05:58','2026-12-15 06:05:57'),('padepinggfts44ud5nm0gcqhol',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','debug_writes|a:6:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:30:02\";}}i:1;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:30:07\";}}i:2;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:30:08\";}}i:3;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:30:09\";}}i:4;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:30:10\";}}i:5;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 15:30:10\";}}}csrf_token|s:64:\"66eab8a5be4a22d936b38cc24f1e7a21a6aaeb88fdedd40fb60211e2db6ec224\";csrf_time|i:1797924602;',1797924610,'2026-12-22 09:30:10','2026-12-22 07:30:02'),('pmhhbcfjqn36m6aemp1q1fpimn',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"e5562773880b0c912c8fed22cf4d1855ab2375c33fe0829eafd6aa2ecc8876ef\";csrf_time|i:1796822802;user_id|i:1;login_time|i:1796823172;last_activity|i:1796823396;',1796823396,'2026-12-09 15:36:36','2026-12-09 13:32:52'),('q4novtrijgsfkc3mipp4gj6cm8',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','csrf_token|s:64:\"6e6ef33bfaca5ec1f987b7555080e1bc38045719f7a041d6e9ca6f4820c8ce2e\";csrf_time|i:1797237720;',1797239414,'2026-12-14 11:10:14','2026-12-14 08:42:00'),('q6h27k7ojq57m9d7bm1tg3uat2',2,'::1','Mozilla/5.0 (X11; Linux x86_64; rv:162.0) Gecko/20100101 Firefox/162.0','csrf_token|s:64:\"0231f88d622d54773352107ad1baba46bdc48a22c50bdee9adf8f04cee64a365\";csrf_time|i:1797320237;user_id|i:2;login_time|i:1797320245;last_activity|i:1797320246;',1797320246,'2026-12-15 09:37:26','2026-12-15 07:37:25'),('q81eij3g1hdirm340l96872rq4',NULL,'::1','curl/8.17.0','',1797494431,'2026-12-17 10:00:31','2026-12-17 08:00:31'),('qc3779ncs424nsk1dovdoh2rde',NULL,'::1','curl/8.17.0','',1797818679,'2026-12-21 04:04:39','2026-12-21 02:04:39'),('qq72bni3sa8inre6h2vsoudu5s',NULL,'::1','curl/8.17.0','',1797825328,'2026-12-21 05:55:28','2026-12-21 03:55:28'),('r0abcn6grs04mso5e1qpgaag4n',NULL,'::1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.6 Safari/605.1.15','csrf_token|s:64:\"8a9cf4838d44dc19e5a4cb4ac49cbfb2fcf30a7e846c8ebe8b5cbce5026c82d8\";csrf_time|i:1797489871;',1797489871,'2026-12-17 08:44:31','2026-12-17 06:44:31'),('rui2dm01g48rf6gk83g1teld35',NULL,'::1','Mozilla/5.0 (iPhone; CPU iPhone OS 26_6_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/158.0.8127.35 Mobile/15E148 Safari/604.1','csrf_token|s:64:\"3553191be1f045065a011297dd4afcee5127660c095f083967328cad3064dbd3\";csrf_time|i:1797393806;',1797393806,'2026-12-16 06:03:26','2026-12-16 04:03:26'),('s32jhqgn4njp5gnm2ssol6rter',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','',1797493264,'2026-12-17 09:41:04','2026-12-17 07:41:04'),('su966a5vi7vc7ujjjnoeh0duff',6,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','csrf_token|s:64:\"cdaf0e43ef97e0a592234c0fd6989661ea35930c18397fdb8316f904110fb9b7\";csrf_time|i:1797922183;user_id|i:6;login_time|i:1797922190;last_activity|i:1797922193;debug_writes|a:2:{i:0;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 14:49:53\";}}i:1;a:2:{s:3:\"sql\";s:165:\"UPDATE maintenance SET maintenance_status_id = :not_active WHERE maintenance_status_id = :active AND maintenance_end_date IS NOT NULL AND maintenance_end_date < :now\";s:6:\"params\";a:3:{s:10:\"not_active\";i:2;s:6:\"active\";i:1;s:3:\"now\";s:19:\"2026-12-22 14:49:53\";}}}',1797922193,'2026-12-22 08:49:53','2026-12-22 06:49:50'),('t5q4n3rda7o5m8j36gipb1fitq',NULL,'::1','curl/8.17.0','',1797921120,'2026-12-22 08:32:00','2026-12-22 06:32:00'),('tpkac4fo76dbnu73ejcqb226aj',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36','csrf_token|s:64:\"bbd88240a7e5f63e14bdbf6a4a2db76d10d5192383a0d6d4c4ece7871e1852dc\";csrf_time|i:1797486936;',1797486936,'2026-12-17 07:55:36','2026-12-17 01:56:07'),('tv19ncrjef1vrc31n6j6cej9pv',3,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','csrf_token|s:64:\"3602210d6d659a5e7dcc09e57326396bdf44e7e7056c2f830b9d6df9e0b094fe\";csrf_time|i:1797307133;user_id|i:3;login_time|i:1797307146;last_activity|i:1797307146;',1797307146,'2026-12-15 05:59:06','2026-12-15 03:59:06'),('u5ahomsrj2a528tu4v28vishh1',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/19.9903.1 Chrome/156.0.8078.129 Safari/537.36 MSIX','csrf_token|s:64:\"a2df13e1cc53cc523cb911a52a5f032784f58faf7ec568b1c46148cffed535da\";csrf_time|i:1797238993;',1797239142,'2026-12-14 11:05:42','2026-12-14 09:03:13'),('v523nn5fm6c0mq1eh4pq47vulj',NULL,'::1','TelegramBot (like TwitterBot)','csrf_token|s:64:\"102d6de3b53d9ed41d8cf404ec181e7c0fb7dd98c88e61bf910013706ba50352\";csrf_time|i:1797318539;',1797318539,'2026-12-15 09:08:59','2026-12-15 07:08:59'),('vcgvp6cakvb4ib6nu8oajbqbf8',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Claude/19.39161.7 Chrome/156.0.8078.129 Safari/537.36 MSIX','intended_url|s:45:\"/isisa/Broadcast/Program-Activity/Photo?id=25\";',1797912602,'2026-12-22 06:10:02','2026-12-22 04:10:02'),('vctokg078jfopcf5a5gm33clb0',NULL,'::1','WhatsApp/2.23.20.0','csrf_token|s:64:\"6e0fac6072b2fdb2bdd43398028190a29debe9d4ab4bfa37058e01dd7622173e\";csrf_time|i:1797320028;',1797320028,'2026-12-15 09:33:48','2026-12-15 07:33:48'),('vi2s1pdqisr6aqiu3emvo23k9m',NULL,'::1','curl/8.17.0','',1796866920,'2026-12-10 03:42:00','2026-12-10 01:42:00');
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_info`
--

DROP TABLE IF EXISTS `system_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_info`
--

LOCK TABLES `system_info` WRITE;
/*!40000 ALTER TABLE `system_info` DISABLE KEYS */;
INSERT INTO `system_info` VALUES (1,'Informasi Sisa Shah Alam','ISISA','1.0.0','Majlis Bandaraya Shah Alam',14,'sisapepejal@mbsa.gov.my',NULL,NULL,NULL,'© 2026 Majlis Bandaraya Shah Alam. Hak cipta terpelihara.','2026-12-10 00:39:07',NULL,'2026-12-21 02:18:22',NULL);
/*!40000 ALTER TABLE `system_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'010305100717','SUPERADMIN ISISA','2001-01-01',25,1,5,15,NULL,NULL,NULL,'Pentadbir Sistem','0355196402',NULL,'sisapepejal@mbsa.gov.my','$2y$10$D9Yb1dJ05naDgW65UbM2JutYI75N0pCxYQxtFBCzmszHPUEutHBI.','2026-11-20 10:11:45',1,'2026-12-14 08:32:57',NULL,1),(2,'850516105825','TS.NAJHAN PATA BIN SAIRI','1985-05-16',41,1,5,15,8,NULL,NULL,'Pegawai Teknologi Maklumat FA10','0194506709',NULL,'najhan@mbsa.gov.my','$2y$10$diL7sIusGWtDczQDhNCSm.3SQdRMG9c/lWdQ/ERwOV5hR3j7bXNE.','2026-12-14 08:33:51',1,'2026-12-17 06:35:20',3,1),(3,'010605100717','AHMAD AIMAN BIN ZULBAHARI','2001-06-05',25,1,5,15,8,NULL,NULL,'Penolong Pegawai Teknologi Maklumat FA5','0193608709','1615','aiman.zulbahari@mbsa.gov.my','$2y$10$bcpiOZxOXRo9sINoapcvxub1ySUYemvDKA6BwjVBOzyZ3eOTUUtsm','2026-12-14 08:40:18',1,'2026-12-14 09:09:05',3,1),(4,'010403100717','SITI NUR AZYAN BINTI AZHAR','2001-04-03',25,5,5,14,8,NULL,7,'Penolong Pegawai Kesihatan Persekitaran U5','0156708091',NULL,'azyanazhar@mbsa.gov.my','$2y$10$sEKsL/7vF3F9bSnsv81H/uWkyGskUUZPAX8QfCBWIQT6nYTP68YD6','2026-12-14 09:16:02',3,'2026-12-14 09:16:44',3,1),(5,'010706100718','NORLAILIN AIMI BINTI MOHAMED SHOIB','2001-07-06',25,6,2,14,NULL,NULL,6,'Timbalan Pengarah','0135608709',NULL,'norlailin@mbsa.gov.my','$2y$10$nUHdJxHFGDW5L8Da4/iSyePuIGhHa/ukgOEZStxX1FE.McKw0JatO','2026-12-14 09:17:43',3,'2026-12-14 09:23:40',3,1),(6,'010507100918','TESTING PEMBANTU TADBIR','2001-05-07',25,2,6,14,8,NULL,3,'Pembantu Tadbir N1','0145067089',NULL,'testingpembantutadbir@mbsa.gov.my','$2y$10$ybliEEEjBc4n64.r4lC31eVqJSpBA0ihscoGicpG7mWDhsAqdJxeK','2026-12-14 09:18:42',3,'2026-12-14 09:18:42',3,1);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'isisa_db'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-23 15:39:00
