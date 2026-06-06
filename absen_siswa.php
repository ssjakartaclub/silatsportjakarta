<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Handle Batch Insert Absen Siswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'batch_absen') {
        $tanggal = $_POST['tanggal'];
        $attendance = $_POST['attendance'] ?? []; // Array of [atlet_id => status_kehadiran ('Hadir')]
        $payment_status = $_POST['payment_status'] ?? []; // Array of [atlet_id => 'Lunas'/'Belum Bayar']
        $all_athlete_ids = $_POST['all_athlete_ids'] ?? [];

        if (empty($tanggal) || empty($all_athlete_ids)) {
            setFlashMessage('error', 'Tanggal dan Atlet tidak boleh kosong!');
        } else {
            // Get fallback session if athlete session is not set
            $fallbackSess = $db->query("SELECT id, biaya FROM sesi_latihan ORDER BY durasi_menit ASC LIMIT 1")->fetch();
            $fallbackSessId = $fallbackSess ? (int)$fallbackSess['id'] : null;
            $fallbackBiaya = $fallbackSess ? $fallbackSess['biaya'] : 0;

            // Fetch session info for all active club athletes
            $stmtInfo = $db->query("SELECT DISTINCT a.id, a.id_sesi_latihan, sl.biaya, ac.id_cabang FROM atlet a JOIN atlet_cabang ac ON a.id = ac.id_atlet JOIN cabang c ON ac.id_cabang = c.id LEFT JOIN sesi_latihan sl ON a.id_sesi_latihan = sl.id WHERE a.status = 'Aktif' AND c.tipe = 'Klub'");
            $athleteSessions = [];
            while ($row = $stmtInfo->fetch()) {
                $athleteSessions[$row['id']] = [
                    'id_sesi' => $row['id_sesi_latihan'] ? (int)$row['id_sesi_latihan'] : $fallbackSessId,
                    'biaya' => $row['id_sesi_latihan'] ? $row['biaya'] : $fallbackBiaya,
                    'id_cabang' => (int)$row['id_cabang']
                ];
            }

            try {
                $db->beginTransaction();
                
                $stmtInsert = $db->prepare("INSERT INTO absen_siswa (id_atlet, tanggal, id_sesi, status_kehadiran, status_bayar, nominal_bayar, tanggal_bayar, id_cabang) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                $successCount = 0;
                $skippedCount = 0;

                foreach ($all_athlete_ids as $atletId) {
                    $atletId = (int)$atletId;
                    
                    // Determine status: Hadir if checked, otherwise Alpa
                    $status = isset($attendance[$atletId]) ? 'Hadir' : 'Alpa';
                    
                    // Resolve session and cost for this athlete
                    $aSess = $athleteSessions[$atletId] ?? [
                        'id_sesi' => $fallbackSessId,
                        'biaya' => $fallbackBiaya,
                        'id_cabang' => null
                    ];
                    $atletSesiId = $aSess['id_sesi'];
                    $biaya = $aSess['biaya'];
                    $atletCabangId = $aSess['id_cabang'];

                    if (empty($atletSesiId) || empty($atletCabangId)) {
                        continue; // skip if no sessions exist in DB at all or no club branch relation
                    }

                    // Check if already checked-in for this date and branch
                    $stmtCheck = $db->prepare("SELECT COUNT(*) FROM absen_siswa WHERE id_atlet = ? AND tanggal = ? AND id_cabang = ?");
                    $stmtCheck->execute([$atletId, $tanggal, $atletCabangId]);
                    
                    if ($stmtCheck->fetchColumn() > 0) {
                        $skippedCount++;
                        continue;
                    }

                    $statusBayar = $payment_status[$atletId] ?? 'Belum Bayar';
                    
                    // If not present (Alpa), nominal cost is 0 and status is paid (Lunas)
                    $nominal = ($status === 'Hadir') ? $biaya : 0;
                    $statusBayarFinal = ($status === 'Hadir') ? $statusBayar : 'Lunas';
                    $tanggalBayar = ($statusBayarFinal === 'Lunas') ? date('Y-m-d H:i:s') : null;

                    $stmtInsert->execute([
                        $atletId,
                        $tanggal,
                        $atletSesiId,
                        $status,
                        $statusBayarFinal,
                        $nominal,
                        $tanggalBayar,
                        $atletCabangId
                    ]);
                    $successCount++;
                }

                // Log training materials for all active branches of present athletes
                $materi = trim($_POST['materi'] ?? '');
                if (!empty($materi)) {
                    $presentAthleteIds = [];
                    foreach ($all_athlete_ids as $atletId) {
                        $atletId = (int)$atletId;
                        if (isset($attendance[$atletId])) {
                            $presentAthleteIds[] = $atletId;
                        }
                    }
                    if (!empty($presentAthleteIds)) {
                        $placeholders = implode(',', array_fill(0, count($presentAthleteIds), '?'));
                        $stmtBranches = $db->prepare("
                            SELECT DISTINCT id_cabang FROM (
                                SELECT id_cabang FROM atlet_cabang WHERE id_atlet IN ($placeholders)
                                UNION
                                SELECT id_cabang FROM atlet WHERE id IN ($placeholders)
                            ) as tmp
                        ");
                        $stmtBranches->execute(array_merge($presentAthleteIds, $presentAthleteIds));
                        $branches = $stmtBranches->fetchAll(PDO::FETCH_COLUMN);

                        $stmtMateri = $db->prepare("INSERT INTO materi_latihan (tanggal, materi, id_cabang) VALUES (?, ?, ?)");
                        $stmtUpdateMat = $db->prepare("UPDATE materi_latihan SET materi = ? WHERE tanggal = ? AND id_cabang = ?");
                        foreach ($branches as $branchId) {
                            if (empty($branchId)) continue;
                            $stmtCheckMat = $db->prepare("SELECT COUNT(*) FROM materi_latihan WHERE tanggal = ? AND id_cabang = ?");
                            $stmtCheckMat->execute([$tanggal, $branchId]);
                            if ($stmtCheckMat->fetchColumn() == 0) {
                                $stmtMateri->execute([$tanggal, $materi, $branchId]);
                            } else {
                                $stmtUpdateMat->execute([$materi, $tanggal, $branchId]);
                            }
                        }
                    }
                }

                $db->commit();
                
                $msg = "Absensi berhasil disimpan untuk $successCount atlet.";
                if ($skippedCount > 0) {
                    $msg .= " ($skippedCount data dilewati karena sudah absen pada tanggal tersebut).";
                }
                setFlashMessage('success', $msg);
            } catch (PDOException $e) {
                $db->rollBack();
                setFlashMessage('error', 'Gagal menyimpan absensi: ' . $e->getMessage());
            }
        }
        redirectReferer('absen_siswa.php');
        exit;
    } elseif ($action === 'pay_single') {
        $absenId = (int)$_POST['absen_id'];
        try {
            $stmtPay = $db->prepare("UPDATE absen_siswa SET status_bayar = 'Lunas', tanggal_bayar = CURRENT_TIMESTAMP WHERE id = ?");
            $stmtPay->execute([$absenId]);
            setFlashMessage('success', 'Pembayaran berhasil diselesaikan.');
        } catch (PDOException $e) {
            setFlashMessage('error', 'Gagal memproses pembayaran: ' . $e->getMessage());
        }
        redirectReferer('absen_siswa.php?tab=riwayat');
        exit;
    }
}

// Handle Delete Attendance
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmtDel = $db->prepare("DELETE FROM absen_siswa WHERE id = ?");
        $stmtDel->execute([$id]);
        setFlashMessage('success', 'Kehadiran siswa berhasil dihapus.');
    } catch (PDOException $e) {
        setFlashMessage('error', 'Gagal menghapus kehadiran.');
    }
    redirectReferer('absen_siswa.php?tab=riwayat');
    exit;
}

