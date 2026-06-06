<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

require_once __DIR__ . '/includes/graduation_helper.php';
handleAthletesGraduationAndCategories($db);

$sabukList = $db->query("SELECT nama_sabuk FROM tingkatan_sabuk ORDER BY urutan ASC, nama_sabuk ASC")->fetchAll(PDO::FETCH_COLUMN);
$sabukColors = $db->query("SELECT nama_sabuk, warna_hex FROM tingkatan_sabuk")->fetchAll(PDO::FETCH_KEY_PAIR);
if (empty($sabukList)) {
    $sabukList = ['Putih', 'Kuning', 'Biru'];
    $sabukColors = ['Putih' => '#ffffff', 'Kuning' => '#eab308', 'Biru' => '#2563eb'];
}

$editAtlet = null;
$uploadDir = __DIR__ . '/assets/img/';

// Helper function to handle file upload
function uploadFile($fieldName, $athleteName) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    $file = $_FILES[$fieldName];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    $fileType = mime_content_type($file['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        return 'invalid_type';
    }
    
    // Max 5MB
    if ($file['size'] > 5 * 1024 * 1024) {
        return 'too_large';
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $cleanName = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($athleteName));
    $fileName = time() . '_' . $fieldName . '_' . $cleanName . '.' . $ext;
    $targetPath = __DIR__ . '/assets/img/' . $fileName;
    
    require_once __DIR__ . '/includes/upload_helper.php';
    if (compressAndUploadImage($file, $targetPath, 1000, 60)) {
        return $fileName;
    }
    
    return null;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'import_excel') {
            if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['file_excel']['tmp_name'];
                $fileName = $_FILES['file_excel']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                
                if ($fileExtension === 'xlsx') {
                    require_once __DIR__ . '/includes/SimpleXLSX.php';
                    if ($xlsx = \Shuchkin\SimpleXLSX::parse($fileTmpPath)) {
                        $rows = $xlsx->rows();
                        $successCount = 0;
                        $skipCount = 0;
                        $errorMessages = [];
                        
                        $db->beginTransaction();
                        try {
                            foreach ($rows as $idx => $row) {
                                if ($idx === 0) continue; // Skip header
                                
                                $nama_full = trim($row[0] ?? '');
                                $cabang_nama = trim($row[1] ?? '');
                                $kelas = trim($row[2] ?? '');
                                
                                if (empty($nama_full) && empty($cabang_nama)) {
                                    continue;
                                }
                                
                                if (empty($nama_full)) {
                                    $errorMessages[] = "Baris " . ($idx + 1) . ": Nama atlet kosong.";
                                    continue;
                                }
                                
                                if (empty($cabang_nama)) {
                                    $errorMessages[] = "Baris " . ($idx + 1) . ": Cabang latihan untuk '" . $nama_full . "' kosong.";
                                    continue;
                                }
                                
                                // Check if athlete name already exists
                                $stmtCheck = $db->prepare("SELECT COUNT(*) FROM atlet WHERE LOWER(nama_atlet) = LOWER(?)");
                                $stmtCheck->execute([$nama_full]);
                                if ($stmtCheck->fetchColumn() > 0) {
                                    $skipCount++;
                                    continue;
                                }
                                
                                // Lookup branch
                                $stmtCabang = $db->prepare("SELECT id, tipe FROM cabang WHERE LOWER(nama_cabang) = LOWER(?)");
                                $stmtCabang->execute([$cabang_nama]);
                                $cabang = $stmtCabang->fetch();
                                
                                if (!$cabang) {
                                    $errorMessages[] = "Baris " . ($idx + 1) . ": Cabang '" . $cabang_nama . "' tidak ditemukan di database.";
                                    continue;
                                }
                                
                                $id_cabang = $cabang['id'];
                                $tipe_cabang = $cabang['tipe'];
                                
                                // Split name into nama_depan and nama_belakang
                                $parts = explode(' ', $nama_full, 2);
                                $nama_depan = $parts[0];
                                $nama_belakang = isset($parts[1]) ? $parts[1] : '';
                                
                                // Insert athlete with defaults
                                $kategori_usia = 'Usia Dini'; // default
                                $sabuk = 'Putih'; // default
                                $status = 'Aktif';
                                $status_registrasi = ($tipe_cabang === 'Klub') ? 'Belum Bayar' : 'Gratis';
                                $nominal_registrasi = ($tipe_cabang === 'Klub') ? 100000.00 : 0.00;
                                
                                $stmt = $db->prepare("INSERT INTO atlet (nama_atlet, jenis_kelamin, tempat_lahir, tanggal_lahir, id_cabang, kategori_usia, sabuk, no_hp_ortu, foto, file_kk, file_kia, file_akte, status, id_sesi_latihan, alamat, status_registrasi, nominal_registrasi, kelas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                                $stmt->execute([
                                    $nama_full, null, null, null, $id_cabang, $kategori_usia, $sabuk, null,
                                    null, null, null, null, $status, null, null, $status_registrasi, $nominal_registrasi, $kelas ?: null
                                ]);
                                $newAtletId = $db->lastInsertId();
                                
                                // Save mapping
                                $stmtCabangInsert = $db->prepare("INSERT INTO atlet_cabang (id_atlet, id_cabang) VALUES (?, ?)");
                                $stmtCabangInsert->execute([$newAtletId, $id_cabang]);
                                
                                // If Klub branch, generate user account
                                if ($tipe_cabang === 'Klub') {
                                    $base_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nama_depan));
                                    $username = $base_username;
                                    $counter = 1;
                                    while (true) {
                                        $stmtCheckUser = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                                        $stmtCheckUser->execute([$username]);
                                        if ($stmtCheckUser->fetchColumn() == 0) {
                                            break;
                                        }
                                        $username = $base_username . $counter;
                                        $counter++;
                                    }
                                    $defaultPass = password_hash('kssj2023', PASSWORD_DEFAULT);
                                    $stmtUser = $db->prepare("INSERT INTO users (username, password, role, atlet_id) VALUES (?, ?, 'atlet', ?)");
                                    $stmtUser->execute([$username, $defaultPass, $newAtletId]);
                                }
                                
                                $successCount++;
                            }
                            
                            $db->commit();
                            
                            $msg = "Import selesai. Berhasil: <strong>" . $successCount . "</strong> atlet.";
                            if ($skipCount > 0) {
                                $msg .= " Dilewati (sudah terdaftar): <strong>" . $skipCount . "</strong>.";
                            }
                            if (!empty($errorMessages)) {
                                $msg .= "<br>Peringatan:<br> - " . implode("<br> - ", $errorMessages);
                                setFlashMessage('warning', $msg);
                            } else {
                                setFlashMessage('success', $msg);
                            }
                        } catch (Exception $e) {
                            $db->rollBack();
                            setFlashMessage('error', "Gagal mengimpor file Excel: " . $e->getMessage());
                        }
                    } else {
                        setFlashMessage('error', "Gagal membaca format file Excel.");
                    }
                } else {
                    setFlashMessage('error', "Format file tidak didukung. Harap upload file .xlsx");
                }
            } else {
                setFlashMessage('error', "File upload error.");
            }
            redirectReferer('atlet.php');
        }
        $nama_depan = trim($_POST['nama_depan'] ?? '');
        $nama_belakang = trim($_POST['nama_belakang'] ?? '');
        $nama_atlet = trim($nama_depan . ' ' . $nama_belakang);
        $jenis_kelamin = !empty($_POST['jenis_kelamin']) ? $_POST['jenis_kelamin'] : null;
        $tempat_lahir = !empty(trim($_POST['tempat_lahir'] ?? '')) ? trim($_POST['tempat_lahir']) : null;
        $tanggal_lahir = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null;
        $id_cabang_arr = isset($_POST['id_cabang']) && is_array($_POST['id_cabang']) ? array_map('intval', $_POST['id_cabang']) : [];
        $status = $_POST['status'];

        // Deteksi apakah ada cabang tipe Klub yang dipilih
        $hasKlubCabang = false;
        if (!empty($id_cabang_arr)) {
            $placeholdersCheck = implode(',', array_fill(0, count($id_cabang_arr), '?'));
            $stmtTypeCheck = $db->prepare("SELECT COUNT(*) FROM cabang WHERE id IN ($placeholdersCheck) AND tipe = 'Klub'");
            $stmtTypeCheck->execute($id_cabang_arr);
            $hasKlubCabang = ($stmtTypeCheck->fetchColumn() > 0);
        }

        // Validasi sesi latihan hanya wajib jika memilih cabang Klub
        $sesiValid = !$hasKlubCabang || !empty($_POST['id_sesi_latihan']);

        if (empty($nama_depan) || empty($id_cabang_arr) || !$sesiValid) {
            setFlashMessage('error', 'Nama Depan dan Cabang Latihan' . ($hasKlubCabang ? ' serta Sesi Latihan (untuk cabang Klub)' : '') . ' wajib diisi!');
        } else {
            $kategori_usia = !empty($_POST['kategori_usia']) ? $_POST['kategori_usia'] : null;
            if ($hasKlubCabang && !empty($tanggal_lahir)) {
                try {
                    $birthDate = new DateTime($tanggal_lahir);
                    $today = new DateTime();
                    $age = $today->diff($birthDate)->y;
                    if ($age > 15) {
                        $kategori_usia = 'Remaja';
                    } elseif ($age > 13) {
                        $kategori_usia = 'Pra-Remaja';
                    } else {
                        if (empty($kategori_usia) || $kategori_usia === 'Pra-Remaja' || $kategori_usia === 'Remaja') {
                            $kategori_usia = 'Usia Dini';
                        }
                    }
                } catch (Exception $e) {}
            }
            $kelas = trim($_POST['kelas'] ?? '');
            $sabuk = !empty($_POST['sabuk']) ? $_POST['sabuk'] : 'Putih';
            $id_sesi_latihan = !empty($_POST['id_sesi_latihan']) ? (int)$_POST['id_sesi_latihan'] : null;
            $id_cabang_primary = $id_cabang_arr[0]; // Primary branch for backwards compatibility
            
            // Gabungkan nomor HP orang tua jadi satu string dipisah koma
            $hp_ortu_arr = isset($_POST['no_hp_ortu']) ? array_filter(array_map('trim', $_POST['no_hp_ortu'])) : [];
            $no_hp_ortu = implode(', ', $hp_ortu_arr);
            
            if ($action === 'create') {
                    try {
                        $db->beginTransaction();
                        
                        $alamat = trim($_POST['alamat'] ?? '');
                        // Jika bukan anggota Klub, paksa status registrasi = Gratis
                        $status_registrasi = $hasKlubCabang ? ($_POST['status_registrasi'] ?? 'Belum Bayar') : 'Gratis';
                        $nominal_registrasi = $hasKlubCabang ? (float)($_POST['nominal_registrasi'] ?? 0) : 0;

                        $stmt = $db->prepare("INSERT INTO atlet (nama_atlet, jenis_kelamin, tempat_lahir, tanggal_lahir, id_cabang, kategori_usia, sabuk, no_hp_ortu, foto, file_kk, file_kia, file_akte, status, id_sesi_latihan, alamat, status_registrasi, nominal_registrasi, kelas) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([
                            $nama_atlet, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $id_cabang_primary, $kategori_usia, $sabuk, $no_hp_ortu,
                            null, null, null, null,
                            $status, $id_sesi_latihan,
                            $alamat, $status_registrasi, $nominal_registrasi,
                            $kelas
                        ]);
                        $newAtletId = $db->lastInsertId();

                        // Save all selected branches
                        $stmtCabang = $db->prepare("INSERT INTO atlet_cabang (id_atlet, id_cabang) VALUES (?, ?)");
                        foreach ($id_cabang_arr as $cid) {
                            $stmtCabang->execute([$newAtletId, $cid]);
                        }

                        // Check if from club
                        $isClub = false;
                        if (!empty($id_cabang_arr)) {
                            $placeholders = implode(',', array_fill(0, count($id_cabang_arr), '?'));
                            $stmtTipe = $db->prepare("SELECT COUNT(*) FROM cabang WHERE id IN ($placeholders) AND tipe = 'Klub'");
                            $stmtTipe->execute($id_cabang_arr);
                            if ($stmtTipe->fetchColumn() > 0) {
                                $isClub = true;
                            }
                        }

                        // Check if from school (Sekolah) branch
                        $isSekolah = false;
                        if (!empty($id_cabang_arr)) {
                            $placeholders2 = implode(',', array_fill(0, count($id_cabang_arr), '?'));
                            $stmtTipe2 = $db->prepare("SELECT COUNT(*) FROM cabang WHERE id IN ($placeholders2) AND tipe = 'Sekolah'");
                            $stmtTipe2->execute($id_cabang_arr);
                            if ($stmtTipe2->fetchColumn() > 0) {
                                $isSekolah = true;
                            }
                        }

                        $userCreatedMsg = '';
                        if ($isClub) {
                            // Generate user account automatically for Klub athletes
                            $base_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nama_depan));
                            $username = $base_username;
                            $counter = 1;
                            while (true) {
                                $stmtCheckUser = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                                $stmtCheckUser->execute([$username]);
                                if ($stmtCheckUser->fetchColumn() == 0) {
                                    break;
                                }
                                $username = $base_username . $counter;
                                $counter++;
                            }
                            $defaultPass = password_hash('kssj2023', PASSWORD_DEFAULT);
                            $stmtUser = $db->prepare("INSERT INTO users (username, password, role, atlet_id) VALUES (?, ?, 'atlet', ?)");
                            $stmtUser->execute([$username, $defaultPass, $newAtletId]);
                            $userCreatedMsg = ' Akun login dibuat otomatis: <strong>' . $username . '</strong> (Password: kssj2023)';
                        }

                        // Log to pemasukan if already paid
                        if ($status_registrasi === 'Sudah Bayar' && $nominal_registrasi > 0) {
                            $stmtPemasukan = $db->prepare("INSERT INTO pemasukan (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                            $stmtPemasukan->execute([
                                date('Y-m-d'),
                                "Registrasi Atlet Baru: " . $nama_atlet,
                                $nominal_registrasi
                            ]);
                        }

                        $db->commit();
                        setFlashMessage('success', 'Data atlet berhasil disimpan.' . $userCreatedMsg);
                        redirectReferer('atlet.php');
                    } catch (PDOException $e) {
                        $db->rollBack();
                        setFlashMessage('error', 'Gagal menyimpan data atlet: ' . $e->getMessage());
                    }
            } elseif ($action === 'update') {
                $id = (int)$_POST['id'];
                
                $stmtOld = $db->prepare("SELECT nama_atlet, foto, file_kk, file_kia, file_akte, status_registrasi FROM atlet WHERE id = ?");
                $stmtOld->execute([$id]);
                $oldFiles = $stmtOld->fetch();
                $prevStatusReg = $oldFiles['status_registrasi'] ?? 'Belum Bayar';
                $fotoFile = $oldFiles['foto'];
                $kkFile = $oldFiles['file_kk'];
                $kiaFile = $oldFiles['file_kia'];
                $akteFile = $oldFiles['file_akte'];

                $alamat = trim($_POST['alamat'] ?? '');
                // Jika bukan anggota Klub, paksa status registrasi = Gratis
                $status_registrasi = $hasKlubCabang ? ($_POST['status_registrasi'] ?? 'Belum Bayar') : 'Gratis';
                $nominal_registrasi = $hasKlubCabang ? (float)($_POST['nominal_registrasi'] ?? 0) : 0;
                $kelas = trim($_POST['kelas'] ?? '');

                try {
                    $db->beginTransaction();
                    $stmt = $db->prepare("UPDATE atlet SET nama_atlet = ?, jenis_kelamin = ?, tempat_lahir = ?, tanggal_lahir = ?, id_cabang = ?, kategori_usia = ?, sabuk = ?, no_hp_ortu = ?, foto = ?, file_kk = ?, file_kia = ?, file_akte = ?, status = ?, id_sesi_latihan = ?, alamat = ?, status_registrasi = ?, nominal_registrasi = ?, kelas = ? WHERE id = ?");
                    $stmt->execute([
                        $nama_atlet, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $id_cabang_primary, $kategori_usia, $sabuk, $no_hp_ortu,
                        $fotoFile, $kkFile, $kiaFile, $akteFile, $status, $id_sesi_latihan,
                        $alamat, $status_registrasi, $nominal_registrasi, $kelas, $id
                    ]);

                    // Sync branches mappings
                    $db->prepare("DELETE FROM atlet_cabang WHERE id_atlet = ?")->execute([$id]);
                    $stmtCabang = $db->prepare("INSERT INTO atlet_cabang (id_atlet, id_cabang) VALUES (?, ?)");
                    foreach ($id_cabang_arr as $cid) {
                        $stmtCabang->execute([$id, $cid]);
                    }

                    // Check if from club now
                    $isClub = false;
                    if (!empty($id_cabang_arr)) {
                        $placeholders = implode(',', array_fill(0, count($id_cabang_arr), '?'));
                        $stmtTipe = $db->prepare("SELECT COUNT(*) FROM cabang WHERE id IN ($placeholders) AND tipe = 'Klub'");
                        $stmtTipe->execute($id_cabang_arr);
                        if ($stmtTipe->fetchColumn() > 0) {
                            $isClub = true;
                        }
                    }

                    // Check if from school (Sekolah) branch
                    $isSekolah = false;
                    if (!empty($id_cabang_arr)) {
                        $placeholders2 = implode(',', array_fill(0, count($id_cabang_arr), '?'));
                        $stmtTipe2 = $db->prepare("SELECT COUNT(*) FROM cabang WHERE id IN ($placeholders2) AND tipe = 'Sekolah'");
                        $stmtTipe2->execute($id_cabang_arr);
                        if ($stmtTipe2->fetchColumn() > 0) {
                            $isSekolah = true;
                        }
                    }

                    // Check if they already have a user account
                    $stmtUserCheck = $db->prepare("SELECT COUNT(*) FROM users WHERE atlet_id = ?");
                    $stmtUserCheck->execute([$id]);
                    $hasUser = ($stmtUserCheck->fetchColumn() > 0);

                    $userCreatedMsg = '';
                    if ($isClub && !$hasUser) {
                        // Generate user account automatically
                        $base_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nama_depan));
                        $username = $base_username;
                        $counter = 1;
                        while (true) {
                            $stmtCheckUser = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                            $stmtCheckUser->execute([$username]);
                            if ($stmtCheckUser->fetchColumn() == 0) {
                                break;
                            }
                            $username = $base_username . $counter;
                            $counter++;
                        }
                        $defaultPass = password_hash('kssj2023', PASSWORD_DEFAULT);
                        $stmtUser = $db->prepare("INSERT INTO users (username, password, role, atlet_id) VALUES (?, ?, 'atlet', ?)");
                        $stmtUser->execute([$username, $defaultPass, $id]);
                        $userCreatedMsg = ' Akun login dibuat otomatis: <strong>' . $username . '</strong> (Password: kssj2023)';
                    }

                    // Sync with bookkeeping pemasukan table
                    if ($status_registrasi === 'Sudah Bayar') {
                        if ($prevStatusReg !== 'Sudah Bayar') {
                            if ($nominal_registrasi > 0) {
                                $stmtPemasukan = $db->prepare("INSERT INTO pemasukan (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                                $stmtPemasukan->execute([
                                    date('Y-m-d'),
                                    "Registrasi Atlet (Pelunasan): " . $nama_atlet,
                                    $nominal_registrasi
                                ]);
                            }
                        } else {
                            $stmtUpdPemasukan = $db->prepare("UPDATE pemasukan SET keterangan = ?, nominal = ? WHERE keterangan = ? OR keterangan = ?");
                            $stmtUpdPemasukan->execute([
                                "Registrasi Atlet (Pelunasan): " . $nama_atlet,
                                $nominal_registrasi,
                                "Registrasi Atlet Baru: " . $oldFiles['nama_atlet'],
                                "Registrasi Atlet (Pelunasan): " . $oldFiles['nama_atlet']
                            ]);
                        }
                    } elseif ($prevStatusReg === 'Sudah Bayar') {
                        $stmtDelPemasukan = $db->prepare("DELETE FROM pemasukan WHERE keterangan = ? OR keterangan = ?");
                        $stmtDelPemasukan->execute([
                            "Registrasi Atlet Baru: " . $oldFiles['nama_atlet'],
                            "Registrasi Atlet (Pelunasan): " . $oldFiles['nama_atlet']
                        ]);
                    }

                    $db->commit();
                    setFlashMessage('success', 'Data atlet berhasil diperbarui.' . $userCreatedMsg);
                    redirectReferer('atlet.php');
                    exit;
                } catch (PDOException $e) {
                    $db->rollBack();
                    setFlashMessage('error', 'Gagal memperbarui atlet: ' . $e->getMessage());
                }
            }
        }
    }
}

