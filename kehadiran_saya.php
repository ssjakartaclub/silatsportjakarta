<?php
require_once __DIR__ . '/includes/auth.php';
if ($currentRole !== 'atlet') {
    setFlashMessage('error', 'Akses ditolak: Halaman ini hanya untuk orang tua / atlet.');
    header('Location: dashboard.php');
    exit;
}

$db = getDB();
$atletId = (int)$_SESSION['atlet_id'];

// Fetch attendance counters
$stmtCount = $db->prepare("
    SELECT 
        SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
        SUM(CASE WHEN status_kehadiran = 'Alpa' THEN 1 ELSE 0 END) as total_alpa,
        SUM(CASE WHEN status_kehadiran IN ('Izin', 'Sakit') THEN 1 ELSE 0 END) as total_izin,
        SUM(CASE WHEN status_bayar = 'Belum Bayar' AND status_kehadiran = 'Hadir' THEN nominal_bayar ELSE 0 END) as total_tunggakan
    FROM absen_siswa 
    WHERE id_atlet = ?
");
$stmtCount->execute([$atletId]);
$counts = $stmtCount->fetch();

$totalHadir = (int)($counts['total_hadir'] ?? 0);
$totalAlpa = (int)($counts['total_alpa'] ?? 0);
$totalIzin = (int)($counts['total_izin'] ?? 0);
$tunggakan = (float)($counts['total_tunggakan'] ?? 0);

// Fetch detailed logs
$stmtLogs = $db->prepare("
    SELECT asis.*, sl.nama_sesi, sl.durasi_menit
    FROM absen_siswa asis 
    JOIN sesi_latihan sl ON asis.id_sesi = sl.id 
    WHERE asis.id_atlet = ? 
    ORDER BY asis.tanggal DESC
");
$stmtLogs->execute([$atletId]);
$logs = $stmtLogs->fetchAll();

// Format helper
if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Presensi & Keuangan Latihan</h2>
    <p class="text-sm text-dark-muted">Pantau kedisiplinan kehadiran sesi latihan anak Anda, nominal iuran pertemuan, serta status pembayaran kas klub.</p>
</div>

<!-- Counters Grid -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xl flex-shrink-0">
            <i class="fa-solid fa-calendar-check"></i>
        </div>
        <div>
            <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Hadir Latihan</span>
            <span class="text-lg font-black text-dark-text"><?= $totalHadir ?> Sesi</span>
        </div>
    </div>
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-teal-500/10 text-teal-400 flex items-center justify-center text-xl flex-shrink-0">
            <i class="fa-solid fa-notes-medical"></i>
        </div>
        <div>
            <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Izin / Sakit</span>
            <span class="text-lg font-black text-dark-text"><?= $totalIzin ?> Sesi</span>
        </div>
    </div>
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-rose-500/10 text-rose-400 flex items-center justify-center text-xl flex-shrink-0">
            <i class="fa-solid fa-calendar-times"></i>
        </div>
        <div>
            <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Alpa (Absen)</span>
            <span class="text-lg font-black text-dark-text"><?= $totalAlpa ?> Sesi</span>
        </div>
    </div>
    <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-lg flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-rose-500/10 text-rose-400 flex items-center justify-center text-xl flex-shrink-0">
            <i class="fa-solid fa-hand-holding-dollar"></i>
        </div>
        <div>
            <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Total Tunggakan</span>
            <span class="text-lg font-black text-rose-400"><?= formatRupiah($tunggakan) ?></span>
        </div>
    </div>
</div>

<!-- Detailed Logs Table -->
<div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl">
    <h3 class="text-sm font-extrabold text-dark-text uppercase tracking-wider mb-6 flex items-center gap-2">
        <i class="fa-solid fa-clock-rotate-left text-brand-400"></i>
        <span>Riwayat Presensi & Iuran Latihan</span>
    </h3>

    <?php if (empty($logs)): ?>
        <div class="py-12 text-center text-dark-muted">
            <i class="fa-solid fa-folder-open text-4xl mb-3 text-slate-500/30"></i>
            <p class="text-xs">Belum ada riwayat absensi latihan terdaftar.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border/60 text-dark-muted text-[10px] uppercase font-bold tracking-wider">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Sesi Latihan</th>
                        <th class="py-3 px-4">Kehadiran</th>
                        <th class="py-3 px-4">Biaya Latihan</th>
                        <th class="py-3 px-4">Status Pembayaran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border/30 text-xs">
                    <?php foreach ($logs as $log): 
                        $statusClass = 'text-emerald-400 bg-emerald-500/10 border border-emerald-500/20';
                        if ($log['status_kehadiran'] === 'Alpa') $statusClass = 'text-rose-400 bg-rose-500/10 border border-rose-500/20';
                        elseif ($log['status_kehadiran'] === 'Izin' || $log['status_kehadiran'] === 'Sakit') $statusClass = 'text-teal-400 bg-teal-500/10 border border-teal-500/20';

                        $payClass = 'text-emerald-400 bg-emerald-500/10 border border-emerald-500/20';
                        if ($log['status_bayar'] === 'Belum Bayar') $payClass = 'text-rose-400 bg-rose-500/10 border border-rose-500/20';
                    ?>
                        <tr class="hover:bg-dark-base/20 transition-all text-slate-200">
                            <td class="py-3.5 px-4 font-bold"><?= date('d F Y', strtotime($log['tanggal'])) ?></td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold block text-dark-text"><?= htmlspecialchars($log['nama_sesi']) ?></span>
                                <span class="text-[10px] text-dark-muted"><?= $log['durasi_menit'] ?> Menit</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider <?= $statusClass ?>">
                                    <?= $log['status_kehadiran'] ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-dark-text"><?= formatRupiah($log['nominal_bayar']) ?></td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider <?= $payClass ?>">
                                    <?= $log['status_bayar'] ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
