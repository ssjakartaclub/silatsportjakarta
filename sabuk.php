<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

$editSabuk = null;

// Handle Create / Update / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $nama_sabuk = trim($_POST['nama_sabuk']);
        $warna_hex = trim($_POST['warna_hex'] ?? '#ffffff');
        $urutan = isset($_POST['urutan']) ? (int)$_POST['urutan'] : 0;

        if (empty($nama_sabuk)) {
            setFlashMessage('error', 'Nama sabuk tidak boleh kosong!');
        } else {
            if ($action === 'create') {
                try {
                    $stmt = $db->prepare("INSERT INTO tingkatan_sabuk (nama_sabuk, warna_hex, urutan) VALUES (?, ?, ?)");
                    $stmt->execute([$nama_sabuk, $warna_hex, $urutan]);
                    setFlashMessage('success', 'Tingkatan sabuk baru berhasil ditambahkan.');
                    redirectReferer('sabuk.php');
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) {
                        setFlashMessage('error', 'Nama sabuk sudah terdaftar!');
                    } else {
                        setFlashMessage('error', 'Terjadi kesalahan: ' . $e->getMessage());
                    }
                }
            } elseif ($action === 'update') {
                $id = (int)$_POST['id'];
                try {
                    $stmt = $db->prepare("UPDATE tingkatan_sabuk SET nama_sabuk = ?, warna_hex = ?, urutan = ? WHERE id = ?");
                    $stmt->execute([$nama_sabuk, $warna_hex, $urutan, $id]);
                    setFlashMessage('success', 'Data tingkatan sabuk berhasil diperbarui.');
                    redirectReferer('sabuk.php');
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) {
                        setFlashMessage('error', 'Nama sabuk sudah digunakan!');
                    } else {
                        setFlashMessage('error', 'Terjadi kesalahan: ' . $e->getMessage());
                    }
                }
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM tingkatan_sabuk WHERE id = ?");
        $stmt->execute([$id]);
        setFlashMessage('success', 'Tingkatan sabuk berhasil dihapus.');
    } catch (PDOException $e) {
        setFlashMessage('error', 'Gagal menghapus: Sabuk mungkin sedang digunakan.');
    }
    redirectReferer('sabuk.php');
    exit;
}

if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM tingkatan_sabuk WHERE id = ?");
    $stmt->execute([$id]);
    $editSabuk = $stmt->fetch();
}

