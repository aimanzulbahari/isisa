-- ==========================================================================
-- Modul Operasi & Kontraktor (opk_*)  -  Pengurusan Sisa > Operasi-Kontraktor
-- Needs: ref_status and users (create them first).
--
-- Bahagian A: Laporan operasi kontraktor (trip kutipan, bukti, KPI kontrak)
--   opk_seksyen        Seksyen / kawasan Shah Alam (lokasi kutipan)
--   opk_kontraktor     Kontraktor / operator (dikongsi dengan Laporan Bulanan JKAKS)
--   opk_kenderaan      Kenderaan berdaftar setiap kontraktor
--   opk_laluan         Laluan kutipan
--   opk_fasiliti       Fasiliti penerima (tapak pelupusan, stesen pemindahan ...)
--   opk_laporan        Laporan Harian / Mingguan / Bulanan oleh kontraktor
--   opk_kutipan        Satu baris bagi setiap trip kutipan dalam laporan
--   opk_dokumen        Bukti bergambar, tiket timbang, dokumen sokongan
--
-- Bahagian B: Laporan Bulanan JKAKS (format laporan mesyuarat jawatankuasa)
--   opk_bln_prestasi, opk_bln_operasi, opk_bln_lampiran, opk_bln_notis_premis,
--   opk_bln_pelupusan, opk_bln_statistik, opk_bln_pengesahan
--
-- Jejak audit modul ini disimpan dalam jadual `audits` (fungsi audit()).
-- Selamat dijalankan semula (CREATE TABLE IF NOT EXISTS).
-- ==========================================================================