// Handle Delete Athlete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Ambil berkas fisik
    $stmtFile = $db->prepare("SELECT foto, file_kk, file_kia, file_akte FROM atlet WHERE id = ?");
    $stmtFile->execute([$id]);
    $files = $stmtFile->fetch();
    
    if ($files) {
        // Hapus file fisik
        foreach ($files as $file) {
            if ($file && file_exists($uploadDir . $file)) {
                @unlink($uploadDir . $file);
            }
        }
    }

    try {
        $db->beginTransaction();
        
        // Delete user first
        $stmtUser = $db->prepare("DELETE FROM users WHERE atlet_id = ?");
        $stmtUser->execute([$id]);

        // Delete athlete
        $stmt = $db->prepare("DELETE FROM atlet WHERE id = ?");
        $stmt->execute([$id]);
        
        $db->commit();
        setFlashMessage('success', 'Data atlet beserta berkas dan akun loginnya berhasil dihapus.');
    } catch (PDOException $e) {
        $db->rollBack();
        setFlashMessage('error', 'Gagal menghapus atlet: ' . $e->getMessage());
    }
    redirectReferer('atlet.php');
}

// Handle Edit Fetch
$editNamaDepan = '';
$editNamaBelakang = '';
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM atlet WHERE id = ?");
    $stmt->execute([$id]);
    $editAtlet = $stmt->fetch();
    if ($editAtlet) {
        $parts = explode(' ', $editAtlet['nama_atlet'], 2);
        $editNamaDepan = $parts[0];
        $editNamaBelakang = isset($parts[1]) ? $parts[1] : '';
    }
}

