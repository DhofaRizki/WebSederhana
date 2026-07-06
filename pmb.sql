-- SQL Dump untuk Sistem Informasi Penerimaan Mahasiswa Baru (PMB)
-- Cocok untuk di-import langsung di phpMyAdmin / MySQL

CREATE DATABASE IF NOT EXISTS `db_pmb` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_pmb`;

-- --------------------------------------------------------
-- 1. STRUKTUR TABEL: admin_users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `dibuat_pada` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password untuk username 'admin' adalah 'admin123' (di-hash menggunakan bcrypt PHP)
INSERT INTO `admin_users` (`username`, `password`, `nama_lengkap`) 
VALUES ('admin', '$2y$10$Z1M3Y.J5r8LwYnF4E5M6peq7aC9H0I3yq8J9p2wK8fG9iV9c4fO7y', 'Administrator PMB')
ON DUPLICATE KEY UPDATE `username`=`username`;


-- --------------------------------------------------------
-- 2. STRUKTUR TABEL: pendaftar
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pendaftar` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_pendaftaran` VARCHAR(20) UNIQUE NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `nik` VARCHAR(16) NOT NULL,
  `tempat_lahir` VARCHAR(50) NOT NULL,
  `tanggal_lahir` DATE NOT NULL,
  `jenis_kelamin` ENUM('Laki-laki', 'Perempuan') NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(15) NOT NULL,
  `asal_sekolah` VARCHAR(100) NOT NULL,
  `jurusan_sekolah` VARCHAR(50) NOT NULL,
  `tahun_lulus` INT NOT NULL,
  `nilai_rata_rapor` DECIMAL(5,2) NOT NULL,
  `pilihan_prodi_1` VARCHAR(100) NOT NULL,
  `pilihan_prodi_2` VARCHAR(100) NOT NULL,
  `status_seleksi` ENUM('PENDING', 'DITERIMA', 'DITOLAK') DEFAULT 'PENDING',
  `catatan_admin` TEXT DEFAULT NULL,
  `dibuat_pada` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 3. DATA SIMULASI (MOCK DATA) UNTUK DEMO APLIKASI
-- --------------------------------------------------------
INSERT INTO `pendaftar` 
(`nomor_pendaftaran`, `nama`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `email`, `no_hp`, `asal_sekolah`, `jurusan_sekolah`, `tahun_lulus`, `nilai_rata_rapor`, `pilihan_prodi_1`, `pilihan_prodi_2`, `status_seleksi`, `catatan_admin`) 
VALUES
('PMB-2026-0001', 'Budi Santoso', '3201011212990001', 'Jakarta', '2008-05-12', 'Laki-laki', 'budi.santoso@gmail.com', '081234567890', 'SMAN 1 Jakarta', 'IPA', 2026, 85.50, 'Teknik Informatika', 'Sistem Informasi', 'DITERIMA', 'Nilai akademik memenuhi syarat program studi pilihan 1.'),
('PMB-2026-0002', 'Siti Rahmawati', '3201015208000002', 'Bandung', '2008-08-24', 'Perempuan', 'siti.rahma@yahoo.com', '082134567891', 'SMKN 2 Bandung', 'RPL (Rekayasa Perangkat Lunak)', 2026, 89.20, 'Teknik Informatika', 'Teknik Komputer', 'DITERIMA', 'Portofolio coding sangat baik dan nilai rapor tinggi.'),
('PMB-2026-0003', 'Andi Wijaya', '3201011504990003', 'Surabaya', '2007-04-15', 'Laki-laki', 'andi.wijaya@outlook.com', '085734567892', 'SMA Kristen Surabaya', 'IPS', 2025, 74.30, 'Manajemen Sistem Informasi', 'Akuntansi', 'DITOLAK', 'Nilai rata-rata rapor di bawah batas minimum prodi Manajemen Sistem Informasi (minimum 75.00).'),
('PMB-2026-0004', 'Rina Mariana', '3201014101000004', 'Yogyakarta', '2008-01-01', 'Perempuan', 'rina.mariana@gmail.com', '089834567893', 'MAN 1 Yogyakarta', 'IPA', 2026, 81.10, 'Sistem Informasi', 'Teknik Informatika', 'PENDING', NULL),
('PMB-2026-0005', 'Fajar Pratama', '3201011910990005', 'Medan', '2007-10-19', 'Laki-laki', 'fajar.pratama@gmail.com', '081334567894', 'SMAN 3 Medan', 'IPA', 2026, 78.90, 'Teknik Komputer', 'Teknik Informatika', 'PENDING', NULL),
('PMB-2026-0006', 'Dewi Lestari', '3201016511990006', 'Semarang', '2007-11-25', 'Perempuan', 'dewi.lestari@gmail.com', '081934567895', 'SMAN 1 Semarang', 'IPS', 2026, 83.40, 'Sistem Informasi', 'Manajemen Sistem Informasi', 'PENDING', NULL),
('PMB-2026-0007', 'Rian Hidayat', '3201010707990007', 'Makassar', '2008-07-07', 'Laki-laki', 'rian.hidayat@yahoo.com', '085234567896', 'SMKN 1 Makassar', 'TKJ (Teknik Komputer Jaringan)', 2026, 76.50, 'Teknik Komputer', 'Sistem Informasi', 'PENDING', NULL)
ON DUPLICATE KEY UPDATE `nomor_pendaftaran`=`nomor_pendaftaran`;
