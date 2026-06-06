<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Handle POST actions for Bookkeeping
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    if ($action === 'add_expense') {
        $tanggal = $_POST['tanggal'];
        $keterangan = trim($_POST['keterangan']);
        $nominal = (float)$_POST['nominal'];
        
        if (empty($tanggal) || empty($keterangan) || $nominal <= 0) {
            setFlashMessage('error', 'Semua kolom wajib diisi dan nominal harus lebih besar dari 0!');
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO pengeluaran (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                $stmt->execute([$tanggal, $keterangan, $nominal]);
                setFlashMessage('success', 'Pengeluaran klub berhasil dicatat.');
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal mencatat pengeluaran: ' . $e->getMessage());
            }
        }
        redirectReferer('laporan.php?tab=klub');
        exit;
    } elseif ($action === 'add_income') {
        $tanggal = $_POST['tanggal'];
        $keterangan = trim($_POST['keterangan']);
        $nominal = (float)$_POST['nominal'];
        
        if (empty($tanggal) || empty($keterangan) || $nominal <= 0) {
            setFlashMessage('error', 'Semua kolom wajib diisi dan nominal harus lebih besar dari 0!');
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO pemasukan (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                $stmt->execute([$tanggal, $keterangan, $nominal]);
                setFlashMessage('success', 'Pemasukan klub berhasil dicatat.');
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal mencatat pemasukan: ' . $e->getMessage());
            }
        }
        redirectReferer('laporan.php?tab=klub');
        exit;
    } elseif ($action === 'edit_transaction') {
        $id = (int)$_POST['id'];
        $tipe = $_POST['tipe']; // 'Umum' (pemasukan) or 'Operasional' (pengeluaran)
        $tanggal = $_POST['tanggal'];
        $keterangan = trim($_POST['keterangan']);
        $nominal = (float)$_POST['nominal'];
        
        if (empty($tanggal) || empty($keterangan) || $nominal <= 0) {
            setFlashMessage('error', 'Semua kolom wajib diisi dan nominal harus lebih besar dari 0!');
        } else {
            try {
                if ($tipe === 'Umum') {
                    $stmt = $db->prepare("UPDATE pemasukan SET tanggal = ?, keterangan = ?, nominal = ? WHERE id = ?");
                    $stmt->execute([$tanggal, $keterangan, $nominal, $id]);
                    setFlashMessage('success', 'Transaksi pemasukan berhasil diperbarui.');
                } elseif ($tipe === 'Operasional') {
                    $stmt = $db->prepare("UPDATE pengeluaran SET tanggal = ?, keterangan = ?, nominal = ? WHERE id = ?");
                    $stmt->execute([$tanggal, $keterangan, $nominal, $id]);
                    setFlashMessage('success', 'Transaksi pengeluaran berhasil diperbarui.');
                } else {
                    setFlashMessage('error', 'Tipe transaksi tidak valid.');
                }
            } catch (PDOException $e) {
                setFlashMessage('error', 'Gagal memperbarui transaksi: ' . $e->getMessage());
            }
        }
        redirectReferer('laporan.php?tab=klub');
        exit;
    }
}

// Handle Delete actions
if (isset($_GET['delete_expense'])) {
    $id = (int)$_GET['delete_expense'];
    try {
        $stmt = $db->prepare("DELETE FROM pengeluaran WHERE id = ?");
        $stmt->execute([$id]);
        setFlashMessage('success', 'Catatan pengeluaran berhasil dihapus.');
    } catch (PDOException $e) {
        setFlashMessage('error', 'Gagal menghapus catatan pengeluaran.');
    }
    redirectReferer('laporan.php?tab=klub');
    exit;
}

if (isset($_GET['delete_income'])) {
    $id = (int)$_GET['delete_income'];
    try {
        $stmt = $db->prepare("DELETE FROM pemasukan WHERE id = ?");
        $stmt->execute([$id]);
        setFlashMessage('success', 'Catatan pemasukan berhasil dihapus.');
    } catch (PDOException $e) {
        setFlashMessage('error', 'Gagal menghapus catatan pemasukan.');
    }
    redirectReferer('laporan.php?tab=klub');
    exit;
}