// Fetch filter options
$cabangOptions = $db->query("SELECT id, nama_cabang, tipe FROM cabang ORDER BY tipe DESC, nama_cabang ASC")->fetchAll();

// Fetch athletes with incomplete profile data
$incompleteAthletes = [];
try {
    $stmtIncomplete = $db->query("
        SELECT a.id, a.nama_atlet, a.jenis_kelamin, a.tempat_lahir, a.tanggal_lahir, a.no_hp_ortu, a.alamat, a.id_sesi_latihan,
               GROUP_CONCAT(c.nama_cabang ORDER BY c.nama_cabang SEPARATOR ', ') AS nama_cabang_all,
               GROUP_CONCAT(c.tipe ORDER BY c.nama_cabang SEPARATOR ', ') AS tipe_cabang_all
        FROM atlet a
        LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet
        LEFT JOIN cabang c ON ac.id_cabang = c.id
        GROUP BY a.id
    ");
    $allAthletesForCheck = $stmtIncomplete->fetchAll();
    
    foreach ($allAthletesForCheck as $atletCheck) {
        $isClub = str_contains($atletCheck['tipe_cabang_all'] ?? '', 'Klub');
        $missing = [];
        if (empty($atletCheck['jenis_kelamin'])) $missing[] = 'Jenis Kelamin';
        if (empty($atletCheck['tempat_lahir']) || trim($atletCheck['tempat_lahir']) === '-') $missing[] = 'Tempat Lahir';
        if (empty($atletCheck['tanggal_lahir']) || $atletCheck['tanggal_lahir'] === '0000-00-00') $missing[] = 'Tanggal Lahir';
        if (empty($atletCheck['no_hp_ortu']) || trim($atletCheck['no_hp_ortu']) === '' || trim($atletCheck['no_hp_ortu']) === '-') $missing[] = 'No. HP Orang Tua';
        if (empty($atletCheck['alamat']) || trim($atletCheck['alamat']) === '' || trim($atletCheck['alamat']) === '-') $missing[] = 'Alamat';
        if ($isClub && empty($atletCheck['id_sesi_latihan'])) $missing[] = 'Sesi Latihan';
        
        if (!empty($missing)) {
            $incompleteAthletes[] = [
                'id' => $atletCheck['id'],
                'nama' => $atletCheck['nama_atlet'],
                'cabang' => $atletCheck['nama_cabang_all'] ?? 'Belum ada cabang',
                'missing' => $missing
            ];
        }
    }
} catch (Exception $e) {}
$sesiOptions = $db->query("SELECT id, nama_sesi, durasi_menit, biaya FROM sesi_latihan ORDER BY durasi_menit ASC")->fetchAll();

// Handle search & filter logic
$filterCabang = isset($_GET['filter_cabang']) ? $_GET['filter_cabang'] : '';
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

// 1. Get total matching count
$sqlCount = "SELECT COUNT(*) FROM atlet a WHERE 1=1";
$paramsCount = [];

if (!empty($filterCabang)) {
    $sqlCount .= " AND EXISTS (SELECT 1 FROM atlet_cabang ac WHERE ac.id_atlet = a.id AND ac.id_cabang = ?)";
    $paramsCount[] = (int)$filterCabang;
}

if (!empty($searchQuery)) {
    $sqlCount .= " AND a.nama_atlet LIKE ?";
    $paramsCount[] = '%' . $searchQuery . '%';
}

// If this is an AJAX live search request, return rendered cards HTML
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    $sqlAll = "SELECT a.*, 
                GROUP_CONCAT(c.nama_cabang ORDER BY c.nama_cabang SEPARATOR ', ') AS nama_cabang_all,
                GROUP_CONCAT(c.tipe ORDER BY c.nama_cabang SEPARATOR ', ') AS tipe_cabang_all
                FROM atlet a
                LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet
                LEFT JOIN cabang c ON ac.id_cabang = c.id
                WHERE 1=1";
    $paramsAll = [];
    if (!empty($filterCabang)) {
        $sqlAll .= " AND EXISTS (SELECT 1 FROM atlet_cabang ac2 WHERE ac2.id_atlet = a.id AND ac2.id_cabang = ?)";
        $paramsAll[] = (int)$filterCabang;
    }
    if (!empty($searchQuery)) {
        $sqlAll .= " AND a.nama_atlet LIKE ?";
        $paramsAll[] = '%' . $searchQuery . '%';
    }
    $sqlAll .= " GROUP BY a.id ORDER BY a.status ASC, a.nama_atlet ASC LIMIT 50";
    $stmtAll = $db->prepare($sqlAll);
    $stmtAll->execute($paramsAll);
    $ajaxAtlets = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($ajaxAtlets)) {
        echo '<div class="col-span-full py-16 text-center text-sm text-dark-muted"><i class="fa-solid fa-users-slash text-4xl text-dark-border mb-4"></i><p>Tidak ditemukan atlet yang cocok.</p></div>';
    } else {
        foreach ($ajaxAtlets as $atlet) {
            $age = '-';
            if (!empty($atlet['tanggal_lahir'])) {
                try {
                    $bd = new DateTime($atlet['tanggal_lahir']);
                    $age = (new DateTime())->diff($bd)->y . ' Tahun';
                } catch (Exception $e) {}
            }
            $photoPath = 'assets/img/' . $atlet['foto'];
            $hasPhoto = (!empty($atlet['foto']) && file_exists(__DIR__ . '/' . $photoPath));
            $isKlub = str_contains($atlet['tipe_cabang_all'] ?? '', 'Klub');
            $statusReg = $atlet['status_registrasi'] ?? 'Belum Bayar';
            $genderIcon = '';
            if (!empty($atlet['jenis_kelamin'])) {
                $genderColor = $atlet['jenis_kelamin'] === 'Laki-laki' ? 'bg-sky-500' : 'bg-pink-500';
                $genderIco = $atlet['jenis_kelamin'] === 'Laki-laki' ? 'fa-mars' : 'fa-venus';
                $genderIcon = '<div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full border border-dark-card flex items-center justify-center text-[10px] text-white '.$genderColor.'" title="'.htmlspecialchars($atlet['jenis_kelamin']).'"><i class="fa-solid '.$genderIco.'"></i></div>';
            }
            $photoHtml = $hasPhoto 
                ? '<img src="'.$photoPath.'" alt="'.htmlspecialchars($atlet['nama_atlet']).'" class="w-16 h-16 rounded-2xl object-cover border border-dark-border bg-dark-base shadow-inner">'
                : '<div class="w-16 h-16 rounded-2xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500 shadow-inner"><i class="fa-solid fa-yin-yang text-2xl"></i></div>';
            $cabangBadges = '';
            $cNames = explode(', ', $atlet['nama_cabang_all'] ?? '');
            $cTypes = explode(', ', $atlet['tipe_cabang_all'] ?? '');
            foreach ($cNames as $ci => $cn) {
                if (empty($cn)) continue;
                $ct = $cTypes[$ci] ?? 'Sekolah';
                $bc = ($ct === 'Klub') ? 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20' : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20';
                $cabangBadges .= '<span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full '.$bc.'">'.htmlspecialchars($cn).'</span>';
            }
            $usiaHtml = !empty($atlet['kategori_usia']) ? '<span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20">'.htmlspecialchars($atlet['kategori_usia']).'</span>' : '';
            $kelasHtml = !empty($atlet['kelas']) ? '<span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full bg-teal-500/10 text-teal-400 border border-teal-500/20">Kelas '.htmlspecialchars($atlet['kelas']).'</span>' : '';
            $sabukHtml = !empty($atlet['sabuk']) ? '<span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full bg-slate-200/60 text-slate-500 border border-slate-300/50">Sabuk '.htmlspecialchars($atlet['sabuk']).'</span>' : '';
            $statusHtml = '';
            if ($isKlub) {
                if ($statusReg === 'Sudah Bayar') $statusHtml = '<span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/25">Sudah Bayar</span>';
                elseif ($statusReg === 'Gratis') $statusHtml = '<span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-sky-500/10 text-sky-400 border border-sky-500/25">Gratis</span>';
                else $statusHtml = '<span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-rose-500/10 text-rose-400 border border-rose-500/25">Belum Bayar</span>';
            }
            echo '<div class="athlete-card bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-lg hover:border-brand-500/40 hover:shadow-brand-500/5 transition-all duration-300 flex flex-col justify-between group">
                <div class="p-6">
                    <div class="flex items-start gap-4">
                        <div class="relative shrink-0">'.$photoHtml.$genderIcon.'</div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-dark-text truncate group-hover:text-brand-500 transition-colors">'.htmlspecialchars($atlet['nama_atlet']).'</h3>
                            <div class="flex flex-wrap gap-1 mb-2">'.$cabangBadges.$usiaHtml.$kelasHtml.$sabukHtml.'</div>
                            <p class="text-[11px] text-dark-muted flex items-center gap-1.5"><i class="fa-solid fa-cake-candles text-[10px]"></i><span>'.$age.' '.(!empty($atlet['tanggal_lahir']) ? '('.date('d/m/Y', strtotime($atlet['tanggal_lahir'])).')' : '(Belum diatur)').'</span></p>
                        </div>
                    </div>';
            if ($isKlub) echo '<div class="mt-4 flex items-center justify-between text-xs border-t border-dark-border/50 pt-3"><span class="text-dark-muted font-semibold">Status Registrasi:</span>'.$statusHtml.'</div>';
            echo '</div>
                <div class="px-6 py-4 bg-dark-base/40 border-t border-dark-border/40 flex flex-wrap items-center justify-between gap-2">
                    <a href="atlet_detail.php?id='.$atlet['id'].'" class="flex-1 min-w-[80px] bg-dark-border hover:bg-dark-border/80 border border-dark-border text-white text-[10px] font-bold py-2 px-2 rounded-lg text-center transition-all"><i class="fa-solid fa-user text-[10px]"></i> Profil</a>
                    <a href="atlet_riwayat.php?id='.$atlet['id'].'" class="flex-1 min-w-[80px] bg-amber-500/10 border border-amber-500/20 text-amber-600 text-[10px] font-bold py-2 px-2 rounded-lg text-center transition-all"><i class="fa-solid fa-medal text-[10px]"></i> Riwayat</a>
                    <a href="atlet_berkas.php?id='.$atlet['id'].'" class="flex-1 min-w-[80px] bg-indigo-500/10 border border-indigo-500/20 text-indigo-600 text-[10px] font-bold py-2 px-2 rounded-lg text-center transition-all"><i class="fa-solid fa-folder text-[10px]"></i> Berkas</a>
                    <div class="flex items-center gap-1.5">
                        <a href="atlet.php?edit='.$atlet['id'].'" class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-400 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all"><i class="fa-solid fa-pen text-xs"></i></a>
                        <a href="#" onclick="return showCustomConfirm(\'Hapus atlet ini?\', \'atlet.php?delete='.$atlet['id'].'\')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all"><i class="fa-solid fa-trash text-xs"></i></a>
                    </div>
                </div>
            </div>';
        }
    }
    exit;
}

