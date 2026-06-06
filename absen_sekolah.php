<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Handle Batch Insert Absen Siswa (Sekolah)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'batch_absen') {
        $tanggal = $_POST['tanggal'];
        $attendance = $_POST['attendance'] ?? []; // Array of [atlet_id => status_kehadiran ('Hadir')]
        $all_athlete_ids = $_POST['all_athlete_ids'] ?? [];

        if (empty($tanggal) || empty($all_athlete_ids)) {
            setFlashMessage('error', 'Tanggal dan Atlet tidak boleh kosong!');
        } else {
            // Get fallback session (required due to DB constraint, but for school attendance it has 0 cost)
            $fallbackSess = $db->query("SELECT id FROM sesi_latihan ORDER BY durasi_menit ASC LIMIT 1")->fetch();
            $fallbackSessId = $fallbackSess ? (int)$fallbackSess['id'] : null;

            // Fetch school branch info for all active school athletes
            $stmtInfo = $db->query("SELECT DISTINCT ac.id_atlet, ac.id_cabang FROM atlet a JOIN atlet_cabang ac ON a.id = ac.id_atlet JOIN cabang c ON ac.id_cabang = c.id WHERE a.status = 'Aktif' AND c.tipe = 'Sekolah'");
            $athleteSchools = [];
            while ($row = $stmtInfo->fetch()) {
                $athleteSchools[$row['id_atlet']] = (int)$row['id_cabang'];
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
                    
                    $atletSchoolId = $athleteSchools[$atletId] ?? null;

                    if (empty($fallbackSessId) || empty($atletSchoolId)) {
                        continue; // skip if no sessions exist in DB at all or no school branch relation
                    }

                    // Check if already checked-in for this date and branch
                    $stmtCheck = $db->prepare("SELECT COUNT(*) FROM absen_siswa WHERE id_atlet = ? AND tanggal = ? AND id_cabang = ?");
                    $stmtCheck->execute([$atletId, $tanggal, $atletSchoolId]);
                    
                    if ($stmtCheck->fetchColumn() > 0) {
                        $skippedCount++;
                        continue;
                    }

                    // School attendance is free, so it is marked Lunas with 0 cost
                    $nominal = 0;
                    $statusBayarFinal = 'Lunas';
                    $tanggalBayar = date('Y-m-d H:i:s');

                    $stmtInsert->execute([
                        $atletId,
                        $tanggal,
                        $fallbackSessId,
                        $status,
                        $statusBayarFinal,
                        $nominal,
                        $tanggalBayar,
                        $atletSchoolId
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
                
                $msg = "Absensi sekolah berhasil disimpan untuk $successCount atlet.";
                if ($skippedCount > 0) {
                    $msg .= " ($skippedCount data dilewati karena sudah absen pada tanggal tersebut).";
                }
                setFlashMessage('success', $msg);
            } catch (PDOException $e) {
                $db->rollBack();
                setFlashMessage('error', 'Gagal menyimpan absensi: ' . $e->getMessage());
            }
        }
        redirectReferer('absen_sekolah.php');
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
    redirectReferer('absen_sekolah.php?tab=riwayat');
}

// Auto-cleanup: hapus data absensi atlet yang tidak hadir lebih dari 2 tahun
try {
    $db->exec("
        DELETE FROM absen_siswa 
        WHERE id_atlet IN (
            SELECT id FROM atlet WHERE id NOT IN (
                SELECT DISTINCT id_atlet FROM absen_siswa 
                WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 2 YEAR)
            )
        )
    ");
} catch (Exception $e) { /* silent fail */ }

// Fetch active school athletes with branch id
$sqlAthletes = "SELECT DISTINCT a.id, a.nama_atlet, a.jenis_kelamin, a.foto, a.kelas, ac.id_cabang, c.nama_cabang
                FROM atlet a 
                JOIN atlet_cabang ac ON a.id = ac.id_atlet
                JOIN cabang c ON ac.id_cabang = c.id 
                WHERE c.tipe = 'Sekolah' AND a.status = 'Aktif' 
                ORDER BY c.nama_cabang ASC, a.nama_atlet ASC";
$schoolAthletes = $db->query($sqlAthletes)->fetchAll();

// Fetch distinct school branches for filter dropdown
$schoolBranches = $db->query("SELECT id, nama_cabang FROM cabang WHERE tipe = 'Sekolah' ORDER BY nama_cabang ASC")->fetchAll();

// Active tab selection
$activeTab = $_GET['tab'] ?? 'input';

// Handle filters for history
$filterDate = $_GET['filter_date'] ?? '';

// Build history SQL
$sqlHist = "SELECT asis.*, a.nama_atlet, a.foto, c.nama_cabang 
            FROM absen_siswa asis 
            JOIN atlet a ON asis.id_atlet = a.id 
            JOIN cabang c ON asis.id_cabang = c.id
            WHERE c.tipe = 'Sekolah'";
$paramsHist = [];

if (!empty($filterDate)) {
    $sqlHist .= " AND asis.tanggal = ?";
    $paramsHist[] = $filterDate;
}

// Get total history logs count
$sqlCountHist = "SELECT COUNT(*) 
                 FROM absen_siswa asis 
                 JOIN atlet a ON asis.id_atlet = a.id 
                 JOIN cabang c ON asis.id_cabang = c.id
                 WHERE c.tipe = 'Sekolah'";
$paramsCountHist = [];
if (!empty($filterDate)) {
    $sqlCountHist .= " AND asis.tanggal = ?";
    $paramsCountHist[] = $filterDate;
}
$stmtCountHist = $db->prepare($sqlCountHist);
$stmtCountHist->execute($paramsCountHist);
$totalHistory = $stmtCountHist->fetchColumn();

// Pagination variables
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
// Bind limit and offset as integers
$stmtHist->bindValue(1, $limitHist, PDO::PARAM_INT);
$stmtHist->bindValue(2, $offsetHist, PDO::PARAM_INT);
if (!empty($filterDate)) {
    // Re-bind properly
    $stmtHist = $db->prepare(str_replace("LIMIT ? OFFSET ?", "LIMIT $limitHist OFFSET $offsetHist", $sqlHist));
    $stmtHist->execute([$filterDate]);
} else {
    $stmtHist->execute();
}
$historyLogs = $stmtHist->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>



<div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8 border-b border-dark-border/60 pb-5">
    <div>
        <h2 class="text-2xl font-extrabold text-white tracking-tight">Kehadiran Siswa (Sekolah / Non-Club)</h2>
        <p class="text-sm text-dark-muted">Kelola absensi kehadiran siswa di sekolah/ekskul secara kolektif.</p>
    </div>
    
    <div class="flex bg-dark-card border border-dark-border p-1 rounded-xl">
        <a href="absen_sekolah.php?tab=input" class="px-4 py-2 text-xs font-bold rounded-lg transition-all <?= $activeTab === 'input' ? 'bg-brand-500 text-white shadow-md shadow-brand-500/10' : 'text-dark-muted hover:text-white' ?>">
            <i class="fa-solid fa-circle-plus mr-1"></i> Input Absen Baru
        </a>
        <a href="absen_sekolah.php?tab=riwayat" class="px-4 py-2 text-xs font-bold rounded-lg transition-all <?= $activeTab === 'riwayat' ? 'bg-brand-500 text-white shadow-md shadow-brand-500/10' : 'text-dark-muted hover:text-white' ?>">
            <i class="fa-solid fa-clock-rotate-left mr-1"></i> Riwayat Kehadiran
        </a>
    </div>
</div>

<?php if ($activeTab === 'input'): ?>
    <!-- TAB 1: INPUT ABSEN BARU -->
    <?php if (empty($schoolAthletes)): ?>
        <div class="bg-dark-card border border-dark-border rounded-2xl py-16 text-center text-sm text-dark-muted shadow-lg">
            <i class="fa-solid fa-users-slash text-4xl text-dark-border mb-4"></i>
            <p>Belum ada atlet yang terdaftar di cabang bertipe <b>Sekolah</b>, atau status atlet tidak aktif.</p>
            <a href="atlet.php" class="mt-4 inline-flex items-center gap-1.5 bg-brand-500 text-white font-bold text-xs px-4 py-2.5 rounded-xl hover:bg-brand-600 transition-colors">
                Tambah Atlet Baru
            </a>
        </div>
    <?php else: ?>
        <form action="absen_sekolah.php" method="POST" id="form-absen-sekolah">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="batch_absen">

            <!-- Horizontal Settings Panel (Top) -->
            <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-xl mb-6">
                <h3 class="text-sm font-bold text-white flex items-center gap-2 border-b border-dark-border pb-3 mb-4">
                    <i class="fa-solid fa-gear text-brand-500"></i>
                    <span>Pengaturan Absensi Sekolah</span>
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tanggal Latihan</label>
                        <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Filter Sekolah</label>
                        <select id="filter-school-select" onchange="filterBySchool(this.value)" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                            <option value="">Semua Sekolah</option>
                            <?php foreach ($schoolBranches as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama_cabang']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Materi Latihan Hari Ini</label>
                        <input type="text" name="materi" placeholder="Jurus tunggal, tendangan, bela diri praktis..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
                    </div>

                    <div>
                        <button type="submit" class="w-full bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-sm px-5 py-2.5 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/10 hover:shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2 h-[42px]">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Absen</span>
                        </button>
                    </div>
                </div>

                <div class="mt-3 p-3 rounded-xl border border-dashed border-dark-border bg-dark-base/20">
                    <span class="text-[11px] font-bold text-brand-500 uppercase tracking-wider">INFO</span>
                    <p class="text-[10px] text-dark-muted mt-0.5">Absensi ini dikhususkan untuk siswa ekskul sekolah. Data kehadiran akan ditarik otomatis untuk generator raport sekolah.</p>
                </div>
            </div>

            <!-- Athlete Checklist -->
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <span id="athlete-count-label" class="text-xs font-bold text-dark-muted uppercase tracking-widest">Daftar Atlet Sekolah (<?= count($schoolAthletes) ?>)</span>
                    <label class="flex items-center gap-1.5 text-xs text-brand-500 font-bold cursor-pointer">
                        <input type="checkbox" id="check-all-athletes" onchange="toggleSelectAll(this)" class="text-brand-500 focus:ring-brand-500 bg-dark-base border-dark-border w-4 h-4 rounded">
                        <span>Pilih Semua (Masuk)</span>
                    </label>
                </div>

                <!-- Live Search Bar -->
                <div class="relative w-full">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-dark-muted">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="athlete-search" onkeyup="filterAthletes(this.value)" placeholder="Cari nama siswa sekolah..." class="w-full bg-dark-base border border-dark-border rounded-xl pl-9 pr-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
                </div>

                <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
                    <div class="divide-y divide-dark-border/60">
                        <?php foreach ($schoolAthletes as $atlet): 
                            $photoPath = 'assets/img/' . $atlet['foto'];
                            $hasPhoto = (!empty($atlet['foto']) && file_exists(__DIR__ . '/' . $photoPath));
                        ?>
                            <input type="hidden" name="all_athlete_ids[]" value="<?= $atlet['id'] ?>">
                            <div id="row-atlet-<?= $atlet['id'] ?>" 
                                 data-name="<?= strtolower(htmlspecialchars($atlet['nama_atlet'])) ?>" 
                                 data-cabang="<?= $atlet['id_cabang'] ?>"
                                 onclick="toggleRowCheckbox(<?= $atlet['id'] ?>)" 
                                 class="athlete-row p-4 flex items-center justify-between gap-4 hover:bg-dark-border/10 cursor-pointer transition-all opacity-50">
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
                                        <h4 class="text-xs font-bold text-white"><?= htmlspecialchars($atlet['nama_atlet']) ?></h4>
                                        <div class="flex items-center gap-x-2 mt-0.5">
                                            <span class="text-[10px] text-dark-muted capitalize"><i class="fa-solid <?= $atlet['jenis_kelamin'] === 'Laki-laki' ? 'fa-mars text-sky-400' : 'fa-venus text-pink-400' ?> mr-1"></i><?= $atlet['jenis_kelamin'] ?></span>
                                            <span class="text-[10px] text-dark-border">|</span>
                                            <span class="text-[10px] text-teal-400 font-semibold">
                                                <i class="fa-solid fa-school mr-1"></i><?= htmlspecialchars($atlet['nama_cabang']) ?>
                                            </span>
                                            <?php if (!empty($atlet['kelas'])): ?>
                                            <span class="text-[10px] text-dark-border">|</span>
                                            <span class="text-[10px] text-amber-400 font-semibold">
                                                <i class="fa-solid fa-chalkboard-user mr-1"></i>Kelas <?= htmlspecialchars($atlet['kelas']) ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>

<?php elseif ($activeTab === 'riwayat'): ?>
    <!-- TAB 2: RIWAYAT KEHADIRAN -->
    <div class="space-y-6">
        <!-- Filters -->
        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-md flex items-center gap-4">
            <form action="absen_sekolah.php" method="GET" class="w-full flex flex-col sm:flex-row items-center gap-4">
                <input type="hidden" name="tab" value="riwayat">
                
                <div class="w-full sm:flex-1">
                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Filter Tanggal</label>
                    <input type="date" name="filter_date" value="<?= htmlspecialchars($filterDate) ?>" onchange="this.form.submit()" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                </div>

                <?php if (!empty($filterDate)): ?>
                    <div class="self-end pb-2">
                        <a href="absen_sekolah.php?tab=riwayat" class="text-xs text-rose-400 hover:text-rose-300 flex items-center gap-1.5 whitespace-nowrap transition-colors">
                            <i class="fa-solid fa-xmark"></i> Hapus Filter
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="grid grid-cols-1 gap-6">
            <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-dark-border bg-dark-base/55">
                                <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Tanggal</th>
                                <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Atlet</th>
                                <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Cabang Latihan</th>
                                <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-center">Absensi</th>
                                <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-dark-border/60">
                            <?php if (empty($historyLogs)): ?>
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-sm text-dark-muted">Belum ada riwayat absensi atau data tidak ditemukan.</td>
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
                                            <div class="text-xs font-bold text-white"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></div>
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
                                                <div class="text-xs font-bold text-white"><?= htmlspecialchars($row['nama_atlet']) ?></div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-xs text-white font-semibold"><?= htmlspecialchars($row['nama_cabang']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-center whitespace-nowrap">
                                            <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold border <?= $statusColor ?>">
                                                <?= $row['status_kehadiran'] ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-2.5">
                                                <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus absensi ini?', 'absen_sekolah.php?delete=<?= $row['id'] ?>')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus">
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
                            Halaman <strong class="text-white"><?= $pageHist ?></strong> dari <strong class="text-white"><?= $totalPagesHist ?></strong>
                        </span>
                        
                        <div class="flex items-center gap-1">
                            <?php if ($pageHist > 1): ?>
                                <a href="absen_sekolah.php?tab=riwayat&page=<?= $pageHist - 1 ?><?= !empty($filterDate) ? '&filter_date=' . urlencode($filterDate) : '' ?>" class="px-3 py-1.5 rounded-lg border border-dark-border bg-dark-card text-[10px] font-bold text-white hover:bg-dark-border transition-colors">
                                    <i class="fa-solid fa-chevron-left mr-1"></i> Prev
                                </a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPagesHist; $i++): ?>
                                <a href="absen_sekolah.php?tab=riwayat&page=<?= $i ?><?= !empty($filterDate) ? '&filter_date=' . urlencode($filterDate) : '' ?>" class="px-3 py-1.5 rounded-lg border text-[10px] font-bold transition-all <?= $i === $pageHist ? 'bg-brand-500 text-white border-brand-500 shadow-md shadow-brand-500/10' : 'border-dark-border bg-dark-card text-dark-muted hover:text-white' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($pageHist < $totalPagesHist): ?>
                                <a href="absen_sekolah.php?tab=riwayat&page=<?= $pageHist + 1 ?><?= !empty($filterDate) ? '&filter_date=' . urlencode($filterDate) : '' ?>" class="px-3 py-1.5 rounded-lg border border-dark-border bg-dark-card text-[10px] font-bold text-white hover:bg-dark-border transition-colors">
                                    Next <i class="fa-solid fa-chevron-right ml-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
let activeSchoolFilter = '';

function filterBySchool(cabangId) {
    activeSchoolFilter = cabangId;
    applyFilters();
}

function applyFilters() {
    const query = (document.getElementById('athlete-search')?.value || '').toLowerCase();
    const rows = document.querySelectorAll('.athlete-row');
    let visibleCount = 0;
    rows.forEach(row => {
        const name = row.getAttribute('data-name') || '';
        const cabang = row.getAttribute('data-cabang') || '';
        const nameMatch = name.includes(query);
        const cabangMatch = !activeSchoolFilter || cabang === activeSchoolFilter;
        if (nameMatch && cabangMatch) {
            row.style.display = 'flex';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    const label = document.getElementById('athlete-count-label');
    if (label) label.textContent = 'Daftar Atlet Sekolah (' + visibleCount + ')';
}

function toggleRowCheckbox(atletId) {
    const cb = document.getElementById('checkbox-' + atletId);
    cb.checked = !cb.checked;
    cb.dispatchEvent(new Event('change'));
}

function updateRowState(atletId, isChecked) {
    const row = document.getElementById('row-atlet-' + atletId);
    if (row) {
        if (isChecked) {
            row.classList.remove('opacity-50');
            row.classList.add('bg-brand-500/5', 'border-brand-500/30');
        } else {
            row.classList.add('opacity-50');
            row.classList.remove('bg-brand-500/5', 'border-brand-500/30');
        }
    }
}

function toggleSelectAll(masterCheckbox) {
    // Only toggle visible rows
    const rows = document.querySelectorAll('.athlete-row');
    rows.forEach(row => {
        if (row.style.display !== 'none') {
            const match = row.id.match(/row-atlet-(\d+)/);
            if (match) {
                const cb = document.getElementById('checkbox-' + match[1]);
                if (cb) {
                    cb.checked = masterCheckbox.checked;
                    cb.dispatchEvent(new Event('change'));
                }
            }
        }
    });
}

function filterAthletes(query) {
    applyFilters();
}


</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
