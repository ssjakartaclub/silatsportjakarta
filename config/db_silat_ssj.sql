-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 03, 2026 at 03:13 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_silat_ssj`
--

-- --------------------------------------------------------

--
-- Table structure for table `absen_pelatih`
--

CREATE TABLE `absen_pelatih` (
  `id` int(11) NOT NULL,
  `id_pelatih` int(11) NOT NULL,
  `id_cabang` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('Hadir','Izin','Sakit','Alpa') NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `absen_siswa`
--

CREATE TABLE `absen_siswa` (
  `id` int(11) NOT NULL,
  `id_atlet` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `id_sesi` int(11) NOT NULL,
  `status_kehadiran` enum('Hadir','Izin','Sakit','Alpa') NOT NULL DEFAULT 'Hadir',
  `status_bayar` enum('Lunas','Belum Bayar') NOT NULL DEFAULT 'Lunas',
  `nominal_bayar` decimal(10,2) NOT NULL,
  `tanggal_bayar` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `atlet`
--

CREATE TABLE `atlet` (
  `id` int(11) NOT NULL,
  `nama_atlet` varchar(100) NOT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') NOT NULL,
  `tempat_lahir` varchar(100) NOT NULL,
  `tanggal_lahir` date NOT NULL,
  `id_cabang` int(11) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `file_kk` varchar(255) DEFAULT NULL,
  `file_kia` varchar(255) DEFAULT NULL,
  `file_akte` varchar(255) DEFAULT NULL,
  `status` enum('Aktif','Nonaktif') DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `kategori_usia` varchar(50) NOT NULL DEFAULT 'Pra-Remaja',
  `sabuk` varchar(50) NOT NULL DEFAULT 'Putih',
  `no_hp_ortu` varchar(255) DEFAULT NULL,
  `id_sesi_latihan` int(11) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `status_registrasi` varchar(50) NOT NULL DEFAULT 'Belum Bayar',
  `nominal_registrasi` decimal(10,2) NOT NULL DEFAULT 0.00,
  `kelas` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `atlet`
--

INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES
(8, 'Sahira Aaleyah Rijal', 'Laki-laki', 'Jakarta', '2012-06-20', 2, '1780490021_foto_sahira_aaleyah_rijal.jpg', NULL, '1780490021_file_kia_sahira_aaleyah_rijal.jpg', '1780490021_file_akte_sahira_aaleyah_rijal.jpg', 'Aktif', '2026-06-03 12:30:44', 'Usia Dini', 'Biru', '-', NULL, '-', 'Gratis', 0.00, '5A');

-- --------------------------------------------------------

--
-- Table structure for table `atlet_cabang`
--

CREATE TABLE `atlet_cabang` (
  `id_atlet` int(11) NOT NULL,
  `id_cabang` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `atlet_cabang`
--

INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES
(8, 2);

-- --------------------------------------------------------

--
-- Table structure for table `cabang`
--

CREATE TABLE `cabang` (
  `id` int(11) NOT NULL,
  `nama_cabang` varchar(100) NOT NULL,
  `tipe` enum('Sekolah','Klub') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `gaji_pelatih` decimal(10,2) NOT NULL DEFAULT 100000.00,
  `lokasi` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `tahap_latihan` enum('Umum','Khusus','Pra-Kompetisi') NOT NULL DEFAULT 'Umum',
  `hari_latihan` varchar(255) DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cabang`
--