// Active Tab: 'klub' or 'kejuaraan'
$activeTab = $_GET['tab'] ?? 'klub';
if ($activeTab !== 'klub' && $activeTab !== 'kejuaraan') {
    $activeTab = 'klub';
}

// Handle filter inputs
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // Default first day of month
$endDate = $_GET['end_date'] ?? date('Y-m-d');     // Default today
$searchStudent = $_GET['search_student'] ?? '';

if ($activeTab === 'klub') {
    // 1. Calculate Pemasukan Klub
    $incomeQuery = $db->prepare("SELECT SUM(asis.nominal_bayar) FROM absen_siswa asis JOIN cabang c ON asis.id_cabang = c.id WHERE asis.status_bayar = 'Lunas' AND c.tipe = 'Klub' AND asis.tanggal BETWEEN ? AND ?");
    $incomeQuery->execute([$startDate, $endDate]);
    $totalTrainingIncome = $incomeQuery->fetchColumn() ?? 0;

    $generalIncomeQuery = $db->prepare("SELECT SUM(nominal) FROM pemasukan WHERE id NOT IN (SELECT id_pemasukan FROM pertandingan WHERE id_pemasukan IS NOT NULL) AND tanggal BETWEEN ? AND ?");
    $generalIncomeQuery->execute([$startDate, $endDate]);
    $totalGeneralIncome = $generalIncomeQuery->fetchColumn() ?? 0;

    $totalIncome = $totalTrainingIncome + $totalGeneralIncome;

    // 2. Calculate Pengeluaran Klub (General Operational + Club Coach Salary)
    $expenseQuery = $db->prepare("SELECT SUM(nominal) FROM pengeluaran WHERE id NOT IN (SELECT id_pengeluaran FROM pertandingan WHERE id_pengeluaran IS NOT NULL) AND tanggal BETWEEN ? AND ?");
    $expenseQuery->execute([$startDate, $endDate]);
    $totalGeneralExpense = $expenseQuery->fetchColumn() ?? 0;

    $coachSalaryQuery = $db->prepare("SELECT SUM(c.gaji_pelatih) FROM absen_pelatih ap JOIN cabang c ON ap.id_cabang = c.id WHERE ap.status = 'Hadir' AND c.tipe = 'Klub' AND ap.tanggal BETWEEN ? AND ?");
    $coachSalaryQuery->execute([$startDate, $endDate]);
    $totalClubCoachSalary = $coachSalaryQuery->fetchColumn() ?? 0;

    $totalExpense = $totalGeneralExpense + $totalClubCoachSalary;

    // 3. Calculate Outstanding Tunggakan Klub
    $totalOutstandingAllTime = $db->query("SELECT SUM(asis.nominal_bayar) FROM absen_siswa asis JOIN cabang c ON asis.id_cabang = c.id WHERE asis.status_bayar = 'Belum Bayar' AND c.tipe = 'Klub'")->fetchColumn() ?? 0;

    // 4. Fetch Combined Cash Flow List
    $paramsPayments = [];
    $sqlPayments = "
        (SELECT 
            asis.tanggal, 
            'Kehadiran' AS tipe, 
            a.nama_atlet AS keterangan, 
            sl.nama_sesi AS sub_keterangan, 
            asis.nominal_bayar AS nominal, 
            'debit' AS jenis,
            asis.id AS ref_id
        FROM absen_siswa asis
        JOIN atlet a ON asis.id_atlet = a.id
        JOIN sesi_latihan sl ON asis.id_sesi = sl.id
        JOIN cabang c ON asis.id_cabang = c.id
        WHERE asis.status_bayar = 'Lunas' AND c.tipe = 'Klub' AND asis.tanggal BETWEEN ? AND ? " . (!empty($searchStudent) ? " AND a.nama_atlet LIKE ?" : "") . ")
        
        UNION ALL
        
        (SELECT 
            tanggal, 
            'Umum' AS tipe, 
            keterangan AS keterangan, 
            '' AS sub_keterangan, 
            nominal AS nominal, 
            'debit' AS jenis,
            id AS ref_id
        FROM pemasukan
        WHERE id NOT IN (SELECT id_pemasukan FROM pertandingan WHERE id_pemasukan IS NOT NULL)
          AND tanggal BETWEEN ? AND ? " . (!empty($searchStudent) ? " AND keterangan LIKE ?" : "") . ")
        
        UNION ALL
        
        (SELECT 
            tanggal, 
            'Operasional' AS tipe, 
            keterangan AS keterangan, 
            '' AS sub_keterangan, 
            nominal AS nominal, 
            'kredit' AS jenis,
            id AS ref_id
        FROM pengeluaran
        WHERE id NOT IN (SELECT id_pengeluaran FROM pertandingan WHERE id_pengeluaran IS NOT NULL)
          AND tanggal BETWEEN ? AND ? " . (!empty($searchStudent) ? " AND keterangan LIKE ?" : "") . ")
        
        UNION ALL
        
        (SELECT 
            ap.tanggal, 
            'Gaji Pelatih' AS tipe, 
            p.nama_pelatih AS keterangan, 
            CONCAT(c.nama_cabang, ' (Gaji)') AS sub_keterangan, 
            c.gaji_pelatih AS nominal, 
            'kredit' AS jenis,
            ap.id AS ref_id
        FROM absen_pelatih ap
        JOIN pelatih p ON ap.id_pelatih = p.id
        JOIN cabang c ON ap.id_cabang = c.id
        WHERE ap.status = 'Hadir' AND c.tipe = 'Klub' AND ap.tanggal BETWEEN ? AND ? " . (!empty($searchStudent) ? " AND p.nama_pelatih LIKE ?" : "") . ")
        
        ORDER BY tanggal DESC, ref_id DESC
    ";

    $paramsPayments[] = $startDate;
    $paramsPayments[] = $endDate;
    if (!empty($searchStudent)) $paramsPayments[] = '%' . $searchStudent . '%';

    $paramsPayments[] = $startDate;
    $paramsPayments[] = $endDate;
    if (!empty($searchStudent)) $paramsPayments[] = '%' . $searchStudent . '%';

    $paramsPayments[] = $startDate;
    $paramsPayments[] = $endDate;
    if (!empty($searchStudent)) $paramsPayments[] = '%' . $searchStudent . '%';

    $paramsPayments[] = $startDate;
    $paramsPayments[] = $endDate;
    if (!empty($searchStudent)) $paramsPayments[] = '%' . $searchStudent . '%';



    $sqlTunggakan = "SELECT asis.*, a.nama_atlet, sl.nama_sesi 
                     FROM absen_siswa asis
                     JOIN atlet a ON asis.id_atlet = a.id
                     JOIN sesi_latihan sl ON asis.id_sesi = sl.id
                     JOIN cabang c ON asis.id_cabang = c.id
                     WHERE asis.status_bayar = 'Belum Bayar' AND c.tipe = 'Klub'
                     ORDER BY asis.tanggal DESC, a.nama_atlet ASC";
    $tunggakanList = $db->query($sqlTunggakan)->fetchAll();

} else {
    // Kejuaraan
    // 1. Calculate Pemasukan Kejuaraan
    $championshipIncomeQuery = $db->prepare("SELECT SUM(nominal) FROM pemasukan WHERE id IN (SELECT id_pemasukan FROM pertandingan WHERE id_pemasukan IS NOT NULL) AND tanggal BETWEEN ? AND ?");
    $championshipIncomeQuery->execute([$startDate, $endDate]);
    $totalIncome = $championshipIncomeQuery->fetchColumn() ?? 0;

    // 2. Calculate Pengeluaran Kejuaraan
    $championshipExpenseQuery = $db->prepare("SELECT SUM(nominal) FROM pengeluaran WHERE id IN (SELECT id_pengeluaran FROM pertandingan WHERE id_pengeluaran IS NOT NULL) AND tanggal BETWEEN ? AND ?");
    $championshipExpenseQuery->execute([$startDate, $endDate]);
    $totalExpense = $championshipExpenseQuery->fetchColumn() ?? 0;

    // 3. Calculate Outstanding Tunggakan Kejuaraan
    $totalOutstandingAllTime = $db->query("SELECT SUM(biaya_pendaftaran - nominal_dibayar) FROM pertandingan WHERE status_pembayaran != 'Lunas' AND tipe_pembayaran = 'Atlet Mandiri'")->fetchColumn() ?? 0;

    // 4. Fetch Combined Cash Flow List
    $paramsPayments = [];
    $sqlPayments = "
        (SELECT 
            p.tanggal, 
            'Registrasi' AS tipe, 
            pt.nama_pertandingan AS keterangan, 
            a.nama_atlet AS sub_keterangan, 
            p.nominal AS nominal, 
            'debit' AS jenis,
            p.id AS ref_id
        FROM pemasukan p
        JOIN pertandingan pt ON p.id = pt.id_pemasukan
        JOIN atlet a ON pt.id_atlet = a.id
        WHERE p.tanggal BETWEEN ? AND ? " . (!empty($searchStudent) ? " AND a.nama_atlet LIKE ?" : "") . ")
        
        UNION ALL
        
        (SELECT 
            pg.tanggal, 
            'Biaya Event' AS tipe, 
            pt.nama_pertandingan AS keterangan, 
            a.nama_atlet AS sub_keterangan, 
            pg.nominal AS nominal, 
            'kredit' AS jenis,
            pg.id AS ref_id
        FROM pengeluaran pg
        JOIN pertandingan pt ON pg.id = pt.id_pengeluaran
        JOIN atlet a ON pt.id_atlet = a.id
        WHERE pg.tanggal BETWEEN ? AND ? " . (!empty($searchStudent) ? " AND a.nama_atlet LIKE ?" : "") . ")
        
        ORDER BY tanggal DESC, ref_id DESC
    ";

    $paramsPayments[] = $startDate;
    $paramsPayments[] = $endDate;
    if (!empty($searchStudent)) $paramsPayments[] = '%' . $searchStudent . '%';

    $paramsPayments[] = $startDate;
    $paramsPayments[] = $endDate;
    if (!empty($searchStudent)) $paramsPayments[] = '%' . $searchStudent . '%';

    // 5. Fetch Tunggakan List
    $sqlTunggakan = "
        SELECT 
            pt.id,
            pt.nama_pertandingan AS nama_sesi, 
            pt.tanggal, 
            (pt.biaya_pendaftaran - pt.nominal_dibayar) AS nominal_bayar,
            a.nama_atlet
        FROM pertandingan pt
        JOIN atlet a ON pt.id_atlet = a.id
        WHERE pt.status_pembayaran != 'Lunas' AND pt.tipe_pembayaran = 'Atlet Mandiri'
        ORDER BY pt.tanggal DESC, a.nama_atlet ASC
    ";
    $tunggakanList = $db->query($sqlTunggakan)->fetchAll();
}