$stmtCount = $db->prepare($sqlCount);
$stmtCount->execute($paramsCount);
$totalAthletes = $stmtCount->fetchColumn();

// 2. Pagination variables
$limit = 10;
$totalPages = ceil($totalAthletes / $limit);
if ($totalPages < 1) $totalPages = 1;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

// 3. Fetch current page of athletes
$sql = "SELECT a.*, 
               GROUP_CONCAT(c.nama_cabang ORDER BY c.nama_cabang SEPARATOR ', ') AS nama_cabang_all,
               GROUP_CONCAT(c.tipe ORDER BY c.nama_cabang SEPARATOR ', ') AS tipe_cabang_all
        FROM atlet a 
        LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet
        LEFT JOIN cabang c ON ac.id_cabang = c.id
        WHERE 1=1";
$params = [];

if (!empty($filterCabang)) {
    $sql .= " AND EXISTS (SELECT 1 FROM atlet_cabang ac2 WHERE ac2.id_atlet = a.id AND ac2.id_cabang = ?)";
    $params[] = (int)$filterCabang;
}

if (!empty($searchQuery)) {
    $sql .= " AND a.nama_atlet LIKE ?";
    $params[] = '%' . $searchQuery . '%';
}

$sql .= " GROUP BY a.id ORDER BY a.status ASC, a.nama_atlet ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $db->prepare($sql);
$paramIdx = 1;
foreach ($params as $paramVal) {
    if (is_int($paramVal)) {
        $stmt->bindValue($paramIdx++, $paramVal, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($paramIdx++, $paramVal, PDO::PARAM_STR);
    }
}
$stmt->execute();
$atletList = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- FLASH MESSAGES -->
<?= showFlashMessage() ?>

<?php if (!empty($incompleteAthletes)): ?>
    <div class="mb-6 p-4 rounded-xl border border-amber-500/20 bg-amber-500/10 text-amber-400 backdrop-blur-md animate-fade-in flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-lg shadow-amber-500/5">
        <div class="flex items-center gap-3">
            <i class="fa-solid fa-circle-exclamation text-lg"></i>
            <span class="text-xs font-semibold">Terdapat <?= count($incompleteAthletes) ?> atlet dengan data profil belum lengkap. Data yang kurang dapat menghambat administrasi & cetak raport.</span>
        </div>
        <button onclick="document.getElementById('incomplete-list-modal').classList.remove('hidden')" class="bg-amber-500 hover:bg-amber-600 text-slate-900 text-xs font-bold px-3 py-1.5 rounded-lg active:scale-95 transition-all w-fit shrink-0">
            Lihat Daftar
        </button>
    </div>
<?php endif; ?>

<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Database Atlet</h2>
        <p class="text-sm text-dark-muted">Kelola biodata atlet. Berkas & riwayat kejuaraan ada di menu terpisah. <span class="text-amber-500 font-semibold">(Password default akun atlet klub: kssj2023)</span></p>
    </div>
    
    <div class="flex flex-wrap items-center gap-3">
        <?php if (!$editAtlet): ?>
            <button onclick="document.getElementById('import-excel-container').classList.remove('hidden'); document.getElementById('form-atlet-container').classList.add('hidden')" class="bg-emerald-600/10 border border-emerald-500/20 hover:bg-emerald-600 hover:text-white text-emerald-400 font-bold text-sm px-5 py-3 rounded-xl shadow-lg shadow-emerald-500/5 flex items-center justify-center gap-2 active:scale-[0.98] transition-all">
                <i class="fa-solid fa-file-excel"></i>
                <span>Import Excel</span>
            </button>
            <a href="#input-section" onclick="document.getElementById('form-atlet-container').classList.remove('hidden'); document.getElementById('import-excel-container').classList.add('hidden')" class="bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-sm px-5 py-3 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/15 flex items-center justify-center gap-2 active:scale-[0.98] transition-all">
                <i class="fa-solid fa-user-plus"></i>
                <span>Tambah Atlet Baru</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<div id="import-excel-container" class="hidden mb-8 bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl relative animate-fade-in">
    <div class="flex items-center justify-between border-b border-dark-border pb-4 mb-6">
        <h3 class="text-lg font-bold text-dark-text flex items-center gap-2">
            <i class="fa-solid fa-file-excel text-emerald-500"></i>
            <span>Import Data Atlet via Excel</span>
        </h3>
        <button onclick="document.getElementById('import-excel-container').classList.add('hidden')" class="text-dark-muted hover:text-brand-500 transition-colors">
            <i class="fa-solid fa-xmark text-lg"></i>
        </button>
    </div>

    <form action="atlet.php" method="POST" enctype="multipart/form-data" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
        <input type="hidden" name="action" value="import_excel">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-end">
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Pilih File Excel (.xlsx) *</label>
                <input type="file" name="file_excel" accept=".xlsx" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
            </div>
            
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="assets/template_atlet.xlsx" class="flex-1 bg-dark-border hover:bg-dark-border/80 border border-dark-border text-dark-text font-semibold text-sm px-5 py-3 rounded-xl transition-all flex items-center justify-center gap-2" download>
                    <i class="fa-solid fa-download"></i>
                    <span>Unduh Template</span>
                </a>
                <button type="submit" class="flex-1 bg-gradient-to-r from-emerald-600 to-emerald-500 text-white font-bold text-sm px-6 py-3 rounded-xl hover:from-emerald-500 hover:to-emerald-600 shadow-lg shadow-emerald-500/10 hover:shadow-emerald-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-upload"></i>
                    <span>Proses Import</span>
                </button>
            </div>
        </div>
        
        <div class="p-4 rounded-xl bg-amber-500/5 border border-amber-500/20 text-xs text-amber-500 space-y-1">
            <h4 class="font-bold flex items-center gap-1.5"><i class="fa-solid fa-circle-info"></i> Petunjuk Import:</h4>
            <ul class="list-disc list-inside space-y-1 mt-1">
                <li>Gunakan file template Excel yang disediakan (.xlsx).</li>
                <li>Kolom <b>Nama</b> harus berisi nama lengkap atlet.</li>
                <li>Kolom <b>Cabang Latihan</b> harus berisi nama cabang yang sudah terdaftar di sistem (contoh: <i>Pusat Kebon Baru</i> atau <i>SDN Kebon Baru 11</i>).</li>
                <li>Sistem akan memecah nama otomatis menjadi nama depan dan belakang.</li>
                <li>Jika cabang latihan bertipe <b>Klub</b>, akun login untuk atlet akan dibuatkan otomatis menggunakan nama depannya (password default: <i>kssj2023</i>).</li>
                <li>Atlet dengan nama yang sudah ada di database akan otomatis dilewati untuk mencegah duplikasi.</li>
            </ul>
        </div>
    </form>
</div>

<div id="form-atlet-container" class="<?= ($editAtlet) ? '' : 'hidden' ?> mb-8 bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl relative animate-fade-in">
    <div class="flex items-center justify-between border-b border-dark-border pb-4 mb-6">
        <h3 class="text-lg font-bold text-dark-text flex items-center gap-2">
            <i class="fa-solid <?= $editAtlet ? 'fa-user-pen text-amber-500' : 'fa-circle-plus text-brand-500' ?>"></i>
            <span><?= $editAtlet ? 'Edit Data Atlet: ' . htmlspecialchars($editAtlet['nama_atlet']) : 'Tambah Atlet Baru' ?></span>
        </h3>
        <button onclick="document.getElementById('form-atlet-container').classList.add('hidden')" class="text-dark-muted hover:text-brand-500 transition-colors">
            <i class="fa-solid fa-xmark text-lg"></i>
        </button>
    </div>

    <form action="atlet.php" method="POST" enctype="multipart/form-data" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
        <input type="hidden" name="action" value="<?= $editAtlet ? 'update' : 'create' ?>">
        <?php if ($editAtlet): ?>
            <input type="hidden" name="id" value="<?= $editAtlet['id'] ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Depan *</label>
                    <input type="text" name="nama_depan" value="<?= htmlspecialchars($editNamaDepan) ?>" placeholder="Nama depan..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Belakang</label>
                    <input type="text" name="nama_belakang" value="<?= htmlspecialchars($editNamaBelakang) ?>" placeholder="Nama belakang..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Jenis Kelamin</label>
                <select name="jenis_kelamin" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                    <option value="">-- Pilih (Opsional) --</option>
                    <option value="Laki-laki" <?= ($editAtlet && $editAtlet['jenis_kelamin'] === 'Laki-laki') ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="Perempuan" <?= ($editAtlet && $editAtlet['jenis_kelamin'] === 'Perempuan') ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Cabang Latihan (Bisa Pilih Lebih dari 1) *</label>
                <div class="space-y-2.5 bg-dark-base border border-dark-border rounded-xl p-3 max-h-32 overflow-y-auto">
                    <?php 
                    $selectedCabangIds = [];
                    if ($editAtlet) {
                        $stmtSel = $db->prepare("SELECT id_cabang FROM atlet_cabang WHERE id_atlet = ?");
                        $stmtSel->execute([$editAtlet['id']]);
                        $selectedCabangIds = $stmtSel->fetchAll(PDO::FETCH_COLUMN);
                        if (empty($selectedCabangIds) && $editAtlet['id_cabang']) {
                            $selectedCabangIds = [$editAtlet['id_cabang']];
                        }
                    }
                    foreach ($cabangOptions as $cb): 
                    ?>
                    <label class="flex items-center gap-2.5 text-xs text-slate-300 cursor-pointer hover:text-white">
                        <input type="checkbox" name="id_cabang[]" value="<?= $cb['id'] ?>" <?= in_array($cb['id'], $selectedCabangIds) ? 'checked' : '' ?> data-tipe="<?= $cb['tipe'] ?>" class="cabang-checkbox rounded border-dark-border text-brand-600 focus:ring-brand-500 bg-dark-base w-4 h-4" onchange="toggleKlubFields()">
                        <span><?= htmlspecialchars($cb['nama_cabang']) ?> (<?= $cb['tipe'] ?>)</span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Alamat Lengkap</label>
                <textarea name="alamat" rows="2" placeholder="Masukkan alamat lengkap..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all"><?= $editAtlet ? htmlspecialchars($editAtlet['alamat'] ?? '') : '' ?></textarea>
            </div>

            <div id="klub-only-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-3" style="display:none">
                <div>
                    <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1.5">Status Registrasi</label>
                    <select name="status_registrasi" id="status_registrasi" onchange="toggleNominalReg()" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                        <option value="Belum Bayar" <?= ($editAtlet && $editAtlet['status_registrasi'] === 'Belum Bayar') ? 'selected' : '' ?>>Belum Bayar</option>
                        <option value="Sudah Bayar" <?= ($editAtlet && $editAtlet['status_registrasi'] === 'Sudah Bayar') ? 'selected' : '' ?>>Sudah Bayar</option>
                        <option value="Gratis" <?= ($editAtlet && $editAtlet['status_registrasi'] === 'Gratis') ? 'selected' : '' ?>>Gratis / Bebas Biaya</option>
                    </select>
                </div>
                <div id="nominal_reg_wrapper">
                    <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1.5">Biaya Registrasi (Rp)</label>
                    <input type="number" name="nominal_registrasi" id="nominal_registrasi" value="<?= $editAtlet ? (float)$editAtlet['nominal_registrasi'] : '100000' ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tempat Lahir</label>
                <input type="text" name="tempat_lahir" value="<?= $editAtlet ? htmlspecialchars($editAtlet['tempat_lahir'] ?? '') : '' ?>" placeholder="Tempat lahir (opsional)..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" value="<?= $editAtlet ? $editAtlet['tanggal_lahir'] : '' ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Kategori Usia</label>
                <select name="kategori_usia" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                    <option value="">-- Pilih (Opsional) --</option>
                    <option value="Usia Dini" <?= ($editAtlet && $editAtlet['kategori_usia'] === 'Usia Dini') ? 'selected' : '' ?>>Usia Dini</option>
                    <option value="Pra-Remaja" <?= ($editAtlet && $editAtlet['kategori_usia'] === 'Pra-Remaja') ? 'selected' : '' ?>>Pra-Remaja</option>
                    <option value="Remaja" <?= ($editAtlet && $editAtlet['kategori_usia'] === 'Remaja') ? 'selected' : '' ?>>Remaja</option>
                    <option value="Dewasa" <?= ($editAtlet && $editAtlet['kategori_usia'] === 'Dewasa') ? 'selected' : '' ?>>Dewasa</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Kelas (Sekolah/Ekskul)</label>
                <input type="text" name="kelas" value="<?= $editAtlet ? htmlspecialchars($editAtlet['kelas'] ?? '') : '' ?>" placeholder="Contoh: 3a, 3b, 4a" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tingkat Sabuk</label>
                <select name="sabuk" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <?php foreach ($sabukList as $s): ?>
                        <option value="<?= htmlspecialchars($s) ?>" <?= ($editAtlet && $editAtlet['sabuk'] === $s) ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Status Atlet</label>
                <select name="status" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <option value="Aktif" <?= ($editAtlet && $editAtlet['status'] === 'Aktif') ? 'selected' : '' ?>>Aktif</option>
                    <option value="Cuti" <?= ($editAtlet && $editAtlet['status'] === 'Cuti') ? 'selected' : '' ?>>Cuti / Izin Absen Panjang</option>
                    <option value="Nonaktif" <?= ($editAtlet && $editAtlet['status'] === 'Nonaktif') ? 'selected' : '' ?>>Nonaktif / Pensiun</option>
                </select>
            </div>

            <div id="sesi-latihan-field" style="display:none">
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Sesi Latihan Default</label>
                <select name="id_sesi_latihan" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                    <option value="">-- Pilih Sesi --</option>
                    <?php foreach ($sesiOptions as $se): ?>
                        <option value="<?= $se['id'] ?>" <?= ($editAtlet && $editAtlet['id_sesi_latihan'] == $se['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($se['nama_sesi']) ?> (<?= $se['durasi_menit'] ?> Menit) - <?= formatRupiah($se['biaya']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">No. HP Orang Tua / Wali</label>
                <div id="hp-ortu-container" class="space-y-2">
                    <?php
                    $hpList = ($editAtlet && !empty($editAtlet['no_hp_ortu'])) ? array_map('trim', explode(',', $editAtlet['no_hp_ortu'])) : [''];
                    foreach ($hpList as $idx => $hp):
                    ?>
                    <div class="flex items-center gap-2 hp-ortu-row">
                        <input type="tel" name="no_hp_ortu[]" value="<?= htmlspecialchars($hp) ?>" placeholder="Contoh: 08123456789" class="flex-1 bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
                        <?php if ($idx > 0): ?>
                        <button type="button" onclick="this.parentElement.remove()" class="w-9 h-9 shrink-0 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus">
                            <i class="fa-solid fa-minus text-xs"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" onclick="addHpOrtu()" class="mt-2 text-[11px] text-brand-400 hover:text-brand-300 font-bold flex items-center gap-1 transition-colors">
                    <i class="fa-solid fa-plus text-[9px]"></i> Tambah Nomor Lain
                </button>
            </div>

            <?php if ($editAtlet): ?>
            <div class="md:col-span-3 p-3 rounded-xl bg-indigo-500/5 border border-indigo-500/20 text-xs text-indigo-700">
                <i class="fa-solid fa-folder-open"></i> Upload berkas (foto, KK, KIA, akta) di menu <a href="atlet_berkas.php?id=<?= $editAtlet['id'] ?>" class="font-bold underline">Berkas Atlet</a>.
            </div>
            <?php else: ?>
            <div class="md:col-span-3 p-3 rounded-xl bg-indigo-500/5 border border-indigo-500/20 text-xs text-indigo-700">
                <i class="fa-solid fa-folder-open"></i> Setelah atlet disimpan, unggah berkas di menu <strong>Berkas Atlet</strong>.
            </div>
            <?php endif; ?>
        </div>

        <div class="flex justify-end gap-3 border-t border-dark-border pt-5">
            <button type="button" onclick="document.getElementById('form-atlet-container').classList.add('hidden')" class="bg-dark-border hover:bg-dark-border/80 border border-dark-border text-dark-text font-semibold text-sm px-5 py-3 rounded-xl transition-all">
                Batal
            </button>
            <button type="submit" class="bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-sm px-6 py-3 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/10 hover:shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Atlet</span>
            </button>
        </div>
    </form>
</div>

<div class="bg-dark-card border border-dark-border rounded-2xl p-5 mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-lg">
    <form action="atlet.php" method="GET" class="w-full flex flex-col md:flex-row items-center gap-4">
        <div class="relative w-full md:flex-1">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-dark-muted pointer-events-none">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </span>
            <input type="text" name="search" id="search-input" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Cari nama atlet..." autocomplete="off" class="w-full bg-dark-base border border-dark-border rounded-xl pl-9 pr-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
        </div>

        <div class="w-full md:w-56">
            <select name="filter_cabang" onchange="this.form.submit()" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                <option value="">Semua Cabang Latihan</option>
                <?php foreach ($cabangOptions as $cb): ?>
                    <option value="<?= $cb['id'] ?>" <?= ($filterCabang == $cb['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cb['nama_cabang']) ?> (<?= $cb['tipe'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (!empty($searchQuery) || !empty($filterCabang)): ?>
            <a href="atlet.php" class="text-xs text-rose-400 hover:text-rose-300 flex items-center gap-1.5 whitespace-nowrap transition-colors">
                <i class="fa-solid fa-xmark"></i> Hapus Filter
            </a>
        <?php endif; ?>
    </form>
</div>

<div id="athletes-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php if (empty($atletList)): ?>
        <div class="col-span-full bg-dark-card border border-dark-border rounded-2xl py-16 text-center text-sm text-dark-muted shadow-lg">
            <i class="fa-solid fa-users-slash text-4xl text-dark-border mb-4"></i>
            <p>Tidak ditemukan data atlet yang cocok.</p>
        </div>
    <?php else: ?>
        <?php foreach ($atletList as $atlet): 
            // Calculate age safely
            $age = '-';
            if (!empty($atlet['tanggal_lahir'])) {
                try {
                    $birthDate = new DateTime($atlet['tanggal_lahir']);
                    $today = new DateTime();
                    $age = $today->diff($birthDate)->y . ' Tahun';
                } catch (Exception $e) { }
            }
            
            // Photo path
            $photoPath = 'assets/img/' . $atlet['foto'];
            $hasPhoto = (!empty($atlet['foto']) && file_exists(__DIR__ . '/' . $photoPath));
            
            // Document status trackers
            $docs = [
                'KK' => !empty($atlet['file_kk']) && file_exists(__DIR__ . '/assets/img/' . $atlet['file_kk']),
                'KIA' => !empty($atlet['file_kia']) && file_exists(__DIR__ . '/assets/img/' . $atlet['file_kia']),
                'Akte' => !empty($atlet['file_akte']) && file_exists(__DIR__ . '/assets/img/' . $atlet['file_akte'])
            ];
        ?>
            <div data-name="<?= strtolower(htmlspecialchars($atlet['nama_atlet'])) ?>" class="athlete-card bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-lg hover:border-brand-500/40 hover:shadow-brand-500/5 transition-all duration-300 flex flex-col justify-between group">
                
                <div class="p-6">
                    <div class="flex items-start gap-4">
                        <div class="relative shrink-0">
                            <?php if ($hasPhoto): ?>
                                <img src="<?= $photoPath ?>" alt="<?= htmlspecialchars($atlet['nama_atlet']) ?>" class="w-16 h-16 rounded-2xl object-cover border border-dark-border bg-dark-base shadow-inner group-hover:scale-105 transition-transform duration-300">
                            <?php else: ?>
                                <div class="w-16 h-16 rounded-2xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500 shadow-inner group-hover:scale-105 transition-transform duration-300">
                                    <i class="fa-solid fa-yin-yang text-2xl"></i>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($atlet['jenis_kelamin'])): ?>
                            <div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full border border-dark-card flex items-center justify-center text-[10px] text-white <?= $atlet['jenis_kelamin'] === 'Laki-laki' ? 'bg-sky-500' : 'bg-pink-500' ?>" title="<?= $atlet['jenis_kelamin'] ?>">
                                <i class="fa-solid <?= $atlet['jenis_kelamin'] === 'Laki-laki' ? 'fa-mars' : 'fa-venus' ?>"></i>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <h3 class="text-sm font-bold text-dark-text truncate group-hover:text-brand-500 transition-colors" title="<?= htmlspecialchars($atlet['nama_atlet']) ?>">
                                    <?= htmlspecialchars($atlet['nama_atlet']) ?>
                                </h3>
                                <?php if ($atlet['status'] === 'Nonaktif'): ?>
                                    <span class="shrink-0 px-1.5 py-0.5 rounded text-[8px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/25">Nonaktif</span>
                                <?php elseif ($atlet['status'] === 'Cuti'): ?>
                                    <span class="shrink-0 px-1.5 py-0.5 rounded text-[8px] font-bold bg-amber-500/10 text-amber-500 border border-amber-500/25">Cuti</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="flex flex-wrap gap-1 mb-2">
                                <?php 
                                // Check if current athlete in loop is incomplete
                                $isThisIncomplete = false;
                                $thisMissingFields = [];
                                foreach ($incompleteAthletes as $ia) {
                                    if ($ia['id'] == $atlet['id']) {
                                        $isThisIncomplete = true;
                                        $thisMissingFields = $ia['missing'];
                                        break;
                                    }
                                }
                                ?>
                                <?php if ($isThisIncomplete): ?>
                                    <span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full bg-rose-500/10 text-rose-400 border border-rose-500/20 shadow-sm" title="Data belum lengkap: <?= implode(', ', $thisMissingFields) ?>">
                                        <i class="fa-solid fa-triangle-exclamation mr-1 mt-0.5"></i> Belum Lengkap
                                    </span>
                                <?php endif; ?>
                                <?php 
                                $cabangNames = explode(', ', $atlet['nama_cabang_all'] ?? '');
                                $cabangTypes = explode(', ', $atlet['tipe_cabang_all'] ?? '');
                                foreach ($cabangNames as $cidx => $cname):
                                    if (empty($cname)) continue;
                                    $ctype = $cabangTypes[$cidx] ?? 'Sekolah';
                                    $badgeColor = ($ctype === 'Klub') ? 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20' : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20';
                                ?>
                                    <span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full <?= $badgeColor ?>">
                                        <?= htmlspecialchars($cname) ?>
                                    </span>
                                <?php endforeach; ?>
                                
                                <?php if (!empty($atlet['kategori_usia'])): ?>
                                <span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-400 border border-amber-500/20">
                                    <?= htmlspecialchars($atlet['kategori_usia']) ?>
                                </span>
                                <?php endif; ?>
                                
                                <?php if (!empty($atlet['kelas'])): ?>
                                <span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full bg-teal-500/10 text-teal-400 border border-teal-500/20">
                                    Kelas <?= htmlspecialchars($atlet['kelas']) ?>
                                </span>
                                <?php endif; ?>
                                
                                <?php 
                                $warnaHex = $sabukColors[$atlet['sabuk']] ?? '#cbd5e1';
                                $isPutih = (strtolower($atlet['sabuk'] ?? '') === 'putih');
                                ?>
                                <?php if ($isPutih): ?>
                                <span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full bg-slate-200/60 text-slate-500 border border-slate-300/50">
                                    Sabuk Putih
                                </span>
                                <?php else: ?>
                                <span class="inline-flex text-[9px] font-bold px-2 py-0.5 rounded-full" style="background-color: <?= $warnaHex ?>1a !important; color: <?= $warnaHex ?> !important; border: 1px solid <?= $warnaHex ?>33 !important;">
                                    Sabuk <?= htmlspecialchars($atlet['sabuk']) ?>
                                </span>
                                <?php endif; ?>
                            </div>

                            <p class="text-[11px] text-dark-muted flex items-center gap-1.5">
                                <i class="fa-solid fa-cake-candles text-[10px]"></i>
                                <span><?= $age ?> <?= !empty($atlet['tanggal_lahir']) ? '(' . date('d/m/Y', strtotime($atlet['tanggal_lahir'])) . ')' : '(Belum diatur)' ?></span>
                            </p>
                        </div>
                    </div>

                    <?php 
                    $isKlubAtlet = str_contains($atlet['tipe_cabang_all'] ?? '', 'Klub');
                    if ($isKlubAtlet):
                        $statusReg = $atlet['status_registrasi'] ?? 'Belum Bayar';
                        $nominalReg = (float)($atlet['nominal_registrasi'] ?? 0);
                    ?>
                    <div class="mt-4 flex items-center justify-between text-xs border-t border-dark-border/50 pt-3">
                        <span class="text-dark-muted font-semibold">Status Registrasi:</span>
                        <?php 
                        if ($statusReg === 'Sudah Bayar') {
                            echo '<span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-emerald-500/10 text-emerald-400 border border-emerald-500/25">Sudah Bayar (' . formatRupiah($nominalReg) . ')</span>';
                        } elseif ($statusReg === 'Gratis') {
                            echo '<span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-sky-500/10 text-sky-400 border border-sky-500/25">Gratis</span>';
                        } else {
                            echo '<span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-rose-500/10 text-rose-400 border border-rose-500/25">Belum Bayar</span>';
                        }
                        ?>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="px-6 py-4 bg-dark-base/40 border-t border-dark-border/40 flex flex-wrap items-center justify-between gap-2">
                    <a href="atlet_detail.php?id=<?= $atlet['id'] ?>" class="flex-1 min-w-[80px] bg-dark-border hover:bg-dark-border/80 border border-dark-border text-white text-[10px] font-bold py-2 px-2 rounded-lg text-center transition-all">
                        <i class="fa-solid fa-user text-[10px]"></i> Profil
                    </a>
                    <a href="atlet_riwayat.php?id=<?= $atlet['id'] ?>" class="flex-1 min-w-[80px] bg-amber-500/10 border border-amber-500/20 text-amber-600 text-[10px] font-bold py-2 px-2 rounded-lg text-center transition-all">
                        <i class="fa-solid fa-medal text-[10px]"></i> Riwayat
                    </a>
                    <a href="atlet_berkas.php?id=<?= $atlet['id'] ?>" class="flex-1 min-w-[80px] bg-indigo-500/10 border border-indigo-500/20 text-indigo-600 text-[10px] font-bold py-2 px-2 rounded-lg text-center transition-all">
                        <i class="fa-solid fa-folder text-[10px]"></i> Berkas
                    </a>
                    
                    <div class="flex items-center gap-1.5">
                        <a href="atlet.php?edit=<?= $atlet['id'] ?>" class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-400 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all" title="Edit Data">
                            <i class="fa-solid fa-pen text-xs"></i>
                        </a>
                        <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus atlet <?= htmlspecialchars($atlet['nama_atlet']) ?>? Semua data pertandingan & berkas akan ikut terhapus.', 'atlet.php?delete=<?= $atlet['id'] ?>')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus">
                            <i class="fa-solid fa-trash text-xs"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php if ($totalPages > 1): ?>
    <div class="mt-8 flex flex-col sm:flex-row items-center justify-between gap-4 bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg">
        <span class="text-xs text-dark-muted font-semibold">
            Menampilkan halaman <strong class="text-dark-text"><?= $page ?></strong> dari <strong class="text-dark-text"><?= $totalPages ?></strong> (Total <strong class="text-dark-text"><?= $totalAthletes ?></strong> atlet)
        </span>
        <div class="flex items-center gap-1.5">
            <?php 
            // Generate query helper
            if (!function_exists('getPageUrl')) {
                function getPageUrl($p) {
                    $query = $_GET;
                    $query['page'] = $p;
                    return 'atlet.php?' . http_build_query($query);
                }
            }
            ?>
            <?php if ($page > 1): ?>
                <a href="<?= getPageUrl($page - 1) ?>" class="w-9 h-9 rounded-xl bg-dark-base border border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-left"></i></a>
            <?php else: ?>
                <span class="w-9 h-9 rounded-xl bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-left"></i></span>
            <?php endif; ?>

            <?php 
            $startPage = max(1, $page - 2);
            $endPage = min($totalPages, $page + 2);
            if ($startPage > 1) {
                echo '<a href="'.getPageUrl(1).'" class="w-9 h-9 rounded-xl bg-dark-base border border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs">1</a>';
                if ($startPage > 2) {
                    echo '<span class="text-dark-muted px-1 text-xs">...</span>';
                }
            }
            for ($p = $startPage; $p <= $endPage; $p++):
                $activeClass = ($p === $page) ? 'bg-brand-500 border-brand-500 text-white shadow-md shadow-brand-500/10' : 'bg-dark-base border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500';
            ?>
                <a href="<?= getPageUrl($p) ?>" class="w-9 h-9 rounded-xl border flex items-center justify-center transition-all font-bold text-xs <?= $activeClass ?>"><?= $p ?></a>
            <?php endfor; ?>

            <?php if ($endPage < $totalPages): ?>
                <?php if ($endPage < $totalPages - 1): ?>
                    <span class="text-dark-muted px-1 text-xs">...</span>
                <?php endif; ?>
                <a href="<?= getPageUrl($totalPages) ?>" class="w-9 h-9 rounded-xl bg-dark-base border border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><?= $totalPages ?></a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= getPageUrl($page + 1) ?>" class="w-9 h-9 rounded-xl bg-dark-base border border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-right"></i></a>
            <?php else: ?>
                <span class="w-9 h-9 rounded-xl bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-right"></i></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<script>
    // Live AJAX search
    let searchTimeout;
    function liveSearch(query) {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            const url = `atlet.php?search=${encodeURIComponent(query)}&ajax=1`;
            fetch(url)
                .then(res => res.text())
                .then(html => {
                    const container = document.getElementById('athletes-grid');
                    if (container) container.innerHTML = html;
                })
                .catch(err => console.error('Live search error', err));
        }, 300);
    }

    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const q = e.target.value.trim();
            if (q.length === 0) {
                window.location.href = 'atlet.php';
                return;
            }
            liveSearch(q);
        });
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') e.preventDefault();
        });
    }

    function toggleKlubFields() {
        const checkboxes = document.querySelectorAll('.cabang-checkbox');
        let hasKlub = false;
        checkboxes.forEach(cb => {
            if (cb.checked && cb.dataset.tipe === 'Klub') {
                hasKlub = true;
            }
        });
        const klubFields = document.getElementById('klub-only-fields');
        const sesiField = document.getElementById('sesi-latihan-field');
        if (klubFields) klubFields.style.display = hasKlub ? '' : 'none';
        if (sesiField) sesiField.style.display = hasKlub ? '' : 'none';
        
        const statusSel = document.getElementById('status_registrasi');
        if (statusSel) {
            statusSel.required = hasKlub;
        }
        if (!hasKlub) {
            toggleNominalReg();
        }
        predictAgeCategory();
    }

    function toggleNominalReg() {
        const statusEl = document.getElementById('status_registrasi');
        if (!statusEl) return;
        const status = statusEl.value;
        const wrapper = document.getElementById('nominal_reg_wrapper');
        const input = document.getElementById('nominal_registrasi');
        if (status === 'Sudah Bayar' || status === 'Belum Bayar') {
            wrapper.style.display = 'block';
            if (status === 'Sudah Bayar' && input.value === '0') {
                input.value = '100000';
            }
        } else {
            wrapper.style.display = 'none';
            input.value = '0';
        }
    }

    function predictAgeCategory() {
        const dateInput = document.querySelector('input[name="tanggal_lahir"]');
        const selectCat = document.querySelector('select[name="kategori_usia"]');
        if (!dateInput || !selectCat || !dateInput.value) return;

        const birthDate = new Date(dateInput.value);
        if (isNaN(birthDate.getTime())) return;

        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const m = today.getMonth() - birthDate.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        // Check if Klub branch is checked
        const checkboxes = document.querySelectorAll('.cabang-checkbox');
        let hasKlub = false;
        checkboxes.forEach(cb => {
            if (cb.checked && cb.dataset.tipe === 'Klub') {
                hasKlub = true;
            }
        });

        let category = selectCat.value;
        if (hasKlub) {
            if (age > 15) {
                category = 'Remaja';
            } else if (age > 13) {
                category = 'Pra-Remaja';
            } else {
                category = 'Usia Dini';
            }
        } else {
            if (age < 12) {
                category = 'Usia Dini';
            } else if (age >= 12 && age < 14) {
                category = 'Pra-Remaja';
            } else if (age >= 14 && age < 17) {
                category = 'Remaja';
            } else {
                category = 'Dewasa';
            }
        }

        selectCat.value = category;
    }
    
    document.addEventListener('DOMContentLoaded', () => {
        toggleKlubFields();
        toggleNominalReg();
        const dateInput = document.querySelector('input[name="tanggal_lahir"]');
        if (dateInput) {
            dateInput.addEventListener('change', predictAgeCategory);
            dateInput.addEventListener('input', predictAgeCategory);
        }
    });



    function addHpOrtu() {
        const container = document.getElementById('hp-ortu-container');
        const row = document.createElement('div');
        row.className = 'flex items-center gap-2 hp-ortu-row';
        row.innerHTML = `
            <input type="tel" name="no_hp_ortu[]" placeholder="Contoh: 08123456789" class="flex-1 bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
            <button type="button" onclick="this.parentElement.remove()" class="w-9 h-9 shrink-0 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus">
                <i class="fa-solid fa-minus text-xs"></i>
            </button>
        `;
        container.appendChild(row);
    }