CREATE TABLE IF NOT EXISTS `opk_seksyen` (
  `seksyen_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_seksyen` VARCHAR(20) NOT NULL COMMENT 'Contoh: S13, U5',
  `nama_kawasan` VARCHAR(150) NOT NULL,
  `zon_pentadbiran` VARCHAR(30) NOT NULL COMMENT 'Zon pentadbiran MBSA (perlu disahkan JKAKS)',
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`seksyen_id`),
  UNIQUE INDEX `uq_opk_seksyen_kod` (`kod_seksyen`),
  CONSTRAINT `fk_opk_seksyen_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_kontraktor` (
  `kontraktor_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_kontraktor` VARCHAR(20) NOT NULL,
  `nama_kontraktor` VARCHAR(150) NOT NULL,
  `jenis` ENUM('Kontraktor','Operator MBSA') NOT NULL DEFAULT 'Kontraktor',
  `kategori` VARCHAR(40) NULL DEFAULT NULL COMMENT 'Kategori JKAKS: Jalan Persiaran, Gerai / Pasar, KDEB ...',
  `kod_zon` VARCHAR(30) NULL DEFAULT NULL,
  `no_kontrak` VARCHAR(50) NULL DEFAULT NULL,
  `jenis_perolehan` VARCHAR(20) NULL DEFAULT NULL COMMENT 'Tender / Sebut Harga / Lantikan Terus / Panel',
  `no_ssm` VARCHAR(30) NULL DEFAULT NULL,
  `skop_perkhidmatan` VARCHAR(150) NULL DEFAULT NULL,
  `zon_operasi` VARCHAR(60) NULL DEFAULT NULL,
  `seksyen_liputan` VARCHAR(200) NULL DEFAULT NULL,
  `tarikh_mula` DATE NULL DEFAULT NULL COMMENT 'Kontrak mula',
  `tarikh_tamat` DATE NULL DEFAULT NULL COMMENT 'Kontrak tamat',
  `pegawai_hubungan` VARCHAR(100) NULL DEFAULT NULL,
  `no_telefon` VARCHAR(20) NULL DEFAULT NULL,
  `emel` VARCHAR(150) NULL DEFAULT NULL,
  `sasaran_kpi` DECIMAL(5,2) NOT NULL DEFAULT 90.00 COMMENT 'Sasaran (%) setiap KPI kontrak',
  `users_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Akaun portal (peranan USERS) yang mewakili kontraktor ini',
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`kontraktor_id`),
  UNIQUE INDEX `uq_opk_kontraktor_kod` (`kod_kontraktor`),
  INDEX `idx_opk_kontraktor_kategori` (`kategori`),
  INDEX `idx_opk_kontraktor_users` (`users_id`),
  INDEX `idx_opk_kontraktor_status` (`ref_status_id`),
  CONSTRAINT `fk_opk_kontraktor_users` FOREIGN KEY (`users_id`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_kontraktor_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_opk_kontraktor_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_kontraktor_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_kenderaan` (
  `kenderaan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kontraktor_id` INT UNSIGNED NOT NULL,
  `no_plat` VARCHAR(20) NOT NULL,
  `jenis` ENUM('Kompaktor','Armroll','Lori Terbuka','Tipper','Lori Kecil') NOT NULL,
  `kapasiti_kg` DECIMAL(10,2) NOT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`kenderaan_id`),
  UNIQUE INDEX `uq_opk_kenderaan_plat` (`no_plat`),
  CONSTRAINT `fk_opk_kenderaan_kontraktor` FOREIGN KEY (`kontraktor_id`) REFERENCES `opk_kontraktor` (`kontraktor_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_opk_kenderaan_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_laluan` (
  `laluan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_laluan` VARCHAR(20) NOT NULL,
  `nama_laluan` VARCHAR(150) NOT NULL,
  `kontraktor_id` INT UNSIGNED NOT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL,
  `jenis_sisa` VARCHAR(40) NOT NULL,
  `kekerapan` VARCHAR(60) NULL DEFAULT NULL COMMENT 'Contoh: Isnin, Rabu, Jumaat',
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`laluan_id`),
  UNIQUE INDEX `uq_opk_laluan_kod` (`kod_laluan`),
  CONSTRAINT `fk_opk_laluan_kontraktor` FOREIGN KEY (`kontraktor_id`) REFERENCES `opk_kontraktor` (`kontraktor_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_opk_laluan_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `opk_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_laluan_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_fasiliti` (
  `fasiliti_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_fasiliti` VARCHAR(20) NOT NULL,
  `nama_fasiliti` VARCHAR(150) NOT NULL,
  `jenis` ENUM('Tapak Pelupusan','Stesen Pemindahan','Pusat Kitar Semula','Fasiliti Kompos') NOT NULL,
  `ref_status_id` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`fasiliti_id`),
  UNIQUE INDEX `uq_opk_fasiliti_kod` (`kod_fasiliti`),
  CONSTRAINT `fk_opk_fasiliti_status` FOREIGN KEY (`ref_status_id`) REFERENCES `ref_status` (`ref_status_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_laporan` (
  `laporan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_rujukan` VARCHAR(30) NULL DEFAULT NULL COMMENT 'Contoh: OPK-HRN-202611-00012',
  `jenis_laporan` ENUM('Harian','Mingguan','Bulanan') NOT NULL,
  `kontraktor_id` INT UNSIGNED NOT NULL,
  `tempoh_mula` DATE NOT NULL,
  `tempoh_tamat` DATE NOT NULL,
  `tarikh_akhir` DATE NOT NULL COMMENT 'Tarikh akhir penghantaran',
  `tarikh_dihantar` DATETIME NULL DEFAULT NULL COMMENT 'Hantaran pertama (KPI Ketepatan Masa)',
  `status` ENUM('Draf','Dihantar','Disemak','Disahkan','Perlu Pembetulan') NOT NULL DEFAULT 'Draf',
  `ringkasan` TEXT NULL DEFAULT NULL,
  `ulasan_semakan` VARCHAR(255) NULL DEFAULT NULL,
  `disemak_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `disemak_pada` DATETIME NULL DEFAULT NULL,
  `disahkan_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `disahkan_pada` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`laporan_id`),
  UNIQUE INDEX `uq_opk_laporan_rujukan` (`no_rujukan`),
  INDEX `idx_opk_laporan_tempoh` (`tempoh_mula`, `tempoh_tamat`),
  INDEX `idx_opk_laporan_status` (`status`),
  CONSTRAINT `fk_opk_laporan_kontraktor` FOREIGN KEY (`kontraktor_id`) REFERENCES `opk_kontraktor` (`kontraktor_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_opk_laporan_disemak` FOREIGN KEY (`disemak_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_laporan_disahkan` FOREIGN KEY (`disahkan_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_laporan_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_laporan_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_opk_laporan_tempoh` CHECK (`tempoh_tamat` >= `tempoh_mula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_kutipan` (
  `kutipan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `laporan_id` INT UNSIGNED NOT NULL,
  `tarikh` DATE NOT NULL,
  `masa_mula` TIME NULL DEFAULT NULL,
  `masa_tamat` TIME NULL DEFAULT NULL,
  `kenderaan_id` INT UNSIGNED NOT NULL,
  `laluan_id` INT UNSIGNED NULL DEFAULT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Lokasi kutipan',
  `jenis_sisa` VARCHAR(40) NOT NULL,
  `berat_kutipan_kg` DECIMAL(12,2) NOT NULL COMMENT 'Dilaporkan kontraktor',
  `fasiliti_id` INT UNSIGNED NULL DEFAULT NULL,
  `no_tiket_timbang` VARCHAR(40) NULL DEFAULT NULL,
  `berat_diterima_kg` DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'Mengikut tiket timbang fasiliti',
  `odometer_mula` INT UNSIGNED NULL DEFAULT NULL,
  `odometer_tamat` INT UNSIGNED NULL DEFAULT NULL,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`kutipan_id`),
  INDEX `idx_opk_kutipan_tarikh` (`tarikh`),
  INDEX `idx_opk_kutipan_tiket` (`no_tiket_timbang`),
  CONSTRAINT `fk_opk_kutipan_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `opk_laporan` (`laporan_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_opk_kutipan_kenderaan` FOREIGN KEY (`kenderaan_id`) REFERENCES `opk_kenderaan` (`kenderaan_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_opk_kutipan_laluan` FOREIGN KEY (`laluan_id`) REFERENCES `opk_laluan` (`laluan_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_kutipan_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `opk_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_kutipan_fasiliti` FOREIGN KEY (`fasiliti_id`) REFERENCES `opk_fasiliti` (`fasiliti_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_opk_kutipan_berat` CHECK (`berat_kutipan_kg` > 0 AND (`berat_diterima_kg` IS NULL OR `berat_diterima_kg` >= 0)),
  CONSTRAINT `chk_opk_kutipan_odometer` CHECK (`odometer_mula` IS NULL OR `odometer_tamat` IS NULL OR `odometer_tamat` >= `odometer_mula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_dokumen` (
  `dokumen_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `laporan_id` INT UNSIGNED NOT NULL,
  `jenis` ENUM('Bukti Bergambar','Tiket Timbang','Dokumen Sokongan') NOT NULL,
  `nama_asal` VARCHAR(200) NOT NULL,
  `nama_simpan` VARCHAR(150) NOT NULL COMMENT 'Laluan relatif dalam storage/uploads',
  `mime` VARCHAR(60) NOT NULL,
  `saiz_bait` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`dokumen_id`),
  INDEX `idx_opk_dokumen_laporan` (`laporan_id`),
  CONSTRAINT `fk_opk_dokumen_laporan` FOREIGN KEY (`laporan_id`) REFERENCES `opk_laporan` (`laporan_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_opk_dokumen_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Bahagian B: Laporan Bulanan JKAKS
-- --------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `opk_bln_prestasi` (
  `prestasi_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bulan` DATE NOT NULL COMMENT 'Hari pertama bulan laporan',
  `kategori` VARCHAR(40) NOT NULL COMMENT 'Contoh: KDEB (Sisa Domestik), Gerai / Pasar',
  `kontraktor_id` INT UNSIGNED NULL DEFAULT NULL,
  `nama_kontraktor` VARCHAR(150) NULL DEFAULT NULL COMMENT 'Seperti dilaporkan',
  `kod_zon` VARCHAR(40) NULL DEFAULT NULL,
  `jenis_tindakan` VARCHAR(100) NOT NULL COMMENT 'NTP, Notis Amaran, Notis Peringatan ...',
  `jenis_kesalahan` VARCHAR(150) NULL DEFAULT NULL,
  `bilangan` INT UNSIGNED NOT NULL DEFAULT 0,
  `potongan_rm` DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'Penolakan / potongan bayaran',
  `kumulatif_bil` INT UNSIGNED NULL DEFAULT NULL,
  `kumulatif_rm` DECIMAL(12,2) NULL DEFAULT NULL,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`prestasi_id`),
  INDEX `idx_opk_bln_prestasi_bulan` (`bulan`, `kategori`),
  CONSTRAINT `fk_opk_bln_prestasi_kontraktor` FOREIGN KEY (`kontraktor_id`) REFERENCES `opk_kontraktor` (`kontraktor_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_opk_bln_prestasi_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_bln_operasi` (
  `operasi_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tarikh` DATE NOT NULL,
  `jenis_operasi` VARCHAR(100) NOT NULL,
  `lokasi` VARCHAR(255) NOT NULL,
  `seksyen` VARCHAR(40) NULL DEFAULT NULL,
  `bil_notis` INT UNSIGNED NOT NULL DEFAULT 0,
  `bil_kompaun` INT UNSIGNED NOT NULL DEFAULT 0,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`operasi_id`),
  INDEX `idx_opk_bln_operasi_tarikh` (`tarikh`),
  INDEX `idx_opk_bln_operasi_jenis` (`jenis_operasi`),
  CONSTRAINT `fk_opk_bln_operasi_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_bln_lampiran` (
  `lampiran_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `operasi_id` INT UNSIGNED NOT NULL,
  `nama_asal` VARCHAR(200) NOT NULL,
  `nama_simpan` VARCHAR(150) NOT NULL COMMENT 'Laluan relatif dalam storage/uploads',
  `mime` VARCHAR(60) NOT NULL,
  `saiz_bait` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`lampiran_id`),
  CONSTRAINT `fk_opk_bln_lampiran_operasi` FOREIGN KEY (`operasi_id`) REFERENCES `opk_bln_operasi` (`operasi_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_opk_bln_lampiran_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_bln_notis_premis` (
  `notis_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tarikh` DATE NOT NULL,
  `lokasi` VARCHAR(255) NOT NULL,
  `seksyen` VARCHAR(40) NULL DEFAULT NULL,
  `jenis_premis` ENUM('Rumah Kosong','Lot Kosong') NOT NULL,
  `akta` VARCHAR(100) NOT NULL COMMENT 'Contoh: Seksyen 74 AKT 1976',
  `kesalahan` VARCHAR(255) NULL DEFAULT NULL,
  `tindakan` ENUM('Notis','Notis Amaran','Kompaun') NOT NULL,
  `no_rujukan` VARCHAR(40) NULL DEFAULT NULL,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`notis_id`),
  INDEX `idx_opk_bln_notis_tarikh` (`tarikh`),
  CONSTRAINT `fk_opk_bln_notis_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_bln_pelupusan` (
  `pelupusan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bulan` DATE NOT NULL,
  `kategori` VARCHAR(40) NOT NULL COMMENT 'Jenis kontraktor: Jalan Persiaran, Gerai / Pasar ...',
  `sub_kategori` VARCHAR(60) NULL DEFAULT NULL COMMENT 'Contoh: Pangsapuri Kos Rendah, Zon Penampan',
  `jenis_sisa` ENUM('Domestik','Pembersihan','Binaan','Industri') NOT NULL,
  `kontraktor_id` INT UNSIGNED NULL DEFAULT NULL,
  `nama_kontraktor` VARCHAR(150) NOT NULL,
  `kod_zon` VARCHAR(40) NULL DEFAULT NULL,
  `kawasan` VARCHAR(200) NULL DEFAULT NULL,
  `berat_tan` DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'Bulan semasa (kosong = tiada rekod)',
  `kumulatif_tan` DECIMAL(12,2) NULL DEFAULT NULL,
  `susunan` INT NOT NULL DEFAULT 0,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`pelupusan_id`),
  INDEX `idx_opk_bln_pelupusan_bulan` (`bulan`, `kategori`, `jenis_sisa`),
  CONSTRAINT `fk_opk_bln_pelupusan_kontraktor` FOREIGN KEY (`kontraktor_id`) REFERENCES `opk_kontraktor` (`kontraktor_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_bln_statistik` (
  `statistik_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bulan` DATE NOT NULL,
  `bahagian` VARCHAR(30) NOT NULL COMMENT 'Contoh: notis_akta, kosong_tindakan, logistik, hasil, pelupusan_ringkas',
  `kumpulan` VARCHAR(120) NULL DEFAULT NULL,
  `item` VARCHAR(200) NOT NULL,
  `nilai1` DECIMAL(14,2) NULL DEFAULT NULL,
  `kumulatif1` DECIMAL(14,2) NULL DEFAULT NULL,
  `nilai2` DECIMAL(14,2) NULL DEFAULT NULL,
  `kumulatif2` DECIMAL(14,2) NULL DEFAULT NULL,
  `susunan` INT NOT NULL DEFAULT 0,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (`statistik_id`),
  UNIQUE INDEX `uq_opk_bln_statistik` (`bulan`, `bahagian`, `kumpulan`, `item`),
  INDEX `idx_opk_bln_statistik_bahagian` (`bahagian`, `bulan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `opk_bln_pengesahan` (
  `pengesahan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bulan` DATE NOT NULL,
  `bahagian` VARCHAR(30) NOT NULL,
  `status` ENUM('Draf','Menunggu Pengesahan','Disahkan','Perlu Pembetulan') NOT NULL DEFAULT 'Draf',
  `ulasan` VARCHAR(255) NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`pengesahan_id`),
  UNIQUE INDEX `uq_opk_bln_pengesahan` (`bulan`, `bahagian`),
  CONSTRAINT `fk_opk_bln_pengesahan_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
