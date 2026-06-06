<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Handle Create / Delete Absen Pelatih
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'create') {
        $id_pelatih = (int)$_POST['id_pelatih'];
        $id_cabang = (int)$_POST['id_cabang'];
        $tanggal = $_POST['tanggal'];
        $status = $_POST['status'];
        $keterangan = trim($_POST['keterangan']);

        if (empty($id_pelatih) || empty($id_cabang) || empty($tanggal) || empty($status)) {
            setFlashMessage('error', 'Semua kolom bertanda * wajib diisi!');
        } else {
            // Check double entry for same coach, branch, and date to prevent duplicates
            $stmtCheck = $db->prepare("SELECT COUNT(*) FROM absen_pelatih WHERE id_pelatih = ? AND id_cabang = ? AND tanggal = ?");
            $stmtCheck->execute([$id_pelatih, $id_cabang, $tanggal]);
            
            if ($stmtCheck->fetchColumn() > 0) {
                setFlashMessage('warning', 'Absensi pelatih tersebut pada cabang dan tanggal yang sama sudah terisi.');
            } else {
                try {
                    $stmt = $db->prepare("INSERT INTO absen_pelatih (id_pelatih, id_cabang, tanggal, status, keterangan) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$id_pelatih, $id_cabang, $tanggal, $status, $keterangan]);
                    setFlashMessage('success', 'Absensi pelatih berhasil dicatat.');
                } catch (PDOException $e) {
                    setFlashMessage('error', 'Gagal mencatat absensi: ' . $e->getMessage());
                }
            }
        }
        redirectReferer('absen_pelatih.php');
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare("DELETE FROM absen_pelatih WHERE id = ?");
        $stmt->execute([$id]);
        setFlashMessage('success', 'Catatan absensi pelatih berhasil dihapus.');
    } catch (PDOException $e) {
        setFlashMessage('error', 'Gagal menghapus absensi.');
    }
    redirectReferer('absen_pelatih.php');
}

// Fetch active coaches and branches for form
$pelatihList = $db->query("SELECT id, nama_pelatih FROM pelatih WHERE status = 'Aktif' ORDER BY nama_pelatih ASC")->fetchAll();
$cabangList = $db->query("SELECT id, nama_cabang, tipe FROM cabang ORDER BY tipe DESC, nama_cabang ASC")->fetchAll();

// Handle filter parameters
$filterPelatih = isset($_GET['filter_pelatih']) ? $_GET['filter_pelatih'] : '';
$filterCabang = isset($_GET['filter_cabang']) ? $_GET['filter_cabang'] : '';

// Build Query
$sql = "SELECT ap.*, p.nama_pelatih, c.nama_cabang, c.tipe as tipe_cabang 
        FROM absen_pelatih ap 
        JOIN pelatih p ON ap.id_pelatih = p.id 
        JOIN cabang c ON ap.id_cabang = c.id 
        WHERE 1=1";
$params = [];

if (!empty($filterPelatih)) {
    $sql .= " AND ap.id_pelatih = ?";
    $params[] = (int)$filterPelatih;
}
if (!empty($filterCabang)) {
    $sql .= " AND ap.id_cabang = ?";
    $params[] = (int)$filterCabang;
}

// 1. Get total count
$sqlCount = "SELECT COUNT(*) 
             FROM absen_pelatih ap 
             JOIN pelatih p ON ap.id_pelatih = p.id 
             JOIN cabang c ON ap.id_cabang = c.id 
             WHERE 1=1";
$paramsCount = [];
if (!empty($filterPelatih)) {
    $sqlCount .= " AND ap.id_pelatih = ?";
    $paramsCount[] = (int)$filterPelatih;
}
if (!empty($filterCabang)) {
    $sqlCount .= " AND ap.id_cabang = ?";
    $paramsCount[] = (int)$filterCabang;
}
$stmtCount = $db->prepare($sqlCount);
$stmtCount->execute($paramsCount);
$totalAbsen = $stmtCount->fetchColumn();

// 2. Pagination variables
$limit = 10;
$totalPages = ceil($totalAbsen / $limit);
if ($totalPages < 1) $totalPages = 1;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;

$sql .= " ORDER BY ap.tanggal DESC, p.nama_pelatih ASC LIMIT ? OFFSET ?";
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
$absenHistory = $stmt->fetchAll();

// Fetch summary stats
$totalHadirBulanIni = $db->query("SELECT COUNT(*) FROM absen_pelatih WHERE status = 'Hadir' AND MONTH(tanggal) = MONTH(CURRENT_DATE()) AND YEAR(tanggal) = YEAR(CURRENT_DATE())")->fetchColumn();
$totalPelatihAktif = $db->query("SELECT COUNT(*) FROM pelatih WHERE status = 'Aktif'")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title Section -->
<div class="mb-8">
    <h2 class="text-2xl font-extrabold text-white tracking-tight">Kehadiran Pelatih</h2>
    <p class="text-sm text-dark-muted">Kelola absensi kehadiran pelatih di setiap cabang latihan (Sekolah & Klub).</p>
</div>

