-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 12 Feb 2026 pada 08.59
-- Versi server: 8.0.30
-- Versi PHP: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_pengaduan_sosial`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int NOT NULL,
  `actor_id` int NOT NULL,
  `target_user_id` int NOT NULL,
  `field_changed` varchar(100) NOT NULL,
  `old_value` text,
  `new_value` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `desa`
--

CREATE TABLE `desa` (
  `id` int NOT NULL,
  `id_kecamatan` int NOT NULL,
  `nama_desa` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `desa`
--

INSERT INTO `desa` (`id`, `id_kecamatan`, `nama_desa`, `created_at`) VALUES
(1, 5, 'Desa Medalem', '2026-02-07 04:08:19'),
(2, 5, 'Desa Jatisari', '2026-02-07 04:08:19'),
(3, 5, 'Desa Kaligede', '2026-02-07 04:08:19'),
(4, 5, 'Desa Banyuurip', '2026-02-07 04:08:19'),
(5, 5, 'Desa Leran', '2026-02-07 04:08:19'),
(6, 5, 'Desa Wonosari', '2026-02-06 21:08:19'),
(7, 5, 'Desa Sendang', '2026-02-06 21:08:19'),
(8, 5, 'Desa Wanglukulon', '2026-02-06 21:08:19'),
(9, 5, 'Desa Wangluwetan', '2026-02-06 21:08:19'),
(10, 5, 'Desa Sidoharjo', '2026-02-06 21:08:19'),
(11, 5, 'Desa Rayung', '2026-02-06 21:08:19'),
(12, 5, 'Desa Katerban', '2026-02-06 21:08:19');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_bantuan`
--

