<?php
require_once __DIR__ . '/includes/auth.php';
if ($currentRole !== 'pelatih' && $currentRole !== 'headcoach') {
    setFlashMessage('error', 'Akses ditolak: Halaman ini hanya untuk pelatih/head coach.');
    header('Location: dashboard.php');
    exit;
}

$db = getDB();
$pelatihId = (int)$_SESSION['pelatih_id'];

// Fetch current coach and user accounts
$stmtPelatih = $db->prepare("SELECT * FROM pelatih WHERE id = ?");
$stmtPelatih->execute([$pelatihId]);
$pelatih = $stmtPelatih->fetch();

if (!$pelatih) {
    die("Data pelatih tidak ditemukan.");
}

$stmtUser = $db->prepare("SELECT id, username FROM users WHERE pelatih_id = ?");
$stmtUser->execute([$pelatihId]);
$userAcc = $stmtUser->fetch();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_pelatih = trim($_POST['nama_pelatih'] ?? '');
    $no_telepon = trim($_POST['no_telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $spesialisasi = trim($_POST['spesialisasi'] ?? '');
    
    // Login credentials update
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Build Bank Account JSON array
    $rekening_array = [];
    if (isset($_POST['rek_bank']) && is_array($_POST['rek_bank'])) {
        foreach ($_POST['rek_bank'] as $idx => $bank_name) {
            $bank_name = trim($bank_name);
            $rek_nomor = trim($_POST['rek_nomor'][$idx] ?? '');
            $rek_nama = trim($_POST['rek_nama'][$idx] ?? '');
            if (!empty($bank_name) && !empty($rek_nomor)) {
                $rekening_array[] = [
                    'bank' => $bank_name,
                    'no_rek' => $rek_nomor,
                    'nama' => $rek_nama
                ];
            }
        }
    }
    $rekening_bank = !empty($rekening_array) ? json_encode($rekening_array) : null;

    // Handle profile photo upload
    $foto = $pelatih['foto'] ?? null;
    $uploadError = false;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['foto'];
        $allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $fileType = mime_content_type($file['tmp_name']);
        if (in_array($fileType, $allowed)) {
            if ($file['size'] <= 5 * 1024 * 1024) {
                // Delete old photo if exists
                if (!empty($pelatih['foto'])) {
                    $oldPath = __DIR__ . '/assets/img/' . $pelatih['foto'];
                    if (file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $cleanName = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($nama_pelatih));
                $fileName = time() . '_pelatih_' . $cleanName . '.' . $ext;
                $targetPath = __DIR__ . '/assets/img/' . $fileName;
                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $foto = $fileName;
                } else {
                    setFlashMessage('error', 'Gagal memindahkan file foto ke direktori tujuan.');
                    $uploadError = true;
                }
            } else {
                setFlashMessage('error', 'Ukuran foto terlalu besar! Maksimal 5MB.');
                $uploadError = true;
            }
        } else {
            setFlashMessage('error', 'Format foto tidak didukung! Hanya JPG, PNG, dan WebP.');
            $uploadError = true;
        }
    }

    if (empty($nama_pelatih) || empty($no_telepon) || empty($username)) {
        setFlashMessage('error', 'Nama, Nomor Telepon, dan Username wajib diisi!');
    } elseif (!$uploadError) {
        // Check username uniqueness
        $stmtCheck = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND pelatih_id != ?");
        $stmtCheck->execute([$username, $pelatihId]);
        if ($stmtCheck->fetchColumn() > 0) {
            setFlashMessage('error', 'Username sudah digunakan oleh akun lain.');
        } else {
            try {
                $db->beginTransaction();

                // Update Pelatih
                $stmtUpdPelatih = $db->prepare("UPDATE pelatih SET nama_pelatih = ?, no_telepon = ?, alamat = ?, rekening_bank = ?, foto = ?, bio = ?, spesialisasi = ? WHERE id = ?");
                $stmtUpdPelatih->execute([$nama_pelatih, $no_telepon, $alamat, $rekening_bank, $foto, $bio, $spesialisasi, $pelatihId]);

                // Update User
                if ($userAcc) {
                    if (!empty($password)) {
                        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                        $stmtUpdUser = $db->prepare("UPDATE users SET username = ?, password = ? WHERE pelatih_id = ?");
                        $stmtUpdUser->execute([$username, $hashedPassword, $pelatihId]);
                    } else {
                        $stmtUpdUser = $db->prepare("UPDATE users SET username = ? WHERE pelatih_id = ?");
                        $stmtUpdUser->execute([$username, $pelatihId]);
                    }
                }

                $db->commit();
                
                // Update active session username
                $_SESSION['username'] = $username;
                
                setFlashMessage('success', 'Profil Anda berhasil diperbarui.');
                redirectReferer('profil_pelatih.php');
                exit;
            } catch (PDOException $e) {
                $db->rollBack();
                setFlashMessage('error', 'Gagal memperbarui profil: ' . $e->getMessage());
            }
        }
    }
}

