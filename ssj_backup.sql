SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `absen_pelatih`;
CREATE TABLE `absen_pelatih` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pelatih` int(11) NOT NULL,
  `id_cabang` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('Hadir','Izin','Sakit','Alpa') NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_pelatih` (`id_pelatih`),
  KEY `id_cabang` (`id_cabang`),
  CONSTRAINT `absen_pelatih_ibfk_1` FOREIGN KEY (`id_pelatih`) REFERENCES `pelatih` (`id`) ON DELETE CASCADE,
  CONSTRAINT `absen_pelatih_ibfk_2` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `absen_siswa`;
CREATE TABLE `absen_siswa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_atlet` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `id_sesi` int(11) NOT NULL,
  `status_kehadiran` enum('Hadir','Izin','Sakit','Alpa') NOT NULL DEFAULT 'Hadir',
  `status_bayar` enum('Lunas','Belum Bayar') NOT NULL DEFAULT 'Lunas',
  `nominal_bayar` decimal(10,2) NOT NULL,
  `tanggal_bayar` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_cabang` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_atlet` (`id_atlet`),
  KEY `id_sesi` (`id_sesi`),
  KEY `fk_absen_cabang` (`id_cabang`),
  CONSTRAINT `absen_siswa_ibfk_1` FOREIGN KEY (`id_atlet`) REFERENCES `atlet` (`id`) ON DELETE CASCADE,
  CONSTRAINT `absen_siswa_ibfk_2` FOREIGN KEY (`id_sesi`) REFERENCES `sesi_latihan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_absen_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `atlet`;
CREATE TABLE `atlet` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_atlet` varchar(100) NOT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `id_cabang` int(11) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `file_kk` varchar(255) DEFAULT NULL,
  `file_kia` varchar(255) DEFAULT NULL,
  `file_akte` varchar(255) DEFAULT NULL,
  `status` enum('Aktif','Nonaktif','Cuti') NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `kategori_usia` varchar(50) NOT NULL DEFAULT 'Pra-Remaja',
  `sabuk` varchar(50) NOT NULL DEFAULT 'Putih',
  `no_hp_ortu` varchar(255) DEFAULT NULL,
  `id_sesi_latihan` int(11) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `status_registrasi` varchar(50) NOT NULL DEFAULT 'Belum Bayar',
  `nominal_registrasi` decimal(10,2) NOT NULL DEFAULT 0.00,
  `kelas` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_cabang` (`id_cabang`),
  CONSTRAINT `atlet_ibfk_1` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=144 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('8', 'Sahira Aaleyah Rijal', 'Laki-laki', 'Jakarta', '2012-06-20', '2', '1780490021_foto_sahira_aaleyah_rijal.jpg', NULL, '1780490021_file_kia_sahira_aaleyah_rijal.jpg', '1780490021_file_akte_sahira_aaleyah_rijal.jpg', 'Aktif', '2026-06-03 19:30:44', 'Usia Dini', 'Biru', '-', NULL, '-', 'Gratis', '0.00', '5A');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('13', 'Wicaksono Ikhsan Utomo', NULL, NULL, NULL, '5', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 09:04:46', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '100000.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('14', 'Fitriani Aulia', NULL, NULL, NULL, '2', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 09:04:46', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Gratis', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('44', 'ALINA SARASWATI', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5A');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('45', 'BERRYL RADIF RAMADHAN', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5A');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('46', 'M FATHAN', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5A');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('47', 'M NUR ALMUSTAJABI', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5A');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('48', 'HAFIDZI ALI', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5B');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('49', 'ADELFIO ALYARASY', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5B');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('50', 'ARETHA ZETTA', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5B');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('51', 'FAHMI AMMAR S.', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5B');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('52', 'M ARSYA', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('53', 'M HABIBI', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5B');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('54', 'RAISYA RAHMA', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5B');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('55', 'SAFARAZ', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5B');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('56', 'ALMA ALSYAFIAH', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('57', 'AQILA SYAUKINA MURIZA', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('58', 'CHAYRA CINTANA AKBAR', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('59', 'EIRENE', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('60', 'FAIKA ZAHRA WAHDANA', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('61', 'FAIZ', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('62', 'KEANU BILFAQIH MUFANTI', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('63', 'KINARA APRILIA', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('64', 'MUHAMMAD FARHAN ZEIN', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('65', 'RAZITA NAYYARA AZWA', 'Perempuan', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5C');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('66', 'ASLAM SYAFIQ AHMAD', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5D');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('67', 'M FIKRY RAMADHAN', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5D');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('68', 'M MAULIDAN AMMAR', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5D');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('69', 'M RAFA ZAKARIA', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5D');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('70', 'M RIZIQ', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5D');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('71', 'ZAIN', 'Laki-laki', NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', '5D');
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('72', 'AQILA FARIZA MUFIA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('73', 'MUHAMMAD ARSAKHA NURENDRA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('74', 'ARSILIA ARIESTA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('75', 'AZRINA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('76', 'BALQIS JELITA MAHARANI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('77', 'FATIN', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('78', 'JIHAN NUR CAHYANI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('79', 'LUTFI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('80', 'SYIFA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('81', 'UDOLF', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('82', 'ZUBED', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('83', 'MUHAMMAD ABIYU WAFI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('84', 'ADAM', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('85', 'AIRA LINTANG MAIZA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('86', 'AMANDA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('87', 'AMIRA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('88', 'ARSHILA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('89', 'AILA VARISHA ROSATO', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('90', 'AZIZA DWI ARDANI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('91', 'BALQIS', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('92', 'IBRAHIM', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('93', 'KHAILA SAFITRI DESKIA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('94', 'NASYA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('95', 'PANJI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('96', 'RAHMA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('97', 'RAISYA ZAIDAH KAIRA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('98', 'SYAFIYAH', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('99', 'VIA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('100', 'ZENIA RAHMAWATI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('101', 'ADEEVA PUTRI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('102', 'ALI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('103', 'AZRIL RAHANDIKA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('104', 'NAFIZA REGINA PUTRI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('105', 'RADEN', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('106', 'RAKA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('107', 'REYNAND', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('108', 'ADZKIA SAMHA SAUFA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('109', 'AISYAH NURUL', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('110', 'ARSEN', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('111', 'ATIKA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('112', 'AZKARADY', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('113', 'GHIBRAN', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('114', 'NUR AINI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('115', 'RIFQI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('116', 'ADZKIA SAUFA PUTRIHADI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('117', 'ALDIRA FAIRUZ  BUCHORI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('118', 'BIYAN', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('119', 'HASBI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('120', 'M BILAL RAMADHAN', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('121', 'M HEJAZ ALEXANDER', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('122', 'NADHIRA DALISHA ADZKIA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('123', 'ADIBA SHAHIA MUTHMAINNAH', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('124', 'AQILLAH SAVITRI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('125', 'CALLISTA AYLA ELVIRA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('126', 'HANIFAH KHANZA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('127', 'ADIBA SYAQINA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('128', 'AFFAN GIYATSA FAWWAZ', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('129', 'AHMAD ALI ALFATIH', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('130', 'AL FATHIR GHIFARI KHOIR', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('131', 'ALIF ADFI ACHMAD', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('132', 'ANINDYA KIRANA N', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('133', 'KENZIE ALTHAF FAIZA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('134', 'MUHAMMAD NUR ALI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('135', 'NABHAN', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('136', 'YOGI EKA SATRIA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('137', 'LATHIF AL-GHANNY WALYATALATTAF', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('138', 'M.RAMZI.ALGHIFARI', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('139', 'DAFFA ALBIYAN SUPRIYANTO', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('140', 'DANISH', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('141', 'SALSA ARIFA RAHMA', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('142', 'DZIKRA NAMIRA MUHARRAMAH', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);
INSERT INTO `atlet` (`id`, `nama_atlet`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `id_cabang`, `foto`, `file_kk`, `file_kia`, `file_akte`, `status`, `created_at`, `kategori_usia`, `sabuk`, `no_hp_ortu`, `id_sesi_latihan`, `alamat`, `status_registrasi`, `nominal_registrasi`, `kelas`) VALUES ('143', 'BERRYL', NULL, NULL, NULL, '1', NULL, NULL, NULL, NULL, 'Aktif', '2026-06-05 19:58:20', 'Usia Dini', 'Putih', NULL, NULL, NULL, 'Belum Bayar', '0.00', NULL);

DROP TABLE IF EXISTS `atlet_cabang`;
CREATE TABLE `atlet_cabang` (
  `id_atlet` int(11) NOT NULL,
  `id_cabang` int(11) NOT NULL,
  PRIMARY KEY (`id_atlet`,`id_cabang`),
  KEY `id_cabang` (`id_cabang`),
  CONSTRAINT `atlet_cabang_ibfk_1` FOREIGN KEY (`id_atlet`) REFERENCES `atlet` (`id`) ON DELETE CASCADE,
  CONSTRAINT `atlet_cabang_ibfk_2` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('8', '2');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('13', '5');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('14', '2');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('44', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('45', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('46', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('47', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('48', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('49', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('50', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('51', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('52', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('53', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('54', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('55', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('56', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('57', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('58', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('59', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('60', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('61', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('62', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('63', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('64', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('65', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('66', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('67', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('68', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('69', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('70', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('71', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('72', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('73', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('74', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('75', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('76', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('77', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('78', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('79', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('80', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('81', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('82', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('83', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('84', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('85', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('86', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('87', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('88', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('89', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('90', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('91', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('92', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('93', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('94', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('95', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('96', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('97', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('98', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('99', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('100', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('101', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('102', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('103', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('104', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('105', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('106', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('107', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('108', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('109', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('110', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('111', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('112', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('113', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('114', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('115', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('116', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('117', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('118', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('119', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('120', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('121', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('122', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('123', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('124', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('125', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('126', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('127', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('128', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('129', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('130', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('131', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('132', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('133', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('134', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('135', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('136', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('137', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('138', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('139', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('140', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('141', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('142', '1');
INSERT INTO `atlet_cabang` (`id_atlet`, `id_cabang`) VALUES ('143', '1');

DROP TABLE IF EXISTS `cabang`;
CREATE TABLE `cabang` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_cabang` varchar(100) NOT NULL,
  `tipe` enum('Sekolah','Klub') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `gaji_pelatih` decimal(10,2) NOT NULL DEFAULT 100000.00,
  `lokasi` varchar(255) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `tahap_latihan` enum('Umum','Khusus','Pra-Kompetisi') NOT NULL DEFAULT 'Umum',
  `hari_latihan` varchar(255) DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cabang` (`id`, `nama_cabang`, `tipe`, `created_at`, `gaji_pelatih`, `lokasi`, `logo`, `tahap_latihan`, `hari_latihan`, `jam_mulai`, `jam_selesai`) VALUES ('1', 'SDN Kebon Baru 09', 'Sekolah', '2026-06-02 19:06:39', '100000.00', 'Jl. Asem Baris II No.5, RT.9/RW.5, Kb. Baru, Kec. Tebet, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12830', NULL, 'Umum', 'Selasa', '13:00:00', '14:30:00');
INSERT INTO `cabang` (`id`, `nama_cabang`, `tipe`, `created_at`, `gaji_pelatih`, `lokasi`, `logo`, `tahap_latihan`, `hari_latihan`, `jam_mulai`, `jam_selesai`) VALUES ('2', 'SDN Kebon Baru 11', 'Sekolah', '2026-06-02 19:07:24', '100000.00', 'Jl. H No.39a, RT.3/RW.8, Kebon Baru, Tebet, South Jakarta City, Jakarta 12830', NULL, 'Umum', 'Selasa', '15:00:00', '16:30:00');
INSERT INTO `cabang` (`id`, `nama_cabang`, `tipe`, `created_at`, `gaji_pelatih`, `lokasi`, `logo`, `tahap_latihan`, `hari_latihan`, `jam_mulai`, `jam_selesai`) VALUES ('3', 'SDN Cipinang Muara 18', 'Sekolah', '2026-06-02 19:08:21', '100000.00', 'Komplek, Jl. D, Jl. Cipinang Indah, RT.10/RW.13, Cipinang Muara, Kecamatan Jatinegara, Kota Jakarta Timur, Daerah Khusus Ibukota Jakarta 13420', NULL, 'Umum', 'Senin', '15:00:00', '16:30:00');
INSERT INTO `cabang` (`id`, `nama_cabang`, `tipe`, `created_at`, `gaji_pelatih`, `lokasi`, `logo`, `tahap_latihan`, `hari_latihan`, `jam_mulai`, `jam_selesai`) VALUES ('4', 'SDN Cipinang Besar Selatan 04', 'Sekolah', '2026-06-02 19:09:43', '100000.00', 'Jl. Cipinang Jaya II No.1, RT.9/RW.7, Cipinang Besar Sel., Kecamatan Jatinegara, Kota Jakarta Timur, Daerah Khusus Ibukota Jakarta 13410', NULL, 'Umum', 'Kamis', '15:00:00', '16:30:00');
INSERT INTO `cabang` (`id`, `nama_cabang`, `tipe`, `created_at`, `gaji_pelatih`, `lokasi`, `logo`, `tahap_latihan`, `hari_latihan`, `jam_mulai`, `jam_selesai`) VALUES ('5', 'Pusat Kebon Baru', 'Klub', '2026-06-02 19:10:40', '150000.00', 'Jl. Asem Baris II No.5, RT.9/RW.5, Kb. Baru, Kec. Tebet, Kota Jakarta Selatan, Daerah Khusus Ibukota Jakarta 12830', NULL, 'Umum', 'Minggu', '08:00:00', '10:00:00');
INSERT INTO `cabang` (`id`, `nama_cabang`, `tipe`, `created_at`, `gaji_pelatih`, `lokasi`, `logo`, `tahap_latihan`, `hari_latihan`, `jam_mulai`, `jam_selesai`) VALUES ('6', 'SDN Tugu 3 Cimanggis', 'Sekolah', '2026-06-03 19:43:57', '100000.00', 'Tugu, Kota Depok, Jawa Barat', NULL, 'Umum', 'Jumat', '15:00:00', '17:00:00');

DROP TABLE IF EXISTS `kejuaraan`;
CREATE TABLE `kejuaraan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kejuaraan` varchar(150) NOT NULL,
  `tanggal` date NOT NULL,
  `biaya` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tempat` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `tingkat_kejuaraan` varchar(100) DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kejuaraan` (`id`, `nama_kejuaraan`, `tanggal`, `biaya`, `tempat`, `created_at`, `tingkat_kejuaraan`, `tanggal_selesai`) VALUES ('1', 'O2SN Tebet', '2026-05-06', '0.00', 'SD IT Al-Ijtihad', '2026-06-03 20:10:20', 'Kecamatan', '2026-05-06');

DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 1,
  `last_attempt` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ip_address` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `materi_latihan`;
