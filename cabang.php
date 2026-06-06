<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Handle Create / Update / Delete Cabang
$editCabang = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $nama_cabang = trim($_POST['nama_cabang']);
        $tipe = $_POST['tipe'];
        $gaji_pelatih = isset($_POST['gaji_pelatih']) ? (float)$_POST['gaji_pelatih'] : 100000.00;
        $lokasi = trim($_POST['lokasi'] ?? '');

        if (empty($nama_cabang) || empty($tipe)) {
            setFlashMessage('error', 'Semua kolom wajib diisi!');
        } else {
            $logo = null;
            if ($action === 'update') {
                $id = (int)$_POST['id'];
                $stmtLogo = $db->prepare("SELECT logo FROM cabang WHERE id = ?");
                $stmtLogo->execute([$id]);
                $logo = $stmtLogo->fetchColumn();
            }

            $uploadError = false;
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['logo'];
                $allowed = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
                $fileType = mime_content_type($file['tmp_name']);
                if (in_array($fileType, $allowed)) {
                    if ($file['size'] <= 5 * 1024 * 1024) {
                        if ($action === 'update' && !empty($logo)) {
                            $oldPath = __DIR__ . '/assets/img/' . $logo;
                            if (file_exists($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                        $cleanName = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($nama_cabang));
                        $fileName = time() . '_cabang_' . $cleanName . '.' . $ext;
                        $targetPath = __DIR__ . '/assets/img/' . $fileName;
                        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                            $logo = $fileName;
                        } else {
                            setFlashMessage('error', 'Gagal memindahkan file logo ke direktori tujuan.');
                            $uploadError = true;
                        }
                    } else {
                        setFlashMessage('error', 'Ukuran logo terlalu besar! Maksimal 5MB.');
                        $uploadError = true;
                    }
                } else {
                    setFlashMessage('error', 'Format logo tidak didukung! Hanya JPG, PNG, dan WebP.');
                    $uploadError = true;
                }
            }

            if (!$uploadError) {
                $tahap_latihan = $_POST['tahap_latihan'] ?? 'Umum';
                $hari_latihan = isset($_POST['hari_latihan']) && is_array($_POST['hari_latihan'])
                    ? implode(', ', $_POST['hari_latihan'])
                    : trim($_POST['hari_latihan'] ?? '');
                $jam_mulai = !empty($_POST['jam_mulai']) ? $_POST['jam_mulai'] : null;
                $jam_selesai = !empty($_POST['jam_selesai']) ? $_POST['jam_selesai'] : null;

                if ($action === 'create') {
                    try {
                        $stmt = $db->prepare("INSERT INTO cabang (nama_cabang, tipe, gaji_pelatih, lokasi, logo, tahap_latihan, hari_latihan, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$nama_cabang, $tipe, $gaji_pelatih, $lokasi, $logo, $tahap_latihan, $hari_latihan, $jam_mulai, $jam_selesai]);
                        setFlashMessage('success', 'Cabang latihan berhasil ditambahkan.');
                    } catch (PDOException $e) {
                        setFlashMessage('error', 'Gagal menambahkan cabang: ' . $e->getMessage());
                    }
                } elseif ($action === 'update') {
                    $id = (int)$_POST['id'];
                    try {
                        $stmt = $db->prepare("UPDATE cabang SET nama_cabang = ?, tipe = ?, gaji_pelatih = ?, lokasi = ?, logo = ?, tahap_latihan = ?, hari_latihan = ?, jam_mulai = ?, jam_selesai = ? WHERE id = ?");
                        $stmt->execute([$nama_cabang, $tipe, $gaji_pelatih, $lokasi, $logo, $tahap_latihan, $hari_latihan, $jam_mulai, $jam_selesai, $id]);
                        setFlashMessage('success', 'Cabang latihan berhasil diperbarui.');
                    } catch (PDOException $e) {
                        setFlashMessage('error', 'Gagal memperbarui cabang: ' . $e->getMessage());
                    }
                }
                redirectReferer('cabang.php');
                exit;
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM cabang WHERE id = ?");
        $stmt->execute([$id]);
        setFlashMessage('success', 'Cabang latihan berhasil dihapus.');
    } catch (PDOException $e) {
        setFlashMessage('error', 'Gagal menghapus cabang karena sedang digunakan.');
    }
    redirectReferer('cabang.php');
    exit;
}

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM cabang WHERE id = ?");
    $stmt->execute([$id]);
    $editCabang = $stmt->fetch();
}

