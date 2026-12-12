-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 12 Des 2026 pada 07.16
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12
CREATE DATABASE IF NOT EXISTS `netinventory` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `netinventory`;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */
;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */
;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */
;
/*!40101 SET NAMES utf8mb4 */
;
--
-- Database: `netinventory`
--

-- --------------------------------------------------------
--
-- Struktur dari tabel `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `activity` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
--
-- Dumping data untuk tabel `activity_logs`
--

INSERT INTO `activity_logs` (
    `id`,
    `user_id`,
    `activity`,
    `description`,
    `created_at`
  )
VALUES (
    1,
    4,
    'Login',
    'Administrator berhasil login ke sistem.',
    '2026-12-12 06:09:37'
  ),
  (
    2,
    4,
    'Tambah Perangkat',
    'Administrator menambahkan data awal perangkat Router-Core-01 dan Switch-01.',
    '2026-12-12 06:10:00'
  );
-- --------------------------------------------------------
--
-- Struktur dari tabel `devices`
--

CREATE TABLE `devices` (
  `id` int(11) NOT NULL,
  `nama_perangkat` varchar(100) NOT NULL,
  `jenis` varchar(50) NOT NULL,
  `merek` varchar(100) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `lokasi` varchar(150) NOT NULL,
  `status` enum('Aktif', 'Maintenance', 'Tidak Aktif') NOT NULL DEFAULT 'Aktif',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
--
-- Dumping data untuk tabel `devices`
--

INSERT INTO `devices` (
    `id`,
    `nama_perangkat`,
    `jenis`,
    `merek`,
    `ip_address`,
    `lokasi`,
    `status`,
    `keterangan`,
    `created_at`,
    `updated_at`
  )
VALUES (
    1,
    'Router-Core-01',
    'Router',
    'MikroTik',
    '192.168.1.1',
    'Mataram',
    'Aktif',
    'Router utama jaringan',
    '2026-12-12 06:10:00',
    '2026-12-12 06:10:00'
  ),
  (
    2,
    'Switch-01',
    'Switch',
    'TP-Link',
    '192.168.1.2',
    'Mataram',
    'Aktif',
    'Switch distribusi jaringan',
    '2026-12-12 06:10:00',
    '2026-12-12 06:10:00'
  );
-- --------------------------------------------------------
--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin', 'Petugas') NOT NULL DEFAULT 'Petugas',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (
    `id`,
    `nama`,
    `username`,
    `password`,
    `role`,
    `created_at`,
    `updated_at`
  )
VALUES (
    3,
    'Budi Santoso',
    'budi.petugas',
    '$2y$10$l3H1sUKsbUYISHg0ny27UeJg8EmRpkv3Dj//ZkJhEpNGKi1aRChLy',
    'Petugas',
    '2026-12-01 16:23:00',
    '2026-12-01 16:23:00'
  ),
  (
    4,
    'Administrator',
    'admin',
    'admin123',
    'Admin',
    '2026-12-12 06:06:42',
    '2026-12-12 06:06:42'
  );
--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
ADD PRIMARY KEY (`id`),
  ADD KEY `fk_activity_user` (`user_id`),
  ADD KEY `idx_activity_created` (`created_at`);
--
-- Indeks untuk tabel `devices`
--
ALTER TABLE `devices`
ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_ip_address` (`ip_address`),
  ADD KEY `idx_nama_perangkat` (`nama_perangkat`),
  ADD KEY `idx_status` (`status`);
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
-- AUTO_INCREMENT untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
MODIFY `id` int(11) NOT NULL AUTO_INCREMENT,
  AUTO_INCREMENT = 3;
--
-- AUTO_INCREMENT untuk tabel `devices`
--
ALTER TABLE `devices`
MODIFY `id` int(11) NOT NULL AUTO_INCREMENT,
  AUTO_INCREMENT = 3;
--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
MODIFY `id` int(11) NOT NULL AUTO_INCREMENT,
  AUTO_INCREMENT = 5;
--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE
SET NULL ON UPDATE CASCADE;
COMMIT;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */
;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */
;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */
;