CREATE TABLE `materi_latihan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `materi` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_cabang` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tanggal_cabang` (`tanggal`,`id_cabang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pelatih`;
CREATE TABLE `pelatih` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_pelatih` varchar(100) NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `status` enum('Aktif','Nonaktif') DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `rekening_bank` varchar(500) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `spesialisasi` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pelatih` (`id`, `nama_pelatih`, `no_telepon`, `status`, `created_at`, `rekening_bank`, `alamat`, `foto`, `bio`, `spesialisasi`) VALUES ('2', 'Afta Aulia Mifdah', '', 'Aktif', '2026-06-03 18:52:36', NULL, NULL, NULL, NULL, NULL);
INSERT INTO `pelatih` (`id`, `nama_pelatih`, `no_telepon`, `status`, `created_at`, `rekening_bank`, `alamat`, `foto`, `bio`, `spesialisasi`) VALUES ('3', 'Wicaksono Ikhsan Utomo, S.Kom.', '083879795778', 'Aktif', '2026-06-03 18:53:06', '[{\"bank\":\"Dana\",\"no_rek\":\"083879795778\",\"nama\":\"Wicaksono Ikhsan Utomo\"}]', 'Puri Bukit Depok Blok S5/17, Sasakpanjang, Tajurhalang, Bogor', '1780490149_pelatih_wicaksono_ikhsan_utomo__s_kom_.jpg', '', 'Seni Tunggal');
INSERT INTO `pelatih` (`id`, `nama_pelatih`, `no_telepon`, `status`, `created_at`, `rekening_bank`, `alamat`, `foto`, `bio`, `spesialisasi`) VALUES ('4', 'Muhammad Abdul Ghofur, S.Kom.,Gr.', '', 'Aktif', '2026-06-03 18:53:42', NULL, NULL, NULL, NULL, NULL);
INSERT INTO `pelatih` (`id`, `nama_pelatih`, `no_telepon`, `status`, `created_at`, `rekening_bank`, `alamat`, `foto`, `bio`, `spesialisasi`) VALUES ('5', 'Thalitha Almira, S.Pd.', '', 'Aktif', '2026-06-03 18:54:02', NULL, NULL, NULL, NULL, NULL);
INSERT INTO `pelatih` (`id`, `nama_pelatih`, `no_telepon`, `status`, `created_at`, `rekening_bank`, `alamat`, `foto`, `bio`, `spesialisasi`) VALUES ('6', 'Lalu Bajang Noviard, S.Pd.', '', 'Aktif', '2026-06-03 18:54:47', NULL, NULL, NULL, NULL, NULL);

DROP TABLE IF EXISTS `pemasukan`;
CREATE TABLE `pemasukan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nominal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pengajuan_pelatih`;
CREATE TABLE `pengajuan_pelatih` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_sekolah` varchar(150) NOT NULL,
  `nama_kontak` varchar(100) NOT NULL,
  `no_whatsapp` varchar(25) NOT NULL,
  `alamat` text NOT NULL,
  `maksud_tujuan` text NOT NULL,
  `status` enum('Pending','Dihubungi','Disetujui','Ditolak') DEFAULT 'Pending',
  `catatan_admin` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pengeluaran`;
CREATE TABLE `pengeluaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nominal` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pertandingan`;
CREATE TABLE `pertandingan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_atlet` int(11) DEFAULT NULL,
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
  `pesilat_terbaik` tinyint(1) NOT NULL DEFAULT 0,
  `kontingen` varchar(100) DEFAULT NULL,
  `nama_atlet` varchar(100) DEFAULT NULL,
  `sertifikat` varchar(255) DEFAULT NULL,
  `status_pengajuan` enum('Disetujui','Pending') NOT NULL DEFAULT 'Disetujui',
  `req_kategori` varchar(100) DEFAULT NULL,
  `req_kelas` varchar(50) DEFAULT NULL,
  `req_status` enum('Pending','Ditolak') DEFAULT NULL,
  `req_keterangan` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_pertandingan_atlet` (`id_atlet`),
  CONSTRAINT `fk_pertandingan_atlet` FOREIGN KEY (`id_atlet`) REFERENCES `atlet` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pertandingan` (`id`, `id_atlet`, `nama_pertandingan`, `tanggal`, `kategori`, `kelas`, `prestasi`, `keterangan`, `created_at`, `biaya_pendaftaran`, `id_pengeluaran`, `tipe_pembayaran`, `status_pembayaran`, `id_pemasukan`, `id_kejuaraan`, `nominal_dibayar`, `pesilat_terbaik`, `kontingen`, `nama_atlet`, `sertifikat`, `status_pengajuan`, `req_kategori`, `req_kelas`, `req_status`, `req_keterangan`) VALUES ('3', '8', 'O2SN Tebet', '2026-05-06', 'Seni', 'Tunggal', 'Juara 1', '', '2026-06-03 20:10:45', '0.00', NULL, 'Atlet Mandiri', 'Lunas', NULL, '1', '0.00', '0', NULL, 'Sahira Aaleyah Rijal', NULL, 'Disetujui', NULL, NULL, NULL, NULL);

