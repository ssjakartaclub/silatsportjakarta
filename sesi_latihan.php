<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Only admin and headcoach can access
if ($currentRole !== 'admin' && $currentRole !== 'headcoach') {
    setFlashMessage('error', 'Akses ditolak! Menu Sesi Latihan hanya dapat dikelola oleh Admin atau Head Coach.');
    header('Location: dashboard.php');
    exit;
}

$editSesi = null;

// Handle Create / Update / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $nama_sesi = trim($_POST['nama_sesi']);
        $durasi_menit = isset($_POST['durasi_menit']) ? (int)$_POST['durasi_menit'] : 0;
        $biaya = isset($_POST['biaya']) ? (float)$_POST['biaya'] : 0.00;

        if (empty($nama_sesi) || $durasi_menit <= 0 || $biaya < 0) {
            setFlashMessage('error', 'Semua kolom wajib diisi dengan benar!');
        } else {
            if ($action === 'create') {
                try {
                    $stmt = $db->prepare("INSERT INTO sesi_latihan (nama_sesi, durasi_menit, biaya) VALUES (?, ?, ?)");
                    $stmt->execute([$nama_sesi, $durasi_menit, $biaya]);
                    setFlashMessage('success', 'Sesi latihan baru berhasil ditambahkan.');
                    redirectReferer('sesi_latihan.php');
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Terjadi kesalahan: ' . $e->getMessage());
                }
            } elseif ($action === 'update') {
                $id = (int)$_POST['id'];
                try {
                    $stmt = $db->prepare("UPDATE sesi_latihan SET nama_sesi = ?, durasi_menit = ?, biaya = ? WHERE id = ?");
                    $stmt->execute([$nama_sesi, $durasi_menit, $biaya, $id]);
                    setFlashMessage('success', 'Data sesi latihan berhasil diperbarui.');
                    redirectReferer('sesi_latihan.php');
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Terjadi kesalahan: ' . $e->getMessage());
                }
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM sesi_latihan WHERE id = ?");
        $stmt->execute([$id]);
        setFlashMessage('success', 'Sesi latihan berhasil dihapus.');
    } catch (PDOException $e) {
        setFlashMessage('error', 'Gagal menghapus: Sesi latihan mungkin sedang digunakan oleh data atlet.');
    }
    redirectReferer('sesi_latihan.php');
}

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM sesi_latihan WHERE id = ?");
    $stmt->execute([$id]);
    $editSesi = $stmt->fetch();
}

