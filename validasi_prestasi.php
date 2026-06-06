<?php
require_once __DIR__ . '/includes/auth.php';

// Hanya untuk pelatih, headcoach, admin
if (!in_array($currentRole, ['admin', 'pelatih', 'headcoach'])) {
    setFlashMessage('error', 'Akses ditolak.');
    header('Location: dashboard.php');
    exit;
}

$db = getDB();

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $id = (int)$_POST['id'];
    $action = $_POST['action'];

    // Get file info
    $stmt = $db->prepare("SELECT sertifikat FROM pertandingan WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if ($row) {
        $filename = $row['sertifikat'];
        $filepath = __DIR__ . '/assets/img/' . $filename;
        
        // Sesuai permintaan: Ditolak ATAU Disetujui, foto akan langsung dihapus untuk menghemat storage
        if (!empty($filename) && file_exists($filepath)) {
            unlink($filepath);
        }

        if ($action === 'setujui') {
            $stmtUpd = $db->prepare("UPDATE pertandingan SET status_pengajuan = 'Disetujui', sertifikat = NULL WHERE id = ?");
            $stmtUpd->execute([$id]);
            setFlashMessage('success', 'Pengajuan prestasi berhasil disetujui. Foto sertifikat otomatis dihapus.');
        } elseif ($action === 'tolak') {
            $stmtDel = $db->prepare("DELETE FROM pertandingan WHERE id = ?");
            $stmtDel->execute([$id]);
            setFlashMessage('success', 'Pengajuan prestasi berhasil ditolak. Data dan foto dihapus.');
        } elseif ($action === 'setujui_koreksi') {
            $stmtUpd = $db->prepare("UPDATE pertandingan SET kategori = req_kategori, kelas = req_kelas, req_status = 'Disetujui' WHERE id = ?");
            $stmtUpd->execute([$id]);
            setFlashMessage('success', 'Koreksi kelas tanding berhasil disetujui dan diperbarui.');
        } elseif ($action === 'tolak_koreksi') {
            $stmtUpd = $db->prepare("UPDATE pertandingan SET req_status = 'Ditolak' WHERE id = ?");
            $stmtUpd->execute([$id]);
            setFlashMessage('success', 'Pengajuan koreksi kelas ditolak.');
        }
    } else {
        setFlashMessage('error', 'Data pengajuan tidak ditemukan.');
    }
    
    header("Location: validasi_prestasi.php");
    exit;
}