// 6. Unified Paginated Combined Cash Flow Query
$limit = 10;
$sqlCountPayments = "SELECT COUNT(*) FROM (" . $sqlPayments . ") AS union_table";
$stmtCount = $db->prepare($sqlCountPayments);
$stmtCount->execute($paramsPayments);
$totalPayments = $stmtCount->fetchColumn();

$totalPages = ceil($totalPayments / $limit);
if ($totalPages < 1) $totalPages = 1;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

// Append LIMIT and OFFSET to combined query
$sqlPaymentsPaged = $sqlPayments . " LIMIT ? OFFSET ?";
$paramsPaymentsPaged = $paramsPayments;
$paramsPaymentsPaged[] = $limit;
$paramsPaymentsPaged[] = $offset;

$stmtPayments = $db->prepare($sqlPaymentsPaged);
$paramIdx = 1;
foreach ($paramsPaymentsPaged as $paramVal) {
    if (is_int($paramVal)) {
        $stmtPayments->bindValue($paramIdx++, $paramVal, PDO::PARAM_INT);
    } else {
        $stmtPayments->bindValue($paramIdx++, $paramVal, PDO::PARAM_STR);
    }
}
$stmtPayments->execute();
$paymentsList = $stmtPayments->fetchAll();

$netBalance = $totalIncome - $totalExpense;

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title Section -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">
        <?= $activeTab === 'klub' ? 'Laporan & Kas Klub' : 'Keuangan Kejuaraan & Event' ?>
    </h2>
    <p class="text-sm text-dark-muted">
        <?= $activeTab === 'klub' 
            ? 'Pantau pendapatan latihan harian dan pengeluaran operasional klub pusat.' 
            : 'Kelola kas pemasukan dan pengeluaran khusus untuk kejuaraan dan event.' ?>
    </p>
