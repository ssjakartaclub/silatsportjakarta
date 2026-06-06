<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Handle status updates and admin notes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $id = (int)$_POST['id'];
        $status = $_POST['status'];
        $catatan_admin = trim($_POST['catatan_admin']);

        try {
            $stmt = $db->prepare("UPDATE pengajuan_pelatih SET status = ?, catatan_admin = ? WHERE id = ?");
            $stmt->execute([$status, $catatan_admin, $id]);
            setFlashMessage('success', 'Status pengajuan pelatih berhasil diperbarui.');
        } catch (PDOException $e) {
            setFlashMessage('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
        redirectReferer('pengajuan_pelatih.php');
        exit;
    }
}

// Handle request deletion
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM pengajuan_pelatih WHERE id = ?");
        $stmt->execute([$id]);
        setFlashMessage('success', 'Pengajuan pelatih berhasil dihapus.');
    } catch (PDOException $e) {
        setFlashMessage('error', 'Gagal menghapus data: ' . $e->getMessage());
    }
    redirectReferer('pengajuan_pelatih.php');
    exit;
}

// Filtering by status
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$allowedStatuses = ['Pending', 'Dihubungi', 'Disetujui', 'Ditolak'];

// Fetch stats
$totalPending = $db->query("SELECT COUNT(*) FROM pengajuan_pelatih WHERE status = 'Pending'")->fetchColumn();
$totalDihubungi = $db->query("SELECT COUNT(*) FROM pengajuan_pelatih WHERE status = 'Dihubungi'")->fetchColumn();
$totalDisetujui = $db->query("SELECT COUNT(*) FROM pengajuan_pelatih WHERE status = 'Disetujui'")->fetchColumn();
$totalDitolak = $db->query("SELECT COUNT(*) FROM pengajuan_pelatih WHERE status = 'Ditolak'")->fetchColumn();
$totalAll = $db->query("SELECT COUNT(*) FROM pengajuan_pelatih")->fetchColumn();

