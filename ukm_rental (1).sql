-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 16 Des 2026 pada 04.46
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ukm_rental`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Elektronik'),
(4, 'Camping'),
(5, 'Musik');

-- --------------------------------------------------------

--
-- Struktur dari tabel `items`
--

CREATE TABLE `items` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `available` int(11) DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `items`
--

INSERT INTO `items` (`id`, `name`, `category_id`, `stock`, `available`, `image`, `description`) VALUES
(1, 'Tenda Dome 4 Orang', 4, 3, 3, 'uploads/1793687285_acc24a.jpg', 'kijhuyfvggh'),
(2, 'Keyboard Casio WK-240', 5, 1, 0, 'uploads/1793685149_f1393e.jpg', 'Keyboard 76 tombol.'),
(3, 'Speaker Bluetooth JBL', 1, 5, 4, 'uploads/1793685282_38f467.jpg', 'Speaker Bluetooth\r\nPortabel\r\nDengan baterai tahan lama dan teknologi Bluetooth,\r\nspeaker nirkabel portabel JBL adalah cara terbaik untuk\r\nmenikmati musik Anda jauh dari rumah.'),
(4, 'Kamera DSLR Canon', 1, 2, 2, 'uploads/1793685392_c82c71.jpg', 'Kamera DSLR 600D.'),
(5, 'Gitar Akustik Yamaha', 5, 4, 4, 'uploads/1793685457_f344d9.jpg', 'Gitar akustik biru.');

-- --------------------------------------------------------

--
-- Struktur dari tabel `loans`
--

CREATE TABLE `loans` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `item_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `purpose` text DEFAULT NULL,
  `status` enum('pending','approved','borrowed','returned','rejected') DEFAULT 'pending',
  `return_date` date DEFAULT NULL,
  `condition_return` varchar(50) DEFAULT NULL,
  `fine` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `extra_cost` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `loans`
--

