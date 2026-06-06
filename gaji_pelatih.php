<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/club_contact.php';
$db = getDB();

// Default periode = bulan lalu (gaji Mei dibayar/dicetak di Juni)
$defaultPeriod = getDefaultPayrollPeriod();
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : $defaultPeriod['month'];
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : $defaultPeriod['year'];

// Month names in Indonesian
$monthsList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentRole = isset($_SESSION['role']) ? $_SESSION['role'] : 'admin';
$currentPelatihId = isset($_SESSION['pelatih_id']) ? $_SESSION['pelatih_id'] : null;

// Fetch payroll summary for active coaches
if ($currentRole === 'pelatih') {
    $totalPayrollCoaches = 1;
} else {
    $totalPayrollCoaches = $db->query("SELECT COUNT(*) FROM pelatih WHERE status = 'Aktif'")->fetchColumn();
}

// Pagination variables
$limit = 10;
$totalPages = ceil($totalPayrollCoaches / $limit);
if ($totalPages < 1) $totalPages = 1;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

if ($currentRole === 'pelatih') {
    $sqlPayroll = "SELECT 
        p.id as id_pelatih,
        p.nama_pelatih,
        COALESCE(SUM(CASE WHEN ap.status = 'Hadir' THEN 1 ELSE 0 END), 0) as total_hadir,
        COALESCE(SUM(CASE WHEN ap.status = 'Hadir' THEN c.gaji_pelatih ELSE 0 END), 0) as total_gaji
    FROM pelatih p
    LEFT JOIN absen_pelatih ap ON p.id = ap.id_pelatih 
        AND MONTH(ap.tanggal) = ? 
        AND YEAR(ap.tanggal) = ?
    LEFT JOIN cabang c ON ap.id_cabang = c.id
    WHERE p.id = ? AND p.status = 'Aktif'
    GROUP BY p.id, p.nama_pelatih";
    
    $stmtPayroll = $db->prepare($sqlPayroll);
    $stmtPayroll->bindValue(1, $selectedMonth, PDO::PARAM_INT);
    $stmtPayroll->bindValue(2, $selectedYear, PDO::PARAM_INT);
    $stmtPayroll->bindValue(3, $currentPelatihId, PDO::PARAM_INT);
    $stmtPayroll->execute();
    $payrollList = $stmtPayroll->fetchAll();
} else {
    $sqlPayroll = "SELECT 
        p.id as id_pelatih,
        p.nama_pelatih,
        COALESCE(SUM(CASE WHEN ap.status = 'Hadir' THEN 1 ELSE 0 END), 0) as total_hadir,
        COALESCE(SUM(CASE WHEN ap.status = 'Hadir' THEN c.gaji_pelatih ELSE 0 END), 0) as total_gaji
    FROM pelatih p
    LEFT JOIN absen_pelatih ap ON p.id = ap.id_pelatih 
        AND MONTH(ap.tanggal) = ? 
        AND YEAR(ap.tanggal) = ?
    LEFT JOIN cabang c ON ap.id_cabang = c.id
    WHERE p.status = 'Aktif'
    GROUP BY p.id, p.nama_pelatih
    ORDER BY p.nama_pelatih ASC
    LIMIT ? OFFSET ?";
    
    $stmtPayroll = $db->prepare($sqlPayroll);
    $stmtPayroll->bindValue(1, $selectedMonth, PDO::PARAM_INT);
    $stmtPayroll->bindValue(2, $selectedYear, PDO::PARAM_INT);
    $stmtPayroll->bindValue(3, $limit, PDO::PARAM_INT);
    $stmtPayroll->bindValue(4, $offset, PDO::PARAM_INT);
    $stmtPayroll->execute();
    $payrollList = $stmtPayroll->fetchAll();
}

// Calculate total statistics
$totalAttendanceAll = 0;
$totalGajiAll = 0;
foreach ($payrollList as $row) {
    $totalAttendanceAll += $row['total_hadir'];
    $totalGajiAll += $row['total_gaji'];
}

// Fetch all attendance details grouped by coach ID in one query
$sqlBreakdowns = "SELECT 
    ap.id_pelatih,
    ap.tanggal,
    ap.status,
    c.nama_cabang,
    c.tipe as tipe_cabang,
    c.gaji_pelatih
FROM absen_pelatih ap
JOIN cabang c ON ap.id_cabang = c.id
WHERE ap.status = 'Hadir' 
    AND MONTH(ap.tanggal) = ? 
    AND YEAR(ap.tanggal) = ?
ORDER BY ap.tanggal DESC";

$stmtBreakdowns = $db->prepare($sqlBreakdowns);
$stmtBreakdowns->execute([$selectedMonth, $selectedYear]);
$allBreakdowns = $stmtBreakdowns->fetchAll();