// Fetch all sessions ordered by duration
$allSessions = $db->query("SELECT * FROM sesi_latihan ORDER BY durasi_menit ASC, nama_sesi ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title Section -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Manajemen Sesi Latihan</h2>
    <p class="text-sm text-dark-muted">Kelola durasi dan biaya administrasi sesi latihan siswa Silat Sport Jakarta.</p>
</div>

<div class="space-y-8">
    <!-- Form Area -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl backdrop-blur-md">
        <h3 class="text-lg font-bold text-dark-text mb-6 flex items-center gap-2">
            <i class="fa-solid <?= $editSesi ? 'fa-pen-to-square text-amber-500' : 'fa-circle-plus text-brand-500' ?>"></i>
            <span><?= $editSesi ? 'Edit Sesi Latihan' : 'Tambah Sesi Latihan Baru' ?></span>
        </h3>
        
        <form action="sesi_latihan.php" method="POST" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="<?= $editSesi ? 'update' : 'create' ?>">
            <?php if ($editSesi): ?>
                <input type="hidden" name="id" value="<?= $editSesi['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Sesi Latihan</label>
                    <input type="text" name="nama_sesi" value="<?= htmlspecialchars($editSesi['nama_sesi'] ?? '') ?>" placeholder="Contoh: Sesi Sore Reguler, Sesi Malam, dll." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Durasi Sesi (Menit)</label>
                    <input type="number" name="durasi_menit" value="<?= htmlspecialchars($editSesi['durasi_menit'] ?? '') ?>" placeholder="Contoh: 90, 120" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Biaya Administrasi (Rp)</label>
                    <input type="number" step="0.01" name="biaya" value="<?= htmlspecialchars($editSesi['biaya'] ?? '') ?>" placeholder="Contoh: 150000" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-dark-border/40">
                <?php if ($editSesi): ?>
                    <a href="sesi_latihan.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/50 font-semibold text-sm px-5 py-3 rounded-xl transition-all">Batal</a>
                <?php endif; ?>
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white text-sm font-bold px-6 py-3 rounded-xl transition-all shadow-md shadow-brand-500/10 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Sesi</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Table Panel -->
    <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
        <div class="px-6 py-4 border-b border-dark-border bg-dark-base/35 flex items-center justify-between">
            <span class="text-xs font-bold text-dark-text uppercase tracking-wider">Daftar Sesi Latihan</span>
            <span class="text-[10px] text-dark-muted"><?= count($allSessions) ?> Sesi Latihan</span>
        </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-dark-border bg-dark-base/55 text-xs">
                            <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center w-16">No</th>
                            <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Sesi Latihan</th>
                            <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center w-36">Durasi</th>
                            <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-right w-44">Biaya Administrasi</th>
                            <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-border/60 text-xs">
                        <?php if (empty($allSessions)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-dark-muted">Belum ada data sesi latihan.</td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $no = 1;
                            foreach ($allSessions as $session): 
                            ?>
                                <tr class="hover:bg-dark-border/20 transition-colors duration-150">
                                    <td class="px-6 py-4 text-center whitespace-nowrap font-bold text-dark-muted"><?= $no++ ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-lg bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500">
                                                <i class="fa-solid fa-clock-rotate-left text-xs"></i>
                                            </div>
                                            <span class="font-bold text-dark-text"><?= htmlspecialchars($session['nama_sesi']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center font-semibold text-dark-text">
                                        <?= htmlspecialchars($session['durasi_menit']) ?> Menit (<?= round($session['durasi_menit'] / 60, 1) ?> Jam)
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-emerald-400">
                                        <?= formatRupiah($session['biaya']) ?>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="sesi_latihan.php?edit=<?= $session['id'] ?>" class="p-2 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-500 hover:bg-amber-500 hover:text-white transition-all flex items-center justify-center" title="Edit">
                                                <i class="fa-solid fa-pen text-xs"></i>
                                            </a>
                                            <button onclick="confirmDelete(<?= $session['id'] ?>, '<?= htmlspecialchars($session['nama_sesi']) ?>')" class="p-2 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-500 hover:bg-rose-500 hover:text-white transition-all flex items-center justify-center" title="Hapus">
                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                            </button>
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

<!-- Modal Konfirmasi Hapus -->
<div id="confirm-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center hidden">
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 max-w-sm w-full mx-4 shadow-2xl">
        <div class="w-12 h-12 rounded-full bg-rose-500/10 border border-rose-500/20 text-rose-500 flex items-center justify-center text-xl mx-auto mb-4">
            <i class="fa-solid fa-circle-exclamation"></i>
        </div>
        <h4 class="text-base font-bold text-dark-text text-center mb-2">Hapus Sesi Latihan</h4>
        <p class="text-xs text-dark-muted text-center mb-6">Apakah Anda yakin ingin menghapus sesi latihan <span id="delete-name" class="font-bold text-dark-text"></span>? Data ini tidak dapat dikembalikan.</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="flex-1 bg-dark-base hover:bg-dark-border border border-dark-border text-dark-text text-xs font-semibold px-4 py-2.5 rounded-xl transition-all">Batal</button>
            <a id="delete-link" href="#" class="flex-1 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all text-center flex items-center justify-center">Hapus</a>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById('delete-name').innerText = name;
    document.getElementById('delete-link').setAttribute('href', 'sesi_latihan.php?delete=' + id);
    document.getElementById('confirm-modal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('confirm-modal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