// Fetch active club athletes with their sessions
$sqlAthletes = "SELECT DISTINCT a.id, a.nama_atlet, a.jenis_kelamin, a.foto, a.id_sesi_latihan,
                       sl.nama_sesi, sl.durasi_menit, sl.biaya as biaya_sesi
                FROM atlet a 
                JOIN atlet_cabang ac ON a.id = ac.id_atlet
                JOIN cabang c ON ac.id_cabang = c.id 
                LEFT JOIN sesi_latihan sl ON a.id_sesi_latihan = sl.id
                WHERE c.tipe = 'Klub' AND a.status = 'Aktif' 
                ORDER BY a.nama_atlet ASC";
$clubAthletes = $db->query($sqlAthletes)->fetchAll();

// Fetch sessions
$sessions = $db->query("SELECT * FROM sesi_latihan ORDER BY durasi_menit ASC")->fetchAll();

// Active tab selection
$activeTab = $_GET['tab'] ?? 'input';

// Handle filters for history
$filterDate = $_GET['filter_date'] ?? '';
$filterPay = $_GET['filter_pay'] ?? '';

// Build history SQL
$sqlHist = "SELECT asis.*, a.nama_atlet, a.foto, sl.nama_sesi, sl.biaya as biaya_sesi 
            FROM absen_siswa asis 
            JOIN atlet a ON asis.id_atlet = a.id 
            JOIN cabang c ON asis.id_cabang = c.id
            JOIN sesi_latihan sl ON asis.id_sesi = sl.id 
            WHERE c.tipe = 'Klub'";