</div>

<!-- Financial Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <!-- Box 1: Pendapatan Lunas -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-wallet"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Pendapatan</p>
            <h3 class="text-lg font-black text-dark-text mt-0.5"><?= formatRupiah($totalIncome) ?></h3>
            <span class="text-[9px] text-dark-muted">Terfilter</span>
        </div>
    </div>

    <!-- Box 2: Pengeluaran -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-receipt"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Pengeluaran</p>
            <h3 class="text-lg font-black text-dark-text mt-0.5"><?= formatRupiah($totalExpense) ?></h3>
            <span class="text-[9px] text-dark-muted">Terfilter</span>
        </div>
    </div>

    <!-- Box 3: Saldo Bersih -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-scale-balanced"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Saldo Bersih</p>
            <h3 class="text-lg font-black <?= $netBalance >= 0 ? 'text-emerald-400' : 'text-rose-400' ?> mt-0.5"><?= formatRupiah($netBalance) ?></h3>
            <span class="text-[9px] text-dark-muted">Terfilter</span>
        </div>
    </div>

    <!-- Box 4: Total Tunggakan Aktif -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-exclamation-triangle"></i>
        </div>
        <div>
            <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Tunggakan Aktif</p>
            <h3 class="text-lg font-black text-rose-400 mt-0.5"><?= formatRupiah($totalOutstandingAllTime) ?></h3>
            <span class="text-[9px] text-dark-muted">Semua</span>
        </div>
    </div>
