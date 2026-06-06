<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Handle Pay (Set Lunas) action from this list page
if (isset($_GET['pay_match'])) {
    $matchId = (int)$_GET['pay_match'];
    try {
        $db->beginTransaction();
        
        $stmtFind = $db->prepare("SELECT p.*, a.nama_atlet FROM pertandingan p JOIN atlet a ON p.id_atlet = a.id WHERE p.id = ?");
        $stmtFind->execute([$matchId]);
        $matchRec = $stmtFind->fetch();
        
        if ($matchRec) {
            $remaining = $matchRec['biaya_pendaftaran'] - $matchRec['nominal_dibayar'];
            if ($remaining > 0) {
                // Log in pemasukan (General Income)
                $keterangan_kas = "Pembayaran Kejuaraan: " . $matchRec['nama_pertandingan'] . " - " . $matchRec['nama_atlet'] . " (Lunas)";
                $stmtInc = $db->prepare("INSERT INTO pemasukan (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                $stmtInc->execute([date('Y-m-d'), $keterangan_kas, $remaining]);
                $id_pemasukan = $db->lastInsertId();
                
                // Update match record
                $stmtUpd = $db->prepare("UPDATE pertandingan SET status_pembayaran = 'Lunas', nominal_dibayar = ?, id_pemasukan = ? WHERE id = ?");
                $stmtUpd->execute([$matchRec['biaya_pendaftaran'], $id_pemasukan, $matchId]);
                
                setFlashMessage('success', 'Pembayaran pendaftaran berhasil dilunasi & dicatat ke kas masuk.');
            } else {
                setFlashMessage('info', 'Catatan ini sudah lunas.');
            }
        }
        
        $db->commit();
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setFlashMessage('error', 'Gagal melakukan pembayaran: ' . $e->getMessage());
    }
    $redirectParams = [];
    if (isset($_GET['search'])) {
        $redirectParams['search'] = $_GET['search'];
    }
    if (isset($_GET['filter_kejuaraan_id'])) {
        $redirectParams['filter_kejuaraan_id'] = $_GET['filter_kejuaraan_id'];
    }
    $redirectQuery = !empty($redirectParams) ? '?' . http_build_query($redirectParams) : '';
    header("Location: kejuaraan.php" . $redirectQuery);
    exit;
}

// Handle Installment Payment (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay_installment') {
    $matchId = (int)$_POST['pay_match_id'];
    $amount_to_pay = (float)$_POST['amount_to_pay'];
    
    if ($amount_to_pay <= 0) {
        setFlashMessage('error', 'Nominal pembayaran harus lebih dari 0.');
    } else {
        try {
            $db->beginTransaction();
            
            $stmtFind = $db->prepare("SELECT p.*, a.nama_atlet FROM pertandingan p JOIN atlet a ON p.id_atlet = a.id WHERE p.id = ?");
            $stmtFind->execute([$matchId]);
            $matchRec = $stmtFind->fetch();
            
            if ($matchRec) {
                $new_dibayar = $matchRec['nominal_dibayar'] + $amount_to_pay;
                if ($new_dibayar > $matchRec['biaya_pendaftaran']) {
                    $amount_to_pay = $matchRec['biaya_pendaftaran'] - $matchRec['nominal_dibayar'];
                    $new_dibayar = $matchRec['biaya_pendaftaran'];
                }
                
                if ($amount_to_pay > 0) {
                    $status_pembayaran = ($new_dibayar >= $matchRec['biaya_pendaftaran']) ? 'Lunas' : 'Dicicil';
                    
                    // Log in pemasukan (General Income)
                    $keterangan_kas = "Pembayaran Kejuaraan: " . $matchRec['nama_pertandingan'] . " - " . $matchRec['nama_atlet'] . " (" . ($status_pembayaran === 'Lunas' ? 'Lunas' : 'Cicilan') . ")";
                    $stmtInc = $db->prepare("INSERT INTO pemasukan (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                    $stmtInc->execute([date('Y-m-d'), $keterangan_kas, $amount_to_pay]);
                    $id_pemasukan = $db->lastInsertId();
                    
                    // Update match record
                    $stmtUpd = $db->prepare("UPDATE pertandingan SET status_pembayaran = ?, nominal_dibayar = ?, id_pemasukan = ? WHERE id = ?");
                    $stmtUpd->execute([$status_pembayaran, $new_dibayar, $id_pemasukan, $matchId]);
                    
                    setFlashMessage('success', 'Pembayaran cicilan sebesar ' . formatRupiah($amount_to_pay) . ' berhasil dicatat.');
                } else {
                    setFlashMessage('info', 'Tagihan sudah lunas.');
                }
            }
            
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            setFlashMessage('error', 'Gagal memproses pembayaran: ' . $e->getMessage());
        }
    }
    $redirectParams = [];
    if (isset($_POST['search'])) {
        $redirectParams['search'] = $_POST['search'];
    }
    if (isset($_POST['filter_kejuaraan_id'])) {
        $redirectParams['filter_kejuaraan_id'] = $_POST['filter_kejuaraan_id'];
    }
    $redirectQuery = !empty($redirectParams) ? '?' . http_build_query($redirectParams) : '';
    header("Location: kejuaraan.php" . $redirectQuery);
    exit;
}

// Handle Add Championship
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_championship') {
    $nama_kejuaraan = trim($_POST['nama_kejuaraan']);
    $tanggal = $_POST['tanggal'];
    $tanggal_selesai = !empty($_POST['tanggal_selesai']) ? $_POST['tanggal_selesai'] : $tanggal;
    $tingkat_kejuaraan = $_POST['tingkat_kejuaraan'] ?? 'Lainnya';
    $biaya = (float)$_POST['biaya'];
    $tempat = trim($_POST['tempat']);
    
    if (empty($nama_kejuaraan) || empty($tanggal)) {
        setFlashMessage('error', 'Nama kejuaraan dan tanggal pelaksanaan wajib diisi!');
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO kejuaraan (nama_kejuaraan, tanggal, tanggal_selesai, tingkat_kejuaraan, biaya, tempat) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nama_kejuaraan, $tanggal, $tanggal_selesai, $tingkat_kejuaraan, $biaya, $tempat]);
            setFlashMessage('success', 'Kejuaraan baru berhasil disimpan.');
        } catch (PDOException $e) {
            setFlashMessage('error', 'Gagal menyimpan kejuaraan: ' . $e->getMessage());
        }
    }
    redirectReferer('kejuaraan.php?tab=event');
    exit;
}