// Fetch pending submissions
$stmtPending = $db->prepare("
    SELECT p.*, a.nama_atlet 
    FROM pertandingan p 
    JOIN atlet a ON p.id_atlet = a.id 
    WHERE p.status_pengajuan = 'Pending' 
    ORDER BY p.created_at ASC
");
$stmtPending->execute();
$pendings = $stmtPending->fetchAll();

$stmtPendingKoreksi = $db->prepare("
    SELECT p.*, a.nama_atlet 
    FROM pertandingan p 
    JOIN atlet a ON p.id_atlet = a.id 
    WHERE p.req_status = 'Pending' 
    ORDER BY p.created_at ASC
");
$stmtPendingKoreksi->execute();
$pendingsKoreksi = $stmtPendingKoreksi->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Validasi Prestasi Atlet</h2>
    <p class="text-sm text-dark-muted">Tinjau dan verifikasi pengajuan riwayat prestasi kejuaraan yang diinput mandiri oleh orang tua/atlet.</p>
</div>

<!-- Pending List -->
<div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl">
    <div class="flex items-center justify-between mb-6">
        <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2">
            <i class="fa-solid fa-list-check text-brand-500"></i>
            <span>Daftar Menunggu Validasi</span>
        </h3>
        <span class="bg-yellow-500/10 text-yellow-500 border border-yellow-500/20 px-3 py-1 rounded-full text-xs font-bold">
            <?= count($pendings) ?> Pengajuan
        </span>
    </div>

    <?php if (empty($pendings)): ?>
        <div class="py-16 text-center text-dark-muted">
            <div class="w-20 h-20 bg-dark-base rounded-full flex items-center justify-center mx-auto mb-4 border border-dark-border shadow-inner">
                <i class="fa-solid fa-check-double text-3xl text-emerald-500/50"></i>
            </div>
            <h4 class="text-lg font-bold text-dark-text mb-1">Semua Telah Divalidasi</h4>
            <p class="text-xs">Tidak ada pengajuan prestasi baru dari orang tua / atlet saat ini.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($pendings as $p): ?>
                <div class="bg-dark-base border border-dark-border rounded-2xl overflow-hidden shadow-lg group hover:border-brand-500/50 transition-colors flex flex-col">
                    <!-- Card Header -->
                    <div class="p-4 border-b border-dark-border bg-dark-card/50">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-brand-500/10 text-brand-500 flex items-center justify-center font-bold text-lg">
                                <?= strtoupper(substr($p['nama_atlet'], 0, 1)) ?>
                            </div>
                            <div>
                                <h4 class="font-bold text-sm text-dark-text line-clamp-1"><?= htmlspecialchars($p['nama_atlet']) ?></h4>
                                <p class="text-[10px] text-dark-muted">Tgl Pengajuan: <?= date('d M Y, H:i', strtotime($p['created_at'])) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card Body -->
                    <div class="p-4 flex-1 space-y-3 text-xs">
                        <div>
                            <span class="block text-[9px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Kejuaraan</span>
                            <span class="font-bold text-slate-200"><?= htmlspecialchars($p['nama_pertandingan']) ?></span>
                            <span class="text-[10px] text-dark-muted ml-1">(<?= date('d M Y', strtotime($p['tanggal'])) ?>)</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <span class="block text-[9px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Kategori & Kelas</span>
                                <span class="text-slate-300"><?= htmlspecialchars($p['kategori'] ?: '-') ?> / <?= htmlspecialchars($p['kelas'] ?: '-') ?></span>
                            </div>
                            <div>
                                <span class="block text-[9px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Hasil Prestasi</span>
                                <span class="font-bold text-amber-400"><?= htmlspecialchars($p['prestasi']) ?></span>
                            </div>
                        </div>
                        <?php if (!empty($p['keterangan'])): ?>
                            <div class="bg-dark-card p-2 rounded-lg border border-dark-border/50 text-[10px] text-dark-muted italic">
                                "<?= htmlspecialchars($p['keterangan']) ?>"
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Certificate Image Preview (if image) -->
                    <?php 
                    $ext = strtolower(pathinfo($p['sertifikat'], PATHINFO_EXTENSION));
                    $isImage = in_array($ext, ['jpg','jpeg','png']);
                    ?>
                    <div class="px-4 pb-2">
                        <button type="button" onclick="openCertModal('assets/img/<?= htmlspecialchars($p['sertifikat']) ?>', <?= $isImage ? 'true' : 'false' ?>)" class="w-full py-2 bg-dark-card border border-dark-border rounded-xl text-xs font-bold text-dark-text hover:text-brand-500 hover:border-brand-500/50 transition-colors flex items-center justify-center gap-2">
                            <i class="fa-solid <?= $isImage ? 'fa-image' : 'fa-file-pdf' ?>"></i>
                            Lihat Sertifikat Bukti
                        </button>
                    </div>

                    <!-- Card Actions -->
                    <div class="p-4 grid grid-cols-2 gap-3 mt-auto">
                        <form action="validasi_prestasi.php" method="POST" class="w-full">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="action" value="tolak">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" onclick="return confirm('Tolak dan hapus pengajuan ini beserta fotonya?')" class="w-full py-2 rounded-xl text-xs font-bold border border-rose-500/20 bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white transition-colors">
                                <i class="fa-solid fa-xmark mr-1"></i> Tolak
                            </button>
                        </form>
                        <form action="validasi_prestasi.php" method="POST" class="w-full">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="action" value="setujui">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" onclick="return confirm('Setujui pengajuan ini? Foto akan otomatis dihapus.')" class="w-full py-2 rounded-xl text-xs font-bold bg-emerald-500 text-white hover:bg-emerald-600 transition-colors shadow-lg shadow-emerald-500/20">
                                <i class="fa-solid fa-check mr-1"></i> Setujui
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Pending Koreksi List -->
<div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl mt-8">
    <div class="flex items-center justify-between mb-6">
        <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2">
            <i class="fa-solid fa-pen-to-square text-indigo-500"></i>
            <span>Validasi Koreksi Kelas Tanding</span>
        </h3>
        <span class="bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 px-3 py-1 rounded-full text-xs font-bold">
            <?= count($pendingsKoreksi) ?> Pengajuan
        </span>
    </div>

    <?php if (empty($pendingsKoreksi)): ?>
        <div class="py-12 text-center text-dark-muted">
            <div class="w-16 h-16 bg-dark-base rounded-full flex items-center justify-center mx-auto mb-4 border border-dark-border shadow-inner">
                <i class="fa-solid fa-check text-2xl text-emerald-500/50"></i>
            </div>
            <h4 class="text-base font-bold text-dark-text mb-1">Tidak Ada Permintaan Koreksi</h4>
            <p class="text-[10px]">Data kelas tanding peserta saat ini aman.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($pendingsKoreksi as $k): ?>
                <div class="bg-dark-base border border-dark-border rounded-2xl overflow-hidden shadow-lg group hover:border-indigo-500/50 transition-colors flex flex-col">
                    <div class="p-4 border-b border-dark-border bg-dark-card/50">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-indigo-500/10 text-indigo-400 flex items-center justify-center font-bold text-lg">
                                <?= strtoupper(substr($k['nama_atlet'], 0, 1)) ?>
                            </div>
                            <div>
                                <h4 class="font-bold text-sm text-dark-text line-clamp-1"><?= htmlspecialchars($k['nama_atlet']) ?></h4>
                                <p class="text-[10px] text-dark-muted">Event: <?= htmlspecialchars($k['nama_pertandingan']) ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-4 flex-1 space-y-3 text-xs">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-dark-card/50 border border-dark-border/50 p-2.5 rounded-xl opacity-75">
                                <span class="block text-[9px] font-bold text-rose-400 uppercase tracking-wider mb-1">Data Lama</span>
                                <span class="text-slate-300 block"><?= htmlspecialchars($k['kategori'] ?: '-') ?></span>
                                <span class="text-slate-300 block font-bold"><?= htmlspecialchars($k['kelas'] ?: '-') ?></span>
                            </div>
                            <div class="bg-indigo-500/5 border border-indigo-500/20 p-2.5 rounded-xl">
                                <span class="block text-[9px] font-bold text-indigo-400 uppercase tracking-wider mb-1">Data Usulan</span>
                                <span class="text-white block"><?= htmlspecialchars($k['req_kategori'] ?: '-') ?></span>
                                <span class="text-white block font-bold"><?= htmlspecialchars($k['req_kelas'] ?: '-') ?></span>
                            </div>
                        </div>
                        <?php if (!empty($k['req_keterangan'])): ?>
                            <div class="bg-dark-card p-2.5 rounded-lg border border-dark-border/50 text-[10px] text-dark-muted italic mt-2">
                                <i class="fa-solid fa-quote-left mr-1 text-dark-border"></i> <?= htmlspecialchars($k['req_keterangan']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Card Actions -->
                    <div class="p-4 grid grid-cols-2 gap-3 mt-auto border-t border-dark-border/50">
                        <form action="validasi_prestasi.php" method="POST" class="w-full">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="action" value="tolak_koreksi">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
                            <button type="submit" onclick="return confirm('Tolak permintaan revisi kelas ini?')" class="w-full py-2 rounded-xl text-xs font-bold border border-rose-500/20 bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white transition-colors">
                                <i class="fa-solid fa-xmark mr-1"></i> Tolak
                            </button>
                        </form>
                        <form action="validasi_prestasi.php" method="POST" class="w-full">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                            <input type="hidden" name="action" value="setujui_koreksi">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
                            <button type="submit" onclick="return confirm('Setujui pergantian kelas tanding ini?')" class="w-full py-2 rounded-xl text-xs font-bold bg-indigo-500 text-white hover:bg-indigo-600 transition-colors shadow-lg shadow-indigo-500/20">
                                <i class="fa-solid fa-check mr-1"></i> Setujui
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Bukti Sertifikat -->
<div id="cert-modal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
    <div class="bg-dark-card border border-dark-border rounded-2xl w-full max-w-2xl overflow-hidden shadow-2xl relative">
        <button type="button" onclick="closeCertModal()" class="absolute top-4 right-4 w-8 h-8 bg-black/50 hover:bg-rose-500 text-white rounded-full flex items-center justify-center transition-colors z-10">
            <i class="fa-solid fa-xmark"></i>
        </button>
        <div class="p-2 h-[80vh] flex flex-col">
            <h3 class="p-3 text-sm font-bold text-dark-text text-center border-b border-dark-border">Bukti Sertifikat / Foto</h3>
            <div id="cert-container" class="flex-1 bg-dark-base rounded-xl mt-2 overflow-hidden flex items-center justify-center p-2">
                <!-- Image or iframe will be injected here -->
            </div>
        </div>
    </div>
</div>

<script>
function openCertModal(url, isImage) {
    const container = document.getElementById('cert-container');
    container.innerHTML = '';
    
    if (isImage) {
        container.innerHTML = `<img src="${url}" class="max-w-full max-h-full object-contain rounded-lg" alt="Sertifikat">`;
    } else {
        container.innerHTML = `<iframe src="${url}" class="w-full h-full rounded-lg" frameborder="0"></iframe>`;
    }
    
    document.getElementById('cert-modal').classList.remove('hidden');
}

function closeCertModal() {
    document.getElementById('cert-modal').classList.add('hidden');
    document.getElementById('cert-container').innerHTML = ''; // clear memory
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
