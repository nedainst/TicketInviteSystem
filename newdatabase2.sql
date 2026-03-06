-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.0.30 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.1.0.6537
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for e_invite
DROP DATABASE IF EXISTS `e_invite`;
CREATE DATABASE IF NOT EXISTS `e_invite` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `e_invite`;

-- Dumping structure for table e_invite.absensi
DROP TABLE IF EXISTS `absensi`;
CREATE TABLE IF NOT EXISTS `absensi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `event_id` int NOT NULL,
  `siswa_id` int NOT NULL,
  `status_absensi` enum('hadir','tidak_hadir','sakit','izin','alpha') DEFAULT 'alpha',
  `keterangan` varchar(255) DEFAULT NULL,
  `jam_checkin` time DEFAULT NULL,
  `jam_checkout` time DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `diupdate_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_event_siswa` (`event_id`,`siswa_id`),
  KEY `idx_event_id` (`event_id`),
  KEY `idx_siswa_id` (`siswa_id`),
  KEY `idx_status_absensi` (`status_absensi`),
  CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `absensi_ibfk_2` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table e_invite.absensi: ~0 rows (approximately)

-- Dumping structure for table e_invite.attendance
DROP TABLE IF EXISTS `attendance`;
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invitation_id` int NOT NULL,
  `event_id` int NOT NULL,
  `scan_time` datetime NOT NULL,
  `source` enum('invitation','registration') NOT NULL DEFAULT 'invitation',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attendance` (`invitation_id`,`event_id`,`source`),
  KEY `idx_event_attendance` (`event_id`),
  KEY `idx_source` (`source`),
  KEY `idx_scan_time` (`scan_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table e_invite.attendance: ~0 rows (approximately)

-- Dumping structure for table e_invite.events
DROP TABLE IF EXISTS `events`;
CREATE TABLE IF NOT EXISTS `events` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_event` varchar(255) NOT NULL,
  `jenis_event` varchar(100) DEFAULT NULL,
  `penyelenggara` varchar(255) DEFAULT NULL,
  `deskripsi` longtext,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `waktu_mulai` time NOT NULL,
  `waktu_selesai` time DEFAULT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `peserta_diharapkan` int DEFAULT '0',
  `quota_peserta` int DEFAULT '0',
  `kontak_penyelenggara` varchar(100) DEFAULT NULL,
  `email_penyelenggara` varchar(100) DEFAULT NULL,
  `no_telepon_penyelenggara` varchar(15) DEFAULT NULL,
  `dibuat_oleh` varchar(100) DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `diupdate_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('aktif','nonaktif','selesai') DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_tanggal_mulai` (`tanggal_mulai`),
  KEY `idx_jenis_event` (`jenis_event`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table e_invite.events: ~2 rows (approximately)
INSERT INTO `events` (`id`, `nama_event`, `jenis_event`, `penyelenggara`, `deskripsi`, `tanggal_mulai`, `tanggal_selesai`, `waktu_mulai`, `waktu_selesai`, `lokasi`, `peserta_diharapkan`, `quota_peserta`, `kontak_penyelenggara`, `email_penyelenggara`, `no_telepon_penyelenggara`, `dibuat_oleh`, `dibuat_pada`, `diupdate_pada`, `status`) VALUES
	(1, 'Upacara Hari Kemerdekaan', 'Upacara', 'Sekolah', 'Upacara bendera memperingati hari kemerdekaan Indonesia', '2026-08-17', NULL, '07:00:00', NULL, 'Lapangan Sekolah', 0, 500, NULL, NULL, NULL, NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(2, 'Workshop Teknologi', 'Workshop', 'IT Department', 'Workshop pengembangan web dan mobile', '2026-02-10', NULL, '09:00:00', NULL, 'Aula Sekolah', 0, 100, NULL, NULL, NULL, NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif');

-- Dumping structure for table e_invite.guests
DROP TABLE IF EXISTS `guests`;
CREATE TABLE IF NOT EXISTS `guests` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invitation_id` varchar(50) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `status` enum('hadir','tidak_hadir','konfirmasi_nanti') DEFAULT 'konfirmasi_nanti',
  `jumlah_tamu` int DEFAULT '1',
  `pesan` longtext,
  `tanggal_rsvp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `invitation_id` (`invitation_id`),
  CONSTRAINT `guests_ibfk_1` FOREIGN KEY (`invitation_id`) REFERENCES `invitations` (`invitation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table e_invite.guests: ~0 rows (approximately)