$paramsHist = [];

if (!empty($filterDate)) {
    $sqlHist .= " AND asis.tanggal = ?";
    $paramsHist[] = $filterDate;
}
if (!empty($filterPay)) {
    $sqlHist .= " AND asis.status_bayar = ?";
    $paramsHist[] = $filterPay;
}

// 1. Get total history logs count
$sqlCountHist = "SELECT COUNT(*) 
                 FROM absen_siswa asis 
                 JOIN atlet a ON asis.id_atlet = a.id 
                 JOIN cabang c ON asis.id_cabang = c.id
                 JOIN sesi_latihan sl ON asis.id_sesi = sl.id 
                 WHERE c.tipe = 'Klub'";
$paramsCountHist = [];
if (!empty($filterDate)) {
    $sqlCountHist .= " AND asis.tanggal = ?";
    $paramsCountHist[] = $filterDate;
}
if (!empty($filterPay)) {
    $sqlCountHist .= " AND asis.status_bayar = ?";
    $paramsCountHist[] = $filterPay;
}
$stmtCountHist = $db->prepare($sqlCountHist);
$stmtCountHist->execute($paramsCountHist);
$totalHistory = $stmtCountHist->fetchColumn();

// 2. Pagination variables
$limitHist = 10;
$totalPagesHist = ceil($totalHistory / $limitHist);
if ($totalPagesHist < 1) $totalPagesHist = 1;
$pageHist = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($pageHist < 1) $pageHist = 1;
if ($pageHist > $totalPagesHist) $pageHist = $totalPagesHist;
$offsetHist = ($pageHist - 1) * $limitHist;

$sqlHist .= " ORDER BY asis.tanggal DESC, asis.created_at DESC, a.nama_atlet ASC LIMIT ? OFFSET ?";
$paramsHist[] = $limitHist;
$paramsHist[] = $offsetHist;