// Fetch requests with filters
$sql = "SELECT * FROM pengajuan_pelatih";
$params = [];
if (!empty($statusFilter) && in_array($statusFilter, $allowedStatuses)) {
    $sql .= " WHERE status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$requestList = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title & Navigation -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pengajuan Pelatih Silat</h2>
    <p class="text-sm text-dark-muted">Kelola pengajuan kebutuhan pelatih pencak silat dari sekolah, instansi, atau umum.</p>
</div>

<!-- Stats Dashboard -->
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
    <a href="pengajuan_pelatih.php" class="bg-dark-card border border-dark-border rounded-xl p-4 flex flex-col justify-between shadow-md hover:border-brand-500/30 transition-all">
        <span class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Masuk</span>
        <h3 class="text-lg font-black text-slate-900 mt-1"><?= $totalAll ?></h3>
    </a>
    <a href="pengajuan_pelatih.php?status=Pending" class="bg-dark-card border border-dark-border rounded-xl p-4 flex flex-col justify-between shadow-md hover:border-amber-500/30 transition-all">
        <span class="text-[10px] font-bold text-amber-500 uppercase tracking-wider">Pending</span>
        <h3 class="text-lg font-black text-slate-900 mt-1"><?= $totalPending ?></h3>
    </a>
    <a href="pengajuan_pelatih.php?status=Dihubungi" class="bg-dark-card border border-dark-border rounded-xl p-4 flex flex-col justify-between shadow-md hover:border-sky-500/30 transition-all">
        <span class="text-[10px] font-bold text-sky-500 uppercase tracking-wider">Dihubungi</span>
        <h3 class="text-lg font-black text-slate-900 mt-1"><?= $totalDihubungi ?></h3>
    </a>
    <a href="pengajuan_pelatih.php?status=Disetujui" class="bg-dark-card border border-dark-border rounded-xl p-4 flex flex-col justify-between shadow-md hover:border-emerald-500/30 transition-all">
        <span class="text-[10px] font-bold text-emerald-500 uppercase tracking-wider">Disetujui</span>
        <h3 class="text-lg font-black text-slate-900 mt-1"><?= $totalDisetujui ?></h3>
    </a>
    <a href="pengajuan_pelatih.php?status=Ditolak" class="bg-dark-card border border-dark-border rounded-xl p-4 flex flex-col justify-between shadow-md hover:border-rose-500/30 transition-all">
        <span class="text-[10px] font-bold text-rose-500 uppercase tracking-wider">Ditolak</span>
        <h3 class="text-lg font-black text-slate-900 mt-1"><?= $totalDitolak ?></h3>
    </a>
</div>

<!-- List of Requests -->
<div class="space-y-4">
    <!-- Filter Toolbar -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="relative w-full sm:w-80">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-dark-muted">
                <i class="fa-solid fa-magnifying-glass"></i>
            </span>
            <input type="text" id="search-pengajuan" placeholder="Cari sekolah atau kontak..." class="w-full bg-dark-card border border-dark-border rounded-xl pl-10 pr-4 py-3 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <span class="text-xs text-dark-muted font-bold whitespace-nowrap">Filter Status:</span>
            <select onchange="window.location.href='pengajuan_pelatih.php?status=' + this.value" class="bg-dark-card border border-dark-border rounded-xl px-3 py-2 text-xs text-slate-900 focus:outline-none focus:border-brand-500 transition-all">
                <option value="">Semua Status</option>
                <?php foreach ($allowedStatuses as $status): ?>
                    <option value="<?= $status ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= $status ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Request Grid/Table -->
    <div class="grid grid-cols-1 gap-5">
        <?php if (empty($requestList)): ?>
            <div class="bg-dark-card border border-dark-border rounded-2xl p-8 text-center text-dark-muted">
                Tidak ada data pengajuan pelatih silat ditemukan.
            </div>
        <?php else: ?>
            <?php foreach ($requestList as $req): 
                $badgeColor = 'bg-slate-500/10 text-slate-400 border-slate-500/25';
                if ($req['status'] === 'Pending') $badgeColor = 'bg-amber-500/10 text-amber-500 border-amber-500/25';
                elseif ($req['status'] === 'Dihubungi') $badgeColor = 'bg-sky-500/10 text-sky-500 border-sky-500/25';
                elseif ($req['status'] === 'Disetujui') $badgeColor = 'bg-emerald-500/10 text-emerald-500 border-emerald-500/25';
                elseif ($req['status'] === 'Ditolak') $badgeColor = 'bg-rose-500/10 text-rose-500 border-rose-500/25';

                // Format wa link
                $waNum = preg_replace('/[^0-9]/', '', $req['no_whatsapp']);
                if (substr($waNum, 0, 1) === '0') {
                    $waNum = '62' . substr($waNum, 1);
                }
                $waUrl = "https://wa.me/" . $waNum;
            ?>
                <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-lg hover:border-brand-500/20 transition-all flex flex-col md:flex-row justify-between gap-6 card-pengajuan" data-search="<?= strtolower(htmlspecialchars($req['nama_sekolah'] . ' ' . $req['nama_kontak'])) ?>">
                    <!-- Detail Request -->
                    <div class="space-y-3 flex-1">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider border <?= $badgeColor ?>">
                                <?= htmlspecialchars($req['status']) ?>
                            </span>
                            <span class="text-xs text-dark-muted">
                                <?= date('d M Y H:i', strtotime($req['created_at'])) ?>
                            </span>
                        </div>
                        
                        <div>
                            <h4 class="text-base font-bold text-slate-900"><?= htmlspecialchars($req['nama_sekolah']) ?></h4>
                            <p class="text-xs text-dark-muted mt-1 flex items-center gap-2">
                                <span class="font-semibold text-slate-900">Kontak:</span> <?= htmlspecialchars($req['nama_kontak']) ?>
                                <span class="w-1.5 h-1.5 rounded-full bg-dark-border"></span>
                                <a href="<?= $waUrl ?>" target="_blank" class="text-emerald-500 hover:underline flex items-center gap-1">
                                    <i class="fa-brands fa-whatsapp text-sm"></i>
                                    <span><?= htmlspecialchars($req['no_whatsapp']) ?></span>
                                </a>
                            </p>
                        </div>

                        <div>
                            <p class="text-xs text-dark-muted"><strong class="text-slate-900">Alamat:</strong></p>
                            <p class="text-xs text-slate-700 bg-slate-50 p-2.5 rounded-lg border border-dark-border/40 mt-1 max-w-3xl"><?= nl2br(htmlspecialchars($req['alamat'])) ?></p>
                        </div>

                        <div>
                            <p class="text-xs text-dark-muted"><strong class="text-slate-900">Maksud & Tujuan / Kebutuhan Sesi:</strong></p>
                            <p class="text-xs text-slate-700 bg-slate-50 p-2.5 rounded-lg border border-dark-border/40 mt-1 max-w-3xl"><?= nl2br(htmlspecialchars($req['maksud_tujuan'])) ?></p>
                        </div>

                        <?php if (!empty($req['catatan_admin'])): ?>
                            <div class="p-3 bg-amber-500/5 border border-amber-500/20 rounded-xl max-w-3xl">
                                <p class="text-[10px] font-bold text-amber-500 uppercase tracking-widest flex items-center gap-1.5 mb-1">
                                    <i class="fa-solid fa-comment-dots"></i>
                                    <span>Catatan Admin</span>
                                </p>
                                <p class="text-xs text-slate-700"><?= nl2br(htmlspecialchars($req['catatan_admin'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-row md:flex-col justify-end items-end gap-3 border-t md:border-t-0 md:border-l border-dark-border/40 pt-4 md:pt-0 md:pl-6 min-w-[200px]">
                        <button onclick="openEditModal(<?= htmlspecialchars(json_encode($req)) ?>)" class="w-full md:w-auto inline-flex items-center justify-center gap-1.5 bg-brand-500/10 border border-brand-500/20 text-brand-500 hover:bg-brand-500 hover:text-white text-xs font-bold px-4 py-2 rounded-xl transition-all shadow-sm">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>Tindak Lanjuti</span>
                        </button>
                        <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus data pengajuan pelatih silat dari <?= htmlspecialchars($req['nama_sekolah']) ?>?', 'pengajuan_pelatih.php?delete=<?= $req['id'] ?>')" class="w-full md:w-auto inline-flex items-center justify-center gap-1.5 bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white text-xs font-bold px-4 py-2 rounded-xl transition-all shadow-sm">
                            <i class="fa-solid fa-trash"></i>
                            <span>Hapus Data</span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Edit / Tindak Lanjuti Modal -->
<div id="modal-tindak-lanjut" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-dark-card border border-dark-border rounded-2xl w-full max-w-lg p-6 shadow-2xl relative">
        <h3 class="text-lg font-bold text-slate-900 mb-6 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-file-pen text-brand-500"></i>
            <span>Tindak Lanjuti Pengajuan</span>
        </h3>
        
        <form action="pengajuan_pelatih.php" method="POST" class="space-y-5">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" id="edit-id">

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Sekolah / Instansi</label>
                <input type="text" id="edit-nama-sekolah" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-muted cursor-not-allowed" readonly>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Status Tindak Lanjut</label>
                <select name="status" id="edit-status" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <?php foreach ($allowedStatuses as $status): ?>
                        <option value="<?= $status ?>"><?= $status ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Catatan Internal Admin / Progress</label>
                <textarea name="catatan_admin" id="edit-catatan-admin" rows="4" placeholder="Tuliskan catatan tindak lanjut, misal: 'Sudah dihubungi via WA, menjadwalkan presentasi tgl 5 Juni'" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65"></textarea>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="flex-1 bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-sm px-5 py-3 rounded-xl hover:from-brand-500 hover:to-brand-600 focus:outline-none shadow-lg shadow-brand-500/10 hover:shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Perubahan</span>
                </button>
                <button type="button" onclick="closeEditModal()" class="bg-slate-100 hover:bg-slate-200 border border-slate-200/50 text-slate-700 font-bold text-sm px-5 py-3 rounded-xl transition-all">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Client-side search filtering
    const searchInput = document.getElementById('search-pengajuan');
    const cards = document.querySelectorAll('.card-pengajuan');

    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const query = e.target.value.toLowerCase();
            cards.forEach(card => {
                const searchData = card.getAttribute('data-search');
                if (searchData.includes(query)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }

    // Modal Control Functions
    const modal = document.getElementById('modal-tindak-lanjut');
    
    function openEditModal(req) {
        document.getElementById('edit-id').value = req.id;
        document.getElementById('edit-nama-sekolah').value = req.nama_sekolah;
        document.getElementById('edit-status').value = req.status;
        document.getElementById('edit-catatan-admin').value = req.catatan_admin || '';
        
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    function closeEditModal() {
        if (modal) {
            modal.classList.add('hidden');
        }
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