// Fetch all belts ordered by urutan
$allBelts = $db->query("SELECT * FROM tingkatan_sabuk ORDER BY urutan ASC, nama_sabuk ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title Section -->
<div class="mb-8 border-b border-dark-border/60 pb-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Manajemen Sabuk</h2>
        <p class="text-sm text-dark-muted">Kelola jenjang tingkatan sabuk pencak silat Silat Sport Jakarta.</p>
    </div>
</div>

<div class="space-y-8">
    <!-- Form Panel -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl backdrop-blur-md">
        <h3 class="text-base font-bold text-dark-text mb-6 flex items-center gap-2">
            <i class="fa-solid <?= $editSabuk ? 'fa-pen-to-square text-amber-500' : 'fa-circle-plus text-brand-500' ?>"></i>
            <span><?= $editSabuk ? 'Edit Tingkatan Sabuk' : 'Tambah Tingkatan Sabuk Baru' ?></span>
        </h3>

        <form action="sabuk.php" method="POST" class="space-y-6">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="<?= $editSabuk ? 'update' : 'create' ?>">
            <?php if ($editSabuk): ?>
                <input type="hidden" name="id" value="<?= $editSabuk['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Nama Sabuk</label>
                    <input type="text" name="nama_sabuk" value="<?= htmlspecialchars($editSabuk['nama_sabuk'] ?? '') ?>" placeholder="Contoh: Putih, Kuning, Biru, dll." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Warna Identitas (Hex)</label>
                    <div class="flex gap-3">
                        <input type="color" name="warna_hex" value="<?= htmlspecialchars($editSabuk['warna_hex'] ?? '#ffffff') ?>" class="cursor-pointer">
                        <input type="text" id="warna_hex_text" placeholder="#ffffff" value="<?= htmlspecialchars($editSabuk['warna_hex'] ?? '#ffffff') ?>" oninput="syncColorPicker(this.value)" class="flex-1 bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Urutan Tingkatan</label>
                    <input type="number" name="urutan" value="<?= htmlspecialchars($editSabuk['urutan'] ?? '1') ?>" placeholder="Contoh: 1, 2, 3" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <p class="text-[10px] text-dark-muted mt-1.5">Membantu pengurutan level sabuk dari yang paling dasar ke yang paling tinggi.</p>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-dark-border/40">
                <?php if ($editSabuk): ?>
                    <a href="sabuk.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/50 text-sm font-semibold px-5 py-3 rounded-xl transition-all flex items-center justify-center">Batal</a>
                <?php endif; ?>
                <button type="submit" class="bg-gradient-to-r from-brand-600 to-brand-500 text-white text-sm font-bold px-6 py-3 rounded-xl hover:from-brand-500 hover:to-brand-600 transition-all shadow-md shadow-brand-500/10 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Data</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Table Panel -->
    <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
        <div class="px-6 py-4 border-b border-dark-border bg-dark-base/35 flex items-center justify-between">
            <span class="text-xs font-bold text-dark-text uppercase tracking-wider">Daftar Sabuk Terdaftar</span>
            <span class="text-[10px] text-dark-muted"><?= count($allBelts) ?> Tingkatan Sabuk</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border bg-dark-base/55 text-xs">
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center w-16">No</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Tingkatan Sabuk</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center w-32">Warna Hex</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center w-28">Urutan</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/60 text-xs">
                    <?php if (empty($allBelts)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-dark-muted">Belum ada data tingkatan sabuk.</td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no = 1;
                        foreach ($allBelts as $belt): 
                        ?>
                            <tr class="hover:bg-dark-border/20 transition-colors duration-150">
                                <td class="px-6 py-4 text-center whitespace-nowrap font-bold text-dark-muted"><?= $no++ ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <span class="w-6 h-6 rounded-full border border-dark-border inline-block shadow-inner" style="background-color: <?= htmlspecialchars($belt['warna_hex']) ?>;"></span>
                                        <span class="font-bold text-dark-text"><?= htmlspecialchars($belt['nama_sabuk']) ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <code class="px-2.5 py-1 rounded bg-dark-base border border-dark-border text-[10px] font-mono text-dark-muted"><?= htmlspecialchars($belt['warna_hex']) ?></code>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center font-bold text-dark-text"><?= htmlspecialchars($belt['urutan']) ?></td>
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="sabuk.php?edit=<?= $belt['id'] ?>" class="p-2 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-500 hover:bg-amber-500 hover:text-white transition-all flex items-center justify-center" title="Edit">
                                            <i class="fa-solid fa-pen text-xs"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?= $belt['id'] ?>, '<?= htmlspecialchars($belt['nama_sabuk']) ?>')" class="p-2 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-500 hover:bg-rose-500 hover:text-white transition-all flex items-center justify-center" title="Hapus">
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
        <h4 class="text-base font-bold text-dark-text text-center mb-2">Hapus Tingkatan Sabuk</h4>
        <p class="text-xs text-dark-muted text-center mb-6">Apakah Anda yakin ingin menghapus sabuk <span id="delete-name" class="font-bold text-dark-text"></span>? Data ini tidak dapat dikembalikan.</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="flex-1 bg-dark-base hover:bg-dark-border border border-dark-border text-dark-text text-xs font-semibold px-4 py-2.5 rounded-xl transition-all">Batal</button>
            <a id="delete-link" href="#" class="flex-1 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all text-center flex items-center justify-center">Hapus</a>
        </div>
    </div>
</div>

<script>
function syncColorPicker(val) {
    const picker = document.querySelector('input[type="color"]');
    if (picker && val.startsWith('#') && val.length === 7) {
        picker.value = val;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const picker = document.querySelector('input[type="color"]');
    const textInput = document.getElementById('warna_hex_text');
    if (picker && textInput) {
        picker.addEventListener('input', function() {
            textInput.value = picker.value;
        });
    }
});

function confirmDelete(id, name) {
    document.getElementById('delete-name').innerText = name;
    document.getElementById('delete-link').setAttribute('href', 'sabuk.php?delete=' + id);
    document.getElementById('confirm-modal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('confirm-modal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