$stmtHist = $db->prepare($sqlHist);
$paramIdx = 1;
foreach ($paramsHist as $paramVal) {
    if (is_int($paramVal)) {
        $stmtHist->bindValue($paramIdx++, $paramVal, PDO::PARAM_INT);
    } else {
        $stmtHist->bindValue($paramIdx++, $paramVal, PDO::PARAM_STR);
    }
}
$stmtHist->execute();
$historyLogs = $stmtHist->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title & Tab Selection -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8 border-b border-dark-border/60 pb-5">
    <div>
        <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Kehadiran & Keuangan Siswa (Klub)</h2>
        <p class="text-sm text-dark-muted">Kelola absensi siswa klub dan status pembayaran latihan harian.</p>
    </div>
    
    <div class="flex bg-dark-card border border-dark-border p-1 rounded-xl">
        <a href="absen_siswa.php?tab=input" class="px-4 py-2 text-xs font-bold rounded-lg transition-all <?= $activeTab === 'input' ? 'bg-brand-500 text-white shadow-md shadow-brand-500/10' : 'text-dark-muted hover:text-brand-500' ?>">
            <i class="fa-solid fa-circle-plus mr-1"></i> Input Absen Baru
        </a>
        <a href="absen_siswa.php?tab=riwayat" class="px-4 py-2 text-xs font-bold rounded-lg transition-all <?= $activeTab === 'riwayat' ? 'bg-brand-500 text-white shadow-md shadow-brand-500/10' : 'text-dark-muted hover:text-brand-500' ?>">
            <i class="fa-solid fa-clock-rotate-left mr-1"></i> Riwayat Kehadiran & Kas
        </a>
    </div>
</div>