$breakdownsByCoach = [];
foreach ($allBreakdowns as $b) {
    $breakdownsByCoach[$b['id_pelatih']][] = $b;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title Section -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Penggajian Pelatih</h2>
    <p class="text-sm text-dark-muted">Kelola fee kehadiran pelatih berdasarkan data absen di sekolah dan klub. Gaji dibayarkan bulan berikutnya — contoh: cetak di <?= $monthsList[(int)date('n')] ?> <?= date('Y') ?> untuk periode <?= $monthsList[$defaultPeriod['month']] ?> <?= $defaultPeriod['year'] ?>.</p>
</div>

<!-- Payroll Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-brand-500/10 border border-brand-500/20 text-brand-500 flex items-center justify-center text-lg">
            <i class="fa-solid fa-clipboard-user"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Kehadiran Pelatih</p>
            <h3 class="text-lg font-black text-dark-text mt-0.5"><?= $totalAttendanceAll ?> Kehadiran</h3>
            <span class="text-[9px] text-dark-muted"><?= $monthsList[$selectedMonth] ?> <?= $selectedYear ?></span>
        </div>
    </div>

    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-hand-holding-dollar"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Pengeluaran Fee</p>
            <h3 class="text-lg font-black text-emerald-400 mt-0.5"><?= formatRupiah($totalGajiAll) ?></h3>
            <span class="text-[9px] text-dark-muted"><?= $monthsList[$selectedMonth] ?> <?= $selectedYear ?></span>
        </div>
    </div>

    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4 sm:col-span-2 lg:col-span-1">
        <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-user-check"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Rata-rata Gaji Pelatih</p>
            <h3 class="text-lg font-black text-dark-text mt-0.5">
                <?= formatRupiah(count($payrollList) > 0 ? $totalGajiAll / count($payrollList) : 0) ?>
            </h3>
            <span class="text-[9px] text-dark-muted">Bulan ini</span>
        </div>
    </div>
</div>

<!-- Filters Panel -->
<div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl mb-8">
    <h3 class="text-base font-bold text-dark-text mb-6 flex items-center gap-2 border-b border-dark-border pb-3">
        <i class="fa-solid fa-filter text-brand-500"></i>
        <span>Pilih Periode Laporan Bulanan</span>
    </h3>

    <form action="gaji_pelatih.php" method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Bulan Periode Gaji</label>
            <select name="month" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                <?php foreach ($monthsList as $num => $name): ?>
                    <option value="<?= $num ?>" <?= $selectedMonth === $num ? 'selected' : '' ?>><?= $name ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tahun</label>
            <select name="year" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                <?php 
                $startYear = 2023;
                $endYear = (int)date('Y') + 5;
                for ($y = $startYear; $y <= $endYear; $y++): 
                ?>
                    <option value="<?= $y ?>" <?= $selectedYear === $y ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="flex items-end gap-2 pt-2 sm:pt-0">
            <button type="submit" class="w-full bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition-all shadow-md shadow-brand-500/10 h-[38px] flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-rotate"></i>
                <span>Tampilkan Laporan</span>
            </button>
            <a href="gaji_pelatih.php" class="bg-dark-border text-dark-text text-xs font-semibold px-4 py-2.5 rounded-xl hover:bg-dark-border/80 transition-all h-[38px] flex items-center justify-center">Reset</a>
        </div>
    </form>
</div>

<!-- Payroll Table List -->
<div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl mb-8">
    <div class="px-6 py-4 border-b border-dark-border bg-dark-base/35 flex items-center justify-between">
        <span class="text-xs font-bold text-dark-text uppercase tracking-wider">Rekapitulasi Gaji Pelatih</span>
        <span class="text-[10px] text-dark-muted">Periode: <?= $monthsList[$selectedMonth] ?> <?= $selectedYear ?></span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-dark-border bg-dark-base/55 text-xs">
                    <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider">Pelatih</th>
                    <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center">Kehadiran (Hadir)</th>
                    <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-right">Total Honor</th>
                    <th class="px-6 py-4 font-bold text-dark-muted uppercase tracking-wider text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-dark-border/60 text-xs">
                <?php if (empty($payrollList)): ?>
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-dark-muted">Tidak ada pelatih aktif yang ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payrollList as $row): ?>
                        <tr class="hover:bg-dark-border/20 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500">
                                        <i class="fa-solid fa-yin-yang text-xs"></i>
                                    </div>
                                    <span class="font-bold text-dark-text"><?= htmlspecialchars($row['nama_pelatih']) ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center font-semibold text-dark-text">
                                <?= $row['total_hadir'] ?> Sesi
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-emerald-400">
                                <?= formatRupiah($row['total_gaji']) ?>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-2">
                                    <button onclick="toggleDetail(<?= $row['id_pelatih'] ?>)" class="inline-flex items-center gap-1.5 bg-brand-500/10 border border-brand-500/20 text-brand-500 hover:bg-brand-500 hover:text-white text-[10px] font-bold px-3 py-1.5 rounded-lg transition-all active:scale-[0.98]">
                                        <i class="fa-solid fa-chevron-down text-[9px] transition-transform duration-200" id="icon-<?= $row['id_pelatih'] ?>"></i>
                                        <span>Rincian Absen</span>
                                    </button>
                                    <a href="cetak_slip_gaji.php?id_pelatih=<?= $row['id_pelatih'] ?>&month=<?= $selectedMonth ?>&year=<?= $selectedYear ?>" target="_blank" class="inline-flex items-center gap-1.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white text-[10px] font-bold px-3 py-1.5 rounded-lg transition-all active:scale-[0.98]">
                                        <i class="fa-solid fa-print"></i>
                                        <span>Cetak Slip</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- Collapsible Detail Attendance Row -->
                        <tr id="detail-<?= $row['id_pelatih'] ?>" class="hidden bg-dark-base/40">
                            <td colspan="4" class="px-6 py-4">
                                <div class="p-4 rounded-xl border border-dark-border/60 bg-dark-card/50 space-y-3">
                                    <div class="text-[10px] font-bold text-brand-500 uppercase tracking-widest flex items-center gap-1.5 pb-2 border-b border-dark-border/40">
                                        <i class="fa-solid fa-list-check"></i>
                                        <span>Detail Kehadiran Bulan Ini</span>
                                    </div>
                                    
                                    <?php 
                                    $myBreakdowns = isset($breakdownsByCoach[$row['id_pelatih']]) ? $breakdownsByCoach[$row['id_pelatih']] : [];
                                    if (empty($myBreakdowns)): 
                                    ?>
                                        <p class="text-xs text-dark-muted py-2">Tidak ada data kehadiran (Hadir) pada periode ini.</p>
                                    <?php else: ?>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                            <?php foreach ($myBreakdowns as $b): ?>
                                                <div class="p-3 rounded-xl border border-dark-border/50 bg-dark-base/40 flex items-center justify-between text-xs gap-4">
                                                    <div>
                                                        <h5 class="font-bold text-dark-text"><?= htmlspecialchars($b['nama_cabang']) ?></h5>
                                                        <div class="flex items-center gap-2 mt-1">
                                                            <span class="text-[9px] text-dark-muted"><?= date('d/m/Y', strtotime($b['tanggal'])) ?></span>
                                                            <span class="w-1.5 h-1.5 rounded-full bg-dark-border"></span>
                                                            <span class="text-[9px] text-dark-muted"><?= $b['tipe_cabang'] ?></span>
                                                        </div>
                                                    </div>
                                                    <span class="font-bold text-emerald-400 text-xs"><?= formatRupiah($b['gaji_pelatih']) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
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
                Halaman <strong class="text-dark-text"><?= $page ?></strong> dari <strong class="text-dark-text"><?= $totalPages ?></strong> (Total <strong class="text-dark-text"><?= $totalPayrollCoaches ?></strong> pelatih)
            </span>
            <div class="flex items-center gap-1.5">
                <?php 
                if (!function_exists('getPageUrl')) {
                    function getPageUrl($p) {
                        $query = $_GET;
                        $query['page'] = $p;
                        return 'gaji_pelatih.php?' . http_build_query($query);
                    }
                }
                ?>
                <!-- Prev Button -->
                <?php if ($page > 1): ?>
                    <a href="<?= getPageUrl($page - 1) ?>" class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border text-dark-muted hover:text-white hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-left"></i></a>
                <?php else: ?>
                    <span class="w-8 h-8 rounded-lg bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-left"></i></span>
                <?php endif; ?>

                <!-- Pages -->
                <?php for ($p = 1; $p <= $totalPages; $p++): 
                    $activeClass = ($p === $page) ? 'bg-brand-500 border-brand-500 text-white' : 'bg-dark-base border-dark-border text-dark-muted hover:text-white';
                ?>
                    <a href="<?= getPageUrl($p) ?>" class="w-8 h-8 rounded-lg border flex items-center justify-center transition-all font-bold text-xs <?= $activeClass ?>"><?= $p ?></a>
                <?php endfor; ?>

                <!-- Next Button -->
                <?php if ($page < $totalPages): ?>
                    <a href="<?= getPageUrl($page + 1) ?>" class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border text-dark-muted hover:text-white hover:border-brand-500 flex items-center justify-center transition-all font-bold text-xs"><i class="fa-solid fa-chevron-right"></i></a>
                <?php else: ?>
                    <span class="w-8 h-8 rounded-lg bg-dark-base/40 border border-dark-border/40 text-dark-muted/40 flex items-center justify-center font-bold text-xs cursor-not-allowed"><i class="fa-solid fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function toggleDetail(id) {
    const detailRow = document.getElementById('detail-' + id);
    const icon = document.getElementById('icon-' + id);
    if (detailRow) {
        detailRow.classList.toggle('hidden');
        if (icon) {
            icon.classList.toggle('rotate-180');
        }
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