// Decode bank accounts
$rekening_list = [];
if (!empty($pelatih['rekening_bank'])) {
    $rekening_list = json_decode($pelatih['rekening_bank'], true);
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Profil Saya</h2>
    <p class="text-sm text-dark-muted">Kelola data diri, alamat, rekening bank, serta informasi akun login Anda.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Left Column: Quick Profile summary -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl text-center space-y-4">
            <?php if (!empty($pelatih['foto']) && file_exists(__DIR__ . '/assets/img/' . $pelatih['foto'])): ?>
                <img src="assets/img/<?= htmlspecialchars($pelatih['foto']) ?>" alt="Foto Pelatih" class="w-24 h-24 rounded-2xl object-cover mx-auto border border-brand-500/20 shadow-md">
            <?php else: ?>
                <div class="w-24 h-24 rounded-2xl bg-brand-500/10 flex items-center justify-center text-brand-500 text-3xl font-black mx-auto border border-brand-500/20 shadow-inner">
                    <?= strtoupper(substr($pelatih['nama_pelatih'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div>
                <h3 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($pelatih['nama_pelatih']) ?></h3>
                <span class="inline-block bg-brand-500/10 text-brand-500 text-[10px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wider mt-1">Pelatih Resmi SSJ</span>
            </div>
            <div class="border-t border-dark-border/60 pt-4 text-left space-y-2">
                <div class="flex justify-between text-xs">
                    <span class="text-dark-muted">No. Telepon:</span>
                    <span class="text-slate-900 font-medium"><?= htmlspecialchars($pelatih['no_telepon']) ?></span>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-dark-muted">Username:</span>
                    <span class="text-slate-900 font-medium"><?= htmlspecialchars($userAcc['username'] ?? '-') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Profile Form -->
    <div class="lg:col-span-2">
        <form action="profil_pelatih.php" method="POST" enctype="multipart/form-data" class="bg-dark-card border border-dark-border rounded-2xl p-6 md:p-8 shadow-xl space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <!-- Section 1: Data Diri -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-brand-500 uppercase tracking-widest border-b border-dark-border pb-2 flex items-center gap-2">
                    <i class="fa-solid fa-user-circle"></i>
                    <span>Informasi Diri</span>
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Lengkap Pelatih</label>
                        <input type="text" name="nama_pelatih" value="<?= htmlspecialchars($pelatih['nama_pelatih']) ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="no_telepon" value="<?= htmlspecialchars($pelatih['no_telepon']) ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Alamat Rumah</label>
                        <textarea name="alamat" rows="3" placeholder="Masukkan alamat lengkap..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all"><?= htmlspecialchars($pelatih['alamat'] ?? '') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Foto Profil Pelatih</label>
                        <input type="file" name="foto" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                        <span class="text-[10px] text-dark-muted mt-1 block">Format: JPG, PNG, atau WebP. Maksimal 5MB. Kosongkan jika tidak ingin mengubah.</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Spesialisasi / Keahlian Pelatih</label>
                        <input type="text" name="spesialisasi" value="<?= htmlspecialchars($pelatih['spesialisasi'] ?? '') ?>" placeholder="Contoh: Kategori Tanding & Seni Prestasi" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Biografi Singkat & Prestasi Pelatih</label>
                        <textarea name="bio" rows="3" placeholder="Tuliskan biografi singkat, riwayat kejuaraan, atau informasi lain yang ingin ditampilkan kepada publik..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all"><?= htmlspecialchars($pelatih['bio'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Section 2: Rekening Bank -->
            <div class="space-y-4">
                <h3 class="text-sm font-extrabold text-brand-500 uppercase tracking-widest border-b border-dark-border pb-2 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-credit-card"></i>
                        <span>Informasi Rekening Bank</span>
                    </div>
                    <button type="button" onclick="addBankRow()" class="text-xs text-brand-500 hover:text-brand-600 font-bold flex items-center gap-1">
                        <i class="fa-solid fa-plus-circle"></i> Tambah
                    </button>
                </h3>
                
                <div id="bank-container" class="space-y-3">
                    <?php if (empty($rekening_list)): ?>
                        <!-- Fallback empty row -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end border border-dark-border/40 p-4 rounded-xl relative group">
                            <div>
                                <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Nama Bank</label>
                                <input type="text" name="rek_bank[]" placeholder="BCA / Mandiri / dll" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Nomor Rekening</label>
                                <input type="text" name="rek_nomor[]" placeholder="12345678" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500">
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex-grow">
                                    <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Atas Nama</label>
                                    <input type="text" name="rek_nama[]" placeholder="Nama Pemilik" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500">
                                </div>
                                <button type="button" onclick="removeBankRow(this)" class="bg-rose-500/10 text-rose-500 border border-rose-500/20 w-8 h-8 rounded-lg hover:bg-rose-500 hover:text-white flex items-center justify-center self-end mb-[2px] transition-all">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($rekening_list as $rek): ?>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end border border-dark-border/40 p-4 rounded-xl relative group">
                                <div>
                                    <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Nama Bank</label>
                                    <input type="text" name="rek_bank[]" value="<?= htmlspecialchars($rek['bank']) ?>" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Nomor Rekening</label>
                                    <input type="text" name="rek_nomor[]" value="<?= htmlspecialchars($rek['no_rek']) ?>" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500">
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="flex-grow">
                                        <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Atas Nama</label>
                                        <input type="text" name="rek_nama[]" value="<?= htmlspecialchars($rek['nama'] ?? '') ?>" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500">
                                    </div>
                                    <button type="button" onclick="removeBankRow(this)" class="bg-rose-500/10 text-rose-500 border border-rose-500/20 w-8 h-8 rounded-lg hover:bg-rose-500 hover:text-white flex items-center justify-center self-end mb-[2px] transition-all">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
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

            <!-- Actions -->
            <div class="flex items-center justify-end gap-3 pt-6 border-t border-dark-border">
                <button type="submit" class="bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-xs px-6 py-3.5 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/10 active:scale-[0.98] transition-all flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk text-xs"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function addBankRow() {
    const container = document.getElementById('bank-container');
    const newRow = document.createElement('div');
    newRow.className = "grid grid-cols-1 md:grid-cols-3 gap-3 items-end border border-dark-border/40 p-4 rounded-xl relative group mt-3";
    newRow.innerHTML = `
        <div>
            <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Nama Bank</label>
            <input type="text" name="rek_bank[]" placeholder="BCA / Mandiri / dll" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500" required>
        </div>
        <div>
            <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Nomor Rekening</label>
            <input type="text" name="rek_nomor[]" placeholder="12345678" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500" required>
        </div>
        <div class="flex items-center gap-2">
            <div class="flex-grow">
                <label class="block text-[10px] font-semibold text-dark-muted uppercase tracking-wider mb-1">Atas Nama</label>
                <input type="text" name="rek_nama[]" placeholder="Nama Pemilik" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500" required>
            </div>
            <button type="button" onclick="removeBankRow(this)" class="bg-rose-500/10 text-rose-500 border border-rose-500/20 w-8 h-8 rounded-lg hover:bg-rose-500 hover:text-white flex items-center justify-center self-end mb-[2px] transition-all">
                <i class="fa-solid fa-trash-can text-xs"></i>
            </button>
        </div>
    `;
    container.appendChild(newRow);
}

function removeBankRow(button) {
    const row = button.closest('.grid');
    const container = document.getElementById('bank-container');
    if (container.children.length > 1) {
        row.remove();
    } else {
        // Clear instead of remove if only one row left
        row.querySelectorAll('input').forEach(input => input.value = '');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
