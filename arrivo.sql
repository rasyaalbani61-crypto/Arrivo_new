-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 16, 2026 at 08:43 AM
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
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
CREATE TABLE IF NOT EXISTS `admin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gagal` tinyint NOT NULL DEFAULT '0',
  `terkunci_sampai` datetime DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `nama`, `email`, `password`, `gagal`, `terkunci_sampai`, `dibuat_pada`) VALUES
(1, 'Admin Arrivo', 'admin@gmail.com', '$2y$10$GqP8m98awygtA.FsCgWsLeyk1kBcSL0LEAncaP53mGo31kb1XzdR.', 0, NULL, '2026-12-15 18:09:19');

-- --------------------------------------------------------

--
-- Table structure for table `klaim_promo`
--

DROP TABLE IF EXISTS `klaim_promo`;
CREATE TABLE IF NOT EXISTS `klaim_promo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `promo` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_promo` (`user_id`,`promo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=MyISAM AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `otp_hash`, `expires_at`, `attempts`, `created_at`) VALUES
(28, '25051204011@mhs.unesa.ac.id', '$2y$10$rQKRWBf3X.BIL.ISmCz7feqWtU1ErG/pNrlO8ZdGMAcYMIX.CrI1u', '2026-12-13 22:48:15', 0, '2026-12-13 22:43:15'),
(33, '23081494111@mhs.unesa.ac.id', '$2y$10$UMBXbknfQIvxTLVwmhgaQOrEkFjUhBpEn46EIVqz5KkAfCA5wTybW', '2026-12-14 17:05:23', 0, '2026-12-14 17:00:23'),
(34, 'muhammadkhoiruddin.2311@mhs.unesa.ac.id', '$2y$10$oMn2zUYR1EhzFtIhh.PoE.GMhPC4hHEe2O5Ux9VsWdKwozfYypONG', '2026-12-14 17:07:20', 0, '2026-12-14 17:02:20');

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
  `status_perjalanan` enum('belum_naik','dalam_perjalanan','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum_naik',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nama_pemesan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penumpang` text COLLATE utf8mb4_unicode_ci,
  `snap_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metode` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibayar_pada` datetime DEFAULT NULL,
  `percobaan` tinyint NOT NULL DEFAULT '0',
  `diverifikasi_pada` datetime DEFAULT NULL,
  `selesai_pada` datetime DEFAULT NULL,
  `status_acc` enum('menunggu','acc','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `acc_pada` datetime DEFAULT NULL,
  `acc_oleh` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode` (`kode`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pemesanan`
--

INSERT INTO `pemesanan` (`id`, `user_id`, `kode`, `asal`, `tujuan`, `kelas`, `jumlah_penumpang`, `tanggal_berangkat`, `total`, `status`, `status_perjalanan`, `dibuat_pada`, `nama_pemesan`, `no_hp`, `email`, `penumpang`, `snap_token`, `metode`, `dibayar_pada`, `percobaan`, `diverifikasi_pada`, `selesai_pada`, `status_acc`, `acc_pada`, `acc_oleh`) VALUES
(24, 5, 'ARVB06C9', 'Jakarta Gambir', 'Cirebon', 'Ekonomi', 3, '2026-12-08', 297000, 'dibatalkan', 'belum_naik', '2026-12-07 16:13:13', 'pi', '081111111111', 'pi@gmail.com', '[{\"nama\":\"pi\",\"nik\":\"1234567891011121\"},{\"nama\":\"pi\",\"nik\":\"1234567891011123\"},{\"nama\":\"piii\",\"nik\":\"1234567891011999\"}]', NULL, NULL, NULL, 0, NULL, NULL, 'ditolak', '2026-12-15 22:27:50', 'Admin Arrivo'),
(25, 15, 'ARV53B15', 'Surabaya Gubeng', 'Malang', 'Bisnis', 1, '2026-12-24', 59000, 'dibatalkan', 'belum_naik', '2026-12-14 15:24:13', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', NULL, NULL, NULL, 0, NULL, NULL, 'menunggu', NULL, NULL),
(26, 15, 'ARV865CF', 'Surabaya Pasar Turi', 'Banyuwangi Baru', 'Eksekutif', 1, '2027-01-02', 180000, 'dibatalkan', 'belum_naik', '2026-12-14 15:30:10', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '7f5233c4-6831-4ca2-8b47-bf13ef043717', NULL, NULL, 0, NULL, NULL, 'menunggu', NULL, NULL),
(27, 15, 'ARVBE554', 'Surabaya Gubeng', 'Surabaya Pasar Turi', 'Ekonomi', 1, '2026-12-24', 50000, 'dibatalkan', 'belum_naik', '2026-12-14 15:37:45', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', 'aa34123d-091d-4adb-94db-c3594d39553a', NULL, NULL, 0, NULL, NULL, 'menunggu', NULL, NULL),
(28, 15, 'ARVA80B5', 'Madiun', 'Surabaya Gubeng', 'Ekonomi', 1, '2027-01-09', 50000, 'dibatalkan', 'belum_naik', '2026-12-14 15:45:38', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', 'aa1471d0-86d2-4ad4-ae7c-0a4f4a813d3b', NULL, NULL, 2, NULL, NULL, 'menunggu', NULL, NULL),
(29, 15, 'ARV1D56F', 'Jakarta Gambir', 'Cirebon', 'Bisnis', 1, '2026-12-17', 143000, 'dibatalkan', 'belum_naik', '2026-12-14 15:53:25', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '36f5a1c7-254c-4484-b001-f2188aa086b0', NULL, NULL, 2, NULL, NULL, 'menunggu', NULL, NULL),
(30, 15, 'ARV8881E', 'Malang', 'Madiun', 'Ekonomi', 1, '2026-12-17', 86000, 'dibatalkan', 'belum_naik', '2026-12-14 16:00:40', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '3d767b09-5969-4a9f-8505-3dfb871e1157', NULL, NULL, 0, NULL, NULL, 'menunggu', NULL, NULL),
(31, 15, 'ARV2722A', 'Malang', 'Surabaya Gubeng', 'Ekonomi', 1, '2026-12-31', 50000, 'dibatalkan', 'belum_naik', '2026-12-14 16:06:36', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '26de3410-d701-4974-8a51-edf9f1320e62', 'dana', '2026-12-14 16:14:36', 0, NULL, NULL, 'acc', '2026-12-15 22:21:04', 'Admin Arrivo'),
(32, 15, 'ARV4FD56', 'Bandung', 'Jakarta Gambir', 'Ekonomi', 1, '2026-12-18', 68000, 'dibatalkan', 'belum_naik', '2026-12-14 16:47:49', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123459\"}]', '68f38cdc-1f28-40c0-8f2e-042600084528', NULL, NULL, 2, NULL, NULL, 'menunggu', NULL, NULL),
(33, 15, 'ARVED454', 'Bandung', 'Yogyakarta', 'Ekonomi', 1, '2026-12-21', 162000, 'dibatalkan', 'belum_naik', '2026-12-14 17:14:25', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890098765\"}]', 'b01b0316-f853-4592-9058-a93ee66740c1', 'arrivopay', '2026-12-14 17:14:33', 0, NULL, NULL, 'ditolak', '2026-12-15 22:14:40', 'Admin Arrivo'),
(34, 15, 'ARV73693', 'Jakarta Gambir', 'Cirebon', 'Ekonomi', 1, '2026-12-17', 99000, 'dibatalkan', 'belum_naik', '2026-12-15 17:06:47', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890098765\"}]', '894304a8-9e05-431a-89e8-516eb230c88a', 'arrivopay', '2026-12-15 17:06:55', 0, NULL, NULL, 'acc', '2026-12-15 22:14:23', 'Admin Arrivo'),
(35, 15, 'ARV974B8', 'Surabaya Pasar Turi', 'Banyuwangi Baru', 'Ekonomi', 1, '2026-12-23', 90000, 'dibatalkan', 'belum_naik', '2026-12-15 17:08:28', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890098734\"}]', 'f2714cec-a379-4ba4-a7cf-9479bb4fa76a', NULL, NULL, 0, NULL, NULL, 'menunggu', NULL, NULL),
(36, 15, 'ARVFB31E', 'Malang', 'Bandung', 'Ekonomi', 1, '2026-12-18', 329000, 'dibatalkan', 'belum_naik', '2026-12-15 22:23:05', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '56e30e7b-caf8-4a7e-8d45-c49fda1efb7e', 'dana', '2026-12-15 22:23:41', 0, NULL, NULL, 'ditolak', '2026-12-15 22:24:48', 'Admin Arrivo'),
(37, 15, 'ARV59F1F', 'Malang', 'Yogyakarta', 'Ekonomi', 1, '2027-01-08', 167000, 'berhasil', 'belum_naik', '2026-12-15 22:25:36', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', '3bd6caf8-b0ae-4136-8e2a-b32f4e5e4044', 'arrivopay', '2026-12-15 22:25:42', 0, NULL, NULL, 'acc', '2026-12-15 22:27:52', 'Admin Arrivo'),
(38, 15, 'ARV85235', 'Jakarta Gambir', 'Surabaya Pasar Turi', 'Ekonomi', 1, '2026-12-25', 360000, 'berhasil', 'belum_naik', '2026-12-15 22:35:33', 'Albani Rasya Surya Saputra', '085331377677', 'rasyaalbani61@gmail.com', '[{\"nama\":\"Albani Rasya Surya Saputra\",\"nik\":\"1234567890123456\"}]', 'd2e7dfeb-8da8-4e87-a1da-c242d7562ebb', 'arrivopay', '2026-12-15 22:35:38', 0, NULL, NULL, 'acc', '2026-12-15 22:36:46', 'Admin Arrivo');

-- --------------------------------------------------------

--
-- Table structure for table `poin_log`
--

DROP TABLE IF EXISTS `poin_log`;
CREATE TABLE IF NOT EXISTS `poin_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `ref` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `poin` int NOT NULL,
  `keterangan` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ref` (`ref`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `poin_log`
--

INSERT INTO `poin_log` (`id`, `user_id`, `ref`, `poin`, `keterangan`, `dibuat_pada`) VALUES
(1, 5, 'TIKET:ARVB06C9', 297, 'Pemesanan tiket ARVB06C9', '2026-12-14 16:25:51'),
(2, 15, 'TIKET:ARV2722A', 50, 'Pemesanan tiket ARV2722A', '2026-12-14 16:25:51'),
(3, 15, 'TOPUP:TUP56BE4', 50, 'Top up ArrivoPay TUP56BE4', '2026-12-14 16:57:45'),
(4, 24, 'TOPUP:TUP81758', 50, 'Top up ArrivoPay TUP81758', '2026-12-14 17:12:41'),
(5, 24, 'TOPUP:TUPE4383', 100, 'Top up ArrivoPay TUPE4383', '2026-12-14 17:12:51'),
(6, 15, 'TOPUP:TUPC5DC3', 100, 'Top up ArrivoPay TUPC5DC3', '2026-12-14 17:13:50'),
(7, 15, 'TIKET:ARVED454', 162, 'Pemesanan tiket ARVED454', '2026-12-14 17:14:33'),
(8, 15, 'TOPUP:TUPA31EA', 100, 'Top up ArrivoPay TUPA31EA', '2026-12-15 17:06:23'),
(9, 15, 'TIKET:ARV73693', 99, 'Pemesanan tiket ARV73693', '2026-12-15 17:06:55'),
(10, 15, 'BATAL:TIKET:ARVED454', -162, 'Pemesanan ARVED454 dibatalkan', '2026-12-15 22:14:40'),
(11, 15, 'TIKET:ARVFB31E', 329, 'Pemesanan tiket ARVFB31E', '2026-12-15 22:23:41'),
(12, 15, 'BATAL:TIKET:ARVFB31E', -329, 'Pemesanan ARVFB31E dibatalkan', '2026-12-15 22:24:48'),
(13, 15, 'BATAL:TIKET:ARV2722A', -50, 'Pemesanan ARV2722A dibatalkan', '2026-12-15 22:25:14'),
(14, 15, 'BATAL:TIKET:ARV73693', -99, 'Pemesanan ARV73693 dibatalkan', '2026-12-15 22:25:19'),
(15, 15, 'TIKET:ARV59F1F', 167, 'Pemesanan tiket ARV59F1F', '2026-12-15 22:25:42'),
(16, 5, 'BATAL:TIKET:ARVB06C9', -297, 'Pemesanan ARVB06C9 dibatalkan', '2026-12-15 22:27:50'),
(17, 15, 'TIKET:ARV85235', 360, 'Pemesanan tiket ARV85235', '2026-12-15 22:35:38');

-- --------------------------------------------------------

--
-- Table structure for table `topup`
--

DROP TABLE IF EXISTS `topup`;
CREATE TABLE IF NOT EXISTS `topup` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `kode` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total` int NOT NULL DEFAULT '0',
  `status` enum('menunggu','berhasil','dibatalkan','kedaluwarsa') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `snap_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metode` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `percobaan` tinyint NOT NULL DEFAULT '0',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dibayar_pada` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode` (`kode`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `topup`
--

INSERT INTO `topup` (`id`, `user_id`, `kode`, `total`, `status`, `snap_token`, `metode`, `percobaan`, `dibuat_pada`, `dibayar_pada`) VALUES
(1, 15, 'TUPC54DD', 500000, 'dibatalkan', '868cfcba-9b00-4e36-8f9f-93330ab3fcd9', NULL, 0, '2026-12-14 16:28:35', NULL),
(2, 15, 'TUPD63FB', 1000000, 'dibatalkan', 'd0544986-af95-4c50-8098-e579821accd1', NULL, 0, '2026-12-14 16:31:27', NULL),
(3, 15, 'TUPF95E6', 1000000, 'dibatalkan', 'a69526b1-51cf-4dee-a3d0-acf50b4676f5', NULL, 0, '2026-12-14 16:40:32', NULL),
(4, 15, 'TUP56BE4', 500000, 'berhasil', 'e4488d22-cf75-4c24-bb16-5b3a25d6ebdc', 'dana', 0, '2026-12-14 16:49:46', '2026-12-14 16:57:45'),
(5, 24, 'TUPBDCCB', 1000000, 'dibatalkan', NULL, NULL, 0, '2026-12-14 17:08:35', NULL),
(6, 24, 'TUP81758', 500000, 'berhasil', 'eb010641-3743-4d25-9266-093a38f36823', 'dana', 0, '2026-12-14 17:08:52', '2026-12-14 17:12:41'),
(7, 24, 'TUPE4383', 1000000, 'berhasil', 'd5c0ecbf-1a83-421a-b832-76cbfe8975b1', 'dana', 0, '2026-12-14 17:12:44', '2026-12-14 17:12:51'),
(8, 15, 'TUPC5DC3', 1000000, 'berhasil', '9bdeea91-e752-4198-b048-94796a5ffcd0', 'dana', 0, '2026-12-14 17:13:43', '2026-12-14 17:13:50'),
(9, 15, 'TUPA31EA', 1000000, 'berhasil', 'cc6e0df0-e8c2-4443-932a-c8a749ee34a0', 'dana', 0, '2026-12-15 17:06:07', '2026-12-15 17:06:23'),
(10, 15, 'TUPEB0C7', 100000, 'dibatalkan', '9d450b75-34a6-45bc-a194-89a2c6d5b338', NULL, 0, '2026-12-15 17:12:43', NULL),
(11, 15, 'TUP4352E', 1000000, 'dibatalkan', '6e162f70-560c-4ba6-9134-5577da15789f', NULL, 0, '2026-12-15 17:13:36', NULL),
(12, 25, 'TUPBC74D', 2000000, 'menunggu', NULL, NULL, 0, '2026-12-15 17:41:26', NULL),
(13, 25, 'TUP2414F', 2000000, 'menunggu', NULL, NULL, 0, '2026-12-15 17:43:06', NULL),
(14, 25, 'TUP746E6', 2000000, 'menunggu', NULL, NULL, 0, '2026-12-15 17:44:53', NULL),
(15, 15, 'TUP42C2B', 200000, 'menunggu', 'fc297e2a-f3ca-4264-b836-7174fa4b3aa6', NULL, 0, '2026-12-15 22:40:23', NULL);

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
  `saldo` int NOT NULL DEFAULT '0',
  `poin` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `no_hp`, `password`, `created_at`, `saldo`, `poin`) VALUES
(4, 'bahrul', '25051204011@mhs.unesa.ac.id', '085331377677', '101010', '2026-12-03 07:37:21', 0, 0),
(18, 'tinoo', 'tinoo@gmail.com', '08123456789', '121212', '2026-12-13 16:58:28', 0, 0),
(19, 'bebaswes', 'martinoahmad010@gmail.com', '081234567890', 'sandi123', '2026-12-13 17:10:42', 0, 0),
(17, 'tino', 'tino@gmail.com', '08123456789', 'tinooo', '2026-12-13 16:52:20', 0, 0),
(15, 'Albani Rasya Surya Saputra', 'rasyaalbani61@gmail.com', '085331377677', '111222', '2026-12-13 16:34:37', 1973000, 777),
(22, 'udin', '23081494111@mhs.unesa.ac.id', '085331377600', '111222', '2026-12-14 10:00:18', 0, 0),
(23, 'dinn', 'muhammadkhoiruddin.2311@mhs.unesa.ac.id', '085331377698', '222111', '2026-12-14 10:02:16', 0, 0),
(24, 'kakak udin', 'm.khoiruddin9a@gmail.com', '085331377666', '000111', '2026-12-14 10:07:02', 1500000, 150),
(25, 'Erzafani', 'anakkuat10@gmail.com', '082132567865', '101010', '2026-12-15 10:40:36', 0, 0);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