-- Dumping structure for table e_invite.invitations
DROP TABLE IF EXISTS `invitations`;
CREATE TABLE IF NOT EXISTS `invitations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invitation_id` varchar(50) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `deskripsi` longtext,
  `tanggal_acara` date NOT NULL,
  `waktu_acara` time NOT NULL,
  `lokasi` varchar(255) NOT NULL,
  `pembuat` varchar(100) NOT NULL,
  `email_pembuat` varchar(100) NOT NULL,
  `warna_tema` varchar(50) DEFAULT 'blue',
  `tamu_maksimal` int DEFAULT '0',
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `tanggal_dibuat` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invitation_id` (`invitation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table e_invite.invitations: ~2 rows (approximately)
INSERT INTO `invitations` (`id`, `invitation_id`, `judul`, `deskripsi`, `tanggal_acara`, `waktu_acara`, `lokasi`, `pembuat`, `email_pembuat`, `warna_tema`, `tamu_maksimal`, `status`, `tanggal_dibuat`) VALUES
	(1, 'INV-20260203104411-4612', 'test', 'test1', '2026-02-03', '10:50:00', 'test', 'wowok', 'wowk@gmail.com', 'blue', 100, 'aktif', '2026-02-03 03:44:11'),
	(2, 'INV-20260203110852-8111', 'test', 'test', '2026-02-03', '06:00:00', 'test', 'wowok', 'wowok@gamil.com', 'blue', 100, 'aktif', '2026-02-03 04:08:52');

-- Dumping structure for table e_invite.registrations
DROP TABLE IF EXISTS `registrations`;
CREATE TABLE IF NOT EXISTS `registrations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `event_id` int NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `registered_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `rejection_reason` text,
  `notes` text,
  `qr_code` varchar(255) DEFAULT NULL,
  `invitation_sent` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `event_id` (`event_id`),
  KEY `status` (`status`),
  KEY `email` (`email`),
  KEY `idx_reg_status_event` (`status`,`event_id`),
  KEY `idx_reg_email_event` (`email`,`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table e_invite.registrations: ~0 rows (approximately)

-- Dumping structure for table e_invite.siswa
DROP TABLE IF EXISTS `siswa`;
CREATE TABLE IF NOT EXISTS `siswa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nisn` varchar(20) NOT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `kelas` varchar(10) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_telepon` varchar(15) DEFAULT NULL,
  `alamat` longtext,
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `diupdate_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nisn` (`nisn`),
  KEY `idx_kelas` (`kelas`),
  KEY `idx_status` (`status`),
  KEY `idx_nisn` (`nisn`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table e_invite.siswa: ~5 rows (approximately)
INSERT INTO `siswa` (`id`, `nisn`, `nama_siswa`, `kelas`, `email`, `no_telepon`, `alamat`, `dibuat_pada`, `diupdate_pada`, `status`) VALUES
	(1, '001', 'Budi Santoso', '10-A', 'budi@example.com', '08123456789', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(2, '002', 'Siti Nurhaliza', '10-A', 'siti@example.com', '08123456790', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(3, '003', 'Ahmad Wijaya', '10-B', 'ahmad@example.com', '08123456791', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(4, '004', 'Rina Putri', '10-B', 'rina@example.com', '08123456792', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(5, '005', 'Doni Pratama', '10-C', 'doni@example.com', '08123456793', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif');

-- Dumping structure for table e_invite.users
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_telepon` varchar(15) DEFAULT NULL,
  `role` enum('admin','guru','operator') DEFAULT 'operator',
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `diupdate_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `idx_role` (`role`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Dumping data for table e_invite.users: ~1 rows (approximately)
INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `email`, `no_telepon`, `role`, `dibuat_pada`, `diupdate_pada`, `status`) VALUES
	(1, 'admin', '0192023a7bbd73250516f069df18b500', 'Administrator', 'admin@example.com', NULL, 'admin', '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