INSERT INTO `loans` (`id`, `user_id`, `item_id`, `start_date`, `end_date`, `purpose`, `status`, `return_date`, `condition_return`, `fine`, `created_at`, `extra_cost`) VALUES
(1, 4, 2, '2026-09-02', '2026-09-02', 'svczxscxas', 'returned', '2026-09-04', 'Hilang', 10000, '2026-09-04 06:33:15', 7000),
(2, 4, 1, '2026-09-01', '2026-09-02', 'jigtgfd', 'returned', '2026-09-04', 'Rusak Ringan', 10000, '2026-09-04 10:14:37', 0),
(3, 4, 1, '2026-09-04', '2026-09-04', 'df besffvgsd', 'returned', '2026-09-04', 'Baik', 0, '2026-09-04 12:56:36', 0),
(4, 4, 1, '2026-09-04', '2026-09-04', '12345', 'returned', '2026-09-04', 'Baik', 0, '2026-09-04 12:58:28', 0),
(5, 4, 1, '2026-09-04', '2026-09-04', 'sedv sdgvrvgs', 'returned', '2026-09-04', 'Hilang', 0, '2026-09-04 12:59:28', 0),
(6, 4, 1, '2026-09-04', '2026-09-04', 'cddxvfd', 'returned', '2026-09-04', 'Rusak Ringan', 0, '2026-09-04 13:02:13', 0),
(7, 4, 1, '2026-09-04', '2026-09-04', 'cszdvgsrhbs', 'returned', '2026-09-04', 'Rusak Ringan', 0, '2026-09-04 13:02:48', 0),
(8, 4, 1, '2026-09-04', '2026-09-04', 'bhedtsvg', 'returned', '2026-09-04', 'Rusak Berat', 0, '2026-09-04 13:03:46', 0),
(9, 4, 4, '2026-09-04', '2026-09-04', 'vvsddfvsde', 'returned', '2026-09-04', 'Baik', 0, '2026-09-04 13:17:20', 0),
(10, 4, 4, '2026-09-02', '2026-09-03', 'dcSCFSAWCDSAW', 'returned', '2026-09-04', 'Rusak Berat', 5000, '2026-09-04 13:19:58', 12000),
(11, 4, 4, '2026-09-04', '2026-09-04', 'dwdw', 'returned', '2026-09-04', 'Hilang', 0, '2026-09-04 13:31:23', 0),
(12, 4, 5, '2026-09-02', '2026-09-03', 'daswAD', 'returned', '2026-09-04', 'Rusak Ringan', 0, '2026-09-04 14:13:03', 12000),
(13, 4, 5, '2026-09-02', '2026-09-03', 'mknjb ', 'returned', '2026-09-04', 'Rusak Berat', 5000, '2026-09-04 14:50:25', 123000),
(14, 4, 2, '2026-09-12', '2026-09-12', 'kmn', 'returned', '2026-09-05', 'Rusak Ringan', 0, '2026-09-05 01:21:39', 12000),
(15, 4, 2, '2026-09-05', '2026-09-05', 'd vgrbdfd', 'returned', '2026-09-05', 'Rusak Berat', 0, '2026-09-05 01:22:50', 50000),
(16, 4, 4, '2026-09-06', '2026-09-06', 'jjhbb', 'returned', '2026-09-06', 'Baik', 0, '2026-09-06 02:26:47', 0),
(17, 4, 4, '2026-09-06', '2026-09-06', 'jjhbb', 'returned', '2026-09-06', 'Baik', 0, '2026-09-06 02:26:53', 0),
(18, 4, 4, '2026-09-06', '2026-09-06', 'jjhbb', 'returned', '2026-09-06', 'Baik', 0, '2026-09-06 02:26:58', 0),
(19, 4, 4, '2026-09-06', '2026-09-06', '1', 'rejected', NULL, NULL, 0, '2026-09-06 02:43:19', 0),
(20, 4, 4, '2026-09-06', '2026-09-06', '1', 'rejected', NULL, NULL, 0, '2026-09-06 02:43:24', 0),
(21, 4, 4, '2026-09-06', '2026-09-06', '1', 'rejected', NULL, NULL, 0, '2026-09-06 02:43:28', 0),
(22, 4, 4, '2026-09-06', '2026-09-06', 'dc d', 'rejected', NULL, NULL, 0, '2026-09-06 02:43:40', 0),
(23, 4, 4, '2026-09-06', '2026-09-06', 'xasxs', 'rejected', NULL, NULL, 0, '2026-09-06 02:44:35', 0),
(24, 4, 4, '2026-09-06', '2026-09-13', 'cszxsasa', 'rejected', NULL, NULL, 0, '2026-09-06 02:44:59', 0),
(25, 4, 4, '2026-09-06', '2026-09-06', 'm', 'pending', NULL, NULL, 0, '2026-09-06 03:02:27', 0),
(26, 4, 4, '2026-09-06', '2026-09-06', 'm', 'borrowed', NULL, NULL, 0, '2026-09-06 03:02:33', 0),
(27, 4, 4, '2026-09-06', '2026-09-06', 'fefes', 'borrowed', NULL, NULL, 0, '2026-09-06 03:02:46', 0),
(28, 4, 3, '2026-09-06', '2026-09-09', 'm', 'approved', NULL, NULL, 0, '2026-09-06 15:16:17', 0),
(30, 5, 2, '2026-11-04', '2026-11-07', 'Buat Latihan Les', 'borrowed', NULL, NULL, 0, '2026-11-03 06:31:39', 0),
(31, 5, 3, '2026-11-06', '2026-11-08', 'untuk perteman devisi', 'borrowed', NULL, NULL, 0, '2026-11-06 05:29:41', 0),
(32, 7, 5, '2026-11-11', '2026-11-12', 'mau na pake ibnu belajar gitar jadi ku pinjam dulu nah tanya mi saja orangnya kapan mau na kasih kembali', 'returned', '2026-11-10', 'Baik', 0, '2026-11-11 04:58:45', 3000000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `role` enum('admin','member') DEFAULT 'member',
  `NIM` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `name`, `role`, `NIM`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Pengurus', 'admin', ''),
(2, 'budi', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Budi Santoso (M053)', 'member', ''),
(3, 'babu', '$2y$10$6Av7pZFFQeCJzjpxBQ2iXuQhNJPmwZsNTir6FZp0w0s3JAziK3DrG', 'babu', 'admin', ''),
(4, 'asep', '$2y$10$N/ApmW0zNW5Rq9pVaCH1RetNMFQvO7TdhAXhbP0X/tdajjj5KxuFO', 'asep', 'member', ''),
(5, 'kurniasandy', '$2y$12$Kfhjp80oRIdU1dairH4d4u1ZZyEhB8BCnXFIxE96IqxpWiMIbT3Uq', 'Kurnia Sandy', 'member', ''),
(6, 'irgi', '$2y$12$RNlW4cW8c8zh6AB4NKOOZ.69Bz/ACjtwaaL4XamJZiGgMTH9gmP56', 'A. Irgi Irwan. A', 'member', 'D0224318'),
(7, 'Ari', '$2y$12$4yEaViOFmdSXO2t2QPqOGe1U8LYEPtfSdL5vMuCuANFqLZA.VMw2C', 'Ari ya Ari', 'member', 'D0224000');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `loans`
--
ALTER TABLE `loans`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `items`
--
ALTER TABLE `items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `loans`
--
ALTER TABLE `loans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `loans_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
