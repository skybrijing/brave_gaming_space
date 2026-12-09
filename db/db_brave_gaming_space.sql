-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 07, 2026 at 10:24 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_brave_gaming_space`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password_hash`, `created_at`) VALUES
(1, 'admin', '$2y$10$o9XSMH3sQFakdZ0XgNfJNeQIQbIil/UGhr5skSpUNyHReiiqNKTvi', '2026-10-13 13:01:09');

-- --------------------------------------------------------

--
-- Table structure for table `billing_sesi`
--

CREATE TABLE `billing_sesi` (
  `id` int NOT NULL,
  `perangkat_id` int NOT NULL,
  `waktu_mulai` datetime NOT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `tarif_per_jam` decimal(12,2) NOT NULL,
  `durasi_jam` int DEFAULT NULL,
  `total_biaya` decimal(12,2) DEFAULT NULL,
  `status` enum('Berjalan','Selesai') DEFAULT 'Berjalan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `billing_sesi`
--

INSERT INTO `billing_sesi` (`id`, `perangkat_id`, `waktu_mulai`, `waktu_selesai`, `tarif_per_jam`, `durasi_jam`, `total_biaya`, `status`) VALUES
(1, 1, '2026-10-13 20:09:55', '2026-10-13 20:23:04', '5000.00', NULL, '5000.00', 'Selesai'),
(2, 11, '2026-10-13 20:10:52', '2026-10-13 20:23:08', '10000.00', NULL, '10000.00', 'Selesai'),
(3, 12, '2026-10-13 20:10:56', '2026-10-13 20:23:12', '10000.00', NULL, '10000.00', 'Selesai'),
(4, 1, '2026-10-13 21:21:29', '2026-10-13 21:21:36', '5000.00', NULL, '10000.00', 'Selesai'),
(5, 1, '2026-10-13 21:22:40', '2026-10-16 14:26:48', '5000.00', NULL, '503000.00', 'Selesai'),
(6, 11, '2026-10-19 21:26:44', '2026-10-19 21:27:45', '10000.00', NULL, '10000.00', 'Selesai'),
(7, 11, '2026-10-19 21:41:58', '2026-10-19 21:42:29', '10000.00', NULL, '10000.00', 'Selesai'),
(8, 1, '2026-10-19 21:43:04', '2026-10-19 21:47:59', '5000.00', NULL, '10000.00', 'Selesai'),
(9, 1, '2026-10-19 21:53:11', '2026-10-20 09:53:11', '5000.00', 4, '95000.00', 'Selesai'),
(10, 11, '2026-10-19 21:54:19', '2026-10-20 09:53:20', '10000.00', 2, '70000.00', 'Selesai'),
(11, 1, '2026-10-20 21:28:34', '2026-10-20 21:34:26', '5000.00', 3, '10000.00', 'Selesai'),
(12, 11, '2026-10-20 21:29:07', '2026-10-20 21:34:22', '10000.00', 4, '10000.00', 'Selesai'),
(13, 1, '2026-10-21 23:45:54', '2026-10-22 11:55:32', '5000.00', 1, '103000.00', 'Selesai'),
(14, 11, '2026-10-21 23:46:41', '2026-10-22 11:55:37', '10000.00', 1, '80000.00', 'Selesai'),
(15, 11, '2026-10-22 12:18:27', '2026-10-24 13:08:15', '10000.00', 1, '337000.00', 'Selesai'),
(16, 2, '2026-10-22 12:18:43', '2026-10-24 13:08:11', '10000.00', 1, '375000.00', 'Selesai'),
(17, 1, '2026-10-24 13:31:08', '2026-11-01 20:18:33', '10000.00', 1, '1500000.00', 'Selesai'),
(19, 1, '2026-11-13 12:19:58', '2026-11-13 12:20:48', '10000.00', 1, '10000.00', 'Selesai'),
(20, 11, '2026-11-13 12:20:03', '2026-11-13 12:20:43', '10000.00', 1, '10000.00', 'Selesai'),
(21, 11, '2026-11-23 21:35:23', '2026-11-23 21:35:53', '10000.00', 1, '10000.00', 'Selesai'),
(22, 1, '2026-11-24 17:31:06', '2026-11-24 18:38:27', '10000.00', 1, '20000.00', 'Selesai'),
(23, 11, '2026-11-24 18:15:00', '2026-11-24 20:15:00', '14000.00', 1, '17000.00', 'Selesai'),
(24, 11, '2026-11-24 18:24:45', '2026-11-28 13:37:10', '10000.00', 3, '625000.00', 'Selesai'),
(25, 21, '2026-11-24 18:49:59', '2026-11-24 18:51:45', '30000.00', 1, '15000.00', 'Selesai'),
(26, 21, '2026-11-24 18:52:02', '2026-11-24 19:07:20', '30000.00', 4, '15000.00', 'Selesai'),
(27, 24, '2026-11-24 18:54:35', '2026-11-24 19:06:30', '20000.00', 5, '15000.00', 'Selesai'),
(28, 23, '2026-11-24 18:54:43', '2026-11-24 19:06:36', '20000.00', 5, '15000.00', 'Selesai'),
(29, 21, '2026-11-24 19:08:23', '2026-11-24 19:09:25', '30000.00', 3, '20000.00', 'Selesai'),
(30, 23, '2026-11-24 19:09:55', '2026-11-24 19:14:05', '20000.00', 2, '20000.00', 'Selesai'),
(31, 21, '2026-11-24 19:14:13', '2026-11-24 19:15:43', '30000.00', 2, '20000.00', 'Selesai'),
(32, 21, '2026-11-24 19:18:13', '2026-11-28 13:37:15', '30000.00', 3, '1165000.00', 'Selesai'),
(33, 23, '2026-11-24 19:19:13', '2026-11-24 20:19:26', '20000.00', 1, '40000.00', 'Selesai'),
(34, 19, '2026-12-04 16:08:35', '2026-12-04 16:56:50', '10000.00', 1, '7000.00', 'Selesai'),
(35, 1, '2026-12-04 21:44:08', '2026-12-04 21:48:17', '10000.00', 1, '10000.00', 'Selesai'),
(36, 11, '2026-12-04 21:44:40', '2026-12-07 17:06:10', '10000.00', 1, '459000.00', 'Selesai');

-- --------------------------------------------------------

--
-- Table structure for table `booking_vip`
--

CREATE TABLE `booking_vip` (
  `id` int NOT NULL,
  `perangkat_id` int NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `waktu_mulai` datetime NOT NULL,
  `waktu_selesai` datetime NOT NULL,
  `durasi_jam` int NOT NULL,
  `estimasi_biaya` decimal(12,2) NOT NULL DEFAULT '0.00',
  `catatan` varchar(255) DEFAULT NULL,
  `status` enum('Menunggu','Dipesan','Selesai','Dibatalkan') NOT NULL DEFAULT 'Dipesan',
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `booking_vip`
--

INSERT INTO `booking_vip` (`id`, `perangkat_id`, `nama_pelanggan`, `no_hp`, `waktu_mulai`, `waktu_selesai`, `durasi_jam`, `estimasi_biaya`, `catatan`, `status`, `dibuat_pada`) VALUES
(1, 21, 'darul', '123456789012', '2026-10-16 16:00:00', '2026-10-16 17:00:00', 1, '15000.00', NULL, 'Menunggu', '2026-10-16 07:30:34'),
(2, 21, 'darul', '123456789012', '2026-10-16 16:00:00', '2026-10-16 17:00:00', 1, '15000.00', NULL, 'Selesai', '2026-10-16 07:31:59'),
(3, 21, 'zzzzzzzzz', '089898989', '2026-10-24 19:00:00', '2026-10-25 01:00:00', 6, '75000.00', NULL, 'Selesai', '2026-10-19 13:54:17'),
(4, 21, 'darul', '080089898', '2026-10-20 09:00:00', '2026-10-20 15:00:00', 6, '90000.00', NULL, 'Selesai', '2026-10-19 13:57:04'),
(5, 21, 'panjul', '089898989', '2026-10-19 22:00:00', '2026-10-20 01:00:00', 3, '30000.00', NULL, 'Selesai', '2026-10-19 14:07:13'),
(6, 21, 'siti', '089898774774', '2026-10-19 22:00:00', '2026-10-20 00:00:00', 2, '20000.00', NULL, 'Selesai', '2026-10-19 14:12:35'),
(7, 21, 'tri', '089898774774', '2026-10-19 22:00:00', '2026-11-28 13:37:15', 2, '20000.00', NULL, 'Selesai', '2026-10-19 14:13:25'),
(8, 21, 'purr', '089898774774', '2026-10-19 22:00:00', '2026-11-28 13:37:15', 2, '20000.00', NULL, 'Selesai', '2026-10-19 14:13:55'),
(9, 21, 'darul', '12323213213', '2026-10-21 13:00:00', '2026-10-21 15:00:00', 2, '40000.00', NULL, 'Dibatalkan', '2026-10-20 14:30:11'),
(10, 21, 'tri', '232322323232', '2026-10-21 13:00:00', '2026-10-21 16:00:00', 3, '45000.00', NULL, 'Dibatalkan', '2026-10-20 14:32:06'),
(11, 21, 'siti', '4343434334343', '2026-10-21 13:00:00', '2026-10-21 14:00:00', 1, '20000.00', NULL, 'Selesai', '2026-10-20 14:32:46'),
(12, 21, 'darul', '2666666626262', '2026-10-22 23:00:00', '2026-10-23 01:00:00', 2, '20000.00', NULL, 'Selesai', '2026-10-21 16:42:53'),
(13, 21, 'siti', '242242424242', '2026-11-02 00:00:00', '2026-11-28 13:37:15', 2, '20000.00', NULL, 'Selesai', '2026-11-01 13:35:32'),
(14, 21, 'darul', '23213213', '2026-11-02 00:00:00', '2026-11-28 13:37:15', 3, '30000.00', NULL, 'Selesai', '2026-11-01 13:36:07'),
(15, 21, 'tri', '424324324', '2026-11-02 00:00:00', '2026-11-28 13:37:15', 2, '20000.00', NULL, 'Selesai', '2026-11-01 13:36:46'),
(16, 21, 'darul', '23223232', '2026-11-02 12:00:00', '2026-11-02 14:00:00', 2, '40000.00', NULL, 'Menunggu', '2026-11-01 13:38:36'),
(17, 21, 'darul', '43343432', '2026-11-02 04:00:00', '2026-11-02 07:00:00', 3, '40000.00', NULL, 'Menunggu', '2026-11-01 13:40:06'),
(18, 21, 'darul', '43343432', '2026-11-08 20:00:00', '2026-11-08 22:00:00', 2, '40000.00', NULL, 'Dibatalkan', '2026-11-08 11:32:32'),
(19, 21, 'darul', '4327070707', '2026-11-08 20:00:00', '2026-11-08 21:00:00', 1, '20000.00', NULL, 'Dibatalkan', '2026-11-08 11:35:51'),
(20, 21, 'darul', '12321321', '2026-11-09 12:00:00', '2026-11-28 13:37:15', 3, '45000.00', NULL, 'Selesai', '2026-11-08 11:42:25'),
(21, 21, 'tri', '1321321231', '2026-11-09 11:00:00', '2026-11-28 13:37:15', 2, '40000.00', NULL, 'Selesai', '2026-11-08 11:45:04'),
(22, 23, 'darul', '089898774774', '2026-11-13 14:00:00', '2026-11-24 20:19:26', 2, '40000.00', NULL, 'Selesai', '2026-11-13 05:27:59'),
(23, 23, 'darul', '23212321231', '2026-11-17 21:00:00', '2026-11-24 20:19:26', 1, '20000.00', NULL, 'Selesai', '2026-11-17 12:50:32'),
(24, 21, 'darul', '089898774774', '2026-11-25 15:00:00', '2026-11-25 18:00:00', 3, '50000.00', NULL, 'Dibatalkan', '2026-11-24 11:43:27'),
(25, 23, 'tri', '4343434334343', '2026-11-25 15:00:00', '2026-11-25 18:00:00', 3, '50000.00', NULL, 'Selesai', '2026-11-24 11:45:55'),
(26, 24, 'siti', '089898774774', '2026-11-25 15:00:00', '2026-11-25 16:00:00', 1, '20000.00', NULL, 'Selesai', '2026-11-24 11:47:25'),
(27, 21, 'kiki', '09099888', '2026-11-24 20:00:00', '2026-11-24 22:00:00', 2, '40000.00', NULL, 'Dibatalkan', '2026-11-24 11:55:17'),
(28, 21, 'Walk-in (Admin)', '-', '2026-11-24 19:18:13', '2026-11-28 13:37:15', 3, '45000.00', NULL, 'Selesai', '2026-11-24 12:18:13'),
(29, 23, 'Walk-in (Admin)', '-', '2026-11-24 19:19:13', '2026-11-24 20:19:26', 1, '20000.00', NULL, 'Selesai', '2026-11-24 12:19:13'),
(30, 23, 'Jek', '0888889665', '2026-11-24 22:00:00', '2026-11-25 00:00:00', 2, '20000.00', NULL, 'Dipesan', '2026-11-24 13:50:45'),
(31, 21, 'darul', '089898774774', '2026-11-25 22:00:00', '2026-11-26 03:00:00', 5, '50000.00', NULL, 'Dibatalkan', '2026-11-24 13:56:45');

-- --------------------------------------------------------

--
-- Table structure for table `katalog_game`
--

CREATE TABLE `katalog_game` (
  `id` int NOT NULL,
  `platform` enum('PC','PS4','PS5') NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `tipe` varchar(50) NOT NULL,
  `gambar` varchar(255) NOT NULL DEFAULT 'https://placehold.co/100x100?text=Game',
  `dibuat_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `katalog_game`
--

INSERT INTO `katalog_game` (`id`, `platform`, `kategori`, `nama`, `tipe`, `gambar`, `dibuat_pada`) VALUES
(2, 'PC', 'Game House', 'Air Strike 3D', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQsZRXhPEAHItY1PGcLnInTtY9pf1UTmnMUCaaM1Vhpow&s=10', '2026-11-13 06:14:40'),
(3, 'PC', 'Game House', 'Alien Sky', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQiooHJSlHu1Ajs6ZcZgvHaeTTonsNItNWaDIL53V4x2g&s=10', '2026-11-13 06:18:36'),
(4, 'PC', 'Game House', 'Atlantis', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSxZ-y3u0TBpLnVuwXcMQH-1QwggneiQnPclkQ7W3zCfQ&s=10', '2026-11-13 06:23:54'),
(5, 'PC', 'Game House', 'Bewitched', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR6lRLYXBlU92EBNifqQu7bgHQxYbEZBJ8BCXEcoeYQmg&s=10', '2026-11-13 06:25:24'),
(6, 'PC', 'Game House', 'Dinner Dash', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcStro7DCU3usWeVXGdJLjzppo3oJRCt3wFVXj_JTjI8XQ&s', '2026-11-13 06:27:20'),
(7, 'PC', 'Game House', 'Feeding Frenzy', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSmjh093lnHh5nKMK1JJOYgYMsodhRNBPxarapCejEgPQ&s=10', '2026-11-13 06:28:30'),
(8, 'PC', 'Game House', 'Five Card Deluxe', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSk5J2g3-bWCh_9QVIu2xCa_JvWwyeL-jD2A_5U1uavyw&s=10', '2026-11-13 06:30:11'),
(9, 'PC', 'Game House', 'GameHouse Blackjack', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSSS4wRchwcq7NCA3PMBSQdmgfD4-fMVlIGUZ0la93DIw&s=10', '2026-11-13 06:30:58'),
(10, 'PC', 'Game House', 'GameHouse Super Spongebob', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSN9vXnzi5Pt5Oil3-PP4SjK2S_5lsPJvZ5vSES13QnfQ&s=10', '2026-11-13 06:31:49'),
(11, 'PC', 'Game House', 'Granny in Paradise', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRcxjd0iNnROZeXZV1G_h9q8614uyyuMEISKZP4PUKYAg&s=10', '2026-11-13 06:33:05'),
(12, 'PC', 'Game House', 'Hamsterball', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRRnPYqX54rG1WOc5GzH2KS5BkC05oIhjFq4QJHpPRypw&s=10', '2026-11-13 06:34:25'),
(13, 'PC', 'Game House', 'Iggle Pop', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT0p-IqtKW6j1l5EHgNCBg7FlcWUB6eUqNTZArzhmQU6A&s=10', '2026-11-13 06:35:15'),
(15, 'PC', 'Game House', 'Insaniquarium', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ7gJvFYr5MFUq1_qlQjBeam_Ln6zCMc-7pOPJZZMXAXw&s=10', '2026-11-13 06:40:03'),
(16, 'PC', 'Game House', 'Invadazoid', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQxX8WP2KYpoAD9UfICHtc97nfaZ8MdQLl8NEjReO7nmA&s=10', '2026-11-13 06:41:26'),
(17, 'PC', 'Game House', 'Lemonade Tycoon', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRI8eVxf0spidFj3aws3zvgD2wiZcYECLkM9A3ed0-_JA&s=10', '2026-11-13 06:42:13'),
(18, 'PC', 'Game House', 'Magic Ball 2', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSwbgQEzK0R3DYN8OjYzjTFtJS1975utnAOxa96yIMaDg&s=10', '2026-11-13 06:46:45'),
(19, 'PC', 'Game House', 'Mahjong Adventure', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSIed8cEVxzpCjS76QK6KbH_DeieX_565t71omRRyTPgw&s', '2026-11-13 06:47:48'),
(20, 'PC', 'Game House', 'Pizza Frenzy', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTcHhZKrkacw7ihF1ouNkOYt0Q9UDgkH5wAYxHdG8gX-g&s=10', '2026-11-13 06:48:35'),
(21, 'PC', 'Game House', 'Roller Rush', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQq9kY-WjhNf0IXeZ0rTjy-Wt0onbIFuiWJwlfd5yw8UQ&s=10', '2026-11-13 06:49:11'),
(22, 'PC', 'Game House', 'Saint & Sinner Bingo', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTzY1rf5K_rrE7-VE4qH2KwcBlpW6-EiGebI1im9wPIPg&s=10', '2026-11-13 06:50:10'),
(23, 'PC', 'Game House', 'Sudoku', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR6CM4zd-ucnfc34NFNYgSiAO3F6uLwADlGgMtZY3_thw&s=10', '2026-11-13 06:50:58'),
(24, 'PC', 'Game House', 'Zuma Deluxe', 'Ofline', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTiV6ZD563QN9qlyy5d8v6NjjR1LPfMoguZN_9P9Fhc6A&s=10', '2026-11-13 06:51:45'),
(25, 'PC', 'Game Online', 'Arknights: Endfield', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRQhMhHSz6HkwmNuSLSupW-nrN53MN0nRA9Lq3GZZ10PA&s=10', '2026-11-13 06:56:03'),
(26, 'PC', 'Game Online', 'AyoDance', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTQGHV0aCoeW6fPaCxBCtZpuP-OENDl5X2RqAMXKjLQLg&s=10', '2026-11-13 06:57:03'),
(27, 'PC', 'Game Online', 'Delta Force', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS4WsI_rBJizVwPEkLylQe9LEQTqWFpYt24ekduzALjJA&s=10', '2026-11-13 06:58:09'),
(28, 'PC', 'Game Online', 'Dragon Nest', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS3lyvbhpiQ5cPPyDoC3JWdXBhPZvtgcFmqRzzAD5Df0A&s=10', '2026-11-13 06:58:54'),
(29, 'PC', 'Game Online', 'Genshin Impact', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQWQdYc7BDBzr9AMCGSzSzzUfzL60DZQ1aVsK_h4LsCVg&s=10', '2026-11-13 06:59:54'),
(30, 'PC', 'Game Online', 'Lost Saga Origin', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTnmYgrskIULHSYukChisWhiRpBy_42NzX_giLt5N9ejQ&s', '2026-11-13 07:00:38'),
(31, 'PC', 'Game Online', 'Point blank', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQfsJKY4BfEv2CXUn3hziTDuaxeyzMbfCKniIExMbGBXw&s=10', '2026-11-13 07:01:42'),
(32, 'PC', 'Game Online', 'Roblox', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQz_jZiaD3GyAkoNvi4yf6JriWgirqjEBNxVPikO0Ghjg&s', '2026-11-13 07:02:29'),
(33, 'PC', 'Game Online', 'Valorant', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEd1E8OenIuL7qwp2_5-k3b8theQCOJPAtgO6oIlR9HA&s=10', '2026-11-13 07:03:18'),
(34, 'PC', 'Game Online', 'War Thunder', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRmnz1s2zUSSXlTiI1DloxpFih75VbApp5ls0fD3r9OQA&s=10', '2026-11-13 07:04:16'),
(35, 'PC', 'Game Online', 'Wuthering Waves', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT5Zrnwxgk5Cr-y_9yHp5mbN_aaF17CyOWzqRC0tai3Gw&s=10', '2026-11-13 07:05:17'),
(37, 'PC', 'Steam', 'Apex Legends', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT_VcjvsJpSbmA49oneoFhaQQMi3NAe-z6lQI6S1ZzWvQ&s=10', '2026-12-04 10:15:31'),
(38, 'PC', 'Steam', 'Arma Reforge', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR9ALhkK1UsDUbc69lVc--cjzwFjKdZk4E7WpeeQRqHAQ&s=10', '2026-12-04 10:16:36'),
(39, 'PC', 'Steam', 'Blood TD 6', 'Co-op', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQoda9aarntABfkwGe52HP-AWjuRM40qmAbQmuG_dUh1g&s=10', '2026-12-04 10:18:02'),
(40, 'PC', 'Steam', 'Call of Duty', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSS0pxhppJCMoiLkqWgn9bKJ35botVEkscGDndylV7ocA&s=10', '2026-12-04 10:18:56'),
(41, 'PC', 'Steam', 'Counter Strike 2', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSAkY6QD2cyIGD57RhBxYdyjRsMuTVE5maV8pBr46IFIQ&s=10', '2026-12-04 10:19:38'),
(42, 'PC', 'Steam', 'Dota 2', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQnaqJbyfCUVdFB5p-5kEPiPEGxlB8cocCJ3YsPZmGrLg&s=10', '2026-12-04 10:20:37'),
(43, 'PC', 'Steam', 'GTA 5 Legacy', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRtz7J-lRwv5lKtcIv2sESw2-oCRL1zimGBcx6-1EVH0w&s=10', '2026-12-04 10:21:05'),
(44, 'PC', 'Steam', 'GTA 5 Enchant', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSlOWOXarge4MhhrTyFHqq4wO2Qvx6ORWDZCWVJK1JQ-g&s=10', '2026-12-04 10:23:35'),
(45, 'PC', 'Steam', 'Marvel Rival', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ3nl0zZoqa9j_LKfDv8jmmTQPrVwHOnth56Hu0vK0xNA&s=10', '2026-12-04 10:24:33'),
(46, 'PC', 'Steam', 'Monster Hunter Wilds', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRzIeyTFkcphj-yWOE4dhqh8pNoAJKAWFHWOCot6V7clA&s=10', '2026-12-04 10:25:25'),
(47, 'PC', 'Steam', 'Overwatch', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTANSW2pn9CPCCFChklYoEbemc56-c1_C_JeZZJbmAjvA&s=10', '2026-12-04 10:26:29'),
(48, 'PC', 'Steam', 'PUBG: Battlegrounds', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQd67Qwtgza_qKLAowfF5A6rYi8TH6zfcRfujUYtJKBlw&s=10', '2026-12-04 10:27:17'),
(49, 'PC', 'Steam', 'Red Dead Redemption 2', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQflvyn1fuqWC_e_dQCfAZiEDHokV80zj7QnIvOT3SyiQ&s=10', '2026-12-04 10:27:57'),
(50, 'PC', 'Steam', 'Stardew Valley', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR1dsOGnbVSFNaBJIGKLwi7l-0RmQ7nf3no5eCRD1H4mA&s=10', '2026-12-04 10:28:43'),
(51, 'PC', 'Steam', 'Stumble Guys', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRqd6e9gqgltpfHlYYtZgtd8_2sdL3GHRzzY85iLy7OYg&s=10', '2026-12-04 10:29:27'),
(52, 'PC', 'Steam', 'Tom Clancy\'s Rainbow Six Siege', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQO8XLpjkUqTrAZfKG-P2wsY8MKSzhaGdLSsU5F0X7MVA&s=10', '2026-12-04 10:30:36'),
(53, 'PC', 'Steam', 'Where Winds Meet', 'Online', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQSbMYq2xW-ycrpqVRgmtac3Sno46wUaXEyluh7QORgiQ&s=10', '2026-12-04 10:31:28');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan_vip`
--

CREATE TABLE `pengaturan_vip` (
  `id` tinyint NOT NULL DEFAULT '1',
  `booking_vip_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `pesan_nonaktif` varchar(255) DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengaturan_vip`
--

INSERT INTO `pengaturan_vip` (`id`, `booking_vip_aktif`, `pesan_nonaktif`, `diperbarui_pada`) VALUES
(1, 0, 'Segera Hadir', '2026-12-04 09:58:29');

-- --------------------------------------------------------

--
-- Table structure for table `perangkat`
--

CREATE TABLE `perangkat` (
  `id` int NOT NULL,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jenis` enum('PC','PS4','VIP PS5') NOT NULL,
  `status` enum('Tersedia','Digunakan','Perawatan') NOT NULL DEFAULT 'Tersedia',
  `tarif_per_jam` decimal(12,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `perangkat`
--

INSERT INTO `perangkat` (`id`, `kode`, `nama`, `jenis`, `status`, `tarif_per_jam`) VALUES
(1, 'PC-01', 'PC 01', 'PC', 'Tersedia', '10000.00'),
(2, 'PC-02', 'PC 02', 'PC', 'Tersedia', '10000.00'),
(3, 'PC-03', 'PC 03', 'PC', 'Tersedia', '10000.00'),
(4, 'PC-04', 'PC 04', 'PC', 'Tersedia', '10000.00'),
(5, 'PC-05', 'PC 05', 'PC', 'Tersedia', '10000.00'),
(6, 'PC-06', 'PC 06', 'PC', 'Tersedia', '10000.00'),
(7, 'PC-07', 'PC 07', 'PC', 'Tersedia', '10000.00'),
(8, 'PC-08', 'PC 08', 'PC', 'Tersedia', '10000.00'),
(9, 'PC-09', 'PC 09', 'PC', 'Tersedia', '10000.00'),
(10, 'PC-10', 'PC 10', 'PC', 'Tersedia', '10000.00'),
(11, 'PS4-01', 'PS4 01', 'PS4', 'Tersedia', '10000.00'),
(12, 'PS4-02', 'PS4 02', 'PS4', 'Tersedia', '10000.00'),
(13, 'PS4-03', 'PS4 03', 'PS4', 'Tersedia', '10000.00'),
(14, 'PS4-04', 'PS4 04', 'PS4', 'Tersedia', '10000.00'),
(15, 'PS4-05', 'PS4 05', 'PS4', 'Tersedia', '10000.00'),
(16, 'PS4-06', 'PS4 06', 'PS4', 'Tersedia', '10000.00'),
(17, 'PS4-07', 'PS4 07', 'PS4', 'Tersedia', '10000.00'),
(18, 'PS4-08', 'PS4 08', 'PS4', 'Tersedia', '10000.00'),
(19, 'PS4-09', 'PS4 09', 'PS4', 'Tersedia', '10000.00'),
(20, 'PS4-10', 'PS4 10', 'PS4', 'Tersedia', '10000.00'),
(21, 'VIP-PS5', 'Ruang VIP PS5', 'VIP PS5', 'Tersedia', '30000.00'),
(23, 'VIP-PS5 2', 'Ruang VIP PS5 2', 'VIP PS5', 'Tersedia', '20000.00'),
(24, 'VIP-PS5 3', 'Ruang VIP PS5 - 3', 'VIP PS5', 'Tersedia', '20000.00');

-- --------------------------------------------------------

--
-- Table structure for table `sesi_billing`
--

CREATE TABLE `sesi_billing` (
  `id` int NOT NULL,
  `perangkat_id` int NOT NULL,
  `admin_id` int NOT NULL,
  `waktu_mulai` datetime NOT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `tarif_per_jam` decimal(12,2) NOT NULL,
  `biaya` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('Berjalan','Selesai') NOT NULL DEFAULT 'Berjalan',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int NOT NULL,
  `sesi_id` int NOT NULL,
  `total_biaya` decimal(12,2) NOT NULL,
  `status_pembayaran` enum('Belum Bayar','Lunas') NOT NULL DEFAULT 'Belum Bayar',
  `waktu_transaksi` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `billing_sesi`
--
ALTER TABLE `billing_sesi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `perangkat_id` (`perangkat_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `booking_vip`
--
ALTER TABLE `booking_vip`
  ADD PRIMARY KEY (`id`),
  ADD KEY `perangkat_id` (`perangkat_id`),
  ADD KEY `waktu_mulai` (`waktu_mulai`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `katalog_game`
--
ALTER TABLE `katalog_game`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pengaturan_vip`
--
ALTER TABLE `pengaturan_vip`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `perangkat`
--
ALTER TABLE `perangkat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indexes for table `sesi_billing`
--
ALTER TABLE `sesi_billing`
  ADD PRIMARY KEY (`id`),
  ADD KEY `perangkat_id` (`perangkat_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sesi_id` (`sesi_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `billing_sesi`
--
ALTER TABLE `billing_sesi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `booking_vip`
--
ALTER TABLE `booking_vip`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `katalog_game`
--
ALTER TABLE `katalog_game`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `perangkat`
--
ALTER TABLE `perangkat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `sesi_billing`
--
ALTER TABLE `sesi_billing`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `sesi_billing`
--
ALTER TABLE `sesi_billing`
  ADD CONSTRAINT `sesi_billing_ibfk_1` FOREIGN KEY (`perangkat_id`) REFERENCES `perangkat` (`id`),
  ADD CONSTRAINT `sesi_billing_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`id`);

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`sesi_id`) REFERENCES `sesi_billing` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
