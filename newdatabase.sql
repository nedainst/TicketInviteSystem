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

-- Dumping data for table e_invite.absensi: ~0 rows (approximately)

-- Dumping data for table e_invite.attendance: ~0 rows (approximately)

-- Dumping data for table e_invite.events: ~2 rows (approximately)
INSERT INTO `events` (`id`, `nama_event`, `jenis_event`, `penyelenggara`, `deskripsi`, `tanggal_mulai`, `tanggal_selesai`, `waktu_mulai`, `waktu_selesai`, `lokasi`, `peserta_diharapkan`, `quota_peserta`, `kontak_penyelenggara`, `email_penyelenggara`, `no_telepon_penyelenggara`, `dibuat_oleh`, `dibuat_pada`, `diupdate_pada`, `status`) VALUES
	(1, 'Upacara Hari Kemerdekaan', 'Upacara', 'Sekolah', 'Upacara bendera memperingati hari kemerdekaan Indonesia', '2026-08-17', NULL, '07:00:00', NULL, 'Lapangan Sekolah', 0, 500, NULL, NULL, NULL, NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(2, 'Workshop Teknologi', 'Workshop', 'IT Department', 'Workshop pengembangan web dan mobile', '2026-02-10', NULL, '09:00:00', NULL, 'Aula Sekolah', 0, 100, NULL, NULL, NULL, NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif');

-- Dumping data for table e_invite.guests: ~0 rows (approximately)

-- Dumping data for table e_invite.invitations: ~2 rows (approximately)
INSERT INTO `invitations` (`id`, `invitation_id`, `judul`, `deskripsi`, `tanggal_acara`, `waktu_acara`, `lokasi`, `pembuat`, `email_pembuat`, `warna_tema`, `tamu_maksimal`, `status`, `tanggal_dibuat`) VALUES
	(1, 'INV-20260203104411-4612', 'test', 'test1', '2026-02-03', '10:50:00', 'test', 'wowok', 'wowk@gmail.com', 'blue', 100, 'aktif', '2026-02-03 03:44:11'),
	(2, 'INV-20260203110852-8111', 'test', 'test', '2026-02-03', '06:00:00', 'test', 'wowok', 'wowok@gamil.com', 'blue', 100, 'aktif', '2026-02-03 04:08:52');

-- Dumping data for table e_invite.registrations: ~0 rows (approximately)

-- Dumping data for table e_invite.siswa: ~5 rows (approximately)
INSERT INTO `siswa` (`id`, `nisn`, `nama_siswa`, `kelas`, `email`, `no_telepon`, `alamat`, `dibuat_pada`, `diupdate_pada`, `status`) VALUES
	(1, '001', 'Budi Santoso', '10-A', 'budi@example.com', '08123456789', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(2, '002', 'Siti Nurhaliza', '10-A', 'siti@example.com', '08123456790', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(3, '003', 'Ahmad Wijaya', '10-B', 'ahmad@example.com', '08123456791', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(4, '004', 'Rina Putri', '10-B', 'rina@example.com', '08123456792', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif'),
	(5, '005', 'Doni Pratama', '10-C', 'doni@example.com', '08123456793', NULL, '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif');

-- Dumping data for table e_invite.users: ~0 rows (approximately)
INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `email`, `no_telepon`, `role`, `dibuat_pada`, `diupdate_pada`, `status`) VALUES
	(1, 'admin', '0192023a7bbd73250516f069df18b500', 'Administrator', 'admin@example.com', NULL, 'admin', '2026-02-03 01:22:52', '2026-02-03 01:22:52', 'aktif');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
