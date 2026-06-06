<?php
require_once __DIR__ . '/config/database.php';

echo "<pre>";
echo "=== MEMULAI SETUP DATABASE KLUB SILAT SSJ ===\n\n";

try {
    // 1. Koneksi awal ke MySQL tanpa memilih DB
    $pdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 2. Buat database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "[OK] Database '" . DB_NAME . "' berhasil dibuat atau sudah ada.\n";

    // 3. Koneksi ke database yang baru dibuat
    $pdo->exec("USE " . DB_NAME);

    // 4. Buat Tabel Cabang Latihan
    $pdo->exec("CREATE TABLE IF NOT EXISTS cabang (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_cabang VARCHAR(100) NOT NULL,
        tipe ENUM('Sekolah', 'Klub') NOT NULL,
        gaji_pelatih DECIMAL(10,2) NOT NULL DEFAULT 100000.00,
        lokasi VARCHAR(255) NULL,
        logo VARCHAR(255) NULL,
        tahap_latihan VARCHAR(50) NOT NULL DEFAULT 'Umum',
        hari_latihan VARCHAR(255) NULL,
        jam_mulai TIME NULL,
        jam_selesai TIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'cabang' berhasil dibuat.\n";

    // 4.5. Tambahkan kolom gaji_pelatih ke cabang jika belum ada
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN gaji_pelatih DECIMAL(10,2) NOT NULL DEFAULT 100000.00");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN lokasi VARCHAR(255) NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN logo VARCHAR(255) NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN tahap_latihan VARCHAR(50) NOT NULL DEFAULT 'Umum'");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN hari_latihan VARCHAR(255) NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN jam_mulai TIME NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN jam_selesai TIME NULL");
    } catch (PDOException $e) {}


    // 5. Buat Tabel Pelatih
    $pdo->exec("CREATE TABLE IF NOT EXISTS pelatih (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_pelatih VARCHAR(100) NOT NULL,
        no_telepon VARCHAR(20) NOT NULL,
        status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
        alamat TEXT NULL,
        rekening_bank VARCHAR(500) NULL,
        foto VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'pelatih' berhasil dibuat.\n";

    // 6. Buat Tabel Sesi Latihan (khusus Klub)
    $pdo->exec("CREATE TABLE IF NOT EXISTS sesi_latihan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_sesi VARCHAR(100) NOT NULL,
        durasi_menit INT NOT NULL,
        biaya DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'sesi_latihan' berhasil dibuat.\n";

    // 7. Buat Tabel Atlet
    $pdo->exec("CREATE TABLE IF NOT EXISTS atlet (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_atlet VARCHAR(100) NOT NULL,
        jenis_kelamin ENUM('Laki-laki', 'Perempuan') NOT NULL,
        tempat_lahir VARCHAR(100) NOT NULL,
        tanggal_lahir DATE NOT NULL,
        id_cabang INT NOT NULL,
        kategori_usia VARCHAR(50) NOT NULL DEFAULT 'Pra-Remaja',
        sabuk VARCHAR(50) NOT NULL DEFAULT 'Putih',
        no_hp_ortu VARCHAR(255) NULL,
        foto VARCHAR(255) NULL,
        file_kk VARCHAR(255) NULL,
        file_kia VARCHAR(255) NULL,
        file_akte VARCHAR(255) NULL,
        status ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_cabang) REFERENCES cabang(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'atlet' berhasil dibuat.\n";

    // Migrasi tambah kategori_usia ke atlet
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN kategori_usia VARCHAR(50) NOT NULL DEFAULT 'Pra-Remaja'");
    } catch (PDOException $e) {}

    // Migrasi tambah kelas ke atlet
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN kelas VARCHAR(50) NULL DEFAULT NULL");
    } catch (PDOException $e) {}

    // Migrasi tambah sabuk ke atlet
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN sabuk VARCHAR(50) NOT NULL DEFAULT 'Putih'");
    } catch (PDOException $e) {}

    // Migrasi tambah no_hp_ortu ke atlet
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN no_hp_ortu VARCHAR(255) NULL");
    } catch (PDOException $e) {}

    // Migrasi tambah id_sesi_latihan ke atlet
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN id_sesi_latihan INT NULL");
    } catch (PDOException $e) {}

    // Migrasi tambah status_registrasi ke atlet
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN status_registrasi VARCHAR(50) NOT NULL DEFAULT 'Belum Bayar'");
    } catch (PDOException $e) {}

    // Migrasi tambah nominal_registrasi ke atlet
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN nominal_registrasi DECIMAL(10,2) NOT NULL DEFAULT 0.00");
    } catch (PDOException $e) {}

    // Migrasi tambah rekening_bank ke pelatih
    try {
        $pdo->exec("ALTER TABLE pelatih ADD COLUMN rekening_bank VARCHAR(500) NULL");
    } catch (PDOException $e) {}

    // Migrasi tambah alamat ke pelatih
    try {
        $pdo->exec("ALTER TABLE pelatih ADD COLUMN alamat TEXT NULL");
    } catch (PDOException $e) {}

    // Migrasi tambah foto ke pelatih
    try {
        $pdo->exec("ALTER TABLE pelatih ADD COLUMN foto VARCHAR(255) NULL");
    } catch (PDOException $e) {}

    // Migrasi tambah bio ke pelatih
    try {
        $pdo->exec("ALTER TABLE pelatih ADD COLUMN bio TEXT NULL");
    } catch (PDOException $e) {}

    // Migrasi tambah spesialisasi ke pelatih
    try {
        $pdo->exec("ALTER TABLE pelatih ADD COLUMN spesialisasi VARCHAR(255) NULL");
    } catch (PDOException $e) {}


    // 8. Buat Tabel Absen Pelatih
    $pdo->exec("CREATE TABLE IF NOT EXISTS absen_pelatih (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_pelatih INT NOT NULL,
        id_cabang INT NOT NULL,
        tanggal DATE NOT NULL,
        status ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL,
        keterangan TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_pelatih) REFERENCES pelatih(id) ON DELETE CASCADE,
        FOREIGN KEY (id_cabang) REFERENCES cabang(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'absen_pelatih' berhasil dibuat.\n";

    // 9. Buat Tabel Absen Siswa (Khusus Klub)
    $pdo->exec("CREATE TABLE IF NOT EXISTS absen_siswa (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_atlet INT NOT NULL,
        tanggal DATE NOT NULL,
        id_sesi INT NOT NULL,
        status_kehadiran ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir',
        status_bayar ENUM('Lunas', 'Belum Bayar') NOT NULL DEFAULT 'Lunas',
        nominal_bayar DECIMAL(10,2) NOT NULL,
        tanggal_bayar TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_atlet) REFERENCES atlet(id) ON DELETE CASCADE,
        FOREIGN KEY (id_sesi) REFERENCES sesi_latihan(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'absen_siswa' berhasil dibuat.\n";

    // 10. Buat Tabel Pertandingan
    $pdo->exec("CREATE TABLE IF NOT EXISTS pertandingan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_atlet INT NULL,
        nama_atlet VARCHAR(100) NULL,
        id_kejuaraan INT NULL,
        nama_pertandingan VARCHAR(150) NOT NULL,
        tanggal DATE NOT NULL,
        kategori VARCHAR(100) NOT NULL,
        kelas VARCHAR(50) NOT NULL,
        prestasi VARCHAR(100) NOT NULL,
        keterangan TEXT NULL,
        kontingen VARCHAR(100) NULL,
        biaya_pendaftaran DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        nominal_dibayar DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        tipe_pembayaran VARCHAR(50) NOT NULL DEFAULT 'Atlet Mandiri',
        status_pembayaran VARCHAR(50) NOT NULL DEFAULT 'Belum Bayar',
        id_pengeluaran INT NULL,
        id_pemasukan INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_atlet) REFERENCES atlet(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'pertandingan' berhasil dibuat.\n";

    // 10.5. Migrasi tambah kolom ke pertandingan
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN biaya_pendaftaran DECIMAL(10,2) NOT NULL DEFAULT 0.00");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN nominal_dibayar DECIMAL(10,2) NOT NULL DEFAULT 0.00");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN tipe_pembayaran VARCHAR(50) NOT NULL DEFAULT 'Atlet Mandiri'");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN status_pembayaran VARCHAR(50) NOT NULL DEFAULT 'Belum Bayar'");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN id_pengeluaran INT NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN id_pemasukan INT NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN id_kejuaraan INT NULL");
    } catch (PDOException $e) {}

    // Migrasi tambah tahap_latihan ke cabang
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN tahap_latihan ENUM('Umum', 'Khusus', 'Pra-Kompetisi') NOT NULL DEFAULT 'Umum'");
    } catch (PDOException $e) {}

    // Migrasi tambah pesilat_terbaik ke pertandingan
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN pesilat_terbaik TINYINT(1) NOT NULL DEFAULT 0");
    } catch (PDOException $e) {}

    // Migrasi tambah kontingen ke pertandingan
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN kontingen VARCHAR(100) NULL");
    } catch (PDOException $e) {}


    // 10.6. Buat Tabel Kejuaraan (Event Induk)
    $pdo->exec("CREATE TABLE IF NOT EXISTS kejuaraan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_kejuaraan VARCHAR(150) NOT NULL,
        tanggal DATE NOT NULL,
        tanggal_selesai DATE NULL,
        tingkat_kejuaraan VARCHAR(100) NULL,
        biaya DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        tempat VARCHAR(150) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'kejuaraan' berhasil dibuat.\n";

    // 10.8. Buat Tabel Pemasukan (Keuangan Umum Klub)
    $pdo->exec("CREATE TABLE IF NOT EXISTS pemasukan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tanggal DATE NOT NULL,
        keterangan VARCHAR(255) NOT NULL,
        nominal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'pemasukan' berhasil dibuat.\n";

    // 11. Buat Tabel Pengeluaran (Keuangan Klub)
    $pdo->exec("CREATE TABLE IF NOT EXISTS pengeluaran (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tanggal DATE NOT NULL,
        keterangan VARCHAR(255) NOT NULL,
        nominal DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'pengeluaran' berhasil dibuat.\n";

    // 12. Buat Tabel Pengajuan Pelatih (Landing Page Request)
    $pdo->exec("CREATE TABLE IF NOT EXISTS pengajuan_pelatih (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_sekolah VARCHAR(150) NOT NULL,
        nama_kontak VARCHAR(100) NOT NULL,
        no_whatsapp VARCHAR(25) NOT NULL,
        alamat TEXT NOT NULL,
        maksud_tujuan TEXT NOT NULL,
        status ENUM('Pending', 'Dihubungi', 'Disetujui', 'Ditolak') DEFAULT 'Pending',
        catatan_admin TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'pengajuan_pelatih' berhasil dibuat.\n";

    // 13. Buat Tabel Settings Website
    $pdo->exec("CREATE TABLE IF NOT EXISTS ssj_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) UNIQUE NOT NULL,
        setting_value TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'ssj_settings' berhasil dibuat.\n";

    // 13.5. Buat Tabel Users untuk Autentikasi Anggota
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'pelatih', 'atlet', 'headcoach') NOT NULL,
        pelatih_id INT NULL,
        atlet_id INT NULL,
        last_active TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (pelatih_id) REFERENCES pelatih(id) ON DELETE SET NULL,
        FOREIGN KEY (atlet_id) REFERENCES atlet(id) ON DELETE SET NULL
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'users' berhasil dibuat.\n";

    // Migrasi tambah role headcoach ke users jika table sudah ada
    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'pelatih', 'atlet', 'headcoach') NOT NULL");
    } catch (PDOException $e) {}

    // 14. Buat Tabel Tingkatan Sabuk
    $pdo->exec("CREATE TABLE IF NOT EXISTS tingkatan_sabuk (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_sabuk VARCHAR(50) NOT NULL UNIQUE,
        warna_hex VARCHAR(7) NOT NULL DEFAULT '#ffffff',
        urutan INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'tingkatan_sabuk' berhasil dibuat.\n";

    // Seed default belts if empty
    $countSabuk = $pdo->query("SELECT COUNT(*) FROM tingkatan_sabuk")->fetchColumn();
    if ($countSabuk == 0) {
        $pdo->exec("INSERT INTO tingkatan_sabuk (nama_sabuk, warna_hex, urutan) VALUES 
            ('Putih', '#ffffff', 1),
            ('Kuning', '#eab308', 2),
            ('Biru', '#2563eb', 3)
        ");
        echo "[OK] Data awal 'tingkatan_sabuk' (Putih, Kuning, Biru) berhasil dimasukkan.\n";
    }

    // Migrasi tambah last_active ke users jika table sudah ada
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN last_active TIMESTAMP NULL");
    } catch (PDOException $e) {}

    // 13.6. Buat Tabel atlet_cabang untuk mendukung atlet di multiple cabang
    $pdo->exec("CREATE TABLE IF NOT EXISTS atlet_cabang (
        id_atlet INT NOT NULL,
        id_cabang INT NOT NULL,
        PRIMARY KEY (id_atlet, id_cabang),
        FOREIGN KEY (id_atlet) REFERENCES atlet(id) ON DELETE CASCADE,
        FOREIGN KEY (id_cabang) REFERENCES cabang(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'atlet_cabang' berhasil dibuat.\n";

    // Migrasi data atlet lama ke tabel atlet_cabang jika tabel kosong
    $countAtletCabang = $pdo->query("SELECT COUNT(*) FROM atlet_cabang")->fetchColumn();
    if ($countAtletCabang == 0) {
        $pdo->exec("INSERT IGNORE INTO atlet_cabang (id_atlet, id_cabang) SELECT id, id_cabang FROM atlet");
        echo "[OK] Berhasil migrasi data hubungan atlet dan cabang ke tabel 'atlet_cabang'.\n";
    }

    // 15. Buat Tabel Raport Atlet (Laporan Perkembangan Per Periode)
    $pdo->exec("CREATE TABLE IF NOT EXISTS raport_atlet (
        id INT AUTO_INCREMENT PRIMARY KEY,
        id_atlet INT NOT NULL,
        periode_label VARCHAR(30) NOT NULL COMMENT 'Contoh: Jan-Jun 2026',
        periode_dari DATE NOT NULL,
        periode_sampai DATE NOT NULL,
        nilai_kehadiran TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-100',
        nilai_teknik TINYINT UNSIGNED NOT NULL DEFAULT 0,
        nilai_fisik TINYINT UNSIGNED NOT NULL DEFAULT 0,
        nilai_mental TINYINT UNSIGNED NOT NULL DEFAULT 0,
        nilai_disiplin TINYINT UNSIGNED NOT NULL DEFAULT 0,
        tingkat_sabuk_awal VARCHAR(50) NULL,
        tingkat_sabuk_akhir VARCHAR(50) NULL,
        total_kehadiran INT NOT NULL DEFAULT 0,
        total_absen INT NOT NULL DEFAULT 0,
        jumlah_kejuaraan INT NOT NULL DEFAULT 0,
        prestasi_terbaik VARCHAR(100) NULL,
        catatan_pelatih TEXT NULL,
        rekomendasi TEXT NULL,
        status ENUM('Draft','Diterbitkan') NOT NULL DEFAULT 'Draft',
        dibuat_oleh INT NULL COMMENT 'users.id',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (id_atlet) REFERENCES atlet(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'raport_atlet' berhasil dibuat.\n";

    // Migrasi tambah kolom raport sekolah ke raport_atlet
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN nilai_kemampuan VARCHAR(5) NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN nilai_sikap VARCHAR(5) NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN nilai_keaktifan VARCHAR(5) NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN nilai_keseluruhan VARCHAR(5) NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN total_izin INT NOT NULL DEFAULT 0");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN deskripsi TEXT NULL");
    } catch (PDOException $e) {}

    // Seed data default settings jika masih kosong
    $countSettings = $pdo->query("SELECT COUNT(*) FROM ssj_settings")->fetchColumn();
    if ($countSettings == 0) {
        $defaultSettings = [
            ['site_title', 'Silat Sport Jakarta'],
            ['site_description', 'Portal resmi Silat Sport Jakarta (SSJ) - Wadah Pembinaan Prestasi dan Pelatihan Pencak Silat Indonesia Terbaik.'],
            ['hero_heading', 'Cetak Generasi Berprestasi Bersama Silat Sport Jakarta'],
            ['hero_subheading', 'Kami menyediakan pelatih pencak silat profesional bersertifikasi untuk sekolah, instansi, dan klub privat.'],
            ['contact_whatsapp', '628123456789'],
            ['about_text', 'Silat Sport Jakarta (SSJ) didirikan untuk melatih fisik, mental, disiplin, dan prestasi atlet pencak silat dari tingkat dasar hingga kejuaraan nasional. Kami bekerjasama dengan puluhan sekolah di Jakarta untuk ekstrakurikuler silat.']
        ];
        $stmtSet = $pdo->prepare("INSERT INTO ssj_settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($defaultSettings as $setting) {
            $stmtSet->execute($setting);
        }
        echo "[SEED] Berhasil menambahkan pengaturan website default.\n";
    }

    // 14. Seeding Data Default
    // Cek apakah cabang kosong, jika ya isi default
    $countCabang = $pdo->query("SELECT COUNT(*) FROM cabang")->fetchColumn();
    if ($countCabang == 0) {
        $stmt = $pdo->prepare("INSERT INTO cabang (nama_cabang, tipe) VALUES (?, ?)");
        $defaultCabang = [
            ['SDN 01 Menteng', 'Sekolah'],
            ['SDN 03 Kebayoran Baru', 'Sekolah'],
            ['SMPN 115 Jakarta', 'Sekolah'],
            ['SMPN 12 Jakarta', 'Sekolah'],
            ['SMAN 8 Jakarta', 'Sekolah'],
            ['Klub Silat SSJ Pusat', 'Klub']
        ];
        foreach ($defaultCabang as $cb) {
            $stmt->execute($cb);
        }
        echo "[SEED] Berhasil menambahkan 5 sekolah dan 1 klub default.\n";
    }

    // Cek apakah sesi_latihan kosong, jika ya isi default
    $countSesi = $pdo->query("SELECT COUNT(*) FROM sesi_latihan")->fetchColumn();
    if ($countSesi == 0) {
        $stmt = $pdo->prepare("INSERT INTO sesi_latihan (nama_sesi, durasi_menit, biaya) VALUES (?, ?, ?)");
        $stmt->execute(['Sesi 60 Menit', 60, 15000.00]);
        $stmt->execute(['Sesi 90 Menit', 90, 20000.00]);
        echo "[SEED] Berhasil menambahkan sesi latihan default (60 Menit - 15rb & 90 Menit - 20rb).\n";
    }

    // Cek apakah pelatih kosong, jika ya isi default
    $countPelatih = $pdo->query("SELECT COUNT(*) FROM pelatih")->fetchColumn();
    if ($countPelatih == 0) {
        $stmt = $pdo->prepare("INSERT INTO pelatih (nama_pelatih, no_telepon) VALUES (?, ?)");
        $defaultPelatih = [
            ['Supriyadi', '081234567890'],
            ['Bambang Setiawan', '085712345678'],
            ['Siti Aminah', '089987654321']
        ];
        foreach ($defaultPelatih as $p) {
            $stmt->execute($p);
        }
        echo "[SEED] Berhasil menambahkan pelatih default.\n";
    }

    // Cek apakah atlet kosong, jika ya isi default
    $countAtlet = $pdo->query("SELECT COUNT(*) FROM atlet")->fetchColumn();
    if ($countAtlet == 0) {
        // Ambil ID cabang klub
        $klubId = $pdo->query("SELECT id FROM cabang WHERE tipe = 'Klub' LIMIT 1")->fetchColumn();
        $sekolahId = $pdo->query("SELECT id FROM cabang WHERE tipe = 'Sekolah' LIMIT 1")->fetchColumn();

        if ($klubId && $sekolahId) {
            $stmt = $pdo->prepare("INSERT INTO atlet (nama_atlet, jenis_kelamin, tempat_lahir, tanggal_lahir, id_cabang) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute(['Ahmad Zaki', 'Laki-laki', 'Jakarta', '2010-05-15', $klubId]);
            $stmt->execute(['Rina Wijaya', 'Perempuan', 'Bandung', '2011-08-20', $klubId]);
            $stmt->execute(['Fikri Hidayat', 'Laki-laki', 'Bogor', '2009-12-01', $klubId]);
            
            $stmt->execute(['Budi Pratama', 'Laki-laki', 'Jakarta', '2012-03-10', $sekolahId]);
            $stmt->execute(['Siti Rahma', 'Perempuan', 'Jakarta', '2013-07-25', $sekolahId]);
            echo "[SEED] Berhasil menambahkan beberapa atlet sampel.\n";

            // Tambahkan pertandingan sampel
            $atletId = $pdo->query("SELECT id FROM atlet LIMIT 1")->fetchColumn();
            if ($atletId) {
                $stmtPertandingan = $pdo->prepare("INSERT INTO pertandingan (id_atlet, nama_pertandingan, tanggal, kategori, kelas, prestasi, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmtPertandingan->execute([
                    $atletId, 
                    'Kejuaraan Silat Antar Pelajar Se-DKI Jakarta', 
                    '2026-03-15', 
                    'Tanding', 
                    'Kelas A Pra-Remaja', 
                    'Juara 1', 
                    'Menang mutlak di babak final melawan perwakilan Jakarta Barat.'
                ]);
                $stmtPertandingan->execute([
                    $atletId, 
                    'Pencak Silat Championship 2026', 
                    '2026-05-10', 
                    'Seni Tunggal', 
                    'Pra-Remaja Putra', 
                    'Juara 2', 
                    'Nilai tipis dengan juara pertama.'
                ]);
                echo "[SEED] Berhasil menambahkan pertandingan sampel.\n";
            }
        }
    }

    // Cek apakah tabel users kosong, jika ya isi admin default dan generate akun pelatih & atlet
    $countUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($countUsers == 0) {
        $stmtUser = $pdo->prepare("INSERT INTO users (username, password, role, pelatih_id, atlet_id) VALUES (?, ?, ?, ?, ?)");
        
        // 1. Seed Admin
        $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
        $stmtUser->execute(['admin', $adminPass, 'admin', null, null]);
        echo "[SEED] Berhasil menambahkan user 'admin' (password: admin123).\n";

        // 2. Generate user untuk semua pelatih yang ada
        $allPelatih = $pdo->query("SELECT id, nama_pelatih, no_telepon FROM pelatih")->fetchAll();
        foreach ($allPelatih as $p) {
            $username = 'coach_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $p['nama_pelatih']));
            $password = password_hash('coach123', PASSWORD_DEFAULT);
            try {
                $stmtUser->execute([$username, $password, 'pelatih', $p['id'], null]);
                echo "[SEED] Berhasil membuat akun pelatih: {$username} (password: coach123).\n";
            } catch (PDOException $e) {
                // Username duplicate or other error
            }
        }

        // 3. Generate user untuk semua atlet yang ada
        $allAtlet = $pdo->query("SELECT id, nama_atlet, no_hp_ortu FROM atlet")->fetchAll();
        foreach ($allAtlet as $a) {
            $username = 'atlet_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $a['nama_atlet']));
            $password = password_hash('atlet123', PASSWORD_DEFAULT);
            try {
                $stmtUser->execute([$username, $password, 'atlet', null, $a['id']]);
                echo "[SEED] Berhasil membuat akun atlet/ortu: {$username} (password: atlet123).\n";
            } catch (PDOException $e) {
                // Username duplicate
            }
        }
    }

    // 12. Buat folder assets/img jika belum ada
    $uploadDir = __DIR__ . '/assets/img';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
        echo "[OK] Folder 'assets/img' berhasil dibuat.\n";
    }

    // 13. MIGRATION FOR MODERNIZATION
    echo "\n=== MEMULAI MIGRASI DATABASE MODERNISASI ===\n";
    
    // a. Kolom pada tabel atlet
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN alamat TEXT NULL");
        echo "[OK] Kolom 'alamat' berhasil ditambahkan ke tabel 'atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN status_registrasi VARCHAR(50) NOT NULL DEFAULT 'Belum Bayar'");
        echo "[OK] Kolom 'status_registrasi' berhasil ditambahkan ke tabel 'atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE atlet ADD COLUMN nominal_registrasi DECIMAL(10,2) NOT NULL DEFAULT 0.00");
        echo "[OK] Kolom 'nominal_registrasi' berhasil ditambahkan ke tabel 'atlet'.\n";
    } catch (PDOException $e) {}

    // b. Kolom pada tabel raport_atlet
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN total_alpa INT NOT NULL DEFAULT 0");
        echo "[OK] Kolom 'total_alpa' berhasil ditambahkan ke tabel 'raport_atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN total_izin INT NOT NULL DEFAULT 0");
        echo "[OK] Kolom 'total_izin' berhasil ditambahkan ke tabel 'raport_atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN total_sakit INT NOT NULL DEFAULT 0");
        echo "[OK] Kolom 'total_sakit' berhasil ditambahkan ke tabel 'raport_atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN nilai_kemampuan_huruf ENUM('A', 'B', 'C') NOT NULL DEFAULT 'B'");
        echo "[OK] Kolom 'nilai_kemampuan_huruf' berhasil ditambahkan ke tabel 'raport_atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN nilai_sikap_huruf ENUM('A', 'B', 'C') NOT NULL DEFAULT 'B'");
        echo "[OK] Kolom 'nilai_sikap_huruf' berhasil ditambahkan ke tabel 'raport_atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN nilai_keaktifan_huruf ENUM('A', 'B', 'C') NOT NULL DEFAULT 'B'");
        echo "[OK] Kolom 'nilai_keaktifan_huruf' berhasil ditambahkan ke tabel 'raport_atlet'.\n";
    } catch (PDOException $e) {}

    // c. Tabel materi_latihan
    $pdo->exec("CREATE TABLE IF NOT EXISTS materi_latihan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tanggal DATE NOT NULL,
        id_cabang INT NOT NULL,
        materi TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_tanggal_cabang (tanggal, id_cabang)
    ) ENGINE=InnoDB;");
    echo "[OK] Tabel 'materi_latihan' berhasil dibuat.\n";

    // Migrasi materi_latihan untuk mengganti id_sesi dengan id_cabang
    try {
        $pdo->exec("ALTER TABLE materi_latihan DROP INDEX uq_tanggal_sesi");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE materi_latihan DROP COLUMN id_sesi");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE materi_latihan ADD COLUMN id_cabang INT NOT NULL");
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE materi_latihan ADD UNIQUE KEY uq_tanggal_cabang (tanggal, id_cabang)");
    } catch (PDOException $e) {}

    // Migrasi kejuaraan untuk menambahkan tingkat_kejuaraan dan tanggal_selesai
    try {
        $pdo->exec("ALTER TABLE kejuaraan ADD COLUMN tingkat_kejuaraan VARCHAR(100) NULL");
        echo "[OK] Kolom 'tingkat_kejuaraan' berhasil ditambahkan ke tabel 'kejuaraan'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE kejuaraan ADD COLUMN tanggal_selesai DATE NULL");
        echo "[OK] Kolom 'tanggal_selesai' berhasil ditambahkan ke tabel 'kejuaraan'.\n";
    } catch (PDOException $e) {}

    // Migrasi cabang untuk menambahkan jam_mulai dan jam_selesai
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN jam_mulai TIME NULL");
        echo "[OK] Kolom 'jam_mulai' berhasil ditambahkan ke tabel 'cabang'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE cabang ADD COLUMN jam_selesai TIME NULL");
        echo "[OK] Kolom 'jam_selesai' berhasil ditambahkan ke tabel 'cabang'.\n";
    } catch (PDOException $e) {}

    // Migrasi untuk menambahkan id_cabang ke absen_siswa
    try {
        $pdo->exec("ALTER TABLE absen_siswa ADD COLUMN id_cabang INT NULL");
        echo "[OK] Kolom 'id_cabang' berhasil ditambahkan ke tabel 'absen_siswa'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE absen_siswa ADD CONSTRAINT fk_absen_cabang FOREIGN KEY (id_cabang) REFERENCES cabang(id) ON DELETE CASCADE");
        echo "[OK] Foreign key 'fk_absen_cabang' berhasil ditambahkan ke tabel 'absen_siswa'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("UPDATE absen_siswa asis JOIN atlet a ON asis.id_atlet = a.id SET asis.id_cabang = a.id_cabang WHERE asis.id_cabang IS NULL");
        echo "[OK] Migrasi data awal 'id_cabang' pada 'absen_siswa' berhasil.\n";
    } catch (PDOException $e) {}

    // Migrasi untuk menambahkan id_cabang ke raport_atlet
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD COLUMN id_cabang INT NULL");
        echo "[OK] Kolom 'id_cabang' berhasil ditambahkan ke tabel 'raport_atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE raport_atlet ADD CONSTRAINT fk_raport_cabang FOREIGN KEY (id_cabang) REFERENCES cabang(id) ON DELETE CASCADE");
        echo "[OK] Foreign key 'fk_raport_cabang' berhasil ditambahkan ke tabel 'raport_atlet'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("UPDATE raport_atlet r JOIN atlet a ON r.id_atlet = a.id SET r.id_cabang = a.id_cabang WHERE r.id_cabang IS NULL");
        echo "[OK] Migrasi data awal 'id_cabang' pada 'raport_atlet' berhasil.\n";
    } catch (PDOException $e) {}

    // Migrasi untuk mendukung kelulusan atlet sekolah tanpa menghapus prestasi
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD COLUMN nama_atlet VARCHAR(100) NULL DEFAULT NULL");
        echo "[OK] Kolom 'nama_atlet' berhasil ditambahkan ke tabel 'pertandingan'.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("UPDATE pertandingan p JOIN atlet a ON p.id_atlet = a.id SET p.nama_atlet = a.nama_atlet WHERE p.nama_atlet IS NULL OR p.nama_atlet = ''");
        echo "[OK] Data 'nama_atlet' pada 'pertandingan' disinkronkan.\n";
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE pertandingan MODIFY COLUMN id_atlet INT NULL");
        echo "[OK] Kolom 'id_atlet' pada 'pertandingan' diubah menjadi NULL.\n";
    } catch (PDOException $e) {}
    try {
        // Cari constraint foreign key lama pada id_atlet di tabel pertandingan
        $stmt = $pdo->query("
            SELECT CONSTRAINT_NAME 
            FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = '" . DB_NAME . "'
              AND TABLE_NAME = 'pertandingan' 
              AND COLUMN_NAME = 'id_atlet' 
              AND CONSTRAINT_NAME <> 'PRIMARY'
        ");
        $constraintNames = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($constraintNames as $constraintName) {
            if ($constraintName && $constraintName !== 'fk_pertandingan_atlet') {
                $pdo->exec("ALTER TABLE pertandingan DROP FOREIGN KEY $constraintName");
                echo "[OK] Foreign key '$constraintName' berhasil dihapus dari tabel 'pertandingan'.\n";
            }
        }
    } catch (PDOException $e) {}
    try {
        $pdo->exec("ALTER TABLE pertandingan ADD CONSTRAINT fk_pertandingan_atlet FOREIGN KEY (id_atlet) REFERENCES atlet(id) ON DELETE SET NULL");
        echo "[OK] Foreign key 'fk_pertandingan_atlet' berhasil ditambahkan dengan ON DELETE SET NULL.\n";
    } catch (PDOException $e) {}

    echo "\n=== SETUP DATABASE SELESAI DENGAN SUKSES! ===\n";

} catch (PDOException $e) {
    echo "\n[ERROR] Terjadi kesalahan saat melakukan setup:\n" . $e->getMessage() . "\n";
}
echo "</pre>";
?>