// Fetch all cabang
$cabangList = $db->query("SELECT c.*, 
    (SELECT COUNT(*) FROM atlet WHERE id_cabang = c.id) as total_atlet 
    FROM cabang c ORDER BY c.tipe DESC, c.nama_cabang ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title & Action Section -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Cabang Latihan</h2>
        <p class="text-sm text-dark-muted">Kelola sekolah dan klub tempat latihan silat.</p>
    </div>
</div>

<div class="space-y-8">
    <!-- Form Area -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl backdrop-blur-md">
        <h3 class="text-lg font-bold text-dark-text mb-6 flex items-center gap-2">
            <i class="fa-solid <?= $editCabang ? 'fa-pen-to-square text-amber-500' : 'fa-circle-plus text-brand-500' ?>"></i>
            <span><?= $editCabang ? 'Edit Cabang' : 'Tambah Cabang Baru' ?></span>
        </h3>
        
        <form action="cabang.php" method="POST" enctype="multipart/form-data" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="<?= $editCabang ? 'update' : 'create' ?>">
            <?php if ($editCabang): ?>
                <input type="hidden" name="id" value="<?= $editCabang['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Cabang Latihan</label>
                    <input type="text" name="nama_cabang" value="<?= $editCabang ? htmlspecialchars($editCabang['nama_cabang']) : '' ?>" placeholder="Contoh: SDN 01 Menteng atau Klub Pusat" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Lokasi / Alamat Cabang</label>
                    <input type="text" name="lokasi" value="<?= $editCabang ? htmlspecialchars($editCabang['lokasi'] ?? '') : '' ?>" placeholder="Contoh: Jl. Menteng Raya No. 10, Jakarta Pusat" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tipe Cabang</label>
                    <select name="tipe" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                        <option value="Sekolah" <?= ($editCabang && $editCabang['tipe'] === 'Sekolah') ? 'selected' : '' ?>>Sekolah (Eskul)</option>
                        <option value="Klub" <?= ($editCabang && $editCabang['tipe'] === 'Klub') ? 'selected' : '' ?>>Klub (Umum/Pusat)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Fee Pelatih per Kehadiran (Rp)</label>
                    <input type="number" name="gaji_pelatih" value="<?= $editCabang ? (int)$editCabang['gaji_pelatih'] : '100000' ?>" placeholder="Contoh: 100000" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required min="0">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tahap Latihan Cabang</label>
                    <select name="tahap_latihan" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                        <option value="Umum" <?= ($editCabang && ($editCabang['tahap_latihan'] ?? '') === 'Umum') ? 'selected' : '' ?>>Umum (Persiapan Umum)</option>
                        <option value="Khusus" <?= ($editCabang && ($editCabang['tahap_latihan'] ?? '') === 'Khusus') ? 'selected' : '' ?>>Khusus (Persiapan Khusus)</option>
                        <option value="Pra-Kompetisi" <?= ($editCabang && ($editCabang['tahap_latihan'] ?? '') === 'Pra-Kompetisi') ? 'selected' : '' ?>>Pra-Kompetisi (Pra-Kompetisi & Kompetisi)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Logo Sekolah / Cabang</label>
                    <div class="flex items-center gap-3">
                        <?php if ($editCabang && !empty($editCabang['logo'])): ?>
                            <img src="assets/img/<?= htmlspecialchars($editCabang['logo']) ?>" class="w-11 h-11 rounded-xl object-cover border border-dark-border bg-white p-0.5 shrink-0" alt="Logo">
                        <?php endif; ?>
                        <input type="file" name="logo" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Jam Mulai Latihan</label>
                    <input type="time" name="jam_mulai" value="<?= ($editCabang && !empty($editCabang['jam_mulai'])) ? date('H:i', strtotime($editCabang['jam_mulai'])) : '' ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Jam Selesai Latihan</label>
                    <input type="time" name="jam_selesai" value="<?= ($editCabang && !empty($editCabang['jam_selesai'])) ? date('H:i', strtotime($editCabang['jam_selesai'])) : '' ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                </div>
            </div>

            <!-- Hari Latihan & Tombol Aksi (Landscape Row) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-end pt-2">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Hari Latihan</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2 bg-dark-base border border-dark-border rounded-xl p-3">
                        <?php 
                        $hariArray = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                        $selectedHari = ($editCabang && !empty($editCabang['hari_latihan'])) ? explode(', ', $editCabang['hari_latihan']) : [];
                        foreach ($hariArray as $hari):
                            $checked = in_array($hari, $selectedHari) ? 'checked' : '';
                        ?>
                            <label class="flex items-center gap-1.5 text-xs text-dark-text cursor-pointer select-none">
                                <input type="checkbox" name="hari_latihan[]" value="<?= $hari ?>" <?= $checked ?> class="rounded border-dark-border bg-dark-card text-brand-500 focus:ring-brand-500 cursor-pointer">
                                <span><?= $hari ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-sm px-5 py-3.5 rounded-xl hover:from-brand-500 hover:to-brand-600 focus:outline-none shadow-lg shadow-brand-500/10 hover:shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan</span>
                    </button>
                    <?php if ($editCabang): ?>
                        <a href="cabang.php" class="bg-dark-border hover:bg-dark-border/80 border border-dark-border text-dark-text font-bold text-sm px-5 py-3.5 rounded-xl transition-all flex items-center justify-center">
                            Batal
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Table Area -->
    <div class="space-y-4">
        <!-- Search bar -->
        <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-dark-muted">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" id="search-cabang" placeholder="Cari cabang latihan..." class="w-full bg-dark-card border border-dark-border rounded-xl pl-10 pr-4 py-3.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
        </div>

        <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-dark-border bg-dark-base/55">
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Nama Cabang</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Tipe</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Tahap Latihan</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Lokasi / Alamat</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-right">Fee Pelatih</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-center">Jumlah Atlet</th>
                            <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="table-body" class="divide-y divide-dark-border/60">
                        <?php if (empty($cabangList)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-sm text-dark-muted">Belum ada data cabang latihan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cabangList as $cb): ?>
                                <tr class="hover:bg-dark-border/20 transition-colors duration-150 cursor-default row-cabang">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <?php if (!empty($cb['logo'])): ?>
                                                <img src="assets/img/<?= htmlspecialchars($cb['logo']) ?>" class="w-10 h-10 rounded-xl object-cover border border-dark-border bg-white p-0.5 shrink-0" alt="Logo">
                                            <?php else: ?>
                                                <div class="w-10 h-10 rounded-xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500 shrink-0">
                                                    <i class="fa-solid fa-school text-xs"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="font-semibold text-dark-text cell-nama"><?= htmlspecialchars($cb['nama_cabang']) ?></div>
                                                <?php if (!empty($cb['hari_latihan'])): ?>
                                                    <div class="text-[10px] text-dark-muted font-bold mt-0.5 flex items-center gap-1"><i class="fa-solid fa-calendar-days text-brand-500 mr-1"></i><?= htmlspecialchars($cb['hari_latihan']) ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($cb['jam_mulai']) && !empty($cb['jam_selesai'])): ?>
                                                    <div class="text-[10px] text-dark-muted font-bold mt-0.5 flex items-center gap-1"><i class="fa-solid fa-clock text-brand-500 mr-1"></i><?= date('H:i', strtotime($cb['jam_mulai'])) ?> - <?= date('H:i', strtotime($cb['jam_selesai'])) ?> WIB</div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($cb['tipe'] === 'Klub'): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                                                <i class="fa-solid fa-shield-halved text-[10px]"></i>
                                                Klub
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                                <i class="fa-solid fa-school text-[10px]"></i>
                                                Sekolah
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php
                                        $tahap = $cb['tahap_latihan'] ?? 'Umum';
                                        if ($tahap === 'Umum') {
                                            $tahapClass = 'bg-sky-500/10 text-sky-400 border border-sky-500/20';
                                        } elseif ($tahap === 'Khusus') {
                                            $tahapClass = 'bg-amber-500/10 text-amber-400 border border-amber-500/20';
                                        } else {
                                            $tahapClass = 'bg-rose-500/10 text-rose-400 border border-rose-500/20';
                                        }
                                        ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[10px] font-bold <?= $tahapClass ?>">
                                            <i class="fa-solid fa-clock-rotate-left"></i> <?= htmlspecialchars($tahap) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-xs text-dark-muted font-medium"><?= htmlspecialchars($cb['lokasi'] ?: '-') ?></div>
                                    </td>
                                    <td class="px-6 py-4 text-right font-semibold text-dark-text">
                                        <?= formatRupiah($cb['gaji_pelatih']) ?>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="bg-dark-border/70 border border-dark-border text-dark-text text-xs font-bold px-3 py-1 rounded-full">
                                            <?= $cb['total_atlet'] ?> Orang
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2.5">
                                            <a href="cabang.php?edit=<?= $cb['id'] ?>" class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-400 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all" title="Edit">
                                                <i class="fa-solid fa-pen text-xs"></i>
                                            </a>
                                            <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus cabang <?= htmlspecialchars($cb['nama_cabang']) ?>? Semua data atlet yang terhubung akan ikut terhapus.', 'cabang.php?delete=<?= $cb['id'] ?>')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus">
                                                <i class="fa-solid fa-trash text-xs"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    // Client-side search filtering
    const searchInput = document.getElementById('search-cabang');
    const tableRows = document.querySelectorAll('.row-cabang');

    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase();
            tableRows.forEach(row => {
                const nama = row.querySelector('.cell-nama').textContent.toLowerCase();
                if (nama.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