</div>

    <!-- Filter Laporan -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl mb-6">
        <h3 class="text-sm font-bold text-dark-text mb-4 flex items-center gap-2 border-b border-dark-border/40 pb-2">
            <i class="fa-solid fa-filter text-brand-500"></i>
            <span>Filter Laporan (<?= $activeTab === 'klub' ? 'Klub' : 'Kejuaraan' ?>)</span>
        </h3>

        <form action="laporan.php" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tanggal Selesai</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Nama Siswa / Keterangan</label>
                <input type="text" name="search_student" value="<?= htmlspecialchars($searchStudent) ?>" placeholder="Cari nama..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-4 py-3 rounded-xl transition-all shadow-md shadow-brand-500/10 h-[38px] flex items-center justify-center whitespace-nowrap">Filter</button>
                <a href="laporan.php?tab=<?= htmlspecialchars($activeTab) ?>" class="bg-dark-border text-dark-text text-xs font-semibold px-4 py-3 rounded-xl hover:bg-dark-border/80 transition-all h-[38px] flex items-center justify-center whitespace-nowrap">Reset</a>
            </div>
        </form>
    </div>

<!-- Table Section (Full Width) -->
<div class="space-y-6 mb-8">
    <!-- Cash Flow Table -->
    <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
        <div class="px-6 py-4 border-b border-dark-border bg-dark-base/35 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <span class="text-xs font-bold text-dark-text uppercase tracking-wider">Arus Kas Keuangan (Buku Kas)</span>
                <span class="text-[10px] text-dark-muted">Ditemukan <?= $totalPayments ?> transaksi</span>
            </div>
            <button onclick="openAddModal()" class="bg-brand-500 hover:bg-brand-600 text-white text-[11px] font-bold px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5 active:scale-95 shadow-md shadow-brand-500/10">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span>Catat Transaksi</span>
            </button>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border bg-dark-base/55 text-[11px]">
                        <th class="px-3 py-3.5 font-bold text-dark-muted uppercase tracking-wider">Tanggal</th>
                        <th class="px-3 py-3.5 font-bold text-dark-muted uppercase tracking-wider">Tipe</th>
                        <th class="px-3 py-3.5 font-bold text-dark-muted uppercase tracking-wider">Sumber / Keterangan</th>
                        <th class="px-3 py-3.5 font-bold text-dark-muted uppercase tracking-wider">Detail</th>
                        <th class="px-3 py-3.5 font-bold text-dark-muted uppercase tracking-wider text-right">Aliran Dana</th>
                        <th class="px-3 py-3.5 font-bold text-dark-muted uppercase tracking-wider text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/60 text-xs">
                    <?php if (empty($paymentsList)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-dark-muted">Tidak ada transaksi ditemukan pada periode terfilter.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($paymentsList as $row): ?>
                            <tr class="hover:bg-dark-border/20 transition-colors duration-150">
                                <td class="px-3 py-3 whitespace-nowrap font-semibold text-dark-text">
                                    <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap font-medium">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold 
                                        <?= $row['jenis'] === 'debit' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20' ?>">
                                        <?= $row['tipe'] ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3 font-bold text-dark-text break-words max-w-[180px]">
                                    <?= htmlspecialchars($row['keterangan']) ?>
                                </td>
                                <td class="px-3 py-3 text-dark-muted font-medium break-words max-w-[130px]">
                                    <?= htmlspecialchars($row['sub_keterangan'] ?: '-') ?>
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    <span class="font-bold text-xs <?= $row['jenis'] === 'debit' ? 'text-emerald-400' : 'text-rose-400' ?>">
                                        <?= ($row['jenis'] === 'debit' ? '+' : '-') . ' ' . formatRupiah($row['nominal']) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <?php if ($row['tipe'] === 'Operasional' || $row['tipe'] === 'Umum'): ?>
                                        <button onclick="openEditModal(<?= $row['ref_id'] ?>, '<?= $row['tipe'] ?>', '<?= $row['tanggal'] ?>', '<?= htmlspecialchars($row['keterangan'], ENT_QUOTES) ?>', <?= $row['nominal'] ?>)" class="inline-flex w-6 h-6 rounded bg-brand-500/10 border border-brand-500/20 text-brand-400 hover:bg-brand-500 hover:text-white items-center justify-center transition-all align-middle" title="Edit">
                                            <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                                        </button>
                                        <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus catatan transaksi ini?', 'laporan.php?<?= $row['tipe'] === 'Umum' ? 'delete_income' : 'delete_expense' ?>=<?= $row['ref_id'] ?>')" class="ml-1 inline-flex w-6 h-6 rounded bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white items-center justify-center transition-all align-middle" title="Hapus">
                                            <i class="fa-solid fa-trash text-[10px]"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-dark-muted/40">-</span>
                                    <?php endif; ?>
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
                    Halaman <strong class="text-dark-text"><?= $page ?></strong> dari <strong class="text-dark-text"><?= $totalPages ?></strong> (Total <strong class="text-dark-text"><?= $totalPayments ?></strong> transaksi)
                </span>
                <div class="flex items-center gap-1.5">
                    <?php 
                    if (!function_exists('getPageUrl')) {
                        function getPageUrl($p) {
                            $query = $_GET;
                            $query['page'] = $p;
                            return 'laporan.php?' . http_build_query($query);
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
</div>

<!-- Active Outstanding (Tunggakan Aktif) Panel (Full Width) -->
<div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl space-y-4">
    <div class="border-b border-dark-border pb-3 flex items-center justify-between">
        <h3 class="text-base font-bold text-dark-text flex items-center gap-2">
            <i class="fa-solid fa-receipt text-rose-500"></i>
            <span>Tunggakan <?= $activeTab === 'klub' ? 'Latihan' : 'Kejuaraan' ?></span>
        </h3>
        <span class="bg-rose-500/10 border border-rose-500/20 text-rose-400 text-[10px] font-bold px-2 py-0.5 rounded-full">
            <?= count($tunggakanList) ?> Data
        </span>
    </div>

    <p class="text-xs text-dark-muted">
        <?= $activeTab === 'klub' 
            ? 'Daftar atlet yang belum melunasi biaya kehadiran harian latihan.' 
            : 'Daftar atlet mandiri yang masih memiliki sisa tagihan registrasi event kejuaraan.' ?>
    </p>

    <?php if (empty($tunggakanList)): ?>
        <div class="py-10 text-center text-sm text-dark-muted">
            <i class="fa-solid fa-face-smile text-3xl text-emerald-400 mb-3"></i>
            <p>Hebat! Tidak ada tunggakan saat ini.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 max-h-[450px] overflow-y-auto pr-1">
            <?php 
            foreach ($tunggakanList as $tung):
                $formattedDate = date('d-m-Y', strtotime($tung['tanggal']));
                $amountStr = formatRupiah($tung['nominal_bayar']);
                
                if ($activeTab === 'klub') {
                    $waText = "Halo, kami dari pengurus Klub Silat SSJ ingin mengingatkan perihal uang latihan atlet atas nama *" . $tung['nama_atlet'] . "* pada tanggal *" . $formattedDate . "* (" . $tung['nama_sesi'] . ") sebesar *" . $amountStr . "* yang statusnya masih belum lunas. Mohon untuk segera diselesaikan. Terima kasih.";
                } else {
                    $waText = "Halo, kami dari pengurus Klub Silat SSJ ingin mengingatkan perihal sisa tagihan pendaftaran kejuaraan *" . $tung['nama_sesi'] . "* untuk atlet atas nama *" . $tung['nama_atlet'] . "* sebesar *" . $amountStr . "*. Mohon untuk dapat dilunasi. Terima kasih.";
                }
                $waUrl = "https://api.whatsapp.com/send?text=" . urlencode($waText);
            ?>
                <div class="p-3.5 rounded-xl border border-dark-border bg-dark-base/30 flex flex-col justify-between space-y-3">
                    <div class="flex items-start justify-between gap-2 text-xs">
                        <div>
                            <h4 class="font-bold text-dark-text"><?= htmlspecialchars($tung['nama_atlet']) ?></h4>
                            <p class="text-[10px] text-dark-muted mt-0.5">
                                <?= $activeTab === 'klub' ? 'Sesi' : 'Event' ?>: <?= htmlspecialchars($tung['nama_sesi']) ?>
                            </p>
                            <p class="text-[9px] text-dark-muted/80">Tanggal: <?= date('d/m/Y', strtotime($tung['tanggal'])) ?></p>
                        </div>
                        <span class="font-black text-rose-400 text-xs shrink-0"><?= formatRupiah($tung['nominal_bayar']) ?></span>
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-2.5 border-t border-dark-border/50">
                        <?php if ($activeTab === 'klub'): ?>
                            <a href="absen_siswa.php" class="text-[10px] font-bold text-dark-muted hover:text-dark-text transition-colors">
                                <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i> Buka Kas
                            </a>
                        <?php else: ?>
                            <a href="kejuaraan.php?tab=keuangan" class="text-[10px] font-bold text-dark-muted hover:text-dark-text transition-colors">
                                <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i> Cicil
                            </a>
                        <?php endif; ?>
                        
                        <a href="<?= $waUrl ?>" target="_blank" class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white text-[10px] font-extrabold px-3 py-1.5 rounded-lg transition-all flex items-center gap-1 active:scale-[0.98]">
                            <i class="fa-brands fa-whatsapp"></i> Tagih
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Tambah Transaksi -->
<div id="add-transaction-modal" class="hidden fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm animate-fade-in">
    <div class="bg-dark-card border border-dark-border w-full max-w-md rounded-2xl overflow-hidden shadow-2xl flex flex-col">
        <div class="px-6 py-4 border-b border-dark-border/60 bg-dark-base/40 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-dark-text tracking-tight uppercase flex items-center gap-2">
                <i class="fa-solid fa-circle-plus text-brand-500"></i>
                <span>Catat Transaksi Baru</span>
            </h3>
            <button onclick="closeAddModal()" class="text-dark-muted hover:text-white transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="laporan.php" method="POST" class="p-6 space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" id="add-action-field" value="add_income">
            
            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tipe Transaksi</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex items-center justify-center gap-2 p-3 rounded-xl border border-dark-border bg-dark-base/30 text-xs font-semibold text-dark-text cursor-pointer hover:bg-dark-border/30 transition-all" id="label-type-income">
                        <input type="radio" name="tipe_radio" value="income" checked class="hidden" onchange="toggleAddType('income')">
                        <i class="fa-solid fa-arrow-trend-up text-emerald-400"></i>
                        <span>Pemasukan</span>
                    </label>
                    <label class="flex items-center justify-center gap-2 p-3 rounded-xl border border-dark-border bg-dark-base/30 text-xs font-semibold text-dark-muted cursor-pointer hover:bg-dark-border/30 transition-all" id="label-type-expense">
                        <input type="radio" name="tipe_radio" value="expense" class="hidden" onchange="toggleAddType('expense')">
                        <i class="fa-solid fa-arrow-trend-down text-rose-400"></i>
                        <span>Pengeluaran</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tanggal</label>
                <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Keterangan / Sumber</label>
                <input type="text" name="keterangan" placeholder="Contoh: Iuran Sponsor, Alat Latihan Baru, dll." required class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all placeholder:text-dark-muted/50">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Nominal (Rp)</label>
                <input type="number" name="nominal" placeholder="0" min="1" required class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeAddModal()" class="flex-1 bg-dark-border hover:bg-dark-border/80 border border-dark-border text-dark-text font-semibold text-xs py-2.5 rounded-xl transition-all">Batal</button>
                <button type="submit" class="flex-1 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs py-2.5 rounded-xl transition-all shadow-md shadow-brand-500/10">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Transaksi -->
<div id="edit-transaction-modal" class="hidden fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm animate-fade-in">
    <div class="bg-dark-card border border-dark-border w-full max-w-md rounded-2xl overflow-hidden shadow-2xl flex flex-col">
        <div class="px-6 py-4 border-b border-dark-border/60 bg-dark-base/40 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-dark-text tracking-tight uppercase flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-brand-500"></i>
                <span>Edit Transaksi</span>
            </h3>
            <button onclick="closeEditModal()" class="text-dark-muted hover:text-white transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="laporan.php" method="POST" class="p-6 space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
            <input type="hidden" name="action" value="edit_transaction">
            <input type="hidden" name="id" id="edit-id-field">
            <input type="hidden" name="tipe" id="edit-tipe-field">
            
            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tipe Transaksi</label>
                <div class="p-3 rounded-xl border border-dark-border bg-dark-base/20 text-xs font-bold text-dark-text flex items-center gap-2" id="edit-tipe-badge">
                    <!-- Dynamic Badge -->
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tanggal</label>
                <input type="date" name="tanggal" id="edit-tanggal-field" required class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Keterangan / Sumber</label>
                <input type="text" name="keterangan" id="edit-keterangan-field" required class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
            </div>

            <div>
                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Nominal (Rp)</label>
                <input type="number" name="nominal" id="edit-nominal-field" min="1" required class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeEditModal()" class="flex-1 bg-dark-border hover:bg-dark-border/80 border border-dark-border text-dark-text font-semibold text-xs py-2.5 rounded-xl transition-all">Batal</button>
                <button type="submit" class="flex-1 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs py-2.5 rounded-xl transition-all shadow-md shadow-brand-500/10">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('add-transaction-modal').classList.remove('hidden');
}
function closeAddModal() {
    document.getElementById('add-transaction-modal').classList.add('hidden');
}
function toggleAddType(type) {
    const actionField = document.getElementById('add-action-field');
    const labelIncome = document.getElementById('label-type-income');
    const labelExpense = document.getElementById('label-type-expense');
    
    if (type === 'income') {
        actionField.value = 'add_income';
        labelIncome.classList.add('border-brand-500', 'text-dark-text');
        labelIncome.classList.remove('text-dark-muted');
        labelExpense.classList.remove('border-brand-500', 'text-dark-text');
        labelExpense.classList.add('text-dark-muted');
    } else {
        actionField.value = 'add_expense';
        labelExpense.classList.add('border-brand-500', 'text-dark-text');
        labelExpense.classList.remove('text-dark-muted');
        labelIncome.classList.remove('border-brand-500', 'text-dark-text');
        labelIncome.classList.add('text-dark-muted');
    }
}
// Set initial styles for Add Toggle
document.addEventListener('DOMContentLoaded', () => {
    toggleAddType('income');
});

function openEditModal(id, tipe, tanggal, keterangan, nominal) {
    document.getElementById('edit-id-field').value = id;
    document.getElementById('edit-tipe-field').value = tipe;
    document.getElementById('edit-tanggal-field').value = tanggal;
    document.getElementById('edit-keterangan-field').value = keterangan;
    document.getElementById('edit-nominal-field').value = Math.round(nominal);
    
    const badge = document.getElementById('edit-tipe-badge');
    if (tipe === 'Umum') {
        badge.innerHTML = '<i class="fa-solid fa-arrow-trend-up text-emerald-400"></i> Pemasukan (Umum)';
    } else if (tipe === 'Operasional') {
        badge.innerHTML = '<i class="fa-solid fa-arrow-trend-down text-rose-400"></i> Pengeluaran (Operasional)';
    }
    
    document.getElementById('edit-transaction-modal').classList.remove('hidden');
}
function closeEditModal() {
    document.getElementById('edit-transaction-modal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