CREATE TABLE `jenis_bantuan` (
  `id` int NOT NULL,
  `nama` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `jenis_bantuan`
--

INSERT INTO `jenis_bantuan` (`id`, `nama`) VALUES
(9, 'ASPD'),
(7, 'BLT DD'),
(6, 'BLT Kesra'),
(2, 'BPNT'),
(5, 'BPNT Daerah'),
(10, 'Disabilitas Daerah'),
(8, 'Pakta Integritas Kades'),
(3, 'PBI JK'),
(4, 'PIP'),
(1, 'PKH');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kabupaten`
--

CREATE TABLE `kabupaten` (
  `id` int NOT NULL,
  `nama_kabupaten` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `kabupaten`
--

INSERT INTO `kabupaten` (`id`, `nama_kabupaten`, `created_at`) VALUES
(1, 'Kabupaten Tuban', '2026-02-07 04:08:19');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kecamatan`
--

CREATE TABLE `kecamatan` (
  `id` int NOT NULL,
  `id_kabupaten` int NOT NULL,
  `nama_kecamatan` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `kecamatan`
--

INSERT INTO `kecamatan` (`id`, `id_kabupaten`, `nama_kecamatan`, `created_at`) VALUES
(1, 1, 'Kecamatan Kenduruan', '2026-02-07 04:08:19'),
(2, 1, 'Kecamatan Jatirogo', '2026-02-07 04:08:19'),
(3, 1, 'Kecamatan Bangilan', '2026-02-07 04:08:19'),
(4, 1, 'Kecamatan Bancar', '2026-02-07 04:08:19'),
(5, 1, 'Kecamatan Senori', '2026-02-07 04:08:19'),
(6, 1, 'Kecamatan Tambakboyo', '2026-02-06 21:08:19'),
(7, 1, 'Kecamatan Singgahan', '2026-02-06 21:08:19'),
(8, 1, 'Kecamatan Kerek', '2026-02-06 21:08:19'),
(9, 1, 'Kecamatan Parengan', '2026-02-06 21:08:19'),
(10, 1, 'Kecamatan Montong', '2026-02-06 21:08:19'),
(11, 1, 'Kecamatan Soko', '2026-02-06 21:08:19'),
(12, 1, 'Kecamatan Jenu', '2026-02-06 21:08:19'),
(13, 1, 'Kecamatan Merakurak', '2026-02-06 21:08:19'),
(14, 1, 'Kecamatan Rengel', '2026-02-06 21:08:19'),
(15, 1, 'Kecamatan Semanding', '2026-02-06 21:08:19'),
(16, 1, 'Kecamatan Tuban', '2026-02-06 21:08:19'),
(17, 1, 'Kecamatan Plumpang', '2026-02-06 21:08:19'),
(18, 1, 'Kecamatan Palang', '2026-02-06 21:08:19'),
(19, 1, 'Kecamatan Widang', '2026-02-06 21:08:19'),
(20, 1, 'Kecamatan Grabagan', '2026-02-06 21:08:19');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int NOT NULL,
  `id_user` int NOT NULL,
  `id_pengaduan` int DEFAULT NULL,
  `pesan` text NOT NULL,
  `jenis` enum('pengaduan_masuk','status_update','tugas_baru') NOT NULL,
  `sudah_dibaca` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `penerima_bantuan`
--

CREATE TABLE `penerima_bantuan` (
  `id` int NOT NULL,
  `nik` varchar(32) NOT NULL,
  `kk` varchar(32) DEFAULT NULL,
  `nama` varchar(255) NOT NULL,
  `alamat` text,
  `rt_rw` varchar(50) DEFAULT NULL,
  `desa` varchar(150) DEFAULT NULL,
  `kecamatan` varchar(150) DEFAULT NULL,
  `kabupaten` varchar(150) DEFAULT NULL,
  `jenis_bantuan` varchar(50) NOT NULL,
  `keterangan` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengaduan`
--

CREATE TABLE `pengaduan` (
  `id` int NOT NULL,
  `id_user` int NOT NULL,
  `nama_pemohon` varchar(200) NOT NULL,
  `alamat_lengkap` text NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `kategori_pengaduan` enum('bantuan_sosial','konseling_rehabilitasi','rujukan_layanan') NOT NULL,
  `sub_kategori_pengaduan` varchar(100) DEFAULT NULL,
  `permasalahan` text NOT NULL,
  `status_pengaduan` enum('diterima','diproses','diteruskan','selesai') DEFAULT 'diterima',
  `id_admin_penanganan` int DEFAULT NULL,
  `tanggal_pengaduan` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_update` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `catatan_penanganan` text,
  `id_kabupaten` int DEFAULT NULL,
  `id_kecamatan` int DEFAULT NULL,
  `id_desa` int DEFAULT NULL,
  `upload_ktp` varchar(255) DEFAULT NULL,
  `upload_dokumen_lainnya` varchar(255) DEFAULT NULL,
  `upload_kk` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `pengaduan`
--

INSERT INTO `pengaduan` (`id`, `id_user`, `nama_pemohon`, `alamat_lengkap`, `no_hp`, `kategori_pengaduan`, `sub_kategori_pengaduan`, `permasalahan`, `status_pengaduan`, `id_admin_penanganan`, `tanggal_pengaduan`, `tanggal_update`, `catatan_penanganan`, `id_kabupaten`, `id_kecamatan`, `id_desa`, `upload_ktp`, `upload_dokumen_lainnya`, `upload_kk`) VALUES
(1, 35, 'Darto Suwolo', 'Dusun Krajan RT.01 RW.01', '081331121251', 'bantuan_sosial', 'PBI/KIS Non Aktif dan Reaktivasi', 'KIS saya tidak aktif, ingin melakukan Reaktivasi karena sangat membutuhkan', 'selesai', NULL, '2026-02-11 11:59:15', '2026-02-11 12:44:10', 'KIS sudah aktif dengan bantuan petugas', 1, 5, 11, 'ktp_35_1770811155.jpg', '', 'kk_35_1770811155.jpg'),
(2, 6, 'Darto Suprobo', 'Dusun Krajan RT.01 RW.01', '081331121251', 'bantuan_sosial', 'Pembaharuan Peringkat Kesejahteraan', 'Saya sekarang di Desil 6 apakah bisa mengajukan menjadi desil 2 ?', 'diterima', NULL, '2026-02-11 12:01:23', '2026-02-11 12:01:23', NULL, 1, 5, 1, 'ktp_6_1770811283.jpg', '', 'kk_6_1770811283.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengaduan_backup`
--

CREATE TABLE `pengaduan_backup` (
  `id` int NOT NULL DEFAULT '0',
  `id_user` int NOT NULL,
  `nama_pemohon` varchar(200) NOT NULL,
  `alamat_lengkap` text NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `kategori_pengaduan` enum('bantuan_sosial','konseling_rehabilitasi','rujukan_layanan') NOT NULL,
  `permasalahan` text NOT NULL,
  `status_pengaduan` enum('diterima','diproses','diteruskan','selesai') DEFAULT 'diterima',
  `id_admin_penanganan` int DEFAULT NULL,
  `tanggal_pengaduan` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_update` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `catatan_penanganan` text,
  `id_kabupaten` int DEFAULT NULL,
  `id_kecamatan` int DEFAULT NULL,
  `id_desa` int DEFAULT NULL,
  `upload_ktp` varchar(255) DEFAULT NULL,
  `upload_dokumen_lainnya` varchar(255) DEFAULT NULL,
  `upload_kk` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `riwayat_pengaduan`
--

CREATE TABLE `riwayat_pengaduan` (
  `id` int NOT NULL,
  `id_pengaduan` int NOT NULL,
  `id_admin` int NOT NULL,
  `status_sebelumnya` enum('diterima','diproses','diteruskan','selesai') DEFAULT NULL,
  `status_baru` enum('diterima','diproses','diteruskan','selesai') NOT NULL,
  `catatan` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `riwayat_pengaduan`
--

INSERT INTO `riwayat_pengaduan` (`id`, `id_pengaduan`, `id_admin`, `status_sebelumnya`, `status_baru`, `catatan`, `created_at`) VALUES
(1, 1, 3, 'diterima', 'diproses', 'Petugas sedang melakukan Verifikasi data pemohon', '2026-02-11 12:26:30'),
(2, 1, 3, 'diproses', 'diproses', 'Hasil verifikasi KIS pemohon dapat reaktivasi dengan syarat yang dapat dipenuhi, persyaratan disiapkan oleh petugas untuk dicukupi pemohon', '2026-02-11 12:38:56'),
(3, 1, 3, 'diproses', 'selesai', 'KIS sudah aktif dengan bantuan petugas', '2026-02-11 12:44:10');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(200) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text,
  `role` enum('superadmin','admin_kabupaten','admin_kecamatan','admin_desa','pemohon') DEFAULT 'pemohon',
  `id_kabupaten` int DEFAULT NULL,
  `id_kecamatan` int DEFAULT NULL,
  `id_desa` int DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT 'default.png',
  `status_aktif` tinyint(1) DEFAULT '1',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `nama_lengkap`, `no_hp`, `alamat`, `role`, `id_kabupaten`, `id_kecamatan`, `id_desa`, `foto_profil`, `status_aktif`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'superadmin', 'admin@pengaduan.go.id', '$2y$10$UoHQR2cX2Q4dANL76udX3.K5O0gYgcqQAwgOGZp30kMpzqSalcEl6', 'Administrator Sistem', NULL, NULL, 'superadmin', NULL, NULL, NULL, 'default.png', 1, '2026-02-11 21:53:36', '2026-02-07 04:08:19', '2026-02-11 14:53:36'),
(2, 'admin_tuban', 'admin.tuban@pengaduan.go.id', '$2y$10$m5dYgRLtzh0qz9FiLuiFZOIDcaHL3hshEyCgZKWTZ3vC5RLqpx04G', 'Admin Kabupaten Tuban', NULL, NULL, 'admin_kabupaten', 1, NULL, NULL, 'default.png', 1, '2026-02-08 18:57:14', '2026-02-07 04:08:19', '2026-02-08 11:57:14'),
(3, 'admin_kecamatan_senori', 'admin_kecamatan_senori@pengaduan.go.id', '$2y$10$qduHqWZ0/oEbOa2WII3M3O/TPWM061D7PyMfJ7eXotMRbu1dET28a', 'Admin Kecamatan Senori', NULL, NULL, 'admin_kecamatan', 1, 5, NULL, 'default.png', 1, '2026-02-11 21:51:44', '2026-02-07 04:08:20', '2026-02-11 14:51:44'),
(4, 'admin_desa_medalem', 'admin_desa_medalem@pengaduan.go.id', '$2y$10$W.zQ9rB5sh/bgmEOT/csEegj2zYRyf2i.Oun/AQ0qDuCA/eXFXlv6', 'Admin Desa Medalem', NULL, NULL, 'admin_desa', 1, 5, 1, 'default.png', 1, '2026-02-11 21:42:03', '2026-02-07 04:08:20', '2026-02-11 14:42:03'),
(6, 'dartosuprobo', 'dartosuprobo@gmail.com', '$2y$10$OstoBVCAPutCnS8TTNcPUuqtZR0woMMJhO5h/hZFzrxHAFrQqglIG', 'Darto Suprobo', '081331121251', 'Dusun Krajan RT.01 RW.01', 'pemohon', 1, 5, 1, 'default.png', 1, '2026-02-11 18:59:39', '2026-02-07 05:32:56', '2026-02-11 12:00:07'),
(7, 'pemohon_medalem1', 'pemohon_medalem1@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Darto Suprobo', '081331121251', 'Medalem, Senori', 'pemohon', 1, 5, 1, 'default.png', 1, NULL, '2026-02-08 11:19:54', '2026-02-08 11:19:54'),
(8, 'pemohon_medalem2', 'pemohon_medalem2@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siti Aminah', '081234567890', 'Medalem, Senori', 'pemohon', 1, 5, 1, 'default.png', 1, NULL, '2026-02-08 11:19:54', '2026-02-08 11:19:54'),
(9, 'pemohon_medalem3', 'pemohon_medalem3@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmad Fikri', '081111111111', 'Medalem, Senori', 'pemohon', 1, 5, 1, 'default.png', 1, NULL, '2026-02-08 11:22:49', '2026-02-08 11:22:49'),
(10, 'pemohon_medalem4', 'pemohon_medalem4@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rina Kurnia', '081111111112', 'Medalem, Senori', 'pemohon', 1, 5, 1, 'default.png', 1, NULL, '2026-02-08 11:22:49', '2026-02-08 11:22:49'),
(11, 'pemohon_medalem5', 'pemohon_medalem5@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Budi Santoso', '081111111113', 'Medalem, Senori', 'pemohon', 1, 5, 1, 'default.png', 1, NULL, '2026-02-08 11:22:49', '2026-02-08 11:22:49'),
(12, 'pemohon_medalem6', 'pemohon_medalem6@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sulastri', '081111111114', 'Medalem, Senori', 'pemohon', 1, 5, 1, 'default.png', 1, NULL, '2026-02-08 11:22:49', '2026-02-08 11:22:49'),
(13, 'pemohon_medalem7', 'pemohon_medalem7@mail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Yuni Astuti', '081111111115', 'Medalem, Senori', 'pemohon', 1, 5, 1, 'default.png', 1, NULL, '2026-02-08 11:22:49', '2026-02-08 11:22:49'),
(14, 'admin_kecamatan_kenduruan', 'admin_kecamatan_kenduruan@pengaduan.go.id', '$2y$10$YQOm/09SxSY59cnuew9Fzu0EfKGBx4iuIUoFvP8aK..FdPveE0xYi', 'Admin Kecamatan Kenduruan', NULL, NULL, 'admin_kecamatan', 1, 1, NULL, 'default.png', 1, NULL, '2026-02-08 12:33:03', '2026-02-08 12:33:03'),
(15, 'admin_kecamatan_bangilan', 'admin_kecamatan_bangilan@pengaduan.go.id', '$2y$10$iekdAFHNioHe02C5u/k8Y.e.9p0zibEubyQ0crzEIlPkTSQLO1Fky', 'Admin Kecamatan Bangilan', NULL, NULL, 'admin_kecamatan', 1, 3, NULL, 'default.png', 1, NULL, '2026-02-08 12:34:10', '2026-02-08 12:34:10'),
(16, 'admin_kecamatan_parengan', 'admin_kecamatan_parengan@pengaduan.go.id', '$2y$10$D4QU.dPfd4Iw7QbgNXfVceOoq8q25J19OpvimzoLL1SL65spc.WuO', 'Admin Kecamatan Parengan', NULL, NULL, 'admin_kecamatan', 1, 9, NULL, 'default.png', 1, NULL, '2026-02-08 12:35:27', '2026-02-08 12:35:27'),
(17, 'admin_kecamatan_jatirogo', 'admin_kecamatan_jatirogo@pengaduan.go.id', '$2y$10$kB3Iouc..hnvowBHWddsme68Nrks.n6wAnAz8QaA1gS40zMY7UbZy', 'Admin Kecamatan Jatirogo', NULL, NULL, 'admin_kecamatan', 1, 2, NULL, 'default.png', 1, NULL, '2026-02-08 12:37:12', '2026-02-08 12:37:12'),
(18, 'admin_kecamatan_bancar', 'admin_kecamatan_bancar@pengaduan.go.id', '$2y$10$edVRoUIklRpq4v6ijg6zReeNtbmUbBcEfXZz8zr1cNZKNgDGWDNVe', 'Admin Kecamatan Bancar', NULL, NULL, 'admin_kecamatan', 1, 4, NULL, 'default.png', 1, NULL, '2026-02-08 12:38:17', '2026-02-08 12:38:17'),
(19, 'admin_kecamatan_tambakboyo', 'admin_kecamatan_tambakboyo@pengaduan.go.id', '$2y$10$Si6w53UXKZiPOSKw4O4sCuHPd6d5yzFe3Ot3qLt8icP5tlNlH1emq', 'Admin Kecamatan Tambakboyo', NULL, NULL, 'admin_kecamatan', 1, 6, NULL, 'default.png', 1, NULL, '2026-02-08 12:39:54', '2026-02-08 12:39:54'),
(20, 'admin_kecamatan_singgahan', 'admin_kecamatan_singgahan@pengaduan.go.id', '$2y$10$tYWfrXYAHo4WT.2MVFuMJuH0Cdf1wVZnLmJvVXPoWnbVJ2IsXjHSm', 'Admin Kecamatan Singgahan', NULL, NULL, 'admin_kecamatan', 1, 7, NULL, 'default.png', 1, NULL, '2026-02-08 12:41:15', '2026-02-08 12:41:15'),
(21, 'admin_kecamatan_kerek', 'admin_kecamatan_kerek@pengaduan.go.id', '$2y$10$xJp4I0/1VoBlPxtQ71xu5OHHF7o6FOELo8SmDkydCdnNJTBNb/qG6', 'Admin Kecamatan Kerek', NULL, NULL, 'admin_kecamatan', 1, 8, NULL, 'default.png', 1, NULL, '2026-02-08 12:42:13', '2026-02-08 12:42:13'),
(23, 'admin_kecamatan_montong', 'admin_kecamatan_montong@pengaduan.go.id', '$2y$10$xCJPlpcgFEZ2SfNfUWs5xufFCkcdp.gTnHhugVH/Nx80Tq4xllkhe', 'Admin Kecamatan Montong', NULL, NULL, 'admin_kecamatan', 1, 10, NULL, 'default.png', 1, NULL, '2026-02-08 12:45:31', '2026-02-08 12:45:31'),
(24, 'admin_kecamatan_soko', 'admin_kecamatan_soko@pengaduan.go.id', '$2y$10$UJbdKRL8jfgqXRGVND7rZOA7eDE5Xljr96etD0R6ZcrbyUdXXPLF2', 'Admin Kecamatan Soko', NULL, NULL, 'admin_kecamatan', 1, 11, NULL, 'default.png', 1, NULL, '2026-02-08 12:46:20', '2026-02-08 12:46:20'),
(25, 'admin_kecamatan_jenu', 'admin_kecamatan_jenu@pengaduan.go.id', '$2y$10$LU94GNvnUZq7qZ.W.eKXq.AJy3e6DO6QrxkSAkS8iKK/m.bGtX1u2', 'Admin Kecamatan Jenu', NULL, NULL, 'admin_kecamatan', 1, 12, NULL, 'default.png', 1, NULL, '2026-02-08 12:47:15', '2026-02-08 12:47:15'),
(26, 'admin_kecamatan_merakurak', 'admin_kecamatan_merakurak@pengaduan.go.id', '$2y$10$i2RCW4Ejp5BgAMY0yafcze9Jfx2ImAek.TOMTtpkdlo8XfX3A8D0u', 'Admin Kecamatan Merakurak', NULL, NULL, 'admin_kecamatan', 1, 13, NULL, 'default.png', 1, NULL, '2026-02-08 12:48:03', '2026-02-08 12:48:03'),
(27, 'admin_kecamatan_rengel', 'admin_kecamatan_rengel@pengaduan.go.id', '$2y$10$gclDg11jf6AfPnSk92xuN.1Crxfq/nLNNrhHt8pxXhXjabHC.K61a', 'Admin Kecamatan Rengel', NULL, NULL, 'admin_kecamatan', 1, 14, NULL, 'default.png', 1, NULL, '2026-02-08 12:49:03', '2026-02-08 12:49:03'),
(28, 'admin_kecamatan_semanding', 'admin_kecamatan_semanding@pengaduan.go.id', '$2y$10$BCCn4Agu6d11WTAgp5QiK.WXkmcAphSsjPNE6gc911wNAbxZS4e2e', 'Admin Kecamatan Semanding', NULL, NULL, 'admin_kecamatan', 1, 15, NULL, 'default.png', 1, NULL, '2026-02-08 12:49:51', '2026-02-08 12:49:51'),
(29, 'admin_kecamatan_tuban', 'admin_kecamatan_tuban@pengaduan.go.id', '$2y$10$hyT1PkeKUgdqev/QD6nVHeWhVUq3Pv77Ym20TmNzOyOxljWBaA.qG', 'Admin Kecamatan Tuban', NULL, NULL, 'admin_kecamatan', 1, 16, NULL, 'default.png', 1, NULL, '2026-02-08 12:50:30', '2026-02-08 12:50:30'),
(31, 'admin_kecamatan_plumpang', 'admin_kecamatan_plumpang@pengaduan.go.id', '$2y$10$ZrJQ/wSR/NBMpa1VNbPuf.LjAu3W.l2P8iX2UY.x5l3JdnLaY0TF.', 'Admin Kecamatan Plumpang', NULL, NULL, 'admin_kecamatan', 1, 17, NULL, 'default.png', 1, NULL, '2026-02-08 12:52:05', '2026-02-08 12:52:05'),
(32, 'admin_kecamatan_palang', 'admin_kecamatan_palang@pengaduan.go.id', '$2y$10$oTWGfQaQoZgTesYbjkP1JOyMI/Ymb5ISfYb3NnnW9ulL5nsRTArVm', 'Admin Kecamatan Palang', NULL, NULL, 'admin_kecamatan', 1, 18, NULL, 'default.png', 1, NULL, '2026-02-08 12:53:07', '2026-02-08 12:53:07'),
(33, 'admin_kecamatan_widang', 'admin_kecamatan_widang@pengaduan.go.id', '$2y$10$tStLHl4AQvMvGnfhf8/AS.8agFZwq24tKmZ0yVShGTYGDA/qo5NkG', 'Admin Kecamatan Widang', NULL, NULL, 'admin_kecamatan', 1, 19, NULL, 'default.png', 1, NULL, '2026-02-08 12:53:52', '2026-02-08 12:53:52'),
(34, 'admin_kecamatan_grabagan', 'admin_kecamatan_grabagan@pengaduan.go.id', '$2y$10$4T4I1Z23xUbclLDTWKEE0e9O0MHbYu7cFVgiu2SL3t.Fn00b8K60e', 'Admin Kecamatan Grabagan', NULL, NULL, 'admin_kecamatan', 1, 20, NULL, 'default.png', 1, NULL, '2026-02-08 12:54:33', '2026-02-08 12:54:33'),
(35, 'dartosuwolo', 'dartosuwolo@gmail.com', '$2y$10$H2xWKJ08OttoWg5oOx2GGOg0SyqzJSBUUzj.6bhQZ20d4JbpexSHG', 'Darto Suwolo', '081331121251', 'Dusun Krajan RT.01 RW.01', 'pemohon', 1, 5, 11, 'default.png', 1, '2026-02-11 21:32:24', '2026-02-11 11:52:38', '2026-02-11 14:32:24'),
(36, 'admin_desa_rayung', 'admin_desa_rayung@gmail.com', '$2y$10$BHlE.OtX5D0aRRyxQDWhS.FbICUZVc33yhKcbIE30Y576H22nwS4G', 'Admin Desa Rayung', NULL, NULL, 'admin_desa', 1, 5, 11, 'default.png', 1, '2026-02-11 21:55:05', '2026-02-11 14:54:49', '2026-02-11 14:55:05');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `actor_id` (`actor_id`),
  ADD KEY `target_user_id` (`target_user_id`);

--
-- Indeks untuk tabel `desa`
--
ALTER TABLE `desa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_kecamatan` (`id_kecamatan`);

--
-- Indeks untuk tabel `jenis_bantuan`
--
ALTER TABLE `jenis_bantuan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indeks untuk tabel `kabupaten`
--
ALTER TABLE `kabupaten`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kecamatan`
--
ALTER TABLE `kecamatan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_kabupaten` (`id_kabupaten`);

--
-- Indeks untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `penerima_bantuan`
--
ALTER TABLE `penerima_bantuan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nik` (`nik`),
  ADD KEY `jenis_bantuan` (`jenis_bantuan`);

--
-- Indeks untuk tabel `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `riwayat_pengaduan`
--
ALTER TABLE `riwayat_pengaduan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_pengaduan` (`id_pengaduan`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `desa`
--
ALTER TABLE `desa`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `jenis_bantuan`
--
ALTER TABLE `jenis_bantuan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `kabupaten`
--
ALTER TABLE `kabupaten`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `kecamatan`
--
ALTER TABLE `kecamatan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `penerima_bantuan`
--
ALTER TABLE `penerima_bantuan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pengaduan`
--
ALTER TABLE `pengaduan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `riwayat_pengaduan`
--
ALTER TABLE `riwayat_pengaduan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `desa`
--
ALTER TABLE `desa`
  ADD CONSTRAINT `desa_ibfk_1` FOREIGN KEY (`id_kecamatan`) REFERENCES `kecamatan` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `kecamatan`
--
ALTER TABLE `kecamatan`
  ADD CONSTRAINT `kecamatan_ibfk_1` FOREIGN KEY (`id_kabupaten`) REFERENCES `kabupaten` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD CONSTRAINT `pengaduan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `riwayat_pengaduan`
--
ALTER TABLE `riwayat_pengaduan`
  ADD CONSTRAINT `riwayat_pengaduan_ibfk_1` FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
