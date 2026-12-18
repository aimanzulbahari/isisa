-- =====================================================================
-- Pengurusan Sisa > Kitar Semula (MyModules/Waste-Management/Recycling)
-- Jadual modul Kitar Semula. Semua jadual bermula dengan ks_.
-- Jalankan selepas users. Selamat dijalankan semula (IF NOT EXISTS / INSERT IGNORE).
--
-- Aliran (maklum balas JKAKS): pengusaha MENGHANTAR data penerimaan bahan kitar semula
-- di pusat pengumpulan, kemudian jualan (output) kepada MBSA; JKAKS mengesahkan.
-- Status rekod: Draf -> Dihantar -> Disahkan / Perlu Pembetulan.
-- =====================================================================
SET NAMES utf8mb4;

-- Seksyen dan zon pentadbiran Shah Alam (untuk pusat, pengusaha dan kutipan)
CREATE TABLE IF NOT EXISTS `ks_seksyen` (
  `seksyen_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_seksyen` VARCHAR(20) NOT NULL,
  `nama_kawasan` VARCHAR(150) NOT NULL,
  `zon_pentadbiran` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`seksyen_id`),
  UNIQUE INDEX `uq_ks_seksyen_kod` (`kod_seksyen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pusat pengumpulan kitar semula (PKS)
CREATE TABLE IF NOT EXISTS `ks_pusat` (
  `pusat_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_pusat` VARCHAR(20) NOT NULL,
  `nama_pusat` VARCHAR(150) NOT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL,
  `alamat` VARCHAR(255) NULL DEFAULT NULL,
  `no_telefon` VARCHAR(20) NULL DEFAULT NULL,
  `kapasiti_tan` DECIMAL(10,2) NULL DEFAULT NULL,
  `status_operasi` ENUM('Beroperasi','Ditutup Sementara','Tidak Aktif') NOT NULL DEFAULT 'Beroperasi',
  PRIMARY KEY (`pusat_id`),
  UNIQUE INDEX `uq_ks_pusat_kod` (`kod_pusat`),
  CONSTRAINT `fk_ks_pusat_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `ks_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jenis bahan kitar semula; faktor_co2 = kg CO2e dielakkan bagi setiap kg dikitar semula
CREATE TABLE IF NOT EXISTS `ks_jenis_bahan` (
  `bahan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_bahan` VARCHAR(10) NOT NULL,
  `nama_bahan` VARCHAR(80) NOT NULL,
  `faktor_co2` DECIMAL(6,3) NOT NULL DEFAULT 0.000,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`bahan_id`),
  UNIQUE INDEX `uq_ks_bahan_kod` (`kod_bahan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pengusaha kitar semula (syarikat / persatuan / program yang menghantar data)
CREATE TABLE IF NOT EXISTS `ks_pengusaha` (
  `pengusaha_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kod_pengusaha` VARCHAR(20) NOT NULL,
  `nama_pengusaha` VARCHAR(150) NOT NULL,
  `no_pendaftaran` VARCHAR(50) NULL DEFAULT NULL,
  `pegawai_hubungan` VARCHAR(100) NULL DEFAULT NULL,
  `no_telefon` VARCHAR(20) NULL DEFAULT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`pengusaha_id`),
  UNIQUE INDEX `uq_ks_pengusaha_kod` (`kod_pengusaha`),
  CONSTRAINT `fk_ks_pengusaha_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `ks_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Akaun pengguna ISISA yang mewakili pengusaha (biasanya peranan USERS, jenis Kontraktor).
-- Pengguna yang ada di sini hanya melihat dan menghantar rekod pengusahanya sendiri.
CREATE TABLE IF NOT EXISTS `ks_pengguna_pengusaha` (
  `users_id` INT UNSIGNED NOT NULL,
  `pengusaha_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`users_id`),
  INDEX `idx_ks_pp_pengusaha` (`pengusaha_id`),
  CONSTRAINT `fk_ks_pp_user` FOREIGN KEY (`users_id`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ks_pp_pengusaha` FOREIGN KEY (`pengusaha_id`) REFERENCES `ks_pengusaha` (`pengusaha_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ks_pp_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Penerimaan bahan di pusat pengumpulan (satu rekod bagi satu tempoh data)
CREATE TABLE IF NOT EXISTS `ks_penerimaan` (
  `penerimaan_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_rujukan` VARCHAR(30) NULL DEFAULT NULL,
  `tarikh` DATE NOT NULL COMMENT 'Tempoh data: dari',
  `tempoh_tamat` DATE NULL DEFAULT NULL COMMENT 'Tempoh data: hingga (kosong = satu hari)',
  `pusat_id` INT UNSIGNED NOT NULL,
  `pengusaha_id` INT UNSIGNED NOT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Kawasan asal bahan',
  `kategori_kutipan` VARCHAR(40) NULL DEFAULT NULL,
  `no_kenderaan` VARCHAR(20) NULL DEFAULT NULL,
  `no_tiket_timbang` VARCHAR(40) NULL DEFAULT NULL,
  `no_rumah` VARCHAR(150) NULL DEFAULT NULL,
  `jenis_data` ENUM('Sebenar','Anggaran') NOT NULL DEFAULT 'Sebenar',
  `status` ENUM('Draf','Dihantar','Disahkan','Perlu Pembetulan') NOT NULL DEFAULT 'Draf',
  `tarikh_dihantar` DATETIME NULL DEFAULT NULL COMMENT 'Kali pertama dihantar (untuk status Lewat)',
  `catatan` TEXT NULL DEFAULT NULL,
  `ulasan_semakan` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Sebab dikembalikan untuk pembetulan',
  `disahkan_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `disahkan_pada` DATETIME NULL DEFAULT NULL,
  `dicipta_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dicipta_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dikemaskini_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dikemaskini_pada` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`penerimaan_id`),
  UNIQUE INDEX `uq_ks_penerimaan_ruj` (`no_rujukan`),
  INDEX `idx_ks_penerimaan_tarikh` (`tarikh`),
  INDEX `idx_ks_penerimaan_status` (`status`),
  CONSTRAINT `fk_ks_penerimaan_pusat` FOREIGN KEY (`pusat_id`) REFERENCES `ks_pusat` (`pusat_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_penerimaan_pengusaha` FOREIGN KEY (`pengusaha_id`) REFERENCES `ks_pengusaha` (`pengusaha_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_penerimaan_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `ks_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_penerimaan_sah` FOREIGN KEY (`disahkan_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_penerimaan_cipta` FOREIGN KEY (`dicipta_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_penerimaan_kemaskini` FOREIGN KEY (`dikemaskini_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Berat setiap bahan dalam satu penerimaan
CREATE TABLE IF NOT EXISTS `ks_penerimaan_item` (
  `item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `penerimaan_id` INT UNSIGNED NOT NULL,
  `bahan_id` INT UNSIGNED NOT NULL,
  `berat_diterima_kg` DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`item_id`),
  INDEX `idx_ks_item_penerimaan` (`penerimaan_id`),
  CONSTRAINT `fk_ks_item_penerimaan` FOREIGN KEY (`penerimaan_id`) REFERENCES `ks_penerimaan` (`penerimaan_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ks_item_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `ks_jenis_bahan` (`bahan_id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lampiran penerimaan (resit / tiket timbang / laporan asal). Fail dalam storage/uploads/kitar-semula/
CREATE TABLE IF NOT EXISTS `ks_dokumen` (
  `dokumen_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `penerimaan_id` INT UNSIGNED NOT NULL,
  `jenis` VARCHAR(30) NOT NULL,
  `nama_asal` VARCHAR(200) NOT NULL,
  `nama_simpan` VARCHAR(80) NOT NULL,
  `mime` VARCHAR(60) NOT NULL,
  `saiz_bait` INT UNSIGNED NOT NULL,
  `dimuat_naik_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dimuat_naik_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`dokumen_id`),
  INDEX `idx_ks_dokumen_penerimaan` (`penerimaan_id`),
  CONSTRAINT `fk_ks_dokumen_penerimaan` FOREIGN KEY (`penerimaan_id`) REFERENCES `ks_penerimaan` (`penerimaan_id`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_ks_dokumen_user` FOREIGN KEY (`dimuat_naik_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Output & jualan: bahan yang dijual kepada MBSA (satu bil bagi satu pusat + bahan)
CREATE TABLE IF NOT EXISTS `ks_output` (
  `output_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_rujukan` VARCHAR(30) NULL DEFAULT NULL,
  `tarikh` DATE NOT NULL,
  `pusat_id` INT UNSIGNED NOT NULL,
  `pengusaha_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'Pengusaha yang menghantar (kosong = dimasukkan oleh JKAKS)',
  `bahan_id` INT UNSIGNED NOT NULL,
  `berat_kg` DECIMAL(12,2) NOT NULL,
  `jumlah_rm` DECIMAL(12,2) NULL DEFAULT NULL,
  `no_dokumen` VARCHAR(50) NULL DEFAULT NULL COMMENT 'No. bil / invois',
  `jenis_data` ENUM('Sebenar','Anggaran') NOT NULL DEFAULT 'Sebenar',
  `status` ENUM('Draf','Dihantar','Disahkan','Perlu Pembetulan') NOT NULL DEFAULT 'Draf',
  `tarikh_dihantar` DATETIME NULL DEFAULT NULL,
  `catatan` TEXT NULL DEFAULT NULL,
  `ulasan_semakan` VARCHAR(255) NULL DEFAULT NULL,
  `disahkan_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `disahkan_pada` DATETIME NULL DEFAULT NULL,
  `dicipta_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dicipta_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dikemaskini_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dikemaskini_pada` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`output_id`),
  UNIQUE INDEX `uq_ks_output_ruj` (`no_rujukan`),
  INDEX `idx_ks_output_tarikh` (`tarikh`),
  CONSTRAINT `fk_ks_output_pusat` FOREIGN KEY (`pusat_id`) REFERENCES `ks_pusat` (`pusat_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_output_pengusaha` FOREIGN KEY (`pengusaha_id`) REFERENCES `ks_pengusaha` (`pengusaha_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_output_bahan` FOREIGN KEY (`bahan_id`) REFERENCES `ks_jenis_bahan` (`bahan_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_ks_output_sah` FOREIGN KEY (`disahkan_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_output_cipta` FOREIGN KEY (`dicipta_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_output_kemaskini` FOREIGN KEY (`dikemaskini_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kompaun yang dikeluarkan oleh JKAKS
CREATE TABLE IF NOT EXISTS `ks_kompaun` (
  `kompaun_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_kompaun` VARCHAR(30) NOT NULL,
  `tarikh_kesalahan` DATE NOT NULL,
  `pengusaha_id` INT UNSIGNED NULL DEFAULT NULL,
  `nama_pesalah` VARCHAR(150) NOT NULL,
  `no_pendaftaran` VARCHAR(40) NULL DEFAULT NULL,
  `lokasi` VARCHAR(200) NULL DEFAULT NULL,
  `seksyen_id` INT UNSIGNED NULL DEFAULT NULL,
  `kesalahan` VARCHAR(80) NOT NULL,
  `butiran` TEXT NULL DEFAULT NULL,
  `amaun_rm` DECIMAL(10,2) NOT NULL,
  `tarikh_akhir_bayar` DATE NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'Belum dibayar',
  `tarikh_bayar` DATE NULL DEFAULT NULL,
  `amaun_dibayar` DECIMAL(10,2) NULL DEFAULT NULL,
  `no_resit` VARCHAR(40) NULL DEFAULT NULL,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `dikeluarkan_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dicipta_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dikemaskini_pada` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`kompaun_id`),
  UNIQUE INDEX `uq_ks_kompaun_no` (`no_kompaun`),
  CONSTRAINT `fk_ks_kompaun_pengusaha` FOREIGN KEY (`pengusaha_id`) REFERENCES `ks_pengusaha` (`pengusaha_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_kompaun_seksyen` FOREIGN KEY (`seksyen_id`) REFERENCES `ks_seksyen` (`seksyen_id`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_ks_kompaun_user` FOREIGN KEY (`dikeluarkan_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lokasi kitar semula untuk peta (daripada "Shah Alam Recycling Map")
CREATE TABLE IF NOT EXISTS `ks_lokasi` (
  `lokasi_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(150) NOT NULL,
  `kategori` VARCHAR(80) NOT NULL,
  `alamat` VARCHAR(255) NULL DEFAULT NULL,
  `keterangan` TEXT NULL DEFAULT NULL,
  `lat` DECIMAL(10,7) NOT NULL,
  `lng` DECIMAL(10,7) NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `dicipta_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lokasi_id`),
  INDEX `idx_ks_lokasi_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jumlah sisa pepejal ke tapak pelupusan sebulan (untuk Kadar Kitar Semula, KKS %)
CREATE TABLE IF NOT EXISTS `ks_sisa_bulanan` (
  `bulan` CHAR(7) NOT NULL COMMENT 'YYYY-MM',
  `sisa_tan` DECIMAL(12,2) NOT NULL,
  `sumber` VARCHAR(150) NULL DEFAULT NULL,
  `dikemaskini_oleh` INT UNSIGNED NULL DEFAULT NULL,
  `dikemaskini_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`bulan`),
  CONSTRAINT `fk_ks_sisa_user` FOREIGN KEY (`dikemaskini_oleh`) REFERENCES `users` (`users_id`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