<?php if ($activeTab === 'input'): ?>
    <!-- TAB 1: INPUT ABSEN BARU -->
    <?php if (empty($clubAthletes)): ?>
        <div class="bg-dark-card border border-dark-border rounded-2xl py-16 text-center text-sm text-dark-muted shadow-lg">
            <i class="fa-solid fa-users-slash text-4xl text-dark-border mb-4"></i>
            <p>Belum ada atlet yang terdaftar di cabang bertipe <b>Klub</b>, atau status atlet tidak aktif.</p>
            <a href="atlet.php" class="mt-4 inline-flex items-center gap-1.5 bg-brand-500 text-white font-bold text-xs px-4 py-2.5 rounded-xl hover:bg-brand-600 transition-colors">
                Tambah Atlet Baru
            </a>
        </div>
    <?php else: ?>
        <form action="absen_siswa.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="batch_absen">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Session selection panel -->
                <div class="lg:col-span-1 space-y-6">
                    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl space-y-5">
                        <h3 class="text-base font-bold text-dark-text flex items-center gap-2 border-b border-dark-border pb-3">
                            <i class="fa-solid fa-gear text-brand-500"></i>
                            <span>Pengaturan Sesi</span>
                        </h3>

                        <div>
                            <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Pilih Tanggal Latihan</label>
                            <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Materi Latihan Hari Ini</label>
                            <textarea name="materi" rows="3" placeholder="Contoh: Teknik dasar, tendangan T, taktik bantingan, drill fisik..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Daftar Template Sesi Aktif</label>
                            <div class="space-y-2 max-h-40 overflow-y-auto pr-1">
                                <?php foreach ($sessions as $sess): ?>
                                    <div class="flex items-center justify-between p-2.5 rounded-xl border border-dark-border bg-dark-base/20">
                                        <div>
                                            <span class="text-[11px] font-bold text-dark-text block"><?= htmlspecialchars($sess['nama_sesi']) ?></span>
                                            <span class="text-[9px] text-dark-muted"><?= $sess['durasi_menit'] ?> Menit</span>
                                        </div>
                                        <span class="text-[11px] font-bold text-brand-500"><?= formatRupiah($sess['biaya']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-xl border border-dashed border-dark-border bg-dark-base/20 space-y-2">
                            <span class="text-[11px] font-bold text-brand-500 uppercase tracking-wider block">INFO PENTING</span>
                            <p class="text-[10px] text-dark-muted leading-relaxed">
                                Sesi latihan kini dikonfigurasi per atlet pada menu <b>Database Atlet</b>. Sistem akan otomatis merekam kehadiran & nominal tunggakan/bayar sesuai sesi masing-masing atlet.
                            </p>
                        </div>

                        <button type="submit" class="w-full bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-sm px-5 py-3.5 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/10 hover:shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Absen Kelas</span>
                        </button>
                    </div>
                </div>

                <!-- Students list -->
                <div class="lg:col-span-2 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <span class="text-xs font-bold text-dark-muted uppercase tracking-widest">Daftar Atlet Klub (<?= count($clubAthletes) ?>)</span>
                        
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="flex items-center gap-1.5 text-xs text-brand-500 font-bold cursor-pointer">
                                <input type="checkbox" id="check-all-athletes" onchange="toggleSelectAll(this)" class="text-brand-500 focus:ring-brand-500 bg-dark-base border-dark-border w-4 h-4 rounded">
                                <span>Pilih Semua (Masuk)</span>
                            </label>
                            <span class="text-dark-border text-sm hidden sm:inline">|</span>
                            <button type="button" onclick="setAllPayments('Lunas')" class="text-[10px] font-bold text-indigo-400 hover:underline">Set Semua Lunas</button>
                            <span class="text-dark-border text-sm hidden sm:inline">|</span>
                            <button type="button" onclick="setAllPayments('Belum Bayar')" class="text-[10px] font-bold text-rose-400 hover:underline">Set Semua Belum Bayar</button>
                        </div>
                    </div>

                    <!-- Live Search Bar -->
                    <div class="relative w-full">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-dark-muted">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" id="athlete-search" onkeyup="filterAthletes(this.value)" placeholder="Cari nama atlet klub..." class="w-full bg-dark-base border border-dark-border rounded-xl pl-9 pr-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
                    </div>

                    <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
                        <div class="divide-y divide-dark-border/60">
                            <?php foreach ($clubAthletes as $atlet): 
                                $photoPath = 'assets/img/' . $atlet['foto'];
                                $hasPhoto = (!empty($atlet['foto']) && file_exists(__DIR__ . '/' . $photoPath));
                            ?>
                                <input type="hidden" name="all_athlete_ids[]" value="<?= $atlet['id'] ?>">
                                <div id="row-atlet-<?= $atlet['id'] ?>" data-name="<?= strtolower(htmlspecialchars($atlet['nama_atlet'])) ?>" onclick="toggleRowCheckbox(<?= $atlet['id'] ?>)" class="athlete-row p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-dark-border/10 cursor-pointer transition-all opacity-50">
                                    <!-- Left: Checkbox & Info -->
                                    <div class="flex items-center gap-3.5">
                                        <!-- Checkbox -->
                                        <div onclick="event.stopPropagation()">
                                            <input type="checkbox" name="attendance[<?= $atlet['id'] ?>]" id="checkbox-<?= $atlet['id'] ?>" value="Hadir" onchange="updateRowState(<?= $atlet['id'] ?>, this.checked)" class="checkbox-absen text-brand-500 focus:ring-brand-500 bg-dark-base border-dark-border w-5 h-5 rounded-lg cursor-pointer">
                                        </div>

                                        <!-- Photo -->
                                        <div class="shrink-0">
                                            <?php if ($hasPhoto): ?>
                                                <img src="<?= $photoPath ?>" alt="<?= htmlspecialchars($atlet['nama_atlet']) ?>" class="w-10 h-10 rounded-xl object-cover border border-dark-border bg-dark-base">
                                            <?php else: ?>
                                                <div class="w-10 h-10 rounded-xl bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500">
                                                    <i class="fa-solid fa-yin-yang text-lg"></i>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <h4 class="text-xs font-bold text-dark-text"><?= htmlspecialchars($atlet['nama_atlet']) ?></h4>
                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-0.5">
                                                <span class="text-[10px] text-dark-muted capitalize"><i class="fa-solid <?= $atlet['jenis_kelamin'] === 'Laki-laki' ? 'fa-mars text-sky-400' : 'fa-venus text-pink-400' ?> mr-1"></i><?= $atlet['jenis_kelamin'] ?></span>
                                                <span class="text-[10px] text-dark-border">|</span>
                                                <?php if ($atlet['id_sesi_latihan']): ?>
                                                    <span class="text-[10px] text-brand-400 font-semibold">
                                                        <i class="fa-regular fa-clock mr-1"></i><?= htmlspecialchars($atlet['nama_sesi']) ?> (<?= $atlet['durasi_menit'] ?>m) - <?= formatRupiah($atlet['biaya_sesi']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-[10px] text-rose-400 font-semibold italic">
                                                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>Sesi Belum Diatur!
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Right: Payment Status Toggle -->
                                    <div class="flex items-center gap-3" onclick="event.stopPropagation()">
                                        <span class="text-[10px] font-semibold text-dark-muted">Status Bayar:</span>
                                        <div id="pay-container-<?= $atlet['id'] ?>" class="opacity-40 pointer-events-none transition-opacity">
                                            <select name="payment_status[<?= $atlet['id'] ?>]" id="payment-<?= $atlet['id'] ?>" class="selector-bayar bg-dark-base border border-dark-border rounded-lg px-2.5 py-1.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all font-semibold cursor-pointer">
                                                <option value="Lunas" selected>Lunas (Bayar Cash)</option>
                                                <option value="Belum Bayar">Belum Bayar (Utang)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>

<?php elseif ($activeTab === 'riwayat'): ?>
    <!-- TAB 2: RIWAYAT KEHADIRAN & KAS -->
    <div class="space-y-6">
        <!-- Filters -->
        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-md flex flex-wrap items-center gap-4">
            <form action="absen_siswa.php" method="GET" class="w-full flex flex-col sm:flex-row items-center gap-4">
                <input type="hidden" name="tab" value="riwayat">
                
                <div class="w-full sm:flex-1">
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Filter Tanggal</label>
                    <input type="date" name="filter_date" value="<?= htmlspecialchars($filterDate) ?>" onchange="this.form.submit()" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                </div>

                <div class="w-full sm:flex-1">
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Filter Status Pembayaran</label>
                    <select name="filter_pay" onchange="this.form.submit()" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                        <option value="">Semua Status Bayar</option>
                        <option value="Lunas" <?= $filterPay === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="Belum Bayar" <?= $filterPay === 'Belum Bayar' ? 'selected' : '' ?>>Belum Bayar (Tunggakan)</option>
                    </select>
                </div>

                <?php if (!empty($filterDate) || !empty($filterPay)): ?>
                    <div class="self-end pb-2">
                        <a href="absen_siswa.php?tab=riwayat" class="text-xs text-rose-400 hover:text-rose-300 flex items-center gap-1.5 whitespace-nowrap transition-colors">
                            <i class="fa-solid fa-xmark"></i> Hapus Filter
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: History Table (Col 2) -->
            <div class="lg:col-span-2 space-y-4">
                <!-- History Table -->
                <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-dark-border bg-dark-base/55">
                                    <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Tanggal</th>
                                    <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Atlet</th>
                                    <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Sesi & Tarif</th>
                                    <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-center">Absensi</th>
                                    <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-center">Status Bayar</th>
                                    <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-dark-border/60">
                                <?php if (empty($historyLogs)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-sm text-dark-muted">Belum ada riwayat absensi atau data tidak ditemukan.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($historyLogs as $row): 
                                        $statusColor = 'bg-emerald-500/10 text-emerald-400 border-emerald-500/25';
                                        if ($row['status_kehadiran'] === 'Izin') {
                                            $statusColor = 'bg-sky-500/10 text-sky-400 border-sky-500/25';
                                        } elseif ($row['status_kehadiran'] === 'Sakit') {
                                            $statusColor = 'bg-amber-500/10 text-amber-400 border-amber-500/25';
                                        } elseif ($row['status_kehadiran'] === 'Alpa') {
                                            $statusColor = 'bg-rose-500/10 text-rose-400 border-rose-500/25';
                                        }
                                        
                                        $photoPath = 'assets/img/' . $row['foto'];
                                        $hasPhoto = (!empty($row['foto']) && file_exists(__DIR__ . '/' . $photoPath));
                                    ?>
                                        <tr class="hover:bg-dark-border/20 transition-colors duration-150">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-xs font-bold text-dark-text"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-2.5">
                                                    <?php if ($hasPhoto): ?>
                                                        <img src="<?= $photoPath ?>" alt="" class="w-7 h-7 rounded-lg object-cover border border-dark-border bg-dark-base">
                                                    <?php else: ?>
                                                        <div class="w-7 h-7 rounded-lg bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500">
                                                            <i class="fa-solid fa-yin-yang text-[10px]"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="text-xs font-bold text-dark-text"><?= htmlspecialchars($row['nama_atlet']) ?></div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-xs text-dark-text font-semibold"><?= htmlspecialchars($row['nama_sesi']) ?></div>
                                                <div class="text-[10px] text-dark-muted">Nominal: <?= formatRupiah($row['nominal_bayar']) ?></div>
                                            </td>
                                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                                <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold border <?= $statusColor ?>">
                                                    <?= $row['status_kehadiran'] ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                                <?php if ($row['status_bayar'] === 'Lunas'): ?>
                                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                                        Lunas
                                                    </span>
                                                <?php else: ?>
                                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20 animate-pulse">
                                                        Belum Bayar
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                                <div class="flex items-center justify-end gap-2.5">
                                                    <?php if ($row['status_bayar'] === 'Belum Bayar' && $row['status_kehadiran'] === 'Hadir'): ?>
                                                        <form action="absen_siswa.php" method="POST" class="inline">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                                                            <input type="hidden" name="action" value="pay_single">
                                                            <input type="hidden" name="absen_id" value="<?= $row['id'] ?>">
                                                            <button type="submit" class="bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-600 text-white font-extrabold text-[10px] px-3 py-1.5 rounded-lg transition-all shadow-md shadow-emerald-500/10 flex items-center gap-1 active:scale-[0.98]">
                                                                <i class="fa-solid fa-money-bill-wave"></i> Bayar
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus absensi ini?', 'absen_siswa.php?delete=<?= $row['id'] ?>')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus">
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

                    <!-- Pagination Controls -->
                    <?php if ($totalPagesHist > 1): ?>
                        <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-4 bg-dark-base/40 border-t border-dark-border/40 p-4">
                            <span class="text-xs text-dark-muted font-semibold">
                                Halaman <strong class="text-dark-text"><?= $pageHist ?></strong> dari <strong class="text-dark-text"><?= $totalPagesHist ?></strong>
                            </span>
                            <div class="flex items-center gap-1.5">
                                <?php 
                                if (!function_exists('getPageUrlHist')) {
                                    function getPageUrlHist($p) {
                                        $query = $_GET;
                                        $query['page'] = $p;
                                        return 'absen_siswa.php?' . http_build_query($query);
                                    }
                                }
                                ?>
                                <!-- Prev Button -->
                                <?php if ($pageHist > 1): ?>
                                    <a href="<?= getPageUrlHist($pageHist - 1) ?>" class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-left"></i></a>
                                <?php else: ?>
                                    <span class="w-8 h-8 rounded-lg bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-left"></i></span>
                                <?php endif; ?>

                                <!-- Pages -->
                                <?php for ($p = 1; $p <= $totalPagesHist; $p++): 
                                    $activeClass = ($p === $pageHist) ? 'bg-brand-500 border-brand-500 text-white' : 'bg-dark-base border-dark-border text-dark-muted hover:text-brand-500';
                                ?>
                                    <a href="<?= getPageUrlHist($p) ?>" class="w-8 h-8 rounded-lg border flex items-center justify-center transition-all font-bold text-xs <?= $activeClass ?>"><?= $p ?></a>
                                <?php endfor; ?>

                                <!-- Next Button -->
                                <?php if ($pageHist < $totalPagesHist): ?>
                                    <a href="<?= getPageUrlHist($pageHist + 1) ?>" class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border text-dark-muted hover:text-brand-500 hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-right"></i></a>
                                <?php else: ?>
                                    <span class="w-8 h-8 rounded-lg bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-right"></i></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Lesson Materials Log (Col 1) -->
            <div class="space-y-4">
                <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-xl">
                    <h3 class="text-sm font-bold text-dark-text mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-book-open text-brand-500"></i>
                        <span>Materi Latihan Terakhir</span>
                    </h3>
                    <div class="space-y-3.5 max-h-[550px] overflow-y-auto pr-1">
                        <?php 
                        $materiList = $db->query("
                            SELECT ml.*, c.nama_cabang 
                            FROM materi_latihan ml
                            JOIN cabang c ON ml.id_cabang = c.id
                            ORDER BY ml.tanggal DESC, c.nama_cabang ASC
                            LIMIT 30
                        ")->fetchAll();
                        if (empty($materiList)): 
                        ?>
                            <p class="text-xs text-dark-muted py-4 text-center">Belum ada log materi latihan.</p>
                        <?php else: ?>
                            <?php foreach ($materiList as $mat): ?>
                                <div class="p-3 rounded-xl bg-dark-base/40 border border-dark-border/60 hover:border-brand-500/30 transition-all">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <span class="text-[10px] font-bold text-brand-400"><?= htmlspecialchars($mat['nama_cabang']) ?></span>
                                        <span class="text-[10px] text-dark-muted font-semibold"><?= date('d/m/Y', strtotime($mat['tanggal'])) ?></span>
                                    </div>
                                    <p class="text-xs text-slate-300 leading-relaxed"><?= nl2br(htmlspecialchars($mat['materi'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
<?php endif; ?>

<script>
    function toggleRowCheckbox(id) {
        const cb = document.getElementById('checkbox-' + id);
        if (cb) {
            cb.checked = !cb.checked;
            updateRowState(id, cb.checked);
        }
    }

    function updateRowState(id, isChecked) {
        const row = document.getElementById('row-atlet-' + id);
        const payContainer = document.getElementById('pay-container-' + id);
        
        if (isChecked) {
            row.classList.remove('opacity-50');
            row.classList.add('bg-brand-500/5', 'border-brand-500/20');
            if (payContainer) {
                payContainer.classList.remove('opacity-40', 'pointer-events-none');
            }
        } else {
            row.classList.add('opacity-50');
            row.classList.remove('bg-brand-500/5', 'border-brand-500/20');
            if (payContainer) {
                payContainer.classList.add('opacity-40', 'pointer-events-none');
            }
        }
    }

    function toggleSelectAll(master) {
        const checkboxes = document.querySelectorAll('.checkbox-absen');
        checkboxes.forEach(cb => {
            cb.checked = master.checked;
            const id = cb.id.split('-')[1];
            updateRowState(id, cb.checked);
        });
    }

    function setAllPayments(status) {
        const selectors = document.querySelectorAll('.selector-bayar');
        selectors.forEach(sel => {
            sel.value = status;
        });
    }

    function filterAthletes(query) {
        const q = query.toLowerCase().trim();
        const rows = document.querySelectorAll('.athlete-row');
        rows.forEach(row => {
            const name = row.getAttribute('data-name');
            if (name.includes(q)) {
                row.classList.remove('hidden');
            } else {
                row.classList.add('hidden');
            }
        });
    }

</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