// Handle Edit Championship
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_championship') {
    $id = (int)$_POST['id_kejuaraan'];
    $nama_kejuaraan = trim($_POST['nama_kejuaraan']);
    $tanggal = $_POST['tanggal'];
    $tanggal_selesai = !empty($_POST['tanggal_selesai']) ? $_POST['tanggal_selesai'] : $tanggal;
    $tingkat_kejuaraan = $_POST['tingkat_kejuaraan'] ?? 'Lainnya';
    $biaya = (float)$_POST['biaya'];
    $tempat = trim($_POST['tempat']);
    
    if (empty($nama_kejuaraan) || empty($tanggal)) {
        setFlashMessage('error', 'Nama kejuaraan dan tanggal pelaksanaan wajib diisi!');
    } else {
        try {
            $stmt = $db->prepare("UPDATE kejuaraan SET nama_kejuaraan = ?, tanggal = ?, tanggal_selesai = ?, tingkat_kejuaraan = ?, biaya = ?, tempat = ? WHERE id = ?");
            $stmt->execute([$nama_kejuaraan, $tanggal, $tanggal_selesai, $tingkat_kejuaraan, $biaya, $tempat, $id]);
            
            // Sync updated name and date to pertandingan table
            $stmtSync = $db->prepare("UPDATE pertandingan SET nama_pertandingan = ?, tanggal = ? WHERE id_kejuaraan = ?");
            $stmtSync->execute([$nama_kejuaraan, $tanggal, $id]);
            
            setFlashMessage('success', 'Data kejuaraan berhasil diperbarui.');
        } catch (PDOException $e) {
            setFlashMessage('error', 'Gagal memperbarui kejuaraan: ' . $e->getMessage());
        }
    }
    redirectReferer('kejuaraan.php?tab=event');
    exit;
}

// Handle Delete Championship
if (isset($_GET['delete_championship'])) {
    $championshipId = (int)$_GET['delete_championship'];
    try {
        $db->beginTransaction();
        
        // Fetch matches to delete related cash log first
        $stmtFind = $db->prepare("SELECT id_pengeluaran, id_pemasukan FROM pertandingan WHERE id_kejuaraan = ?");
        $stmtFind->execute([$championshipId]);
        $matches = $stmtFind->fetchAll();
        
        foreach ($matches as $match) {
            if ($match['id_pengeluaran']) {
                $db->prepare("DELETE FROM pengeluaran WHERE id = ?")->execute([$match['id_pengeluaran']]);
            }
            if ($match['id_pemasukan']) {
                $db->prepare("DELETE FROM pemasukan WHERE id = ?")->execute([$match['id_pemasukan']]);
            }
        }
        
        // Delete matches
        $db->prepare("DELETE FROM pertandingan WHERE id_kejuaraan = ?")->execute([$championshipId]);
        
        // Delete championship
        $db->prepare("DELETE FROM kejuaraan WHERE id = ?")->execute([$championshipId]);
        
        $db->commit();
        setFlashMessage('success', 'Kejuaraan dan seluruh riwayat pendaftaran terikat berhasil dihapus.');
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setFlashMessage('error', 'Gagal menghapus kejuaraan: ' . $e->getMessage());
    }
    redirectReferer('kejuaraan.php?tab=event');
    exit;
}

// Handle Update Prestasi (batch per kejuaraan)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_prestasi') {
    $id_kejuaraan = (int)($_POST['id_kejuaraan'] ?? 0);
    $prestasiData = $_POST['prestasi'] ?? [];
    $kategoriData = $_POST['kategori'] ?? [];
    $kelasData = $_POST['kelas'] ?? [];
    $pesilatTerbaik = $_POST['pesilat_terbaik'] ?? [];

    if ($id_kejuaraan <= 0) {
        setFlashMessage('error', 'Pilih kejuaraan terlebih dahulu.');
    } else {
        try {
            $db->beginTransaction();
            foreach ($prestasiData as $matchId => $prestasi) {
                $matchId = (int)$matchId;
                $prestasi = trim($prestasi);
                $kategori = trim($kategoriData[$matchId] ?? 'Tanding');
                $kelas = trim($kelasData[$matchId] ?? '');
                $ptb = isset($pesilatTerbaik[$matchId]) ? 1 : 0;
                if ($prestasi === '') continue;
                $stmtUpd = $db->prepare("UPDATE pertandingan SET prestasi = ?, kategori = ?, kelas = ?, pesilat_terbaik = ? WHERE id = ? AND id_kejuaraan = ?");
                $stmtUpd->execute([$prestasi, $kategori, $kelas, $ptb, $matchId, $id_kejuaraan]);
            }
            $db->commit();
            setFlashMessage('success', 'Prestasi kejuaraan berhasil diperbarui.');
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            setFlashMessage('error', 'Gagal menyimpan prestasi: ' . $e->getMessage());
        }
    }
    header('Location: kejuaraan.php?tab=prestasi&filter_kejuaraan_id=' . $id_kejuaraan);
    exit;
}

