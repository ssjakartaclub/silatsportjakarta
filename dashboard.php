<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/database.php';
$db = getDB();

// Redirect to login if session not set
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentRole = $_SESSION['role'];
$username = $_SESSION['username'];

// Helper function to calculate age
function hitungUmur($tanggalLahir) {
    if (empty($tanggalLahir) || $tanggalLahir === '0000-00-00') return 0;
    try {
        $birthDate = new DateTime($tanggalLahir);
        $today = new DateTime();
        $diff = $today->diff($birthDate);
        return $diff->y;
    } catch (Exception $e) {
        return 0;
    }
}

if ($currentRole === 'admin' || $currentRole === 'headcoach') {
    // 1. ADMIN DATA QUERIES
    $totalAtlet = $db->query("SELECT COUNT(*) FROM atlet WHERE status = 'Aktif'")->fetchColumn();
    $totalPelatih = $db->query("SELECT COUNT(*) FROM pelatih WHERE status = 'Aktif'")->fetchColumn();
    $totalCabang = $db->query("SELECT COUNT(*) FROM cabang")->fetchColumn();
    $totalTunggakan = $db->query("SELECT SUM(nominal_bayar) FROM absen_siswa WHERE status_bayar = 'Belum Bayar'")->fetchColumn() ?? 0;

    $recentMatches = $db->query("SELECT p.*, a.nama_atlet, a.foto, c.nama_cabang FROM pertandingan p 
                                 JOIN atlet a ON p.id_atlet = a.id 
                                 LEFT JOIN cabang c ON a.id_cabang = c.id
                                 ORDER BY p.tanggal DESC LIMIT 5")->fetchAll();

    // Fetch online users (active in the last 5 minutes)
    $onlineUsers = $db->query("SELECT u.username, u.role, u.last_active, p.nama_pelatih, a.nama_atlet 
                               FROM users u 
                               LEFT JOIN pelatih p ON u.pelatih_id = p.id
                               LEFT JOIN atlet a ON u.atlet_id = a.id
                               WHERE u.last_active >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                               ORDER BY u.last_active DESC")->fetchAll();

    $unpaidLogs = $db->query("SELECT asis.*, a.nama_atlet, sl.nama_sesi FROM absen_siswa asis 
                               JOIN atlet a ON asis.id_atlet = a.id 
                               JOIN sesi_latihan sl ON asis.id_sesi = sl.id
                               WHERE asis.status_bayar = 'Belum Bayar' 
                               ORDER BY asis.tanggal DESC LIMIT 5")->fetchAll();

    $recentAttendance = $db->query("SELECT asis.*, a.nama_atlet, a.foto, sl.nama_sesi FROM absen_siswa asis
                                     JOIN atlet a ON asis.id_atlet = a.id
                                     JOIN sesi_latihan sl ON asis.id_sesi = sl.id
                                     ORDER BY asis.tanggal DESC, asis.created_at DESC LIMIT 5")->fetchAll();

    // Fetch all cabang with their training stage
    $cabangStages = $db->query("SELECT id, nama_cabang, tipe, logo, lokasi, tahap_latihan FROM cabang ORDER BY tipe DESC, nama_cabang ASC")->fetchAll();

} elseif ($currentRole === 'pelatih') {
    // 2. PELATIH DATA QUERIES
    $pelatihId = $_SESSION['pelatih_id'];
    
    // Fetch coach profile details
    $stmtPProfile = $db->prepare("SELECT * FROM pelatih WHERE id = ?");
    $stmtPProfile->execute([$pelatihId]);
    $coach = $stmtPProfile->fetch();

    // Stats specific to this coach
    $totalHadirCoach = $db->prepare("SELECT COUNT(*) FROM absen_pelatih WHERE id_pelatih = ? AND status = 'Hadir'");
    $totalHadirCoach->execute([$pelatihId]);
    $totalHadir = $totalHadirCoach->fetchColumn();

    // Total athletes in active branches
    $totalAtlet = $db->query("SELECT COUNT(*) FROM atlet WHERE status = 'Aktif'")->fetchColumn();

    // Fetch recent attendance logs of this coach
    $stmtAbsenHistory = $db->prepare("SELECT ap.*, c.nama_cabang, c.tipe as tipe_cabang FROM absen_pelatih ap 
                                      JOIN cabang c ON ap.id_cabang = c.id
                                      WHERE ap.id_pelatih = ? 
                                      ORDER BY ap.tanggal DESC LIMIT 5");
    $stmtAbsenHistory->execute([$pelatihId]);
    $coachAbsenLogs = $stmtAbsenHistory->fetchAll();

    // Fetch all cabang with their training stage
    $cabangStages = $db->query("SELECT id, nama_cabang, tipe, logo, lokasi, tahap_latihan FROM cabang ORDER BY tipe DESC, nama_cabang ASC")->fetchAll();

} elseif ($currentRole === 'atlet') {
    // 3. ATLET/PARENT DATA QUERIES
    $atletId = $_SESSION['atlet_id'];

    // Fetch athlete details
    $stmtA = $db->prepare("SELECT a.*, c.nama_cabang, c.tipe as tipe_cabang, c.gaji_pelatih FROM atlet a 
                           JOIN cabang c ON a.id_cabang = c.id 
                           WHERE a.id = ?");
    $stmtA->execute([$atletId]);
    $student = $stmtA->fetch();

    if ($student) {
        // Attendance logs
        $stmtAtt = $db->prepare("SELECT asis.*, sl.nama_sesi FROM absen_siswa asis 
                                 JOIN sesi_latihan sl ON asis.id_sesi = sl.id 
                                 WHERE asis.id_atlet = ? 
                                 ORDER BY asis.tanggal DESC");
        $stmtAtt->execute([$atletId]);
        $studentAttendance = $stmtAtt->fetchAll();

        // Calculate attendance stats
        $totalHadir = 0;
        $totalIzinSakit = 0;
        $totalAlpa = 0;
        $totalTunggakan = 0;
        $tunggakanNominal = 0;

        foreach ($studentAttendance as $att) {
            if ($att['status_kehadiran'] === 'Hadir') $totalHadir++;
            elseif ($att['status_kehadiran'] === 'Izin' || $att['status_kehadiran'] === 'Sakit') $totalIzinSakit++;
            elseif ($att['status_kehadiran'] === 'Alpa') $totalAlpa++;

            if ($att['status_bayar'] === 'Belum Bayar') {
                $totalTunggakan++;
                $tunggakanNominal += $att['nominal_bayar'];
            }
        }

        // Achievements list
        $stmtM = $db->prepare("SELECT * FROM pertandingan WHERE id_atlet = ? ORDER BY tanggal DESC");
        $stmtM->execute([$atletId]);
        $studentMatches = $stmtM->fetchAll();

        // Count medals
        $goldCount = 0;
        $silverCount = 0;
        $bronzeCount = 0;
        foreach ($studentMatches as $match) {
            if ($match['prestasi'] === 'Juara 1') $goldCount++;
            elseif ($match['prestasi'] === 'Juara 2') $silverCount++;
            elseif ($match['prestasi'] === 'Juara 3') $bronzeCount++;
        }

        // Fetch coach(es) for this athlete's branches — contact visible only to parents (atlet role)
        // Coaches are linked to branches via absen_pelatih, not a direct id_cabang column
        $stmtCoach = $db->prepare("
            SELECT DISTINCT p.nama_pelatih, p.spesialisasi, p.no_telepon, p.foto,
                   (SELECT GROUP_CONCAT(DISTINCT c.nama_cabang SEPARATOR ', ') 
                    FROM absen_pelatih ap 
                    JOIN cabang c ON ap.id_cabang = c.id 
                    WHERE ap.id_pelatih = p.id) as nama_cabang,
                   (SELECT COUNT(*) 
                    FROM absen_pelatih ap3
                    JOIN atlet_cabang ac3 ON ac3.id_cabang = ap3.id_cabang
                    WHERE ap3.id_pelatih = p.id AND ac3.id_atlet = ?) as is_my_coach
            FROM pelatih p
            WHERE p.status = 'Aktif'
            ORDER BY is_my_coach DESC, p.nama_pelatih ASC
            LIMIT 3
        ");
        $stmtCoach->execute([$atletId]);
        $studentCoaches = $stmtCoach->fetchAll();

        // Fetch raport list (published only)
        $stmtRaport = $db->prepare("
            SELECT * FROM raport_atlet
            WHERE id_atlet = ? AND status = 'Diterbitkan'
            ORDER BY periode_dari DESC
        ");
        $stmtRaport->execute([$atletId]);
        $studentRaports = $stmtRaport->fetchAll();

        // Fetch branches
        $stmtBranches = $db->prepare("
            SELECT c.nama_cabang, c.tahap_latihan, c.hari_latihan, c.jam_mulai, c.jam_selesai FROM atlet_cabang ac
            JOIN cabang c ON ac.id_cabang = c.id
            WHERE ac.id_atlet = ?
        ");
        $stmtBranches->execute([$atletId]);
        $studentBranches = $stmtBranches->fetchAll(PDO::FETCH_ASSOC);

        // Fetch training materials for the athlete's branches
        $stmtMateri = $db->prepare("
            SELECT ml.*, c.nama_cabang 
            FROM materi_latihan ml
            JOIN cabang c ON ml.id_cabang = c.id
            WHERE ml.id_cabang IN (
                SELECT id_cabang FROM atlet_cabang WHERE id_atlet = ?
                UNION
                SELECT id_cabang FROM atlet WHERE id = ?
            )
            ORDER BY ml.tanggal DESC 
            LIMIT 6
        ");
        $stmtMateri->execute([$atletId, $atletId]);
        $studentMateri = $stmtMateri->fetchAll();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- FLASH MESSAGES -->
<?= showFlashMessage() ?>

<!-- ==================== VIEW 1: ADMIN DASHBOARD ==================== -->
<?php if ($currentRole === 'admin' || $currentRole === 'headcoach'): ?>
    <!-- Welcome Banner -->
    <div class="mb-8 p-6 md:p-8 rounded-3xl bg-gradient-to-r from-dark-card to-dark-card border border-dark-border/80 relative overflow-hidden shadow-xl">
        <div class="absolute -right-16 -top-16 w-48 h-48 rounded-full bg-brand-500/10 blur-3xl"></div>
        <div class="absolute -left-16 -bottom-16 w-48 h-48 rounded-full bg-indigo-500/10 blur-3xl"></div>
        
        <div class="relative z-10 max-w-xl">
            <span class="text-[10px] font-bold text-brand-500 tracking-widest uppercase mb-2 block">Sistem Manajemen SSJ</span>
            <h2 class="text-xl md:text-2xl font-black text-dark-text leading-tight">Selamat Datang di Portal Manajemen Klub Silat SSJ!</h2>
            <p class="text-xs md:text-sm text-dark-muted mt-2">Kelola data atlet, catat absen dan pembayaran kehadiran, riwayat pertandingan, serta kehadiran pelatih dalam satu sistem manajemen terpadu.</p>
        </div>
    </div>

    <!-- Grid Metrik Statistik -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <!-- Card 1: Atlet -->
        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex flex-col sm:flex-row items-center sm:items-start text-center sm:text-left gap-3.5 hover:border-brand-500/35 transition-all">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-user-group"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Atlet</p>
                <h3 class="text-lg font-extrabold text-dark-text mt-0.5"><?= $totalAtlet ?> Orang</h3>
            </div>
        </div>

        <!-- Card 2: Pelatih -->
        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex flex-col sm:flex-row items-center sm:items-start text-center sm:text-left gap-3.5 hover:border-indigo-500/35 transition-all">
            <div class="w-10 h-10 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-user-tie"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Pelatih</p>
                <h3 class="text-lg font-extrabold text-dark-text mt-0.5"><?= $totalPelatih ?> Orang</h3>
            </div>
        </div>

        <!-- Card 3: Cabang -->
        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex flex-col sm:flex-row items-center sm:items-start text-center sm:text-left gap-3.5 hover:border-sky-500/35 transition-all">
            <div class="w-10 h-10 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-sitemap"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Cabang</p>
                <h3 class="text-lg font-extrabold text-dark-text mt-0.5"><?= $totalCabang ?> Cabang</h3>
            </div>
        </div>

        <!-- Card 4: Tunggakan -->
        <a href="laporan.php" class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex flex-col sm:flex-row items-center sm:items-start text-center sm:text-left gap-3.5 hover:border-rose-500/35 transition-all group">
            <div class="w-10 h-10 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center text-lg shrink-0 group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Tunggakan</p>
                <h3 class="text-lg font-extrabold text-rose-400 mt-0.5"><?= formatRupiah($totalTunggakan) ?></h3>
            </div>
        </a>
    </div>

    <!-- Jalur Pintasan Cepat (Quick Actions) -->
    <div class="mb-8">
        <span class="block text-[10px] font-bold text-dark-muted uppercase tracking-widest mb-3.5">Akses Cepat</span>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <a href="absen_siswa.php?tab=input" class="p-4 rounded-xl border border-dark-border bg-dark-card/50 hover:bg-dark-card hover:border-brand-500/35 transition-all flex items-center gap-3 shadow-sm group">
                <div class="w-9 h-9 rounded-lg bg-brand-500/10 text-brand-500 flex items-center justify-center text-sm shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-dark-text">Absen Siswa</h4>
                    <p class="text-[10px] text-dark-muted mt-0.5">Input massal kehadiran siswa & bayar</p>
                </div>
            </a>
            <a href="absen_pelatih.php" class="p-4 rounded-xl border border-dark-border bg-dark-card/50 hover:bg-dark-card hover:border-indigo-500/35 transition-all flex items-center gap-3 shadow-sm group">
                <div class="w-9 h-9 rounded-lg bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-sm shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-clipboard-user"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-dark-text">Absen Pelatih</h4>
                    <p class="text-[10px] text-dark-muted mt-0.5">Catat kehadiran pelatih di cabang</p>
                </div>
            </a>
            <a href="atlet.php" class="p-4 rounded-xl border border-dark-border bg-dark-card/50 hover:bg-dark-card hover:border-sky-500/35 transition-all flex items-center gap-3 shadow-sm group">
                <div class="w-9 h-9 rounded-lg bg-sky-500/10 text-sky-400 flex items-center justify-center text-sm shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-dark-text">Tambah Atlet</h4>
                    <p class="text-[10px] text-dark-muted mt-0.5">Unggah berkas & foto profil atlet</p>
                </div>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Riwayat Pertandingan (Kiri) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-dark-border pb-4 mb-6">
                    <h3 class="text-sm font-bold text-dark-text uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-medal text-amber-500"></i>
                        <span>Prestasi Atlet Terbaru</span>
                    </h3>
                    <a href="atlet.php" class="text-[10px] font-bold text-brand-500 hover:underline">Semua Atlet</a>
                </div>

                <div class="space-y-5">
                    <?php if (empty($recentMatches)): ?>
                        <p class="text-xs text-dark-muted py-4 text-center">Belum ada riwayat kejuaraan terdata.</p>
                    <?php else: ?>
                        <?php foreach ($recentMatches as $match): 
                            $photoPath = 'assets/img/' . $match['foto'];
                            $hasPhoto = (!empty($match['foto']) && file_exists(__DIR__ . '/' . $photoPath));
                            
                            $medalColor = 'text-slate-400 bg-slate-500/10';
                            if ($match['prestasi'] === 'Juara 1') $medalColor = 'text-amber-400 bg-amber-500/10 border-amber-500/20';
                            elseif ($match['prestasi'] === 'Juara 2') $medalColor = 'text-zinc-300 bg-zinc-300/10 border-zinc-300/25';
                            elseif ($match['prestasi'] === 'Juara 3') $medalColor = 'text-amber-700 bg-amber-700/10 border-amber-700/25';
                        ?>
                            <div class="flex items-start justify-between gap-3 p-3.5 rounded-xl border border-dark-border/60 bg-dark-base/30">
                                <div class="flex items-center gap-3">
                                    <?php if ($hasPhoto): ?>
                                        <img src="<?= $photoPath ?>" alt="" class="w-9 h-9 rounded-lg object-cover border border-dark-border">
                                    <?php else: ?>
                                        <div class="w-9 h-9 rounded-lg bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500">
                                            <i class="fa-solid fa-yin-yang text-xs"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h4 class="text-xs font-bold text-dark-text"><?= htmlspecialchars($match['nama_atlet']) ?> <span class="text-[9px] text-brand-500 font-semibold">(<?= htmlspecialchars($match['nama_cabang'] ?? 'Cabang Terhapus') ?>)</span></h4>
                                        <p class="text-[10px] text-dark-muted font-medium mt-0.5"><?= htmlspecialchars($match['nama_pertandingan']) ?></p>
                                        <span class="text-[9px] text-dark-muted">Kategori: <?= htmlspecialchars($match['kategori']) ?> | <?= htmlspecialchars($match['kelas']) ?></span>
                                    </div>
                                </div>
                                
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold border <?= $medalColor ?> shrink-0">
                                    <?= $match['prestasi'] ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Log Kehadiran Terakhir -->
            <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-dark-border pb-4 mb-6">
                    <h3 class="text-sm font-bold text-dark-text uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-brand-500"></i>
                        <span>Log Kehadiran Atlet (Klub)</span>
                    </h3>
                    <a href="absen_siswa.php?tab=riwayat" class="text-[10px] font-bold text-brand-500 hover:underline">Selengkapnya</a>
                </div>

                <div class="space-y-4">
                    <?php if (empty($recentAttendance)): ?>
                        <p class="text-xs text-dark-muted py-4 text-center">Belum ada log absensi siswa.</p>
                    <?php else: ?>
                        <?php foreach ($recentAttendance as $att): 
                            $photoPath = 'assets/img/' . $att['foto'];
                            $hasPhoto = (!empty($att['foto']) && file_exists(__DIR__ . '/' . $photoPath));
                            
                            $statusColor = 'bg-emerald-500/10 text-emerald-400 border-emerald-500/25';
                            if ($att['status_kehadiran'] === 'Izin') $statusColor = 'bg-sky-500/10 text-sky-400 border-sky-500/25';
                            elseif ($att['status_kehadiran'] === 'Sakit') $statusColor = 'bg-amber-500/10 text-amber-400 border-amber-500/25';
                            elseif ($att['status_kehadiran'] === 'Alpa') $statusColor = 'bg-rose-500/10 text-rose-400 border-rose-500/25';
                        ?>
                            <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-dark-border/60 bg-dark-base/30 text-xs">
                                <div class="flex items-center gap-3">
                                    <?php if ($hasPhoto): ?>
                                        <img src="<?= $photoPath ?>" alt="" class="w-7 h-7 rounded-lg object-cover border border-dark-border">
                                    <?php else: ?>
                                        <div class="w-7 h-7 rounded-lg bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500">
                                            <i class="fa-solid fa-yin-yang text-[9px]"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h4 class="font-bold text-dark-text"><?= htmlspecialchars($att['nama_atlet']) ?></h4>
                                        <p class="text-[10px] text-dark-muted mt-0.5"><?= date('d/m/Y', strtotime($att['tanggal'])) ?> - <?= htmlspecialchars($att['nama_sesi']) ?></p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border <?= $statusColor ?>"><?= $att['status_kehadiran'] ?></span>
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-bold <?= $att['status_bayar'] === 'Lunas' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400 animate-pulse' ?>"><?= $att['status_bayar'] ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Unpaid alerts -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl space-y-4">
                <div class="border-b border-dark-border pb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-dark-text flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                        <span>Tunggakan Mendesak</span>
                    </h3>
                </div>
                
                <p class="text-xs text-dark-muted">Berikut 5 tunggakan kehadiran terlama. Tagih orang tua/atlet langsung.</p>

                <div class="space-y-3.5">
                    <?php if (empty($unpaidLogs)): ?>
                        <div class="py-8 text-center text-xs text-dark-muted">
                            <i class="fa-solid fa-circle-check text-2xl text-emerald-400 mb-2"></i>
                            <p>Semua pembayaran kehadiran siswa lunas!</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($unpaidLogs as $unp): 
                            $formattedDate = date('d-m-Y', strtotime($unp['tanggal']));
                            $amountStr = formatRupiah($unp['nominal_bayar']);
                            $waText = "Halo, pengingat untuk pembayaran uang latihan silat atlet *" . $unp['nama_atlet'] . "* pada tanggal *" . $formattedDate . "* (" . $unp['nama_sesi'] . ") sebesar *" . $amountStr . "* yang belum diselesaikan. Terima kasih.";
                            $waUrl = "https://api.whatsapp.com/send?text=" . urlencode($waText);
                        ?>
                            <div class="p-3.5 rounded-xl border border-dark-border bg-dark-base/40 space-y-3">
                                <div class="flex items-start justify-between gap-1 text-xs">
                                    <div>
                                        <h4 class="font-bold text-dark-text"><?= htmlspecialchars($unp['nama_atlet']) ?></h4>
                                        <p class="text-[9px] text-dark-muted mt-0.5"><?= date('d/m/Y', strtotime($unp['tanggal'])) ?> (<?= htmlspecialchars($unp['nama_sesi']) ?>)</p>
                                    </div>
                                    <span class="font-black text-rose-400 text-xs"><?= formatRupiah($unp['nominal_bayar']) ?></span>
                                </div>
                                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-dark-border/40">
                                    <a href="<?= $waUrl ?>" target="_blank" class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white text-[9px] font-extrabold px-2.5 py-1.5 rounded-lg transition-all flex items-center gap-1 active:scale-[0.98]">
                                        <i class="fa-brands fa-whatsapp"></i> Tagih WA
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <a href="laporan.php" class="block text-center text-[10px] font-bold text-brand-500 hover:underline pt-2">Lihat Semua Tunggakan</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tahapan Latihan Cabang (Widget) -->
            <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl space-y-4">
                <div class="border-b border-dark-border pb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-dark-text flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-brand-500"></i>
                        <span>Periodisasi Latihan Cabang</span>
                    </h3>
                    <?php if ($currentRole === 'headcoach' || $currentRole === 'admin'): ?>
                        <a href="cabang.php" class="text-[10px] font-bold text-brand-500 hover:underline">Kelola</a>
                    <?php endif; ?>
                </div>

                <div class="space-y-3">
                    <?php if (empty($cabangStages)): ?>
                        <p class="text-xs text-dark-muted text-center py-4">Belum ada cabang latihan.</p>
                    <?php else: ?>
                        <?php foreach ($cabangStages as $cs): 
                            $stage = $cs['tahap_latihan'] ?? 'Umum';
                            if ($stage === 'Umum') {
                                $badgeClass = 'bg-sky-500/10 text-sky-400 border border-sky-500/20';
                                $desc = 'Fokus latihan fisik dasar dan teknik dasar silat.';
                            } elseif ($stage === 'Khusus') {
                                $badgeClass = 'bg-amber-500/10 text-amber-400 border border-amber-500/20';
                                $desc = 'Peningkatan teknik taktis, kecepatan, dan daya tahan.';
                            } else {
                                $badgeClass = 'bg-rose-500/10 text-rose-400 border border-rose-500/20';
                                $desc = 'Simulasi tanding, pemantapan mental, dan strategi.';
                            }
                        ?>
                            <div class="p-3 rounded-xl border border-dark-border bg-dark-base/30 flex items-start gap-3">
                                <?php if (!empty($cs['logo'])): ?>
                                    <img src="assets/img/<?= htmlspecialchars($cs['logo']) ?>" class="w-8 h-8 rounded-lg object-cover border border-dark-border bg-white p-0.5 shrink-0" alt="Logo">
                                <?php else: ?>
                                    <div class="w-8 h-8 rounded-lg bg-brand-500/10 border border-brand-500/20 flex items-center justify-center text-brand-500 shrink-0">
                                        <i class="fa-solid fa-school text-[10px]"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="text-xs font-bold text-dark-text truncate"><?= htmlspecialchars($cs['nama_cabang']) ?></h4>
                                        <span class="px-1.5 py-0.5 rounded text-[8px] font-black uppercase shrink-0 <?= $badgeClass ?>"><?= $stage ?></span>
                                    </div>
                                    <p class="text-[9px] text-dark-muted mt-0.5 leading-normal"><?= $desc ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Anggota Online (Widget) -->
            <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl space-y-4">
                <div class="border-b border-dark-border pb-3 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-dark-text flex items-center gap-2">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>Anggota Sedang Online</span>
                    </h3>
                    <span class="text-[10px] bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-bold px-2 py-0.5 rounded-lg">
                        <?= count($onlineUsers) ?> Aktif
                    </span>
                </div>

                <div class="space-y-3">
                    <?php if (empty($onlineUsers)): ?>
                        <p class="text-xs text-dark-muted py-2 text-center">Tidak ada user aktif.</p>
                    <?php else: ?>
                        <?php foreach ($onlineUsers as $ou): 
                            $displayName = $ou['username'];
                            if ($ou['role'] === 'pelatih' && !empty($ou['nama_pelatih'])) {
                                $displayName = $ou['nama_pelatih'];
                            } elseif ($ou['role'] === 'atlet' && !empty($ou['nama_atlet'])) {
                                $displayName = $ou['nama_atlet'];
                            }
                            
                            $roleBadge = 'bg-rose-500/10 text-rose-400 border-rose-500/20';
                            if ($ou['role'] === 'headcoach') $roleBadge = 'bg-indigo-500/10 text-indigo-400 border-indigo-500/20';
                            elseif ($ou['role'] === 'pelatih') $roleBadge = 'bg-amber-500/10 text-amber-400 border-amber-500/20';
                            elseif ($ou['role'] === 'atlet') $roleBadge = 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20';
                        ?>
                            <div class="flex items-center justify-between gap-2 p-2 rounded-xl border border-dark-border bg-dark-base/40 text-xs">
                                <div class="flex items-center gap-2">
                                    <div class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></div>
                                    <div>
                                        <h4 class="font-bold text-dark-text"><?= htmlspecialchars($displayName) ?></h4>
                                        <p class="text-[9px] text-dark-muted mt-0.5">@<?= htmlspecialchars($ou['username']) ?></p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded text-[8px] font-bold border <?= $roleBadge ?>">
                                    <?= htmlspecialchars(strtoupper($ou['role'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<!-- ==================== VIEW 2: COACH DASHBOARD ==================== -->
<?php elseif ($currentRole === 'pelatih'): ?>
    <!-- Welcome Banner Coach -->
    <div class="mb-8 p-6 md:p-8 rounded-3xl bg-gradient-to-r from-dark-card to-dark-card border border-dark-border/80 relative overflow-hidden shadow-xl">
        <div class="absolute -right-16 -top-16 w-48 h-48 rounded-full bg-brand-500/10 blur-3xl"></div>
        
        <div class="relative z-10">
            <span class="text-[10px] font-bold text-brand-500 tracking-widest uppercase mb-2 block">Portal Pelatih SSJ</span>
            <h2 class="text-xl md:text-2xl font-black text-dark-text leading-tight">Selamat Datang Sabeum, <?= htmlspecialchars($coach['nama_pelatih']) ?>!</h2>
            <p class="text-xs md:text-sm text-dark-muted mt-2">Gunakan portal ini untuk mencatat absensi siswa, melakukan absensi mengajar mandiri, serta memantau slip gaji Anda.</p>
            
            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-xs font-medium text-dark-muted">
                <div><i class="fa-solid fa-phone text-brand-500 mr-1.5"></i> <?= htmlspecialchars($coach['no_telepon']) ?></div>
                <div><i class="fa-solid fa-credit-card text-indigo-400 mr-1.5"></i> <?= htmlspecialchars($coach['rekening_bank'] ?? 'Rekening belum terdaftar') ?></div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-brand-500/10 border border-brand-500/20 text-brand-500 flex items-center justify-center text-lg">
                <i class="fa-solid fa-clipboard-user"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Kehadiran Mengajar</p>
                <h3 class="text-lg font-black text-dark-text mt-0.5"><?= $totalHadir ?> Hari Kerja</h3>
            </div>
        </div>

        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-user-group"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Total Atlet Klub</p>
                <h3 class="text-lg font-black text-dark-text mt-0.5"><?= $totalAtlet ?> Atlet</h3>
            </div>
        </div>

        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Status Akun</p>
                <span class="inline-flex px-2 py-0.5 text-[9px] font-black uppercase rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 mt-0.5">Aktif</span>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="mb-8">
        <span class="block text-[10px] font-bold text-dark-muted uppercase tracking-widest mb-3.5">Pintasan Kerja Pelatih</span>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <a href="absen_siswa.php?tab=input" class="p-4 rounded-xl border border-dark-border bg-dark-card/50 hover:bg-dark-card hover:border-brand-500/35 transition-all flex items-center gap-3 shadow-sm group">
                <div class="w-9 h-9 rounded-lg bg-brand-500/10 text-brand-500 flex items-center justify-center text-sm group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-dark-text">Absen Siswa</h4>
                    <p class="text-[10px] text-dark-muted mt-0.5">Catat kehadiran latihan murid</p>
                </div>
            </a>
            <a href="absen_pelatih.php" class="p-4 rounded-xl border border-dark-border bg-dark-card/50 hover:bg-dark-card hover:border-indigo-500/35 transition-all flex items-center gap-3 shadow-sm group">
                <div class="w-9 h-9 rounded-lg bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-sm group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-clipboard-user"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-dark-text">Absen Mandiri</h4>
                    <p class="text-[10px] text-dark-muted mt-0.5">Laporkan kehadiran mengajar Anda</p>
                </div>
            </a>
            <a href="gaji_pelatih.php" class="p-4 rounded-xl border border-dark-border bg-dark-card/50 hover:bg-dark-card hover:border-sky-500/35 transition-all flex items-center gap-3 shadow-sm group">
                <div class="w-9 h-9 rounded-lg bg-sky-500/10 text-sky-400 flex items-center justify-center text-sm group-hover:scale-105 transition-transform">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-dark-text">Slip Gaji Saya</h4>
                    <p class="text-[10px] text-dark-muted mt-0.5">Rincian fee mengajar bulanan</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Coach Work History -->
    <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
        <h3 class="text-sm font-bold text-dark-text uppercase tracking-wider flex items-center gap-2 border-b border-dark-border pb-4 mb-4">
            <i class="fa-solid fa-history text-brand-500"></i>
            <span>5 Riwayat Mengajar Terakhir</span>
        </h3>
        <div class="space-y-4">
            <?php if (empty($coachAbsenLogs)): ?>
                <p class="text-xs text-dark-muted py-4 text-center">Belum ada riwayat mengajar yang tercatat.</p>
            <?php else: ?>
                <?php foreach ($coachAbsenLogs as $log): 
                    $statCol = 'bg-emerald-500/10 text-emerald-400 border-emerald-500/25';
                    if ($log['status'] !== 'Hadir') $statCol = 'bg-rose-500/10 text-rose-400 border-rose-500/25';
                ?>
                    <div class="flex items-center justify-between p-3.5 rounded-xl border border-dark-border/60 bg-dark-base/30 text-xs">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center text-brand-500">
                                <i class="fa-solid fa-chalkboard-user"></i>
                            </div>
                            <div>
                                <h4 class="font-bold text-dark-text"><?= htmlspecialchars($log['nama_cabang']) ?> (<?= $log['tipe_cabang'] ?>)</h4>
                                <p class="text-[10px] text-dark-muted mt-0.5"><?= date('d F Y', strtotime($log['tanggal'])) ?></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <?php if (!empty($log['keterangan'])): ?>
                                <span class="text-[10px] text-dark-muted italic">"<?= htmlspecialchars($log['keterangan']) ?>"</span>
                            <?php endif; ?>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border <?= $statCol ?>"><?= $log['status'] ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

<!-- ==================== VIEW 4: KOORDINATOR DASHBOARD ==================== -->
<?php elseif ($currentRole === 'koordinator'): ?>
    <!-- Welcome Banner Koordinator -->
    <div class="relative w-full rounded-3xl overflow-hidden mb-8 border border-dark-border/50 shadow-2xl group">
        <div class="absolute inset-0 bg-gradient-to-r from-amber-600/90 to-amber-900/90 z-10"></div>
        <img src="assets/img/login_bg_bright.png" alt="Background" class="absolute inset-0 w-full h-full object-cover opacity-20 mix-blend-overlay group-hover:scale-105 transition-transform duration-700">
        <div class="relative z-20 p-8 md:p-12 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-4">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white text-[10px] font-bold uppercase tracking-widest">
                    <i class="fa-solid fa-clipboard-user text-amber-300"></i> Role: Koordinator Sekolah
                </div>
                <h1 class="text-3xl md:text-4xl font-extrabold text-white tracking-tight">Halo, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
                <p class="text-amber-100/80 text-sm max-w-xl leading-relaxed">
                    Selamat datang di Panel Koordinator SSJ. Anda dapat membantu proses absensi siswa di setiap unit latihan serta mengakses kontak pelatih.
                </p>
            </div>
            <div class="hidden lg:flex items-center justify-center">
                <div class="w-24 h-24 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center text-amber-300 shadow-xl rotate-3 hover:rotate-0 transition-transform">
                    <i class="fa-solid fa-school text-5xl drop-shadow-lg"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Shortcuts -->
    <h2 class="text-lg font-extrabold text-dark-text tracking-tight mb-5 flex items-center gap-2">
        <i class="fa-solid fa-bolt text-amber-500"></i> Jalan Pintas
    </h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <a href="absen_sekolah.php" class="bg-dark-card border border-dark-border rounded-2xl p-6 flex flex-col justify-between group hover:border-amber-500/50 transition-colors">
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform border border-amber-500/20">
                <i class="fa-solid fa-school"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-dark-text group-hover:text-amber-500 transition-colors">Input Absen Sekolah</h3>
                <p class="text-xs text-dark-muted mt-1">Isi absensi siswa untuk cabang tipe sekolah (Ekskul).</p>
            </div>
        </a>
        <a href="absen_siswa.php" class="bg-dark-card border border-dark-border rounded-2xl p-6 flex flex-col justify-between group hover:border-amber-500/50 transition-colors">
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform border border-amber-500/20">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-dark-text group-hover:text-amber-500 transition-colors">Input Absen Klub</h3>
                <p class="text-xs text-dark-muted mt-1">Isi absensi siswa untuk cabang reguler prestasi (Klub).</p>
            </div>
        </a>
        <a href="kontak_pelatih.php" class="bg-dark-card border border-dark-border rounded-2xl p-6 flex flex-col justify-between group hover:border-amber-500/50 transition-colors">
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-xl mb-4 group-hover:scale-110 transition-transform border border-amber-500/20">
                <i class="fa-solid fa-address-book"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-dark-text group-hover:text-amber-500 transition-colors">Direktori Pelatih</h3>
                <p class="text-xs text-dark-muted mt-1">Lihat dan hubungi daftar pelatih yang aktif.</p>
            </div>
        </a>
    </div>

<!-- ==================== VIEW 5: ATLET / PARENT MONITORING ==================== -->
<?php elseif ($currentRole === 'atlet'): ?>
    <!-- Welcome Parent Banner -->
    <div class="mb-8 p-6 md:p-8 rounded-3xl bg-gradient-to-r from-dark-card to-dark-card border border-dark-border/80 relative overflow-hidden shadow-xl">
        <div class="absolute -right-16 -top-16 w-48 h-48 rounded-full bg-brand-500/10 blur-3xl"></div>
        <div class="relative z-10">
            <span class="text-[10px] font-bold text-brand-500 tracking-widest uppercase mb-1 block">Portal Monitoring Orang Tua</span>
            <h2 class="text-xl md:text-2xl font-black text-dark-text leading-tight">Pantau Perkembangan Latihan Anak Anda</h2>
            <p class="text-xs text-dark-muted mt-1.5">Sistem monitoring terpusat untuk memantau data kehadiran latihan, kelengkapan berkas fisik, biaya latihan, serta perolehan prestasi kejuaraan.</p>
        </div>
    </div>

    <!-- Student Detail Profile & Parents Overview -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        
        <!-- Left: Athlete Profile -->
        <div class="lg:col-span-2 bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl space-y-6">
            <div class="flex items-center justify-between border-b border-dark-border pb-3">
                <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-id-card text-brand-500"></i>
                    <span>Profil Atlet</span>
                </h3>
                <a href="profil_atlet.php" class="bg-brand-500/10 text-brand-500 hover:bg-brand-500 hover:text-white border border-brand-500/20 px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1">
                    <i class="fa-solid fa-user-pen"></i> Edit Profil & Berkas
                </a>
            </div>

            <?php if (!$student): ?>
                <p class="text-xs text-rose-400">Profil atlet tidak ditemukan. Hubungi admin.</p>
            <?php else: ?>
                <div class="flex flex-col sm:flex-row items-center gap-6">
                    <!-- Photo / Avatar -->
                    <div class="shrink-0">
                        <?php 
                        $photoPath = 'assets/img/' . $student['foto'];
                        $hasPhoto = (!empty($student['foto']) && file_exists(__DIR__ . '/' . $photoPath));
                        
                        // Determinis belt color styling
                        $sabuk = trim($student['sabuk']);
                        $beltBorder = 'border-slate-500';
                        $beltBg = 'bg-white/10 text-white';
                        if ($sabuk === 'Kuning') { $beltBorder = 'border-yellow-400'; $beltBg = 'bg-yellow-400 text-slate-900'; }
                        elseif ($sabuk === 'Hijau') { $beltBorder = 'border-emerald-500'; $beltBg = 'bg-emerald-500 text-white'; }
                        elseif ($sabuk === 'Biru') { $beltBorder = 'border-blue-500'; $beltBg = 'bg-blue-500 text-white'; }
                        elseif ($sabuk === 'Merah') { $beltBorder = 'border-rose-500'; $beltBg = 'bg-rose-500 text-white'; }
                        elseif ($sabuk === 'Cokelat') { $beltBorder = 'border-amber-700'; $beltBg = 'bg-amber-800 text-white'; }
                        elseif ($sabuk === 'Hitam') { $beltBorder = 'border-slate-800'; $beltBg = 'bg-slate-900 text-slate-100'; }
                        ?>
                        
                        <?php if ($hasPhoto): ?>
                            <div class="w-28 h-28 rounded-2xl overflow-hidden border-2 <?= $beltBorder ?> shadow-lg">
                                <img src="<?= $photoPath ?>" alt="" class="w-full h-full object-cover">
                            </div>
                        <?php else: ?>
                            <div class="w-28 h-28 rounded-2xl bg-white/5 border-2 <?= $beltBorder ?> flex flex-col items-center justify-center text-slate-400">
                                <i class="fa-solid fa-yin-yang text-3xl text-brand-500 animate-spin-slow"></i>
                                <span class="text-[9px] uppercase font-bold tracking-wider mt-2">No Photo</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Details -->
                    <div class="flex-1 grid grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-[10px] text-dark-muted font-bold block uppercase">Nama Lengkap</span>
                            <span class="text-sm font-extrabold text-dark-text"><?= htmlspecialchars($student['nama_atlet']) ?></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-dark-muted font-bold block uppercase">Tempat / Tanggal Lahir</span>
                            <span class="text-dark-text">
                                <?php if (!empty($student['tanggal_lahir']) && $student['tanggal_lahir'] !== '0000-00-00'): ?>
                                    <?= htmlspecialchars($student['tempat_lahir'] ?? '-') ?>, <?= date('d-m-Y', strtotime($student['tanggal_lahir'])) ?> (<?= hitungUmur($student['tanggal_lahir']) ?> Tahun)
                                <?php else: ?>
                                    <span class="text-rose-400 font-semibold">Data belum lengkap</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-dark-muted font-bold block uppercase">Cabang Latihan & Tahap</span>
                            <div class="flex flex-wrap gap-1.5 mt-1.5">
                                <?php if (empty($studentBranches)): ?>
                                    <span class="text-dark-text"><i class="fa-solid fa-location-dot text-brand-500 mr-1"></i> <?= htmlspecialchars($student['nama_cabang']) ?></span>
                                <?php else: ?>
                                    <?php foreach ($studentBranches as $sb): 
                                        $t = $sb['tahap_latihan'] ?? 'Umum';
                                        if ($t === 'Umum') {
                                            $tClass = 'bg-sky-500/10 text-sky-400 border border-sky-500/20';
                                        } elseif ($t === 'Khusus') {
                                            $tClass = 'bg-amber-500/10 text-amber-400 border border-amber-500/20';
                                        } else {
                                            $tClass = 'bg-rose-500/10 text-rose-400 border border-rose-500/20';
                                        }
                                    ?>
                                        <div class="flex flex-col gap-0.5 p-2 px-3 rounded-xl bg-dark-base border border-dark-border shadow-sm">
                                            <span class="text-dark-text font-extrabold text-[11px]"><i class="fa-solid fa-location-dot text-brand-500 mr-1"></i><?= htmlspecialchars($sb['nama_cabang']) ?></span>
                                            <?php if (!empty($sb['hari_latihan'])): ?>
                                                <span class="text-dark-muted font-bold text-[9px] mt-0.5 flex items-center gap-1"><i class="fa-solid fa-calendar-days text-brand-500"></i> <?= htmlspecialchars($sb['hari_latihan']) ?></span>
                                                <?php if (!empty($sb['jam_mulai']) && !empty($sb['jam_selesai'])): ?>
                                                    <span class="text-dark-muted font-bold text-[9px] mt-0.5 flex items-center gap-1"><i class="fa-solid fa-clock text-brand-500"></i> <?= date('H:i', strtotime($sb['jam_mulai'])) ?> - <?= date('H:i', strtotime($sb['jam_selesai'])) ?> WIB</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <span class="inline-flex px-1.5 py-0.5 mt-1.5 rounded text-[8px] font-black uppercase tracking-wider <?= $tClass ?> w-fit"><?= $t ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <span class="text-[10px] text-dark-muted font-bold block uppercase">Tingkatan Sabuk</span>
                            <span class="inline-flex px-2 py-0.5 rounded text-[9px] font-black uppercase border border-slate-700 <?= $beltBg ?>"><?= $sabuk ?></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-dark-muted font-bold block uppercase">Kategori Usia</span>
                            <span class="text-dark-text"><?= htmlspecialchars($student['kategori_usia']) ?></span>
                        </div>
                        <div>
                            <span class="text-[10px] text-dark-muted font-bold block uppercase">Kontak Wali</span>
                            <span class="text-dark-text"><?= htmlspecialchars($student['no_hp_ortu'] ?? '-') ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right: Document & Coach Contact Card -->
        <div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl space-y-5">
            <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-folder-open text-indigo-400"></i>
                <span>Kelengkapan Berkas Fisik</span>
            </h3>
            
            <div class="space-y-2.5 text-xs">
                <?php 
                $files = [
                    'Kartu Keluarga' => ['field' => 'file_kk', 'icon' => 'fa-file-invoice'],
                    'KIA / KTP Anak' => ['field' => 'file_kia', 'icon' => 'fa-id-card-clip'],
                    'Akte Kelahiran' => ['field' => 'file_certificate']
                ];
                
                // fallback field check
                $akteField = !empty($student['file_akte']) ? $student['file_akte'] : null;
                $kkField = !empty($student['file_kk']) ? $student['file_kk'] : null;
                $kiaField = !empty($student['file_kia']) ? $student['file_kia'] : null;
                ?>
                <!-- KK -->
                <div class="flex items-center justify-between p-2.5 rounded-xl border border-dark-border/40 bg-dark-base/20">
                    <span class="flex items-center gap-2"><i class="fa-solid fa-file-invoice text-slate-400"></i> KK</span>
                    <?php if ($kkField): ?>
                        <a href="assets/img/<?= $kkField ?>" target="_blank" class="text-[10px] font-bold text-emerald-400 hover:underline"><i class="fa-solid fa-download"></i> Download</a>
                    <?php else: ?>
                        <span class="text-[9px] font-black uppercase text-rose-500/80">Belum Ada</span>
                    <?php endif; ?>
                </div>

                <!-- KIA -->
                <div class="flex items-center justify-between p-2.5 rounded-xl border border-dark-border/40 bg-dark-base/20">
                    <span class="flex items-center gap-2"><i class="fa-solid fa-id-card-clip text-slate-400"></i> KIA</span>
                    <?php if ($kiaField): ?>
                        <a href="assets/img/<?= $kiaField ?>" target="_blank" class="text-[10px] font-bold text-emerald-400 hover:underline"><i class="fa-solid fa-download"></i> Download</a>
                    <?php else: ?>
                        <span class="text-[9px] font-black uppercase text-rose-500/80">Belum Ada</span>
                    <?php endif; ?>
                </div>

                <!-- Akte -->
                <div class="flex items-center justify-between p-2.5 rounded-xl border border-dark-border/40 bg-dark-base/20">
                    <span class="flex items-center gap-2"><i class="fa-solid fa-file text-slate-400"></i> Akte Kelahiran</span>
                    <?php if ($akteField): ?>
                        <a href="assets/img/<?= $akteField ?>" target="_blank" class="text-[10px] font-bold text-emerald-400 hover:underline"><i class="fa-solid fa-download"></i> Download</a>
                    <?php else: ?>
                        <span class="text-[9px] font-black uppercase text-rose-500/80">Belum Ada</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <p class="text-[10px] text-dark-muted leading-relaxed"><i>Note: Jika berkas belum lengkap atau ingin memperbaruinya, silakan unggah berkas PDF/Gambar secara mandiri melalui menu <strong>"Profil Saya"</strong>.</i></p>
        </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Hadir Latihan</p>
                <h3 class="text-base font-black text-dark-text mt-0.5"><?= $totalHadir ?> Sesi</h3>
            </div>
        </div>

        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-notes-medical"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Izin / Sakit</p>
                <h3 class="text-base font-black text-dark-text mt-0.5"><?= $totalIzinSakit ?> Sesi</h3>
            </div>
        </div>

        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-calendar-minus"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Alpa (Absen)</p>
                <h3 class="text-base font-black text-dark-text mt-0.5"><?= $totalAlpa ?> Sesi</h3>
            </div>
        </div>

        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
            <div class="w-10 h-10 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div>
                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Tunggakan</p>
                <h3 class="text-base font-black text-rose-400 mt-0.5"><?= formatRupiah($tunggakanNominal) ?></h3>
            </div>
        </div>
    </div>

    <!-- Student Lists: Tabs (Absensi & Prestasi) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Left: Detailed Attendance Logs & Fees -->
        <div class="lg:col-span-2 bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl space-y-6">
            <div class="flex items-center justify-between border-b border-dark-border pb-4">
                <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-brand-500"></i>
                    <span>Catatan Absensi & Iuran Pertemuan</span>
                </h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-dark-border text-dark-muted uppercase tracking-wider font-bold text-[10px]">
                            <th class="pb-3">Tanggal Latihan</th>
                            <th class="pb-3">Sesi Latihan</th>
                            <th class="pb-3">Kehadiran</th>
                            <th class="pb-3 text-right">Biaya Latihan</th>
                            <th class="pb-3 text-center">Status Bayar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-border/40">
                        <?php if (empty($studentAttendance)): ?>
                            <tr>
                                <td colspan="5" class="py-8 text-center text-dark-muted">Belum ada log kehadiran latihan untuk atlet ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($studentAttendance as $att): 
                                $statBadge = 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20';
                                if ($att['status_kehadiran'] === 'Izin') $statBadge = 'bg-sky-500/10 text-sky-400 border border-sky-500/20';
                                elseif ($att['status_kehadiran'] === 'Sakit') $statBadge = 'bg-amber-500/10 text-amber-400 border border-amber-500/20';
                                elseif ($att['status_kehadiran'] === 'Alpa') $statBadge = 'bg-rose-500/10 text-rose-400 border border-rose-500/20';

                                $payBadge = 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20';
                                if ($att['status_bayar'] !== 'Lunas') $payBadge = 'bg-rose-500/10 text-rose-400 border border-rose-500/20';
                            ?>
                                <tr class="hover:bg-dark-base/10 transition-colors">
                                    <td class="py-3.5 font-medium text-dark-text"><?= date('d F Y', strtotime($att['tanggal'])) ?></td>
                                    <td class="py-3.5 text-dark-muted"><?= htmlspecialchars($att['nama_sesi']) ?></td>
                                    <td class="py-3.5">
                                        <span class="inline-flex px-2 py-0.5 rounded text-[9px] font-bold <?= $statBadge ?>"><?= $att['status_kehadiran'] ?></span>
                                    </td>
                                    <td class="py-3.5 text-right font-bold text-dark-text"><?= formatRupiah($att['nominal_bayar']) ?></td>
                                    <td class="py-3.5 text-center">
                                        <span class="inline-flex px-2 py-0.5 rounded text-[9px] font-black uppercase <?= $payBadge ?>"><?= $att['status_bayar'] ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Achievement Records -->
        <div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl space-y-6">
            <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2 border-b border-dark-border pb-4">
                <i class="fa-solid fa-trophy text-amber-500"></i>
                <span>Prestasi Kejuaraan Anak</span>
            </h3>

            <div class="space-y-4">
                <?php if (empty($studentMatches)): ?>
                    <div class="py-8 text-center text-xs text-dark-muted">
                        <i class="fa-solid fa-medal text-3xl text-slate-500/40 mb-2"></i>
                        <p>Belum mengikuti kejuaraan / turnamen.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($studentMatches as $m): 
                        $badgeClass = 'bg-slate-500/10 text-slate-400 border border-slate-500/20';
                        if ($m['prestasi'] === 'Juara 1') $badgeClass = 'bg-amber-500/10 text-amber-400 border border-amber-500/20';
                        elseif ($m['prestasi'] === 'Juara 2') $badgeClass = 'bg-zinc-500/15 text-zinc-300 border border-zinc-500/30';
                        elseif ($m['prestasi'] === 'Juara 3') $badgeClass = 'bg-amber-900/10 text-amber-700 border border-amber-700/25';
                    ?>
                        <div class="p-4 rounded-2xl border border-dark-border bg-dark-base/30 space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="font-bold text-dark-text"><?= htmlspecialchars($m['nama_pertandingan']) ?></h4>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase <?= $badgeClass ?>"><?= $m['prestasi'] ?></span>
                                    <?php if (isset($m['pesilat_terbaik']) && $m['pesilat_terbaik'] == 1): ?>
                                        <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase bg-amber-500 text-slate-900 border border-amber-300 flex items-center gap-0.5 shadow-sm" title="Pesilat Terbaik">
                                            <i class="fa-solid fa-crown text-[8px]"></i> Terbaik
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-1 text-[10px] text-dark-muted font-medium border-t border-dark-border/40 pt-2">
                                <div>Kategori: <?= htmlspecialchars($m['kategori']) ?></div>
                                <div>Kelas: <?= htmlspecialchars($m['kelas']) ?></div>
                                <div class="col-span-2 mt-1">Tanggal: <?= date('d F Y', strtotime($m['tanggal'])) ?></div>
                            </div>
                            <?php if (!empty($m['keterangan'])): ?>
                                <p class="text-[10px] text-dark-muted italic bg-dark-card/50 p-2 rounded-lg border border-dark-border/40 mt-1">"<?= htmlspecialchars($m['keterangan']) ?>"</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Row 2: Raport Berkala + Kontak Pelatih -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">

        <!-- Raport Berkala -->
        <div class="lg:col-span-2 bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl space-y-5">
            <div class="flex items-center justify-between border-b border-dark-border pb-4">
                <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-book-open-reader text-indigo-400"></i>
                    <span>Raport Perkembangan</span>
                </h3>
            </div>

            <?php if (empty($studentRaports)): ?>
                <div class="py-10 text-center">
                    <i class="fa-solid fa-file-circle-xmark text-4xl text-slate-500/30 mb-3"></i>
                    <p class="text-xs text-dark-muted">Belum ada raport perkembangan yang diterbitkan.</p>
                    <p class="text-[10px] text-slate-600 mt-1">Raport diterbitkan oleh pelatih setiap 6 bulan sekali.</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($studentRaports as $rap): ?>
                    <?php
                        $nilaiRata = round(($rap['nilai_kehadiran'] + $rap['nilai_teknik'] + $rap['nilai_fisik'] + $rap['nilai_mental'] + $rap['nilai_disiplin']) / 5);
                        $predikat  = 'Perlu Peningkatan';
                        $predColor = 'text-rose-400 bg-rose-500/10 border-rose-500/20';
                        if ($nilaiRata >= 85) { $predikat = 'Sangat Baik'; $predColor = 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20'; }
                        elseif ($nilaiRata >= 70) { $predikat = 'Baik'; $predColor = 'text-brand-400 bg-brand-500/10 border-brand-500/20'; }
                        elseif ($nilaiRata >= 55) { $predikat = 'Cukup'; $predColor = 'text-amber-400 bg-amber-500/10 border-amber-500/20'; }
                    ?>
                    <div class="p-4 rounded-2xl border border-dark-border bg-dark-base/30 flex items-center justify-between gap-4 flex-wrap">
                        <div>
                            <p class="text-xs font-bold text-dark-text"><?= htmlspecialchars($rap['periode_label']) ?></p>
                            <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                                <span class="text-[10px] font-bold text-dark-muted">Rata-rata: <span class="text-dark-text"><?= $nilaiRata ?>/100</span></span>
                                <span class="px-2 py-0.5 rounded text-[9px] font-black uppercase border <?= $predColor ?>"><?= $predikat ?></span>
                                <?php if ($rap['tingkat_sabuk_awal'] !== $rap['tingkat_sabuk_akhir'] && !empty($rap['tingkat_sabuk_akhir'])): ?>
                                    <span class="text-[9px] text-indigo-400 font-bold">🥋 Naik Sabuk → <?= htmlspecialchars($rap['tingkat_sabuk_akhir']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="grid grid-cols-5 gap-1.5 mt-3">
                                <?php
                                $aspek = [
                                    ['Kehadiran', $rap['nilai_kehadiran']],
                                    ['Teknik',    $rap['nilai_teknik']],
                                    ['Fisik',     $rap['nilai_fisik']],
                                    ['Mental',    $rap['nilai_mental']],
                                    ['Disiplin',  $rap['nilai_disiplin']],
                                ];
                                foreach ($aspek as [$label, $val]):
                                    $barColor = $val >= 85 ? 'bg-emerald-500' : ($val >= 70 ? 'bg-brand-500' : ($val >= 55 ? 'bg-amber-500' : 'bg-rose-500'));
                                ?>
                                <div class="text-center">
                                    <p class="text-[8px] text-dark-muted mb-1"><?= $label ?></p>
                                    <div class="h-1.5 rounded-full bg-dark-border overflow-hidden">
                                        <div class="h-full <?= $barColor ?> rounded-full" style="width: <?= $val ?>%"></div>
                                    </div>
                                    <p class="text-[9px] font-bold text-dark-text mt-1"><?= $val ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="flex flex-col gap-1.5 flex-shrink-0">
                            <a href="cetak_raport.php?id=<?= $rap['id'] ?>" target="_blank" class="bg-indigo-600 hover:bg-indigo-700 text-white text-[9px] font-bold px-3 py-2 rounded-xl transition-all flex items-center justify-center gap-1">
                                <i class="fa-solid fa-print"></i>
                                <span>Cetak Raport Klub</span>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Kontak Pelatih (hanya terlihat oleh orang tua / role atlet) -->
        <div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl space-y-5">
            <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2 border-b border-dark-border pb-4">
                <i class="fa-solid fa-address-book text-teal-400"></i>
                <span>Kontak Pelatih</span>
            </h3>

            <?php if (empty($studentCoaches)): ?>
                <div class="py-8 text-center text-xs text-dark-muted">
                    <i class="fa-solid fa-user-slash text-3xl text-slate-500/30 mb-2"></i>
                    <p>Data pelatih tidak ditemukan.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                <?php foreach ($studentCoaches as $coach): ?>
                    <div class="flex items-center gap-3 p-3 rounded-xl bg-dark-base/40 border border-dark-border/50">
                        <div class="w-10 h-10 rounded-xl bg-teal-500/10 border border-teal-500/20 flex items-center justify-center text-teal-400 flex-shrink-0">
                            <i class="fa-solid fa-user-tie text-sm"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-dark-text truncate"><?= htmlspecialchars($coach['nama_pelatih']) ?></p>
                            <p class="text-[10px] text-dark-muted truncate"><?= htmlspecialchars($coach['spesialisasi'] ?: 'Coach') ?></p>
                            <?php if (!empty($coach['no_telepon'])): ?>
                                <a href="https://wa.me/<?= preg_replace('/\D/', '', $coach['no_telepon']) ?>" target="_blank" class="inline-flex items-center gap-1 mt-1.5 text-[10px] font-bold text-emerald-400 hover:text-emerald-300 transition-colors">
                                    <i class="fa-brands fa-whatsapp"></i>
                                    <span><?= htmlspecialchars($coach['no_telepon']) ?></span>
                                </a>
                            <?php else: ?>
                                <p class="text-[10px] text-slate-600 mt-1">Nomor tidak tersedia</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Row 3: Materi Latihan Terakhir -->
    <div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl space-y-5 mt-6">
        <div class="flex items-center justify-between border-b border-dark-border pb-4">
            <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-book-open text-brand-500"></i>
                <span>Materi Latihan & Catatan Pertemuan Terakhir</span>
            </h3>
        </div>

        <?php if (empty($studentMateri)): ?>
            <div class="py-10 text-center">
                <i class="fa-solid fa-book text-4xl text-slate-500/30 mb-3"></i>
                <p class="text-xs text-dark-muted">Belum ada catatan materi latihan untuk cabang Anda.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($studentMateri as $mat): ?>
                    <div class="p-4 rounded-2xl border border-dark-border bg-dark-base/30 space-y-2.5 hover:border-brand-500/30 transition-all">
                        <div class="flex items-center justify-between gap-2 border-b border-dark-border/40 pb-2">
                            <span class="text-[10px] font-bold text-brand-400 uppercase tracking-wider"><?= htmlspecialchars($mat['nama_cabang']) ?></span>
                            <span class="text-[10px] text-dark-muted font-bold"><i class="fa-regular fa-calendar mr-1"></i><?= date('d F Y', strtotime($mat['tanggal'])) ?></span>
                        </div>
                        <p class="text-xs text-dark-text leading-relaxed"><?= nl2br(htmlspecialchars($mat['materi'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