</script>

<!-- Modal Daftar Atlet Belum Lengkap -->
<div id="incomplete-list-modal" class="hidden fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm animate-fade-in">
    <div class="bg-dark-card border border-dark-border rounded-2xl w-full max-w-3xl p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-dark-border pb-3">
            <h3 class="text-base font-bold text-dark-text flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation text-amber-500"></i>
                <span>Atlet Dengan Data Belum Lengkap</span>
            </h3>
            <button onclick="document.getElementById('incomplete-list-modal').classList.add('hidden')" class="text-dark-muted hover:text-white transition-colors">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        
        <div class="max-h-96 overflow-y-auto pr-1">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-dark-border/80 bg-dark-base/40 text-dark-muted">
                        <th class="py-2.5 px-3 font-bold">Nama Atlet</th>
                        <th class="py-2.5 px-3 font-bold">Cabang Latihan</th>
                        <th class="py-2.5 px-3 font-bold">Data yang Kurang</th>
                        <th class="py-2.5 px-3 font-bold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/40 text-dark-text">
                    <?php if (empty($incompleteAthletes)): ?>
                        <tr>
                            <td colspan="4" class="py-4 px-3 text-center text-dark-muted">Semua data atlet lengkap!</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($incompleteAthletes as $ia): ?>
                            <tr>
                                <td class="py-3 px-3 font-bold text-dark-text"><?= htmlspecialchars($ia['nama']) ?></td>
                                <td class="py-3 px-3 text-dark-muted"><?= htmlspecialchars($ia['cabang']) ?></td>
                                <td class="py-3 px-3">
                                    <span class="text-rose-400 font-medium"><?= implode(', ', $ia['missing']) ?></span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <a href="atlet.php?edit=<?= $ia['id'] ?>" onclick="document.getElementById('incomplete-list-modal').classList.add('hidden')" class="inline-block bg-amber-500/10 border border-amber-500/25 hover:bg-amber-500 hover:text-slate-900 text-amber-400 font-bold px-2.5 py-1 rounded text-[10px] transition-all">
                                        Lengkapi
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="flex justify-end pt-3 border-t border-dark-border">
            <button onclick="document.getElementById('incomplete-list-modal').classList.add('hidden')" class="bg-dark-border hover:bg-dark-border/80 border border-dark-border text-dark-text font-semibold text-xs px-4 py-2 rounded-xl transition-all">
                Tutup
            </button>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>