// Active Tab: event | keuangan | prestasi
$activeTab = $_GET['tab'] ?? 'event';
if ($activeTab === 'pembayaran') $activeTab = 'keuangan';
if ($activeTab === 'kejuaraan') $activeTab = 'event';

// Search and filter inputs for payments list
$search = $_GET['search'] ?? '';
$filterKejuaraanId = $_GET['filter_kejuaraan_id'] ?? '';

// Fetch all championships for the dropdown filter
$championshipFilterList = $db->query("SELECT DISTINCT id, nama_kejuaraan FROM kejuaraan ORDER BY tanggal DESC")->fetchAll();

// 1. Get total match registrations count
$sqlCount = "SELECT COUNT(*) 
             FROM pertandingan p
             JOIN atlet a ON p.id_atlet = a.id
             JOIN cabang c ON a.id_cabang = c.id
             WHERE p.biaya_pendaftaran > 0";
$paramsCount = [];

if (!empty($search)) {
    $sqlCount .= " AND (a.nama_atlet LIKE ? OR p.nama_pertandingan LIKE ?)";
    $paramsCount[] = '%' . $search . '%';
    $paramsCount[] = '%' . $search . '%';
}

if (!empty($filterKejuaraanId)) {
    $sqlCount .= " AND p.id_kejuaraan = ?";
    $paramsCount[] = (int)$filterKejuaraanId;
}

$stmtCount = $db->prepare($sqlCount);
$stmtCount->execute($paramsCount);
$totalRegistrations = $stmtCount->fetchColumn();

// 2. Pagination variables
$limit = 10;
$totalPages = ceil($totalRegistrations / $limit);
if ($totalPages < 1) $totalPages = 1;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

// 3. Fetch matching page
$sql = "SELECT p.*, a.nama_atlet, c.nama_cabang 
        FROM pertandingan p
        JOIN atlet a ON p.id_atlet = a.id
        JOIN cabang c ON a.id_cabang = c.id
        WHERE p.biaya_pendaftaran > 0";
$params = [];

if (!empty($search)) {
    $sql .= " AND (a.nama_atlet LIKE ? OR p.nama_pertandingan LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if (!empty($filterKejuaraanId)) {
    $sql .= " AND p.id_kejuaraan = ?";
    $params[] = (int)$filterKejuaraanId;
}

$sql .= " ORDER BY p.tanggal DESC, a.nama_atlet ASC LIMIT ? OFFSET ?";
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
$registrations = $stmt->fetchAll();

// Fetch all championships
$championships = $db->query("SELECT k.*, (SELECT COUNT(*) FROM pertandingan WHERE id_kejuaraan = k.id) as total_peserta FROM kejuaraan k ORDER BY k.tanggal DESC")->fetchAll();