DROP TABLE IF EXISTS `raport_atlet`;
CREATE TABLE `raport_atlet` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_atlet` int(11) NOT NULL,
  `periode_label` varchar(30) NOT NULL COMMENT 'Contoh: Jan-Jun 2026',
  `periode_dari` date NOT NULL,
  `periode_sampai` date NOT NULL,
  `nilai_kehadiran` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT '0-100',
  `nilai_teknik` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `nilai_fisik` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `nilai_mental` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `nilai_disiplin` tinyint(3) unsigned NOT NULL DEFAULT 0,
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
  `deskripsi` text DEFAULT NULL,
  `id_cabang` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_atlet` (`id_atlet`),
  KEY `fk_raport_cabang` (`id_cabang`),
  CONSTRAINT `fk_raport_cabang` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `raport_atlet_ibfk_1` FOREIGN KEY (`id_atlet`) REFERENCES `atlet` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sesi_latihan`;
CREATE TABLE `sesi_latihan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_sesi` varchar(100) NOT NULL,
  `durasi_menit` int(11) NOT NULL,
  `biaya` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sesi_latihan` (`id`, `nama_sesi`, `durasi_menit`, `biaya`, `created_at`) VALUES ('1', 'Sesi 60 Menit', '60', '15000.00', '2026-06-02 19:41:46');
