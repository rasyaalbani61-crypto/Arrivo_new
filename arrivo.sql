-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 14, 2026 at 09:20 AM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `arrivo`
--

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `otp_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `otp_hash`, `expires_at`, `attempts`, `created_at`) VALUES
(28, '25051204011@mhs.unesa.ac.id', '$2y$10$rQKRWBf3X.BIL.ISmCz7feqWtU1ErG/pNrlO8ZdGMAcYMIX.CrI1u', '2026-12-13 22:48:15', 0, '2026-12-13 22:43:15');

-- --------------------------------------------------------

--
-- Table structure for table `pemesanan`
--

DROP TABLE IF EXISTS `pemesanan`;
CREATE TABLE IF NOT EXISTS `pemesanan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `kode` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `asal` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tujuan` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jumlah_penumpang` tinyint NOT NULL DEFAULT '1',
  `tanggal_berangkat` date NOT NULL,
  `total` int NOT NULL DEFAULT '0',
  `status` enum('menunggu','berhasil','dibatalkan','kedaluwarsa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nama_pemesan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penumpang` text COLLATE utf8mb4_unicode_ci,
  `snap_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metode` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibayar_pada` datetime DEFAULT NULL,
  `percobaan` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode` (`kode`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pemesanan`
--

INSERT INTO `pemesanan` (`id`, `user_id`, `kode`, `asal`, `tujuan`, `kelas`, `jumlah_penumpang`, `tanggal_berangkat`, `total`, `status`, `dibuat_pada`, `nama_pemesan`, `no_hp`, `email`, `penumpang`, `snap_token`, `metode`, `dibayar_pada`, `percobaan`) VALUES
(24, 5, 'ARVB06C9', 'Jakarta Gambir', 'Cirebon', 'Ekonomi', 3, '2026-12-08', 297000, 'berhasil', '2026-12-07 16:13:13', 'pi', '081111111111', 'pi@gmail.com', '[{\"nama\":\"pi\",\"nik\":\"1234567891011121\"},{\"nama\":\"pi\",\"nik\":\"1234567891011123\"},{\"nama\":\"piii\",\"nik\":\"1234567891011999\"}]', NULL, NULL, NULL, 0),
(25, 15, 'ARV53B15', 'Surabaya Gubeng', 'Malang', 'Bisnis', 1, '2026-12-24', 59000, 'dibatalkan', '2026-12-14 15:24:13', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', NULL, NULL, NULL, 0),
(26, 15, 'ARV865CF', 'Surabaya Pasar Turi', 'Banyuwangi Baru', 'Eksekutif', 1, '2027-01-02', 180000, 'dibatalkan', '2026-12-14 15:30:10', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '7f5233c4-6831-4ca2-8b47-bf13ef043717', NULL, NULL, 0),
(27, 15, 'ARVBE554', 'Surabaya Gubeng', 'Surabaya Pasar Turi', 'Ekonomi', 1, '2026-12-24', 50000, 'dibatalkan', '2026-12-14 15:37:45', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', 'aa34123d-091d-4adb-94db-c3594d39553a', NULL, NULL, 0),
(28, 15, 'ARVA80B5', 'Madiun', 'Surabaya Gubeng', 'Ekonomi', 1, '2027-01-09', 50000, 'dibatalkan', '2026-12-14 15:45:38', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', 'aa1471d0-86d2-4ad4-ae7c-0a4f4a813d3b', NULL, NULL, 2),
(29, 15, 'ARV1D56F', 'Jakarta Gambir', 'Cirebon', 'Bisnis', 1, '2026-12-17', 143000, 'dibatalkan', '2026-12-14 15:53:25', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '36f5a1c7-254c-4484-b001-f2188aa086b0', NULL, NULL, 2),
(30, 15, 'ARV8881E', 'Malang', 'Madiun', 'Ekonomi', 1, '2026-12-17', 86000, 'dibatalkan', '2026-12-14 16:00:40', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '3d767b09-5969-4a9f-8505-3dfb871e1157', NULL, NULL, 0),
(31, 15, 'ARV2722A', 'Malang', 'Surabaya Gubeng', 'Ekonomi', 1, '2026-12-31', 50000, 'berhasil', '2026-12-14 16:06:36', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '26de3410-d701-4974-8a51-edf9f1320e62', 'dana', '2026-12-14 16:14:36', 0);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `no_hp`, `password`, `created_at`) VALUES
(4, 'bahrul', '25051204011@mhs.unesa.ac.id', '085331377677', '101010', '2026-12-03 07:37:21'),
(18, 'tinoo', 'tinoo@gmail.com', '08123456789', '121212', '2026-12-13 16:58:28'),
(19, 'bebaswes', 'martinoahmad010@gmail.com', '081234567890', 'sandi123', '2026-12-13 17:10:42'),
(17, 'tino', 'tino@gmail.com', '08123456789', 'tinooo', '2026-12-13 16:52:20'),
(15, 'Albani Rasya Surya Saputra', 'rasyaalbani61@gmail.com', '085331377677', '555555', '2026-12-13 16:34:37');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