<!-- Quick Statistics -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-8">
    <!-- Stat 1 -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl flex items-center gap-5">
        <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl">
            <i class="fa-solid fa-calendar-days"></i>
        </div>
        <div>
            <p class="text-xs font-semibold text-dark-muted uppercase tracking-wider">Kehadiran Bulan Ini</p>
            <h3 class="text-2xl font-bold text-white mt-1"><?= $totalHadirBulanIni ?> Kali Mengajar</h3>
        </div>
    </div>
    <!-- Stat 2 -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl flex items-center gap-5">
        <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center text-xl">
            <i class="fa-solid fa-user-tie"></i>
        </div>
        <div>
            <p class="text-xs font-semibold text-dark-muted uppercase tracking-wider">Total Pelatih Aktif</p>
            <h3 class="text-2xl font-bold text-white mt-1"><?= $totalPelatihAktif ?> Orang</h3>
        </div>
    </div>
</div>

<!-- Form Absensi -->
<div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl mb-8">
    <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2 border-b border-dark-border pb-3">
        <i class="fa-solid fa-clipboard-user text-brand-500"></i>
        <span>Catat Kehadiran Pelatih</span>
    </h3>

    <form action="absen_pelatih.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
        <input type="hidden" name="action" value="create">

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Nama Pelatih *</label>
                <select name="id_pelatih" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <option value="">-- Pilih Pelatih --</option>
                    <?php foreach ($pelatihList as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama_pelatih']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Cabang Latihan *</label>
                <select name="id_cabang" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <option value="">-- Pilih Cabang --</option>
                    <?php foreach ($cabangList as $cb): ?>
                        <option value="<?= $cb['id'] ?>"><?= htmlspecialchars($cb['nama_cabang']) ?> (<?= $cb['tipe'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Tanggal *</label>
                <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Status *</label>
                <select name="status" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                    <option value="Hadir">Hadir</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpa">Alpa</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-dark-muted uppercase tracking-wider mb-2">Catatan Latihan / Keterangan</label>
                <input type="text" name="keterangan" placeholder="Materi diajarkan / alasan absen..." class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
            </div>

            <div class="flex items-end gap-3 pb-0.5">
                <button type="submit" class="w-full bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-sm px-5 py-3.5 rounded-xl hover:from-brand-500 hover:to-brand-600 shadow-lg shadow-brand-500/10 hover:shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2 h-[46px]">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Kehadiran</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Riwayat Absensi -->
<div class="space-y-4">
    <!-- Filter Bar -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-md flex flex-wrap items-center gap-4">
        <form action="absen_pelatih.php" method="GET" class="w-full flex flex-col sm:flex-row items-center gap-4">
            <div class="w-full sm:flex-1">
                <select name="filter_pelatih" onchange="this.form.submit()" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                    <option value="">Semua Pelatih</option>
                    <?php foreach ($pelatihList as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $filterPelatih == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nama_pelatih']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="w-full sm:flex-1">
                <select name="filter_cabang" onchange="this.form.submit()" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                    <option value="">Semua Cabang Latihan</option>
                    <?php foreach ($cabangList as $cb): ?>
                        <option value="<?= $cb['id'] ?>" <?= $filterCabang == $cb['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cb['nama_cabang']) ?> (<?= $cb['tipe'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!empty($filterPelatih) || !empty($filterCabang)): ?>
                <a href="absen_pelatih.php" class="text-xs text-rose-400 hover:text-rose-300 flex items-center gap-1.5 whitespace-nowrap transition-colors">
                    <i class="fa-solid fa-xmark"></i> Hapus Filter
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabel Riwayat -->
    <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border bg-dark-base/55">
                        <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Pelatih</th>
                        <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Cabang</th>
                        <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-center">Status</th>
                        <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider">Catatan</th>
                        <th class="px-6 py-4 text-xs font-bold text-dark-muted uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/60">
                    <?php if (empty($absenHistory)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-dark-muted">Belum ada catatan absensi pelatih.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($absenHistory as $row): 
                            $statusColor = 'bg-emerald-500/10 text-emerald-400 border-emerald-500/25';
                            if ($row['status'] === 'Izin') {
                                $statusColor = 'bg-sky-500/10 text-sky-400 border-sky-500/25';
                            } elseif ($row['status'] === 'Sakit') {
                                $statusColor = 'bg-amber-500/10 text-amber-400 border-amber-500/25';
                            } elseif ($row['status'] === 'Alpa') {
                                $statusColor = 'bg-rose-500/10 text-rose-400 border-rose-500/25';
                            }
                        ?>
                            <tr class="hover:bg-dark-border/20 transition-colors duration-150">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-xs font-bold text-white"><?= date('d/m/Y', strtotime($row['tanggal'])) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-xs font-bold text-white"><?= htmlspecialchars($row['nama_pelatih']) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-[11px] text-dark-muted font-medium"><?= htmlspecialchars($row['nama_cabang']) ?> (<?= $row['tipe_cabang'] ?>)</div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold border <?= $statusColor ?>">
                                        <?= $row['status'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-xs text-dark-muted truncate max-w-xs" title="<?= htmlspecialchars($row['keterangan']) ?>">
                                        <?= !empty($row['keterangan']) ? htmlspecialchars($row['keterangan']) : '-' ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus catatan absensi pelatih ini?', 'absen_pelatih.php?delete=<?= $row['id'] ?>')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex inline-flex items-center justify-center transition-all" title="Hapus">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </a>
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
                    Halaman <strong class="text-white"><?= $page ?></strong> dari <strong class="text-white"><?= $totalPages ?></strong> (Total <strong class="text-white"><?= $totalAbsen ?></strong> logs)
                </span>
                <div class="flex items-center gap-1.5">
                    <?php 
                    if (!function_exists('getPageUrl')) {
                        function getPageUrl($p) {
                            $query = $_GET;
                            $query['page'] = $p;
                            return 'absen_pelatih.php?' . http_build_query($query);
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