INSERT INTO `sesi_latihan` (`id`, `nama_sesi`, `durasi_menit`, `biaya`, `created_at`) VALUES ('2', 'Sesi 90 Menit', '90', '20000.00', '2026-06-02 19:41:46');

DROP TABLE IF EXISTS `ssj_settings`;
CREATE TABLE `ssj_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('1', 'site_title', 'Silat Sport Jakarta', '2026-06-01 18:16:41');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('2', 'site_description', 'Portal resmi Silat Sport Jakarta (SSJ) - Wadah Pembinaan Prestasi dan Pelatihan Pencak Silat Indonesia Terbaik.', '2026-06-01 18:16:41');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('3', 'hero_heading', 'Cetak Generasi Berprestasi Bersama Silat Sport Jakarta', '2026-06-01 18:16:41');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('4', 'hero_subheading', 'Kami menyediakan pelatih pencak silat profesional bersertifikasi untuk sekolah, instansi, dan klub privat.', '2026-06-01 18:16:41');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('5', 'contact_whatsapp', '628123456789', '2026-06-01 18:16:41');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('6', 'about_text', 'Silat Sport Jakarta (SSJ) didirikan untuk melatih fisik, mental, disiplin, dan prestasi atlet pencak silat dari tingkat dasar hingga kejuaraan nasional. Kami bekerjasama dengan puluhan sekolah di Jakarta untuk ekstrakurikuler silat.', '2026-06-01 18:16:41');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('7', 'landing_banners', '[]', '2026-06-01 22:54:29');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('8', 'landing_gallery', '[]', '2026-06-01 22:54:52');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('9', 'social_instagram', 'https://www.instagram.com/silatsportjakarta', '2026-06-01 23:26:09');
INSERT INTO `ssj_settings` (`id`, `setting_key`, `setting_value`, `created_at`) VALUES ('10', 'social_tiktok', 'https://www.tiktok.com/@silatsportjakarta', '2026-06-01 23:26:09');

DROP TABLE IF EXISTS `tingkatan_sabuk`;
CREATE TABLE `tingkatan_sabuk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_sabuk` varchar(50) NOT NULL,
  `warna_hex` varchar(7) NOT NULL DEFAULT '#ffffff',
  `urutan` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama_sabuk` (`nama_sabuk`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tingkatan_sabuk` (`id`, `nama_sabuk`, `warna_hex`, `urutan`, `created_at`) VALUES ('1', 'Putih', '#ffffff', '1', '2026-06-02 07:08:18');
INSERT INTO `tingkatan_sabuk` (`id`, `nama_sabuk`, `warna_hex`, `urutan`, `created_at`) VALUES ('2', 'Kuning', '#eab308', '2', '2026-06-02 07:08:18');
INSERT INTO `tingkatan_sabuk` (`id`, `nama_sabuk`, `warna_hex`, `urutan`, `created_at`) VALUES ('3', 'Biru', '#2563eb', '3', '2026-06-02 07:08:18');
INSERT INTO `tingkatan_sabuk` (`id`, `nama_sabuk`, `warna_hex`, `urutan`, `created_at`) VALUES ('4', 'Merah', '#ef4444', '4', '2026-06-02 07:13:28');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','pelatih','atlet','headcoach','koordinator') NOT NULL,
  `pelatih_id` int(11) DEFAULT NULL,
  `atlet_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_active` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `pelatih_id` (`pelatih_id`),
  KEY `atlet_id` (`atlet_id`),
  KEY `idx_users_last_active` (`last_active`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`pelatih_id`) REFERENCES `pelatih` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_ibfk_2` FOREIGN KEY (`atlet_id`) REFERENCES `atlet` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES ('1', 'admin', '$2y$10$6.k.tWIrK8zHxTGFBVQvHuzW5BJOt23lLlvBXmfAOE/UU7NAamVhG', 'admin', NULL, NULL, '2026-06-01 18:25:32', '2026-06-05 18:57:48');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES ('17', 'afta', '$2y$10$MJFJYSBDirssQT4gGMKWcu7C/chKEpc9c6yiCIPcTQ9ClxJsPz6nm', 'pelatih', '2', NULL, '2026-06-03 18:52:36', NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES ('18', 'wicak', '$2y$10$cQ8zSoTrYAwClYt7OdWx2u4Z1I2XIla6uzjHn2OXcHzZGb68zfMuW', 'pelatih', '3', NULL, '2026-06-03 18:53:06', '2026-06-03 20:55:47');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES ('19', 'ghofur', '$2y$10$oruA40k/svyK2kjaenTszOPvq13Z4qgUV5Ie8TJbx8.PrZcF0Ae1q', 'headcoach', '4', NULL, '2026-06-03 18:53:43', '2026-06-03 20:59:13');
INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES ('20', 'thalitha', '$2y$10$2Eh/yD7gMU4tXCoRo04C6Oiipg72k7/8lU81ELjw.iucP1sSms/3O', 'pelatih', '5', NULL, '2026-06-03 18:54:02', NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES ('21', 'bajang', '$2y$10$J1eeYXJPY/RYbmZHpHbTveZfD7SncmAWzwbYySDFAFnP7H6BrTUiK', 'headcoach', '6', NULL, '2026-06-03 18:54:48', NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES ('24', 'wicaksono', '$2y$10$Pc6nh3.3M8lgSCfJDPy0GuwU466G8ro8O./p12VJ9AVXLVOwcevki', 'atlet', NULL, '13', '2026-06-05 09:04:46', NULL);
INSERT INTO `users` (`id`, `username`, `password`, `role`, `pelatih_id`, `atlet_id`, `created_at`, `last_active`) VALUES ('25', 'koordinator', '$2y$10$onJA7obnyrXWj02yJucMR.ZPmsUALa5OWfYSqcAy3QaxwGOhKDCwG', 'koordinator', NULL, NULL, '2026-06-05 19:15:05', NULL);

SET FOREIGN_KEY_CHECKS = 1;