// Fetch athlete results per championship (for expandable detail)
$atletPerKejuaraan = [];
$stmtAtletKejuaraan = $db->query("SELECT p.id_kejuaraan, p.prestasi, p.kategori, p.kelas, a.nama_atlet, a.foto 
    FROM pertandingan p 
    JOIN atlet a ON p.id_atlet = a.id 
    WHERE p.id_kejuaraan IS NOT NULL 
    ORDER BY FIELD(p.prestasi, 'Juara 1','Juara 2','Juara 3'), a.nama_atlet ASC");
foreach ($stmtAtletKejuaraan->fetchAll() as $ak) {
    $atletPerKejuaraan[$ak['id_kejuaraan']][] = $ak;
}

// Calculate Global Summary Stats
$sqlStats = "SELECT p.tipe_pembayaran, p.nominal_dibayar, p.biaya_pendaftaran 
             FROM pertandingan p
             JOIN atlet a ON p.id_atlet = a.id
             WHERE p.biaya_pendaftaran > 0";
$paramsStats = [];
if (!empty($search)) {
    $sqlStats .= " AND (a.nama_atlet LIKE ? OR p.nama_pertandingan LIKE ?)";
    $paramsStats[] = '%' . $search . '%';
    $paramsStats[] = '%' . $search . '%';
}
if (!empty($filterKejuaraanId)) {
    $sqlStats .= " AND p.id_kejuaraan = ?";
    $paramsStats[] = (int)$filterKejuaraanId;
}
$stmtStats = $db->prepare($sqlStats);
$stmtStats->execute($paramsStats);
$allStats = $stmtStats->fetchAll();

$totalUnpaid = 0;
$totalPaid = 0;
foreach ($allStats as $reg) {
    if ($reg['tipe_pembayaran'] === 'Atlet Mandiri') {
        $totalPaid += $reg['nominal_dibayar'];
        $totalUnpaid += ($reg['biaya_pendaftaran'] - $reg['nominal_dibayar']);
    }
}

// Data prestasi per kejuaraan (tab prestasi)
$prestasiKejuaraanId = !empty($filterKejuaraanId) ? (int)$filterKejuaraanId : 0;
$prestasiList = [];
if ($prestasiKejuaraanId > 0) {
    $stmtPrestasi = $db->prepare("SELECT p.*, a.nama_atlet FROM pertandingan p JOIN atlet a ON p.id_atlet = a.id WHERE p.id_kejuaraan = ? ORDER BY FIELD(p.prestasi, 'Juara 1','Juara 2','Juara 3'), a.nama_atlet ASC");
    $stmtPrestasi->execute([$prestasiKejuaraanId]);
    $prestasiList = $stmtPrestasi->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title Section -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Manajemen Kejuaraan</h2>
    <p class="text-sm text-dark-muted">Kelola nama event, keuangan pendaftaran, dan input prestasi atlet dalam satu menu.</p>
</div>

<!-- Stats Block -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-exclamation-triangle"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Tunggakan Pendaftaran (Atlet)</p>
            <h3 class="text-lg font-black text-rose-400 mt-0.5"><?= formatRupiah($totalUnpaid) ?></h3>
            <span class="text-[9px] text-dark-muted">Sisa Cicilan/Belum Bayar</span>
        </div>
    </div>
    
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-circle-check"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Kas Masuk Kejuaraan (Atlet)</p>
            <h3 class="text-lg font-black text-emerald-400 mt-0.5"><?= formatRupiah($totalPaid) ?></h3>
            <span class="text-[9px] text-dark-muted">Total Dana Diterima</span>
        </div>
    </div>

    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-trophy"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Event Kejuaraan</p>
            <h3 class="text-lg font-black text-dark-text mt-0.5"><?= count($championships) ?></h3>
            <span class="text-[9px] text-dark-muted">Tercatat di Sistem</span>
        </div>
    </div>
</div>

<!-- Tabs Navigation -->
<div class="flex flex-wrap border-b border-dark-border/60 mb-6">
    <button type="button" onclick="switchTab('event')" id="btn-tab-event" class="py-3 px-6 border-b-2 font-bold text-xs transition-all flex items-center gap-2 <?= $activeTab === 'event' ? 'border-brand-500 text-brand-500' : 'border-transparent text-dark-muted hover:text-brand-500' ?>">
        <i class="fa-solid fa-trophy"></i>
        <span>Nama Kejuaraan</span>
    </button>
    <button type="button" onclick="switchTab('keuangan')" id="btn-tab-keuangan" class="py-3 px-6 border-b-2 font-bold text-xs transition-all flex items-center gap-2 <?= $activeTab === 'keuangan' ? 'border-brand-500 text-brand-500' : 'border-transparent text-dark-muted hover:text-brand-500' ?>">
        <i class="fa-solid fa-receipt"></i>
        <span>Keuangan Kejuaraan</span>
    </button>
    <button type="button" onclick="switchTab('prestasi')" id="btn-tab-prestasi" class="py-3 px-6 border-b-2 font-bold text-xs transition-all flex items-center gap-2 <?= $activeTab === 'prestasi' ? 'border-brand-500 text-brand-500' : 'border-transparent text-dark-muted hover:text-brand-500' ?>">
        <i class="fa-solid fa-medal"></i>
        <span>Prestasi Kejuaraan</span>
    </button>
</div>

<!-- Tab: Keuangan Kejuaraan -->
<div id="content-keuangan" class="space-y-6 <?= $activeTab === 'keuangan' ? '' : 'hidden' ?>">
    <!-- Filter Box -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
        <form action="kejuaraan.php" method="GET" class="flex flex-col sm:flex-row gap-4">
            <input type="hidden" name="tab" value="keuangan">
            <div class="flex-1">
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Cari Nama Atlet atau Kejuaraan</label>
                <div class="relative">
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Contoh: Budi, Walikota Cup..." class="w-full bg-dark-base border border-dark-border rounded-xl pl-10 pr-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs"></i>
                </div>
            </div>
            
            <div class="w-full sm:w-64">
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Pilih Kejuaraan</label>
                <select name="filter_kejuaraan_id" onchange="this.form.submit()" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all font-semibold">
                    <option value="">Semua Kejuaraan</option>
                    <?php foreach ($championshipFilterList as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string)$filterKejuaraanId === (string)$c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nama_kejuaraan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-5 py-3 rounded-xl transition-all shadow-md shadow-brand-500/10 h-[38px] flex items-center justify-center">Filter</button>
                <?php if (!empty($search) || !empty($filterKejuaraanId)): ?>
                    <a href="kejuaraan.php?tab=keuangan" class="bg-dark-border text-dark-text text-xs font-semibold px-4 py-3 rounded-xl hover:bg-dark-border/80 transition-all h-[38px] flex items-center justify-center">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Table View -->
    <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border bg-dark-base/55 text-xs">
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Nama Atlet</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Cabang</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Kejuaraan</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-right">Biaya & Terbayar</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Ditanggung</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center">Status</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/60 text-xs">
                    <?php if (empty($registrations)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-dark-muted">Tidak ada pendaftaran kejuaraan berbayar yang ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($registrations as $row): ?>
                            <tr class="hover:bg-dark-border/20 transition-colors duration-150">
                                <td class="px-6 py-4 whitespace-nowrap font-semibold text-dark-text">
                                    <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-bold text-dark-text">
                                    <?= htmlspecialchars($row['nama_atlet']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-dark-muted">
                                    <?= htmlspecialchars($row['nama_cabang']) ?>
                                </td>
                                <td class="px-6 py-4 font-medium text-dark-text">
                                    <div><?= htmlspecialchars($row['nama_pertandingan']) ?></div>
                                    <div class="text-[10px] text-dark-muted mt-0.5"><?= htmlspecialchars($row['kategori']) ?> - <?= htmlspecialchars($row['kelas']) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right font-medium">
                                    <div class="font-bold text-dark-text"><?= formatRupiah($row['biaya_pendaftaran']) ?></div>
                                    <div class="text-[10px] text-dark-muted mt-0.5">Terbayar: <b class="text-emerald-400"><?= formatRupiah($row['nominal_dibayar']) ?></b></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-semibold text-dark-text">
                                    <?= htmlspecialchars($row['tipe_pembayaran']) ?>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <?php if ($row['status_pembayaran'] === 'Lunas'): ?>
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">Lunas</span>
                                    <?php elseif ($row['status_pembayaran'] === 'Dicicil'): ?>
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">Dicicil</span>
                                    <?php else: ?>
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20">Belum Bayar</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <?php if ($row['status_pembayaran'] !== 'Lunas' && $row['tipe_pembayaran'] === 'Atlet Mandiri'): 
                                            $remaining = $row['biaya_pendaftaran'] - $row['nominal_dibayar'];
                                        ?>
                                            <form action="kejuaraan.php" method="POST" class="flex items-center gap-1">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                                <input type="hidden" name="action" value="pay_installment">
                                                <input type="hidden" name="pay_match_id" value="<?= $row['id'] ?>">
                                                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                                                 <input type="hidden" name="filter_kejuaraan_id" value="<?= htmlspecialchars($filterKejuaraanId) ?>">
                                                <input type="number" name="amount_to_pay" max="<?= $remaining ?>" value="<?= $remaining ?>" class="w-16 bg-dark-base border border-dark-border rounded px-1.5 py-1 text-[10px] text-dark-text focus:outline-none focus:border-brand-500 transition-all font-bold text-right" required>
                                                <button type="submit" class="bg-emerald-500 hover:bg-emerald-600 text-white px-2 py-1 rounded text-[10px] font-bold transition-all shadow-md active:scale-[0.98]">
                                                    Bayar
                                                </button>
                                            </form>
                                            <a href="kejuaraan.php?pay_match=<?= $row['id'] ?>&search=<?= urlencode($search) ?>&filter_kejuaraan_id=<?= urlencode($filterKejuaraanId) ?>" class="text-[10px] text-brand-500 hover:underline font-bold px-1" title="Set Lunas Langsung">
                                                Lunas
                                            </a>
                                        <?php endif; ?>
                                        <a href="atlet_riwayat.php?id=<?= $row['id_atlet'] ?>" class="w-8 h-8 rounded-lg bg-dark-border border border-dark-border text-dark-text hover:bg-dark-border/80 flex items-center justify-center transition-all" title="Detail Atlet">
                                            <i class="fa-solid fa-user text-xs"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <?php if ($totalPages > 1): ?>
            <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-4 bg-dark-base/40 border-t border-dark-border/40 p-4">
                <span class="text-xs text-dark-muted font-semibold">
                    Halaman <strong class="text-dark-text"><?= $page ?></strong> dari <strong class="text-dark-text"><?= $totalPages ?></strong> (Total <strong class="text-dark-text"><?= $totalRegistrations ?></strong> pendaftaran)
                </span>
                <div class="flex items-center gap-1.5">
                    <?php 
                    if (!function_exists('getPageUrl')) {
                        function getPageUrl($p) {
                            $query = $_GET;
                            $query['page'] = $p;
                            return 'kejuaraan.php?' . http_build_query($query);
                        }
                    }
                    ?>
                    <!-- Prev Button -->
                    <?php if ($page > 1): ?>
                        <a href="<?= getPageUrl($page - 1) ?>" class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-left"></i></a>
                    <?php else: ?>
                        <span class="w-8 h-8 rounded-lg bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-left"></i></span>
                    <?php endif; ?>

                    <!-- Pages -->
                    <?php for ($p = 1; $p <= $totalPages; $p++): 
                        $activeClass = ($p === $page) ? 'bg-brand-500 border-brand-500 text-white' : 'bg-dark-base border-dark-border text-dark-muted hover:text-brand-500';
                    ?>
                        <a href="<?= getPageUrl($p) ?>" class="w-8 h-8 rounded-lg border flex items-center justify-center transition-all font-bold text-xs <?= $activeClass ?>"><?= $p ?></a>
                    <?php endfor; ?>

                    <!-- Next Button -->
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= getPageUrl($page + 1) ?>" class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-right"></i></a>
                    <?php else: ?>
                        <span class="w-8 h-8 rounded-lg bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Tab: Nama Kejuaraan / Event -->
<div id="content-event" class="w-full space-y-6 <?= $activeTab === 'event' ? '' : 'hidden' ?>">
    <!-- Championships List -->
    <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
        <div class="px-6 py-4 border-b border-dark-border bg-dark-base/35 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-dark-text uppercase tracking-wider">Daftar Kejuaraan Aktif</span>
                <span class="bg-brand-500/10 border border-brand-500/20 text-brand-400 text-[10px] font-bold px-2 py-0.5 rounded-full"><?= count($championships) ?> Event</span>
            </div>
            <button type="button" onclick="openChampionshipModal()" class="bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white font-bold text-xs px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 active:scale-[0.98] shadow-lg shadow-brand-500/10">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>Tambah Kejuaraan</span>
            </button>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border bg-dark-base/55 text-xs">
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Nama Event</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Lokasi</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-right">Biaya / Atlet</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center">Jumlah Atlet</th>
                        <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/60 text-xs">
                    <?php if (empty($championships)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-dark-muted">Belum ada event kejuaraan yang ditambahkan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($championships as $row): 
                            $atletList = $atletPerKejuaraan[$row['id']] ?? [];
                            $juaraList = array_filter($atletList, fn($a) => str_starts_with($a['prestasi'], 'Juara'));
                            $nonJuaraList = array_filter($atletList, fn($a) => !str_starts_with($a['prestasi'], 'Juara'));
                        ?>
                            <tr class="hover:bg-dark-border/20 transition-colors duration-150 cursor-pointer" onclick="document.getElementById('detail-kejuaraan-<?= $row['id'] ?>').classList.toggle('hidden')">
                                <td class="px-6 py-4 whitespace-nowrap font-semibold text-dark-text">
                                    <?php 
                                    if (!empty($row['tanggal_selesai']) && $row['tanggal_selesai'] !== $row['tanggal']) {
                                        echo date('d/m/Y', strtotime($row['tanggal'])) . ' - ' . date('d/m/Y', strtotime($row['tanggal_selesai']));
                                    } else {
                                        echo date('d/m/Y', strtotime($row['tanggal']));
                                    }
                                    ?>
                                </td>
                                <td class="px-6 py-4 font-bold text-dark-text">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <i class="fa-solid fa-chevron-right text-[8px] text-dark-muted transition-transform detail-arrow-<?= $row['id'] ?>"></i>
                                        <span><?= htmlspecialchars($row['nama_kejuaraan']) ?></span>
                                        <?php if (!empty($row['tingkat_kejuaraan'])): ?>
                                            <span class="inline-flex px-1.5 py-0.5 rounded text-[8px] font-black uppercase tracking-wider bg-indigo-500/10 text-indigo-400 border border-indigo-500/20">
                                                <?= htmlspecialchars($row['tingkat_kejuaraan']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-dark-muted">
                                    <?= htmlspecialchars($row['tempat'] ?: '-') ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-emerald-400">
                                    <?= formatRupiah($row['biaya']) ?>
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-brand-500/10 text-brand-400 border border-brand-500/20">
                                        <?= $row['total_peserta'] ?> Atlet
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap" onclick="event.stopPropagation()">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="daftar_peserta_kejuaraan.php?id=<?= $row['id'] ?>" class="bg-brand-500/10 border border-brand-500/20 text-brand-400 hover:bg-brand-500 hover:text-white px-3 py-1.5 rounded-lg text-[10px] font-extrabold transition-all flex items-center gap-1 active:scale-[0.98]">
                                            <i class="fa-solid fa-user-check"></i> Ceklis Atlet
                                        </a>
                                        <button type="button" onclick="openEditChampionshipModal(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['nama_kejuaraan'])) ?>', '<?= addslashes(htmlspecialchars($row['tingkat_kejuaraan'])) ?>', '<?= $row['tanggal'] ?>', '<?= $row['tanggal_selesai'] ?>', '<?= $row['biaya'] ?>', '<?= addslashes(htmlspecialchars($row['tempat'])) ?>')" class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-400 hover:bg-amber-500 hover:text-white flex items-center justify-center transition-all" title="Edit Event">
                                            <i class="fa-solid fa-pen text-xs"></i>
                                        </button>
                                        <a href="#" onclick="return showCustomConfirm('Menghapus kejuaraan ini juga akan menghapus seluruh data pendaftaran & transaksi keuangan atlet yang terikat. Lanjutkan?', 'kejuaraan.php?delete_championship=<?= $row['id'] ?>')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus Event">
                                            <i class="fa-solid fa-trash text-xs"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <!-- Expandable Detail Row -->
                            <tr id="detail-kejuaraan-<?= $row['id'] ?>" class="hidden">
                                <td colspan="6" class="px-6 py-4 bg-dark-base/30 border-b border-dark-border/40">
                                    <?php if (empty($atletList)): ?>
                                        <p class="text-xs text-dark-muted text-center py-2">Belum ada atlet terdaftar di kejuaraan ini.</p>
                                    <?php else: ?>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <!-- Juara -->
                                            <div>
                                                <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider flex items-center gap-1 mb-2">
                                                    <i class="fa-solid fa-medal"></i> Peraih Prestasi (<?= count($juaraList) ?>)
                                                </span>
                                                <?php if (empty($juaraList)): ?>
                                                    <p class="text-[11px] text-dark-muted italic">Belum ada data juara.</p>
                                                <?php else: ?>
                                                    <div class="space-y-1.5">
                                                        <?php foreach ($juaraList as $aj): ?>
                                                        <div class="flex items-center gap-2 p-2 rounded-lg bg-amber-500/5 border border-amber-500/10">
                                                            <div class="w-6 h-6 rounded-full bg-amber-500/20 text-amber-400 flex items-center justify-center text-[9px] font-bold shrink-0">
                                                                <i class="fa-solid fa-trophy"></i>
                                                            </div>
                                                            <div class="min-w-0">
                                                                <span class="text-[11px] font-bold text-dark-text block truncate"><?= htmlspecialchars($aj['nama_atlet']) ?></span>
                                                                <span class="text-[9px] text-amber-400 font-semibold"><?= htmlspecialchars($aj['prestasi']) ?> — <?= htmlspecialchars($aj['kategori']) ?> / <?= htmlspecialchars($aj['kelas']) ?></span>
                                                            </div>
                                                        </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <!-- Non-Juara / Gugur -->
                                            <div>
                                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1 mb-2">
                                                    <i class="fa-solid fa-user"></i> Peserta Lainnya (<?= count($nonJuaraList) ?>)
                                                </span>
                                                <?php if (empty($nonJuaraList)): ?>
                                                    <p class="text-[11px] text-dark-muted italic">Semua atlet meraih juara!</p>
                                                <?php else: ?>
                                                    <div class="space-y-1.5">
                                                        <?php foreach ($nonJuaraList as $aj): ?>
                                                        <div class="flex items-center gap-2 p-2 rounded-lg bg-dark-border/20 border border-dark-border/30">
                                                            <div class="w-6 h-6 rounded-full bg-dark-border/40 text-dark-muted flex items-center justify-center text-[9px] font-bold shrink-0">
                                                                <i class="fa-solid fa-user"></i>
                                                            </div>
                                                            <div class="min-w-0">
                                                                <span class="text-[11px] font-bold text-dark-text block truncate"><?= htmlspecialchars($aj['nama_atlet']) ?></span>
                                                                <span class="text-[9px] text-dark-muted font-semibold"><?= htmlspecialchars($aj['prestasi']) ?> — <?= htmlspecialchars($aj['kategori']) ?> / <?= htmlspecialchars($aj['kelas']) ?></span>
                                                            </div>
                                                        </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab: Prestasi Kejuaraan -->
<div id="content-prestasi" class="space-y-6 <?= $activeTab === 'prestasi' ? '' : 'hidden' ?>">
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
        <form action="kejuaraan.php" method="GET" class="flex flex-col sm:flex-row gap-4 items-end">
            <input type="hidden" name="tab" value="prestasi">
            <div class="flex-1 w-full">
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Pilih Kejuaraan</label>
                <select name="filter_kejuaraan_id" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all font-semibold" required>
                    <option value="">-- Pilih Kejuaraan --</option>
                    <?php foreach ($championships as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $prestasiKejuaraanId === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nama_kejuaraan']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all">Tampilkan Peserta</button>
            <?php if ($prestasiKejuaraanId > 0): ?>
            <a href="daftar_peserta_kejuaraan.php?id=<?= $prestasiKejuaraanId ?>" class="bg-dark-border text-dark-text text-xs font-semibold px-4 py-2.5 rounded-xl hover:bg-dark-border/80 transition-all">Daftar Peserta</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($prestasiKejuaraanId <= 0): ?>
        <div class="bg-dark-card border border-dark-border rounded-2xl p-10 text-center text-sm text-dark-muted">
            <i class="fa-solid fa-medal text-3xl text-dark-border mb-3"></i>
            <p>Pilih kejuaraan untuk menginput prestasi atlet.</p>
        </div>
    <?php elseif (empty($prestasiList)): ?>
        <div class="bg-dark-card border border-dark-border rounded-2xl p-10 text-center text-sm text-dark-muted">
            <p>Belum ada peserta terdaftar. Gunakan tombol <strong>Daftar Peserta</strong> di tab Nama Kejuaraan.</p>
        </div>
    <?php else: ?>
        <form action="kejuaraan.php" method="POST" class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="update_prestasi">
            <input type="hidden" name="id_kejuaraan" value="<?= $prestasiKejuaraanId ?>">
            <div class="px-6 py-4 border-b border-dark-border bg-dark-base/35 flex items-center justify-between">
                <span class="text-xs font-bold text-dark-text uppercase tracking-wider">Input Prestasi Peserta</span>
                <button type="submit" class="bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-xs px-4 py-2 rounded-xl transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan Prestasi
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-dark-border bg-dark-base/55">
                            <th class="px-4 py-3 font-bold text-dark-muted uppercase">Atlet</th>
                            <th class="px-4 py-3 font-bold text-dark-muted uppercase">Kategori</th>
                            <th class="px-4 py-3 font-bold text-dark-muted uppercase">Kelas</th>
                            <th class="px-4 py-3 font-bold text-dark-muted uppercase">Prestasi</th>
                            <th class="px-4 py-3 font-bold text-dark-muted uppercase text-center">Pesilat Terbaik</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-border/60">
                        <?php foreach ($prestasiList as $pl): ?>
                        <tr class="hover:bg-dark-border/20">
                            <td class="px-4 py-3 font-bold text-dark-text"><?= htmlspecialchars($pl['nama_atlet']) ?></td>
                            <td class="px-4 py-3">
                                <select name="kategori[<?= $pl['id'] ?>]" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1.5 text-dark-text">
                                    <option value="Tanding" <?= $pl['kategori'] === 'Tanding' ? 'selected' : '' ?>>Tanding</option>
                                    <option value="Seni" <?= $pl['kategori'] === 'Seni' ? 'selected' : '' ?>>Seni</option>
                                </select>
                            </td>
                            <td class="px-4 py-3">
                                <input type="text" name="kelas[<?= $pl['id'] ?>]" value="<?= htmlspecialchars($pl['kelas']) ?>" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1.5 text-dark-text">
                            </td>
                            <td class="px-4 py-3">
                                <select name="prestasi[<?= $pl['id'] ?>]" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1.5 text-dark-text font-semibold">
                                    <?php foreach (['Juara 1','Juara 2','Juara 3','Gugur Penyisihan','Gugur Perempat Final','Gugur Semifinal','Peserta (Gugur)','Partisipasi'] as $opt): ?>
                                    <option value="<?= $opt ?>" <?= $pl['prestasi'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" name="pesilat_terbaik[<?= $pl['id'] ?>]" value="1" <?= !empty($pl['pesilat_terbaik']) ? 'checked' : '' ?> class="w-4 h-4 rounded text-brand-500">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- Modal Championship Form -->
<div id="championship-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-dark-card border border-dark-border rounded-2xl max-w-md w-full p-6 shadow-2xl relative animate-fade-in">
        <button type="button" onclick="closeChampionshipModal()" class="absolute top-4 right-4 text-dark-muted hover:text-brand-500 text-base transition-colors" title="Tutup">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h3 class="text-base font-bold text-dark-text mb-6 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-trophy text-brand-500"></i>
            <span>Tambah Kejuaraan Baru</span>
        </h3>

        <form action="kejuaraan.php" method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="add_championship">
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Kejuaraan / Event *</label>
                <input type="text" name="nama_kejuaraan" placeholder="Contoh: Kejurnas Pencak Silat Bekasi Cup I 2026" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65" required>
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tingkat Kejuaraan *</label>
                <select name="tingkat_kejuaraan" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <option value="Kecamatan">Kecamatan</option>    
                    <option value="Kota/Kabupaten">Kota / Kabupaten</option>
                    <option value="Provinsi">Provinsi</option>
                    <option value="Nasional">Nasional</option>
                    <option value="Internasional">Internasional</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tanggal Mulai *</label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Biaya Pendaftaran / Atlet (Rp)</label>
                <input type="number" name="biaya" placeholder="Contoh: 150000" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Lokasi / Tempat Kejuaraan</label>
                <input type="text" name="tempat" placeholder="Contoh: GOR Hall Basket Patriot" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-dark-border/50">
                <button type="button" onclick="closeChampionshipModal()" class="bg-dark-border text-dark-text text-xs font-semibold px-4 py-2.5 rounded-xl hover:bg-dark-border/80 transition-all">
                    Batal
                </button>
                <button type="submit" class="bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-xs px-5 py-2.5 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/10 active:scale-[0.98] transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Event</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Championship -->
<div id="edit-championship-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-dark-card border border-dark-border rounded-2xl max-w-md w-full p-6 shadow-2xl relative animate-fade-in">
        <button type="button" onclick="closeEditChampionshipModal()" class="absolute top-4 right-4 text-dark-muted hover:text-brand-500 text-base transition-colors" title="Tutup">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h3 class="text-base font-bold text-dark-text mb-6 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-pen text-brand-500"></i>
            <span>Edit Kejuaraan</span>
        </h3>

        <form action="kejuaraan.php" method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="edit_championship">
            <input type="hidden" name="id_kejuaraan" id="edit_id_kejuaraan">
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Kejuaraan / Event *</label>
                <input type="text" name="nama_kejuaraan" id="edit_nama_kejuaraan" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tingkat Kejuaraan *</label>
                <select name="tingkat_kejuaraan" id="edit_tingkat_kejuaraan" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <option value="Kecamatan">Kecamatan</option>    
                    <option value="Kota/Kabupaten">Kota / Kabupaten</option>
                    <option value="Provinsi">Provinsi</option>
                    <option value="Nasional">Nasional</option>
                    <option value="Internasional">Internasional</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tanggal Mulai *</label>
                    <input type="date" name="tanggal" id="edit_tanggal" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" id="edit_tanggal_selesai" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                </div>
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Biaya Pendaftaran / Atlet (Rp)</label>
                <input type="number" name="biaya" id="edit_biaya" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
            </div>
            
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Lokasi / Tempat Kejuaraan</label>
                <input type="text" name="tempat" id="edit_tempat" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
            </div>

            <div class="flex justify-end gap-2 pt-4 border-t border-dark-border/50">
                <button type="button" onclick="closeEditChampionshipModal()" class="bg-dark-border text-dark-text text-xs font-semibold px-4 py-2.5 rounded-xl hover:bg-dark-border/80 transition-all">
                    Batal
                </button>
                <button type="submit" class="bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-xs px-5 py-2.5 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/10 active:scale-[0.98] transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function switchTab(tabName) {
        const tabs = ['event', 'keuangan', 'prestasi'];
        tabs.forEach(t => {
            const content = document.getElementById('content-' + t);
            const btn = document.getElementById('btn-tab-' + t);
            if (content) content.classList.toggle('hidden', t !== tabName);
            if (btn) {
                if (t === tabName) {
                    btn.classList.add('border-brand-500', 'text-brand-500');
                    btn.classList.remove('border-transparent', 'text-dark-muted');
                } else {
                    btn.classList.remove('border-brand-500', 'text-brand-500');
                    btn.classList.add('border-transparent', 'text-dark-muted');
                }
            }
        });
        const url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url);
    }

    function openChampionshipModal() {
        document.getElementById('championship-modal').classList.remove('hidden');
    }

    function closeChampionshipModal() {
        document.getElementById('championship-modal').classList.add('hidden');
    }

    function openEditChampionshipModal(id, nama, tingkat, tanggal, tanggal_selesai, biaya, tempat) {
        document.getElementById('edit_id_kejuaraan').value = id;
        document.getElementById('edit_nama_kejuaraan').value = nama;
        document.getElementById('edit_tingkat_kejuaraan').value = tingkat;
        document.getElementById('edit_tanggal').value = tanggal;
        document.getElementById('edit_tanggal_selesai').value = tanggal_selesai;
        document.getElementById('edit_biaya').value = biaya;
        document.getElementById('edit_tempat').value = tempat;
        document.getElementById('edit-championship-modal').classList.remove('hidden');
    }

    function closeEditChampionshipModal() {
        document.getElementById('edit-championship-modal').classList.add('hidden');
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
