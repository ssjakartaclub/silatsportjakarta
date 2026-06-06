<?php
require_once __DIR__ . '/includes/auth.php';
if ($currentRole !== 'atlet') {
    setFlashMessage('error', 'Akses ditolak: Halaman ini hanya untuk orang tua / atlet.');
    header('Location: dashboard.php');
    exit;
}

$db = getDB();
$atletId = (int)$_SESSION['atlet_id'];

// Fetch current athlete and user account
$stmtAtlet = $db->prepare("SELECT a.*, 
    (SELECT GROUP_CONCAT(c.nama_cabang SEPARATOR ', ') FROM atlet_cabang ac JOIN cabang c ON ac.id_cabang=c.id WHERE ac.id_atlet=a.id) AS cabang_latihan
    FROM atlet a WHERE a.id = ?");
$stmtAtlet->execute([$atletId]);
$atlet = $stmtAtlet->fetch();

if (!$atlet) {
    die("Data atlet tidak ditemukan.");
}

$stmtUser = $db->prepare("SELECT id, username FROM users WHERE atlet_id = ?");
$stmtUser->execute([$atletId]);
$userAcc = $stmtUser->fetch();

$uploadDir = __DIR__ . '/assets/img/';

// Helper function to handle file upload
function uploadFileLocal($fieldName, $athleteName, $oldFile = null) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return $oldFile;
    }
    
    $file = $_FILES[$fieldName];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp', 'application/pdf'];
    $fileType = mime_content_type($file['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        return 'invalid_type';
    }
    
    // Max 5MB
    if ($file['size'] > 5 * 1024 * 1024) {
        return 'too_large';
    }
    
    // Delete old file if exists
    if ($oldFile) {
        $oldPath = __DIR__ . '/assets/img/' . $oldFile;
        if (file_exists($oldPath)) {
            @unlink($oldPath);
        }
    }
    
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $cleanName = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($athleteName));
    $fileName = time() . '_' . $fieldName . '_' . $cleanName . '.' . $ext;
    $targetPath = __DIR__ . '/assets/img/' . $fileName;
    
    require_once __DIR__ . '/includes/upload_helper.php';
    if (compressAndUploadImage($file, $targetPath, 1000, 60)) {
        return $fileName;
    }
    
    return $oldFile;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_depan = trim($_POST['nama_depan'] ?? '');
    $nama_belakang = trim($_POST['nama_belakang'] ?? '');
    $nama_atlet = trim($nama_depan . ' ' . $nama_belakang);
    $tempat_lahir = trim($_POST['tempat_lahir'] ?? '');
    $tanggal_lahir = trim($_POST['tanggal_lahir'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $no_hp_ortu = trim($_POST['no_hp_ortu'] ?? '');
    
    // Login credentials
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $uploadError = false;

    // Handle File Uploads
    $foto = uploadFileLocal('foto', $nama_atlet ?: $atlet['nama_atlet'], $atlet['foto']);
    $file_kk = uploadFileLocal('file_kk', $nama_atlet ?: $atlet['nama_atlet'], $atlet['file_kk']);
    $file_kia = uploadFileLocal('file_kia', $nama_atlet ?: $atlet['nama_atlet'], $atlet['file_kia']);
    $file_akte = uploadFileLocal('file_akte', $nama_atlet ?: $atlet['nama_atlet'], $atlet['file_akte']);

    // Check for upload errors
    $allFiles = [$foto, $file_kk, $file_kia, $file_akte];
    if (in_array('invalid_type', $allFiles)) {
        setFlashMessage('error', 'Format berkas tidak didukung! Hanya gambar (JPG, PNG, WebP) dan PDF.');
        $uploadError = true;
    } elseif (in_array('too_large', $allFiles)) {
        setFlashMessage('error', 'Ukuran berkas terlalu besar! Maksimal 5MB.');
        $uploadError = true;
    }

    if (empty($nama_depan) || empty($tempat_lahir) || empty($tanggal_lahir) || empty($no_hp_ortu) || empty($username)) {
        setFlashMessage('error', 'Nama Depan, Tempat Lahir, Tanggal Lahir, Kontak Wali, dan Username wajib diisi!');
    } elseif (!$uploadError) {
        // Check username uniqueness
        $stmtCheck = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND atlet_id != ?");
        $stmtCheck->execute([$username, $atletId]);
        if ($stmtCheck->fetchColumn() > 0) {
            setFlashMessage('error', 'Username sudah digunakan oleh akun lain.');
        } else {
            try {
                $db->beginTransaction();

                // Calculate predicted kategori_usia
                $kategori_usia = 'Usia Dini';
                if (!empty($tanggal_lahir)) {
                    $birthDate = new DateTime($tanggal_lahir);
                    $today = new DateTime();
                    $age = $today->diff($birthDate)->y;
                    if ($age <= 12) {
                        $kategori_usia = 'Usia Dini';
                    } elseif ($age <= 15) {
                        $kategori_usia = 'Pra-Remaja';
                    } elseif ($age <= 18) {
                        $kategori_usia = 'Remaja';
                    } else {
                        $kategori_usia = 'Dewasa';
                    }
                }

                // Update Atlet
                $stmtUpd = $db->prepare("UPDATE atlet SET nama_atlet = ?, tempat_lahir = ?, tanggal_lahir = ?, alamat = ?, no_hp_ortu = ?, foto = ?, file_kk = ?, file_kia = ?, file_akte = ?, kategori_usia = ? WHERE id = ?");
                $stmtUpd->execute([
                    $nama_atlet, $tempat_lahir, $tanggal_lahir, $alamat, $no_hp_ortu,
                    $foto, $file_kk, $file_kia, $file_akte, $kategori_usia, $atletId
                ]);

                // Update User
                if ($userAcc) {
                    if (!empty($password)) {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmtUpdUser = $db->prepare("UPDATE users SET username = ?, password = ? WHERE atlet_id = ?");
                        $stmtUpdUser->execute([$username, $hashedPassword, $atletId]);
                    } else {
                        $stmtUpdUser = $db->prepare("UPDATE users SET username = ? WHERE atlet_id = ?");
                        $stmtUpdUser->execute([$username, $atletId]);
                    }
                }

                $db->commit();
                
                // Update session username
                $_SESSION['username'] = $username;
                
                setFlashMessage('success', 'Profil dan berkas Anda berhasil diperbarui.');
                redirectReferer('profil_atlet.php');
                exit;
            } catch (PDOException $e) {
                $db->rollBack();
                setFlashMessage('error', 'Gagal memperbarui profil: ' . $e->getMessage());
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Edit Profil & Berkas Atlet</h2>
    <p class="text-sm text-dark-muted">Lengkapi profil mandiri, alamat rumah, serta unggah dokumen Kartu Keluarga, KIA, dan Akte Kelahiran.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Left Column: Quick Profile summary -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl text-center space-y-4">
            <?php if (!empty($atlet['foto']) && file_exists(__DIR__ . '/assets/img/' . $atlet['foto'])): ?>
                <img src="assets/img/<?= htmlspecialchars($atlet['foto']) ?>" alt="Foto Atlet" class="w-24 h-24 rounded-2xl object-cover mx-auto border border-brand-500/20 shadow-md">
            <?php else: ?>
                <div class="w-24 h-24 rounded-2xl bg-brand-500/10 flex items-center justify-center text-brand-500 text-3xl font-black mx-auto border border-brand-500/20 shadow-inner">
                    <?= strtoupper(substr($atlet['nama_atlet'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div>
                <h3 class="text-lg font-bold text-dark-text"><?= htmlspecialchars($atlet['nama_atlet']) ?></h3>
                <span class="inline-block bg-brand-500/10 text-brand-500 text-[10px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider mt-1">Sabuk <?= htmlspecialchars($atlet['sabuk']) ?></span>
            </div>
            <div class="border-t border-dark-border/60 pt-4 text-left space-y-2">
                <div class="flex justify-between text-xs">
                    <span class="text-dark-muted">Cabang Latihan:</span>
                    <span class="text-dark-text font-medium truncate max-w-[150px]" title="<?= htmlspecialchars($atlet['cabang_latihan']) ?>"><?= htmlspecialchars($atlet['cabang_latihan']) ?></span>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-dark-muted">Kategori Usia:</span>
                    <span class="text-dark-text font-medium"><?= htmlspecialchars($atlet['kategori_usia']) ?></span>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-dark-muted">Username:</span>
                    <span class="text-dark-text font-medium"><?= htmlspecialchars($userAcc['username'] ?? '-') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Profile Form -->
    <div class="lg:col-span-2">
        <?php
        $parts = explode(' ', $atlet['nama_atlet'], 2);
        $currNamaDepan = $parts[0];
        $currNamaBelakang = isset($parts[1]) ? $parts[1] : '';
        ?>
        <form action="profil_atlet.php" method="POST" enctype="multipart/form-data" class="bg-dark-card border border-dark-border rounded-2xl p-6 md:p-8 shadow-xl space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <!-- Section 1: Data Diri -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-brand-500 uppercase tracking-widest border-b border-dark-border pb-2 flex items-center gap-2">
                    <i class="fa-solid fa-user-circle"></i>
                    <span>Informasi Diri</span>
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Depan *</label>
                            <input type="text" name="nama_depan" value="<?= htmlspecialchars($currNamaDepan) ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Belakang</label>
                            <input type="text" name="nama_belakang" value="<?= htmlspecialchars($currNamaBelakang) ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nomor HP Wali / Orang Tua</label>
                        <input type="text" name="no_hp_ortu" value="<?= htmlspecialchars($atlet['no_hp_ortu']) ?>" placeholder="Contoh: 08123456789" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" value="<?= htmlspecialchars($atlet['tempat_lahir']) ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" value="<?= htmlspecialchars($atlet['tanggal_lahir']) ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Alamat Lengkap</label>
                        <textarea name="alamat" rows="4" placeholder="Masukkan alamat lengkap tempat tinggal..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all"><?= htmlspecialchars($atlet['alamat'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Foto Profil</label>
                        <input type="file" name="foto" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                        <span class="text-[9px] text-dark-muted mt-1 block">Format: JPG, PNG, WebP. Maksimal 5MB. Kosongkan jika tidak diubah.</span>
                    </div>
                </div>
            </div>

            <!-- Section 2: Berkas Dokumen -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-brand-500 uppercase tracking-widest border-b border-dark-border pb-2 flex items-center gap-2">
                    <i class="fa-solid fa-folder-open"></i>
                    <span>Unggah Berkas Kelengkapan</span>
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Kartu Keluarga (KK)</label>
                        <input type="file" name="file_kk" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                        <?php if ($atlet['file_kk']): ?>
                            <a href="assets/img/<?= htmlspecialchars($atlet['file_kk']) ?>" target="_blank" class="text-[10px] text-emerald-400 font-bold hover:underline mt-1.5 inline-block"><i class="fa-solid fa-file-pdf mr-1"></i>Lihat KK Aktif</a>
                        <?php else: ?>
                            <span class="text-[9px] text-rose-400 font-semibold mt-1.5 block">Belum ada dokumen</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">KIA / KTP Anak</label>
                        <input type="file" name="file_kia" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                        <?php if ($atlet['file_kia']): ?>
                            <a href="assets/img/<?= htmlspecialchars($atlet['file_kia']) ?>" target="_blank" class="text-[10px] text-emerald-400 font-bold hover:underline mt-1.5 inline-block"><i class="fa-solid fa-file-pdf mr-1"></i>Lihat KIA Aktif</a>
                        <?php else: ?>
                            <span class="text-[9px] text-rose-400 font-semibold mt-1.5 block">Belum ada dokumen</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Akte Kelahiran</label>
                        <input type="file" name="file_akte" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                        <?php if ($atlet['file_akte']): ?>
                            <a href="assets/img/<?= htmlspecialchars($atlet['file_akte']) ?>" target="_blank" class="text-[10px] text-emerald-400 font-bold hover:underline mt-1.5 inline-block"><i class="fa-solid fa-file-pdf mr-1"></i>Lihat Akte Aktif</a>
                        <?php else: ?>
                            <span class="text-[9px] text-rose-400 font-semibold mt-1.5 block">Belum ada dokumen</span>
                        <?php endif; ?>
                    </div>
                </div>
                <span class="text-[10px] text-dark-muted block italic">Format didukung: JPG, PNG, PDF. Maksimal ukuran file 5MB per berkas.</span>
            </div>

            <!-- Section 3: Akun Login -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-brand-500 uppercase tracking-widest border-b border-dark-border pb-2 flex items-center gap-2">
                    <i class="fa-solid fa-key"></i>
                    <span>Kredensial Akun Login</span>
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Username Login</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($userAcc['username'] ?? '') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Ganti Password (Opsional)</label>
                        <input type="password" name="password" placeholder="Biarkan kosong jika tidak diganti" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end pt-4 border-t border-dark-border/60">
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs px-6 py-3.5 rounded-xl transition-all shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