INSERT INTO `cabang` (`id`, `nama_cabang`, `tipe`, `created_at`, `gaji_pelatih`, `lokasi`, `logo`, `tahap_latihan`, `hari_latihan`, `jam_mulai`, `jam_selesai`) VALUES
(1, 'SDN Kebon Baru 09', 'Sekolah', '2026-06-02 12:06:39', 100000.00, 'Jl. Asem Baris II No.5, RT.9/RW.5, Kb. Baru, Kec. Tebet, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12830', NULL, 'Umum', 'Selasa', '13:00:00', '14:30:00'),
(2, 'SDN Kebon Baru 11', 'Sekolah', '2026-06-02 12:07:24', 100000.00, 'Jl. H No.39a, RT.3/RW.8, Kebon Baru, Tebet, South Jakarta City, Jakarta 12830', NULL, 'Umum', 'Selasa', '15:00:00', '16:30:00'),
(3, 'SDN Cipinang Muara 18', 'Sekolah', '2026-06-02 12:08:21', 100000.00, 'Komplek, Jl. D, Jl. Cipinang Indah, RT.10/RW.13, Cipinang Muara, Kecamatan Jatinegara, Kota Jakarta Timur, Daerah Khusus Ibukota Jakarta 13420', NULL, 'Umum', 'Senin', '15:00:00', '16:30:00'),
(4, 'SDN Cipinang Besar Selatan 04', 'Sekolah', '2026-06-02 12:09:43', 100000.00, 'Jl. Cipinang Jaya II No.1, RT.9/RW.7, Cipinang Besar Sel., Kecamatan Jatinegara, Kota Jakarta Timur, Daerah Khusus Ibukota Jakarta 13410', NULL, 'Umum', 'Kamis', '15:00:00', '16:30:00'),
(5, 'Pusat Kebon Baru', 'Klub', '2026-06-02 12:10:40', 150000.00, 'Jl. Asem Baris II No.5, RT.9/RW.5, Kb. Baru, Kec. Tebet, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12830', NULL, 'Umum', 'Minggu', '08:00:00', '10:00:00'),
(6, 'SDN Tugu 3 Cimanggis', 'Sekolah', '2026-06-03 12:43:57', 100000.00, 'Tugu, Kota Depok, Jawa Barat', NULL, 'Umum', 'Jumat', '15:00:00', '17:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `kejuaraan`
--

CREATE TABLE `kejuaraan` (
  `id` int(11) NOT NULL,
  `nama_kejuaraan` varchar(150) NOT NULL,
  `tanggal` date NOT NULL,
  `biaya` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tempat` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `tingkat_kejuaraan` varchar(100) DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kejuaraan`
--

INSERT INTO `kejuaraan` (`id`, `nama_kejuaraan`, `tanggal`, `biaya`, `tempat`, `created_at`, `tingkat_kejuaraan`, `tanggal_selesai`) VALUES
(1, 'O2SN Tebet', '2026-05-06', 0.00, 'SD IT Al-Ijtihad', '2026-06-03 13:10:20', 'Kecamatan', '2026-05-06');

-- --------------------------------------------------------

--
-- Table structure for table `materi_latihan`
--

CREATE TABLE `materi_latihan` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `materi` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_cabang` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pelatih`
--

CREATE TABLE `pelatih` (
  `id` int(11) NOT NULL,
  `nama_pelatih` varchar(100) NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `status` enum('Aktif','Nonaktif') DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `rekening_bank` varchar(500) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `spesialisasi` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pelatih`
--

INSERT INTO `pelatih` (`id`, `nama_pelatih`, `no_telepon`, `status`, `created_at`, `rekening_bank`, `alamat`, `foto`, `bio`, `spesialisasi`) VALUES
(2, 'Afta Aulia Mifdah', '', 'Aktif', '2026-06-03 11:52:36', NULL, NULL, NULL, NULL, NULL),
(3, 'Wicaksono Ikhsan Utomo, S.Kom.', '03879795778', 'Aktif', '2026-06-03 11:53:06', '[{\"bank\":\"Dana\",\"no_rek\":\"083879795778\",\"nama\":\"Wicaksono Ikhsan Utomo\"}]', 'Puri Bukit Depok Blok S5/17, Sasakpanjang, Tajurhalang, Bogor', '1780490149_pelatih_wicaksono_ikhsan_utomo__s_kom_.jpg', '', 'Seni Tunggal'),
(4, 'Muhammad Abdul Ghofur, S.Kom.,Gr.', '', 'Aktif', '2026-06-03 11:53:42', NULL, NULL, NULL, NULL, NULL),
(5, 'Thalitha Almira, S.Pd.', '', 'Aktif', '2026-06-03 11:54:02', NULL, NULL, NULL, NULL, NULL),
(6, 'Lalu Bajang Noviard, S.Pd.', '', 'Aktif', '2026-06-03 11:54:47', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pemasukan`
--

CREATE TABLE `pemasukan` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nominal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_pelatih`
--

CREATE TABLE `pengajuan_pelatih` (
  `id` int(11) NOT NULL,
  `nama_sekolah` varchar(150) NOT NULL,
  `nama_kontak` varchar(100) NOT NULL,
  `no_whatsapp` varchar(25) NOT NULL,
  `alamat` text NOT NULL,
  `maksud_tujuan` text NOT NULL,
  `status` enum('Pending','Dihubungi','Disetujui','Ditolak') DEFAULT 'Pending',
  `catatan_admin` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengeluaran`
--

CREATE TABLE `pengeluaran` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nominal` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pertandingan`
--

CREATE TABLE `pertandingan` (
  `id` int(11) NOT NULL,
  `id_atlet` int(11) NOT NULL,
  `nama_pertandingan` varchar(150) NOT NULL,
  `tanggal` date NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `kelas` varchar(50) NOT NULL,
  `prestasi` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `biaya_pendaftaran` decimal(10,2) NOT NULL DEFAULT 0.00,
  `id_pengeluaran` int(11) DEFAULT NULL,
  `tipe_pembayaran` varchar(50) NOT NULL DEFAULT 'Atlet Mandiri',
  `status_pembayaran` varchar(50) NOT NULL DEFAULT 'Belum Bayar',
  `id_pemasukan` int(11) DEFAULT NULL,
  `id_kejuaraan` int(11) DEFAULT NULL,
  `nominal_dibayar` decimal(10,2) NOT NULL DEFAULT 0.00,
  `pesilat_terbaik` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pertandingan`
--

INSERT INTO `pertandingan` (`id`, `id_atlet`, `nama_pertandingan`, `tanggal`, `kategori`, `kelas`, `prestasi`, `keterangan`, `created_at`, `biaya_pendaftaran`, `id_pengeluaran`, `tipe_pembayaran`, `status_pembayaran`, `id_pemasukan`, `id_kejuaraan`, `nominal_dibayar`, `pesilat_terbaik`) VALUES
(3, 8, 'O2SN Tebet', '2026-05-06', 'Seni', 'Tunggal', 'Partisipasi', '', '2026-06-03 13:10:45', 0.00, NULL, 'Atlet Mandiri', 'Lunas', NULL, 1, 0.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `raport_atlet`
--

CREATE TABLE `raport_atlet` (
  `id` int(11) NOT NULL,
  `id_atlet` int(11) NOT NULL,
  `periode_label` varchar(30) NOT NULL COMMENT 'Contoh: Jan-Jun 2026',
  `periode_dari` date NOT NULL,
  `periode_sampai` date NOT NULL,
  `nilai_kehadiran` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-100',
  `nilai_teknik` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `nilai_fisik` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `nilai_mental` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `nilai_disiplin` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `tingkat_sabuk_awal` varchar(50) DEFAULT NULL,
  `tingkat_sabuk_akhir` varchar(50) DEFAULT NULL,
  `total_kehadiran` int(11) NOT NULL DEFAULT 0,
  `total_absen` int(11) NOT NULL DEFAULT 0,
  `jumlah_kejuaraan` int(11) NOT NULL DEFAULT 0,
  `prestasi_terbaik` varchar(100) DEFAULT NULL,
  `catatan_pelatih` text DEFAULT NULL,
  `rekomendasi` text DEFAULT NULL,
  `status` enum('Draft','Diterbitkan') NOT NULL DEFAULT 'Draft',
  `dibuat_oleh` int(11) DEFAULT NULL COMMENT 'users.id',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `total_alpa` int(11) NOT NULL DEFAULT 0,
  `total_izin` int(11) NOT NULL DEFAULT 0,
  `total_sakit` int(11) NOT NULL DEFAULT 0,
  `nilai_kemampuan_huruf` enum('A','B','C') NOT NULL DEFAULT 'B',
  `nilai_sikap_huruf` enum('A','B','C') NOT NULL DEFAULT 'B',
  `nilai_keaktifan_huruf` enum('A','B','C') NOT NULL DEFAULT 'B',
  `nilai_kemampuan` varchar(5) DEFAULT NULL,
  `nilai_sikap` varchar(5) DEFAULT NULL,
  `nilai_keaktifan` varchar(5) DEFAULT NULL,
  `nilai_keseluruhan` varchar(5) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sesi_latihan`
--

CREATE TABLE `sesi_latihan` (
  `id` int(11) NOT NULL,
  `nama_sesi` varchar(100) NOT NULL,
  `durasi_menit` int(11) NOT NULL,
  `biaya` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sesi_latihan`
--

INSERT INTO `sesi_latihan` (`id`, `nama_sesi`, `durasi_menit`, `biaya`, `created_at`) VALUES
(1, 'Sesi 60 Menit', 60, 15000.00, '2026-06-02 12:41:46'),
(2, 'Sesi 90 Menit', 90, 20000.00, '2026-06-02 12:41:46');

-- --------------------------------------------------------

--
-- Table structure for table `ssj_settings`
--

CREATE TABLE `ssj_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ssj_settings`
--

INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES
(1, 'site_title', 'Silat Sport Jakarta', '2026-06-01 11:16:41'),
(2, 'site_description', 'Portal resmi Silat Sport Jakarta (SSJ) - Wadah Pembinaan Prestasi dan Pelatihan Pencak Silat Indonesia Terbaik.', '2026-06-01 11:16:41'),
(3, 'hero_heading', 'Cetak Generasi Berprestasi Bersama Silat Sport Jakarta', '2026-06-01 11:16:41'),
(4, 'hero_subheading', 'Kami menyediakan pelatih pencak silat profesional bersertifikasi untuk sekolah, instansi, dan klub privat.', '2026-06-01 11:16:41'),
(5, 'contact_whatsapp', '628123456789', '2026-06-01 11:16:41'),
(6, 'about_text', 'Silat Sport Jakarta (SSJ) didirikan untuk melatih fisik, mental, disiplin, dan prestasi atlet pencak silat dari tingkat dasar hingga kejuaraan nasional. Kami bekerjasama dengan puluhan sekolah di Jakarta untuk ekstrakurikuler silat.', '2026-06-01 11:16:41'),
(7, 'landing_banners', '[]', '2026-06-01 15:54:29'),
(8, 'landing_gallery', '[]', '2026-06-01 15:54:52'),
(9, 'social_instagram', 'https://www.instagram.com/silatsportjakarta', '2026-06-01 16:26:09'),
(10, 'social_tiktok', 'https://www.tiktok.com/@silatsportjakarta', '2026-06-01 16:26:09');

-- --------------------------------------------------------

--
-- Table structure for table `tingkatan_sabuk`
--

CREATE TABLE `tingkatan_sabuk` (
  `id` int(11) NOT NULL,
  `nama_sabuk` varchar(50) NOT NULL,
  `warna_hex` varchar(7) NOT NULL DEFAULT '#ffffff',
  `urutan` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tingkatan_sabuk`
--

INSERT INTO `tingkatan_sabuk` (`id`, `nama_sabuk`, `warna_hex`, `urutan`, `created_at`) VALUES
(1, 'Putih', '#ffffff', 1, '2026-06-02 00:08:18'),
(2, 'Kuning', '#eab308', 2, '2026-06-02 00:08:18'),
(3, 'Biru', '#2563eb', 3, '2026-06-02 00:08:18'),
(4, 'Merah', '#ef4444', 4, '2026-06-02 00:13:28');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','pelatih','atlet','headcoach') NOT NULL,
  `pelatih_id` int(11) DEFAULT NULL,
  `atlet_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_active` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES
(1, 'admin', '$2y$10$4X8kAxKX01E3ek5S/JMawOBHnNmrv5zSojcjA/aDfnjLiIPw8XJaO', 'admin', NULL, NULL, '2026-06-01 11:25:32', '2026-06-03 13:12:51'),
(17, 'afta', '$2y$10$MJFJYSBDirssQT4gGMKWcu7C/chKEpc9c6yiCIPcTQ9ClxJsPz6nm', 'pelatih', 2, NULL, '2026-06-03 11:52:36', NULL),
(18, 'wicak', '$2y$10$cQ8zSoTrYAwClYt7OdWx2u4Z1I2XIla6uzjHn2OXcHzZGb68zfMuW', 'pelatih', 3, NULL, '2026-06-03 11:53:06', '2026-06-03 12:42:46'),
(19, 'ghofur', '$2y$10$oruA40k/svyK2kjaenTszOPvq13Z4qgUV5Ie8TJbx8.PrZcF0Ae1q', 'headcoach', 4, NULL, '2026-06-03 11:53:43', NULL),
(20, 'thalitha', '$2y$10$2Eh/yD7gMU4tXCoRo04C6Oiipg72k7/8lU81ELjw.iucP1sSms/3O', 'pelatih', 5, NULL, '2026-06-03 11:54:02', NULL),
(21, 'bajang', '$2y$10$J1eeYXJPY/RYbmZHpHbTveZfD7SncmAWzwbYySDFAFnP7H6BrTUiK', 'headcoach', 6, NULL, '2026-06-03 11:54:48', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absen_pelatih`
--
ALTER TABLE `absen_pelatih`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_pelatih` (`id_pelatih`),
  ADD KEY `id_cabang` (`id_cabang`);

--
-- Indexes for table `absen_siswa`
--
ALTER TABLE `absen_siswa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_atlet` (`id_atlet`),
  ADD KEY `id_sesi` (`id_sesi`);

--
-- Indexes for table `atlet`
--
ALTER TABLE `atlet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_cabang` (`id_cabang`);

--
-- Indexes for table `atlet_cabang`
--
ALTER TABLE `atlet_cabang`
  ADD PRIMARY KEY (`id_atlet`,`id_cabang`),
  ADD KEY `id_cabang` (`id_cabang`);

--
-- Indexes for table `cabang`
--
ALTER TABLE `cabang`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kejuaraan`
--
ALTER TABLE `kejuaraan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `materi_latihan`
--
ALTER TABLE `materi_latihan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tanggal_cabang` (`tanggal`,`id_cabang`);

--
-- Indexes for table `pelatih`
--
ALTER TABLE `pelatih`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pemasukan`
--
ALTER TABLE `pemasukan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pengajuan_pelatih`
--
ALTER TABLE `pengajuan_pelatih`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pengeluaran`
--
ALTER TABLE `pengeluaran`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pertandingan`
--
ALTER TABLE `pertandingan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_atlet` (`id_atlet`);

--
-- Indexes for table `raport_atlet`
--
ALTER TABLE `raport_atlet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_atlet` (`id_atlet`);

--
-- Indexes for table `sesi_latihan`
--
ALTER TABLE `sesi_latihan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ssj_settings`
--
ALTER TABLE `ssj_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `tingkatan_sabuk`
--
ALTER TABLE `tingkatan_sabuk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_sabuk` (`nama_sabuk`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `pelatih_id` (`pelatih_id`),
  ADD KEY `atlet_id` (`atlet_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absen_pelatih`
--
ALTER TABLE `absen_pelatih`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `absen_siswa`
--
ALTER TABLE `absen_siswa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `atlet`
--
ALTER TABLE `atlet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `cabang`
--
ALTER TABLE `cabang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `kejuaraan`
--
ALTER TABLE `kejuaraan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `materi_latihan`
--
ALTER TABLE `materi_latihan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pelatih`
--
ALTER TABLE `pelatih`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pemasukan`
--
ALTER TABLE `pemasukan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengajuan_pelatih`
--
ALTER TABLE `pengajuan_pelatih`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengeluaran`
--
ALTER TABLE `pengeluaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pertandingan`
--
ALTER TABLE `pertandingan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `raport_atlet`
--
ALTER TABLE `raport_atlet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sesi_latihan`
--
ALTER TABLE `sesi_latihan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ssj_settings`
--
ALTER TABLE `ssj_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `tingkatan_sabuk`
--
ALTER TABLE `tingkatan_sabuk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `absen_pelatih`
--
ALTER TABLE `absen_pelatih`
  ADD CONSTRAINT `absen_pelatih_ibfk_1` FOREIGN KEY (`id_pelatih`) REFERENCES `pelatih` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `absen_pelatih_ibfk_2` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `absen_siswa`
--
ALTER TABLE `absen_siswa`
  ADD CONSTRAINT `absen_siswa_ibfk_1` FOREIGN KEY (`id_atlet`) REFERENCES `atlet` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `absen_siswa_ibfk_2` FOREIGN KEY (`id_sesi`) REFERENCES `sesi_latihan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `atlet`
--
ALTER TABLE `atlet`
  ADD CONSTRAINT `atlet_ibfk_1` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `atlet_cabang`
--
ALTER TABLE `atlet_cabang`
  ADD CONSTRAINT `atlet_cabang_ibfk_1` FOREIGN KEY (`id_atlet`) REFERENCES `atlet` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `atlet_cabang_ibfk_2` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pertandingan`
--
ALTER TABLE `pertandingan`
  ADD CONSTRAINT `pertandingan_ibfk_1` FOREIGN KEY (`id_atlet`) REFERENCES `atlet` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `raport_atlet`
--
ALTER TABLE `raport_atlet`
  ADD CONSTRAINT `raport_atlet_ibfk_1` FOREIGN KEY (`id_atlet`) REFERENCES `atlet` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`pelatih_id`) REFERENCES `pelatih` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`atlet_id`) REFERENCES `atlet` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
