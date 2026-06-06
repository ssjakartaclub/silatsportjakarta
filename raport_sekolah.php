<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

if ($currentRole === 'atlet') {
    setFlashMessage('error', 'Akses ditolak.');
    header('Location: dashboard.php'); exit;
}

// Athlete list for School/Non-Club
$atletList = $db->query("SELECT DISTINCT a.id, a.nama_atlet, ac.id_cabang FROM atlet a JOIN atlet_cabang ac ON a.id = ac.id_atlet JOIN cabang c ON ac.id_cabang = c.id WHERE a.status = 'Aktif' AND c.tipe = 'Sekolah' ORDER BY a.nama_atlet ASC")->fetchAll();

// School Branches list
$branchesList = $db->query("SELECT id, nama_cabang FROM cabang WHERE tipe = 'Sekolah' ORDER BY nama_cabang ASC")->fetchAll();

$editRaport = null;
$msg = '';

// Pre-defined Excel school descriptions
$descTemplates = [
    'A' => "Siswa menguasai teknik Pencak Silat dengan baik. Penguasaan Jurus yang cukup sempurna. Tingkatkan kembali motivasi latihan untuk proses dan hasil yang lebih sempurna.",
    'B' => "Siswa sudah disiplin dalam aktivitas latihan mengenal serta memahami dan dapat melakukan gerak teknik dasar Pencak Silat. Tingkatkan lagi Teknik dasar kuda-kuda Pukulan dan Tendangan agar proses latihan semakin meningkat.",
    'C' => "Siswa sudah disiplin dalam aktivitas latihan mengenal serta memahami dan dapat melakukan gerak teknik dasar Pencak Silat. Perlu peningkatan kedisiplinan dan latihan teknik dasar (kuda-kuda, pukulan, tendangan) lebih giat lagi."
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'bulk_create') {
        $id_cabang = $_POST['id_cabang'] === 'all' ? null : (int)$_POST['id_cabang'];
        $periode_label = trim($_POST['periode_label']);
        $periode_dari  = $_POST['periode_dari'];
        $periode_sampai= $_POST['periode_sampai'];
        
        $n_keseluruhan = in_array($_POST['nilai_keseluruhan'], ['A', 'B', 'C']) ? $_POST['nilai_keseluruhan'] : 'B';
        $deskripsi_def = $descTemplates[$n_keseluruhan];
        
        $status        = in_array($_POST['status'], ['Draft','Diterbitkan']) ? $_POST['status'] : 'Draft';

        // Fetch active athletes matching school branch
        $sql = "SELECT DISTINCT a.id, a.nama_atlet, a.sabuk, ac.id_cabang FROM atlet a JOIN atlet_cabang ac ON a.id = ac.id_atlet JOIN cabang c ON ac.id_cabang = c.id WHERE a.status = 'Aktif' AND c.tipe = 'Sekolah'";
        $paramsQuery = [];
        if ($id_cabang) {
            $sql .= " AND ac.id_cabang = ?";
            $paramsQuery[] = $id_cabang;
        }
        $stmtAth = $db->prepare($sql);
        $stmtAth->execute($paramsQuery);
        $athletesList = $stmtAth->fetchAll();

        if (empty($athletesList)) {
            setFlashMessage('error', 'Gagal membuat raport massal: Tidak ada atlet aktif di cabang sekolah yang dipilih.');
            redirectReferer('raport_sekolah.php'); exit;
        }

        $generatedCount = 0;
        $skippedCount = 0;

        foreach ($athletesList as $ath) {
            // Check if report already exists for this period and branch
            $check = $db->prepare("SELECT id FROM raport_atlet WHERE id_atlet = ? AND periode_label = ? AND id_cabang = ?");
            $check->execute([$ath['id'], $periode_label, $ath['id_cabang']]);
            if ($check->fetch()) {
                $skippedCount++;
                continue;
            }

            // Calculate attendance stats per branch
            $stmtAtt = $db->prepare("
                SELECT 
                    SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
                    SUM(CASE WHEN status_kehadiran = 'Alpa' THEN 1 ELSE 0 END) as total_alpa,
                    SUM(CASE WHEN status_kehadiran IN ('Izin', 'Sakit') THEN 1 ELSE 0 END) as total_izin
                FROM absen_siswa 
                WHERE id_atlet = ? AND tanggal BETWEEN ? AND ? AND id_cabang = ?
            ");
            $stmtAtt->execute([$ath['id'], $periode_dari, $periode_sampai, $ath['id_cabang']]);
            $att = $stmtAtt->fetch();
            $total_hadir = (int)($att['total_hadir'] ?? 0);
            $total_alpa = (int)($att['total_alpa'] ?? 0);
            $total_izin = (int)($att['total_izin'] ?? 0);
            $total_pertemuan = $total_hadir + $total_alpa + $total_izin;

            $nilai_kehadiran = 100;
            if ($total_pertemuan > 0) {
                $nilai_kehadiran = round(($total_hadir / $total_pertemuan) * 100);
            }

            // Map Keaktifan letter grade for compatibility
            if ($nilai_kehadiran >= 85) {
                $n_keaktifan = 'A';
            } elseif ($nilai_kehadiran >= 70) {
                $n_keaktifan = 'B';
            } else {
                $n_keaktifan = 'C';
            }

            // Default other sub-aspects to 80
            $n_teknik = 80;
            $n_fisik = 80;
            $n_mental = 80;
            $n_disiplin = 80;

            $sabuk_awal = $ath['sabuk'];
            $sabuk_akhir = $ath['sabuk'];

            $stmtIns = $db->prepare("INSERT INTO raport_atlet
                (id_atlet, periode_label, periode_dari, periode_sampai,
                 nilai_kehadiran, nilai_teknik, nilai_fisik, nilai_mental, nilai_disiplin,
                 tingkat_sabuk_awal, tingkat_sabuk_akhir, total_kehadiran, total_absen, total_izin,
                 jumlah_kejuaraan, prestasi_terbaik, catatan_pelatih, rekomendasi, status,
                 nilai_kemampuan, nilai_sikap, nilai_keaktifan, nilai_keseluruhan, deskripsi, dibuat_oleh, id_cabang)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            
            $stmtIns->execute([
                $ath['id'], $periode_label, $periode_dari, $periode_sampai,
                $nilai_kehadiran, $n_teknik, $n_fisik, $n_mental, $n_disiplin,
                $sabuk_awal, $sabuk_akhir, $total_hadir, $total_alpa, $total_izin,
                0, '', '', '', $status,
                $n_keseluruhan, $n_keseluruhan, $n_keaktifan, $n_keseluruhan, $deskripsi_def, $_SESSION['user_id'], $ath['id_cabang']
            ]);

            $generatedCount++;
        }

        setFlashMessage('success', "Raport massal sekolah berhasil dibuat: {$generatedCount} diproses, {$skippedCount} dilewati (sudah ada).");
        redirectReferer('raport_sekolah.php'); exit;
    } else {
        // Single Insert or Update
        $id_atlet = (int)$_POST['id_atlet'];
        
        // Fetch athlete's school branch
        $stmtC = $db->prepare("SELECT ac.id_cabang FROM atlet_cabang ac JOIN cabang c ON ac.id_cabang = c.id WHERE ac.id_atlet = ? AND c.tipe = 'Sekolah' LIMIT 1");
        $stmtC->execute([$id_atlet]);
        $atletCabId = $stmtC->fetchColumn();
        if (!$atletCabId) {
            $stmtC2 = $db->prepare("SELECT id_cabang FROM atlet WHERE id = ?");
            $stmtC2->execute([$id_atlet]);
            $atletCabId = $stmtC2->fetchColumn();
        }

        $periode_label = trim($_POST['periode_label']);
        $periode_dari  = $_POST['periode_dari'];
        $periode_sampai= $_POST['periode_sampai'];
        
        $n_keseluruhan = in_array($_POST['nilai_keseluruhan'], ['A', 'B', 'C']) ? $_POST['nilai_keseluruhan'] : 'B';
        $deskripsi     = trim($_POST['deskripsi'] ?? '');
        $status        = in_array($_POST['status'], ['Draft','Diterbitkan']) ? $_POST['status'] : 'Draft';

        // Calculate attendance stats dynamically per school branch
        $stmtAtt = $db->prepare("
            SELECT 
                SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
                SUM(CASE WHEN status_kehadiran = 'Alpa' THEN 1 ELSE 0 END) as total_alpa,
                SUM(CASE WHEN status_kehadiran IN ('Izin', 'Sakit') THEN 1 ELSE 0 END) as total_izin
            FROM absen_siswa 
            WHERE id_atlet = ? AND tanggal BETWEEN ? AND ? AND id_cabang = ?
        ");
        $stmtAtt->execute([$id_atlet, $periode_dari, $periode_sampai, $atletCabId]);
        $att = $stmtAtt->fetch();
        $total_hadir = (int)($att['total_hadir'] ?? 0);
        $total_alpa = (int)($att['total_alpa'] ?? 0);
        $total_izin = (int)($att['total_izin'] ?? 0);
        $total_pertemuan = $total_hadir + $total_alpa + $total_izin;

        $nilai_kehadiran = 100;
        if ($total_pertemuan > 0) {
            $nilai_kehadiran = round(($total_hadir / $total_pertemuan) * 100);
        }

        if ($nilai_kehadiran >= 85) {
            $n_keaktifan = 'A';
        } elseif ($nilai_kehadiran >= 70) {
            $n_keaktifan = 'B';
        } else {
            $n_keaktifan = 'C';
        }

        // Fetch athlete's current belt for belt properties
        $ath = $db->query("SELECT sabuk FROM atlet WHERE id = $id_atlet")->fetch();
        $sabuk = $ath ? $ath['sabuk'] : 'Putih';

        $params = [
            $id_atlet, $periode_label, $periode_dari, $periode_sampai,
            $nilai_kehadiran, 80, 80, 80, 80,
            $sabuk, $sabuk, $total_hadir, $total_alpa, $total_izin,
            0, '', '', '', $status,
            $n_keseluruhan, $n_keseluruhan, $n_keaktifan, $n_keseluruhan, $deskripsi,
            $_SESSION['user_id'], $atletCabId
        ];

        if ($action === 'create') {
            // Verify if already exists for this branch
            $check = $db->prepare("SELECT id FROM raport_atlet WHERE id_atlet = ? AND periode_label = ? AND id_cabang = ?");
            $check->execute([$id_atlet, $periode_label, $atletCabId]);
            if ($check->fetch()) {
                setFlashMessage('error', 'Raport untuk atlet ini pada periode tersebut sudah ada!');
                redirectReferer('raport_sekolah.php'); exit;
            }

            $stmt = $db->prepare("INSERT INTO raport_atlet
                (id_atlet, periode_label, periode_dari, periode_sampai,
                 nilai_kehadiran, nilai_teknik, nilai_fisik, nilai_mental, nilai_disiplin,
                 tingkat_sabuk_awal, tingkat_sabuk_akhir, total_kehadiran, total_absen, total_izin,
                 jumlah_kejuaraan, prestasi_terbaik, catatan_pelatih, rekomendasi, status,
                 nilai_kemampuan, nilai_sikap, nilai_keaktifan, nilai_keseluruhan, deskripsi, dibuat_oleh, id_cabang)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute($params);
            setFlashMessage('success', 'Raport sekolah berhasil dibuat.');
            redirectReferer('raport_sekolah.php'); exit;
        } elseif ($action === 'update') {
            $id = (int)$_POST['id'];
            $stmt = $db->prepare("UPDATE raport_atlet SET
                id_atlet=?, periode_label=?, periode_dari=?, periode_sampai=?,
                nilai_kehadiran=?, nilai_teknik=?, nilai_fisik=?, nilai_mental=?, nilai_disiplin=?,
                tingkat_sabuk_awal=?, tingkat_sabuk_akhir=?, total_kehadiran=?, total_absen=?, total_izin=?,
                jumlah_kejuaraan=?, prestasi_terbaik=?, catatan_pelatih=?, rekomendasi=?, status=?,
                nilai_kemampuan=?, nilai_sikap=?, nilai_keaktifan=?, nilai_keseluruhan=?, deskripsi=?, dibuat_oleh=?, id_cabang=?
                WHERE id=?");
            $stmt->execute([...$params, $id]);
            setFlashMessage('success', 'Raport sekolah berhasil diperbarui.');
            redirectReferer('raport_sekolah.php'); exit;
        }
    }
}

if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM raport_atlet WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlashMessage('success', 'Raport sekolah berhasil dihapus.');
    redirectReferer('raport_sekolah.php'); exit;
}

if (isset($_GET['terbitkan'])) {
    $db->prepare("UPDATE raport_atlet SET status='Diterbitkan' WHERE id=?")->execute([(int)$_GET['terbitkan']]);
    setFlashMessage('success', 'Raport sekolah telah diterbitkan.');
    redirectReferer('raport_sekolah.php'); exit;
}

if (isset($_GET['edit'])) {
    $s = $db->prepare("SELECT * FROM raport_atlet WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $editRaport = $s->fetch();
}

// Fetch all school reports with athlete name and class (kelas)
$allRaports = $db->query("
    SELECT r.*, a.nama_atlet, a.kelas, c.nama_cabang
    FROM raport_atlet r 
    JOIN atlet a ON r.id_atlet = a.id 
    JOIN cabang c ON r.id_cabang = c.id
    WHERE c.tipe = 'Sekolah' 
    ORDER BY r.periode_dari DESC, a.nama_atlet ASC
")->fetchAll();

// Distinct periods for print dropdowns
$periodLabels = $db->query("
    SELECT DISTINCT r.periode_label 
    FROM raport_atlet r 
    JOIN atlet a ON r.id_atlet = a.id 
    JOIN cabang c ON r.id_cabang = c.id 
    WHERE c.tipe = 'Sekolah' 
    ORDER BY r.periode_label DESC
")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Raport Sekolah (Ekskul)</h2>
    <p class="text-sm text-dark-muted">Kelola rekap nilai A-B-C dan deskripsi kualitatif untuk laporan sekolah.</p>
</div>

<div class="space-y-8">

    <!-- Form Panel -->
    <div class="w-full">
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
            <?php if (!$editRaport): ?>
                <!-- Tabs -->
                <div class="flex border-b border-dark-border mb-6">
                    <button type="button" onclick="switchTab('single')" id="tab-single-btn" class="flex-1 pb-3 text-sm font-bold border-b-2 text-brand-500 border-brand-500 transition-all">
                        Input Tunggal
                    </button>
                    <button type="button" onclick="switchTab('bulk')" id="tab-bulk-btn" class="flex-1 pb-3 text-sm font-bold border-b-2 text-dark-muted border-transparent hover:text-brand-500 transition-all">
                        Buat Massal (Otomatis)
                    </button>
                </div>
            <?php else: ?>
                <h3 class="text-base font-bold text-dark-text mb-5 flex items-center gap-2 border-b border-dark-border pb-3">
                    <i class="fa-solid fa-pen-to-square text-amber-500"></i>
                    <span>Edit Raport Sekolah</span>
                </h3>
            <?php endif; ?>

            <!-- Single Input Form -->
            <div id="form-single-tab">
                <form action="raport_sekolah.php" method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <input type="hidden" name="action" value="<?= $editRaport ? 'update' : 'create' ?>">
                    <?php if ($editRaport): ?><input type="hidden" name="id" value="<?= $editRaport['id'] ?>"><?php endif; ?>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Left Column -->
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Filter Cabang Latihan Sekolah</label>
                                <select id="filter-cabang-atlet" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all mb-2">
                                    <option value="all">Semua Cabang Sekolah</option>
                                    <?php foreach ($branchesList as $b): ?>
                                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama_cabang']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Atlet Sekolah</label>
                                <select name="id_atlet" id="raport-atlet-select" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                    <option value="">-- Pilih Atlet --</option>
                                    <?php foreach ($atletList as $a): ?>
                                        <option value="<?= $a['id'] ?>" data-cabang="<?= $a['id_cabang'] ?>" <?= ($editRaport && $editRaport['id_atlet'] == $a['id']) ? 'selected' : '' ?>><?= htmlspecialchars($a['nama_atlet']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Label Periode</label>
                                    <input type="text" name="periode_label" value="<?= htmlspecialchars($editRaport['periode_label'] ?? '') ?>" placeholder="Jan-Jun 2026" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Status</label>
                                    <select name="status" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                        <option value="Draft" <?= (!$editRaport || $editRaport['status'] === 'Draft') ? 'selected' : '' ?>>Draft</option>
                                        <option value="Diterbitkan" <?= ($editRaport && $editRaport['status'] === 'Diterbitkan') ? 'selected' : '' ?>>Diterbitkan</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Periode Dari</label>
                                    <input type="date" name="periode_dari" id="periode_dari" value="<?= $editRaport['periode_dari'] ?? '' ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Periode Sampai</label>
                                    <input type="date" name="periode_sampai" id="periode_sampai" value="<?= $editRaport['periode_sampai'] ?? '' ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="space-y-4 flex flex-col justify-between">
                            <div>
                                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Nilai Keseluruhan (Grade)</label>
                                <select name="nilai_keseluruhan" id="nilai_keseluruhan" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                    <option value="">-- Pilih Huruf (A / B / C) --</option>
                                    <option value="A" <?= ($editRaport && $editRaport['nilai_keseluruhan'] === 'A') ? 'selected' : '' ?>>A (Sangat Baik)</option>
                                    <option value="B" <?= ($editRaport && $editRaport['nilai_keseluruhan'] === 'B') ? 'selected' : '' ?>>B (Baik / Cukup)</option>
                                    <option value="C" <?= ($editRaport && $editRaport['nilai_keseluruhan'] === 'C') ? 'selected' : '' ?>>C (Perlu Bimbingan)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Deskripsi / Capatan Laporan Sekolah</label>
                                <textarea name="deskripsi" id="deskripsi" rows="3" placeholder="Pilih Nilai Keseluruhan terlebih dahulu untuk auto-template deskripsi..." class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required><?= htmlspecialchars($editRaport['deskripsi'] ?? '') ?></textarea>
                            </div>

                            <div class="flex gap-2 pt-2">
                                <button type="submit" class="flex-1 bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-4 py-3 rounded-xl transition-all flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-floppy-disk"></i> Simpan Raport
                                </button>
                                <?php if ($editRaport): ?>
                                    <a href="raport_sekolah.php" class="bg-dark-border text-dark-text text-xs font-semibold px-4 py-3 rounded-xl hover:bg-dark-border/80 transition-all flex items-center justify-center">Batal</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Bulk Input Form Tab -->
            <?php if (!$editRaport): ?>
                <div id="form-bulk-tab" class="hidden">
                    <form action="raport_sekolah.php" method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <input type="hidden" name="action" value="bulk_create">

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Col 1 -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Cabang Latihan Sekolah</label>
                                    <select name="id_cabang" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                        <option value="all">Semua Sekolah (Semua Siswa)</option>
                                        <?php foreach ($branchesList as $b): ?>
                                            <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama_cabang']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Label Periode</label>
                                        <input type="text" name="periode_label" placeholder="Jan-Jun 2026" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Status</label>
                                        <select name="status" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                            <option value="Draft">Draft</option>
                                            <option value="Diterbitkan">Diterbitkan</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Col 2 -->
                            <div class="space-y-4">
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Periode Dari</label>
                                        <input type="date" name="periode_dari" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Periode Sampai</label>
                                        <input type="date" name="periode_sampai" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                    </div>
                                </div>

                                <div class="p-4 bg-dark-base/30 border border-dark-border rounded-xl">
                                    <label class="block text-[9px] font-bold text-dark-muted uppercase mb-1">Nilai Keseluruhan Default</label>
                                    <select name="nilai_keseluruhan" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                        <option value="A">A (Sangat Baik)</option>
                                        <option value="B" selected>B (Baik)</option>
                                        <option value="C">C (Perlu Bimbingan)</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Col 3 -->
                            <div class="space-y-4 flex flex-col justify-between">
                                <p class="text-[10px] text-dark-muted leading-relaxed">Sistem akan otomatis menghasilkan lembar nilai untuk semua siswa sekolah dengan deskripsi yang cocok berdasarkan grade default.</p>

                                <button type="submit" onclick="return confirm('Sistem akan secara otomatis memproses dan membuat raport untuk seluruh siswa di cabang sekolah terpilih. Lanjutkan?')" class="w-full bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-xs px-5 py-3 rounded-xl hover:from-brand-500 hover:to-brand-600 transition-all flex items-center justify-center gap-2 shadow-lg shadow-brand-500/10">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                    <span>Proses Raport Massal Sekolah</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reports Listing Panel -->
    <div class="w-full">
        <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
            <div class="px-6 py-4 border-b border-dark-border bg-dark-base/35 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold text-dark-text uppercase tracking-wider block">Daftar Laporan Sekolah</span>
                    <span class="text-[10px] text-dark-muted"><?= count($allRaports) ?> Data</span>
                </div>

                <!-- Bulk Print Trigger Form -->
                <?php if (!empty($periodLabels)): ?>
                    <form action="cetak_raport_sekolah.php" method="GET" target="_blank" class="flex items-center gap-2 flex-wrap">
                        <select name="id_cabang" class="bg-dark-base border border-dark-border rounded-lg px-2.5 py-1.5 text-[10px] text-dark-text focus:outline-none focus:border-brand-500">
                            <option value="all">Semua Cabang Sekolah</option>
                            <?php foreach ($branchesList as $b): ?>
                                <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama_cabang']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="periode_label" class="bg-dark-base border border-dark-border rounded-lg px-2.5 py-1.5 text-[10px] text-dark-text focus:outline-none focus:border-brand-500" required>
                            <option value="">-- Pilih Periode --</option>
                            <?php foreach ($periodLabels as $p): ?>
                                <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white text-[10px] font-bold px-3 py-1.5 rounded-lg transition-all flex items-center gap-1.5 shadow-lg shadow-emerald-500/10">
                            <i class="fa-solid fa-graduation-cap"></i> Cetak Excel Laporan Sekolah
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="divide-y divide-dark-border/60">
                <?php if (empty($allRaports)): ?>
                    <div class="py-12 text-center text-dark-muted text-xs">Belum ada data raport sekolah.</div>
                <?php else: foreach ($allRaports as $rap):
                    $isDraft = $rap['status'] === 'Draft';
                ?>
                    <div class="p-5 hover:bg-dark-border/10 transition-colors">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <span class="text-sm font-bold text-dark-text"><?= htmlspecialchars($rap['nama_atlet']) ?></span>
                                    <span class="text-[10px] text-teal-400 font-semibold">(<?= htmlspecialchars($rap['kelas'] ?: 'Kelas belum diisi') ?>)</span>
                                    <span class="text-[9px] px-2 py-0.5 rounded-full font-black <?= $isDraft ? 'bg-amber-500/10 text-amber-400 border border-amber-500/20' : 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' ?>"><?= $rap['status'] ?></span>
                                </div>
                                <div class="flex items-center gap-2 text-[10px] text-brand-400 font-bold mb-2">
                                    <span><?= htmlspecialchars($rap['nama_cabang']) ?></span>
                                    <span>&bull;</span>
                                    <span><?= htmlspecialchars($rap['periode_label']) ?></span>
                                </div>
                                <div class="text-xs text-dark-muted leading-relaxed line-clamp-2">
                                    <strong class="text-brand-500">Nilai: <?= $rap['nilai_keseluruhan'] ?></strong> - <?= htmlspecialchars($rap['deskripsi']) ?>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-shrink-0 flex-wrap justify-end">
                                <?php if ($isDraft): ?>
                                    <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menerbitkan raport sekolah ini?', 'raport_sekolah.php?terbitkan=<?= $rap['id'] ?>')" class="p-2 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white transition-all text-xs" title="Terbitkan">
                                        <i class="fa-solid fa-paper-plane"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="cetak_raport_sekolah.php?id=<?= $rap['id'] ?>" target="_blank" class="p-2 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white transition-all text-xs flex items-center gap-1" title="Cetak Slip">
                                    <i class="fa-solid fa-print"></i> Print
                                </a>
                                <a href="raport_sekolah.php?edit=<?= $rap['id'] ?>" class="p-2 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-500 hover:bg-amber-500 hover:text-white transition-all text-xs" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus raport sekolah ini?', 'raport_sekolah.php?delete=<?= $rap['id'] ?>')" class="p-2 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-500 hover:bg-rose-500 hover:text-white transition-all text-xs" title="Hapus">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const templates = <?= json_encode($descTemplates) ?>;

document.addEventListener('DOMContentLoaded', () => {
    const nilaiSelect = document.getElementById('nilai_keseluruhan');
    const descTextarea = document.getElementById('deskripsi');
    const selectAtlet = document.getElementById('raport-atlet-select');

    // Filter atlet berdasarkan cabang
    const filterCabang = document.getElementById('filter-cabang-atlet');
    if (filterCabang && selectAtlet) {
        const originalOptions = Array.from(selectAtlet.options);
        
        const applyFilter = () => {
            const selectedCabang = filterCabang.value;
            const currentSelectedValue = selectAtlet.value;
            
            // Clear current options
            selectAtlet.innerHTML = '';
            
            // Filter and add matching options
            originalOptions.forEach(opt => {
                if (selectedCabang === 'all' || !opt.value || opt.getAttribute('data-cabang') === selectedCabang) {
                    selectAtlet.appendChild(opt);
                }
            });
            
            // Retain selected value if it still exists in the filtered options
            if (Array.from(selectAtlet.options).some(opt => opt.value === currentSelectedValue)) {
                selectAtlet.value = currentSelectedValue;
            } else {
                selectAtlet.value = '';
            }
        };
        
        filterCabang.addEventListener('change', applyFilter);
        
        // If editing an existing report, pre-select the branch filter based on the currently selected athlete's branch
        const selectedOpt = selectAtlet.options[selectAtlet.selectedIndex];
        if (selectedOpt && selectedOpt.getAttribute('data-cabang')) {
            filterCabang.value = selectedOpt.getAttribute('data-cabang');
            applyFilter();
        }
    }

    if (nilaiSelect && descTextarea) {
        nilaiSelect.addEventListener('change', () => {
            const val = nilaiSelect.value;
            if (templates[val]) {
                descTextarea.value = templates[val];
            } else {
                descTextarea.value = '';
            }
        });
    }
});

function switchTab(type) {
    const singleTab = document.getElementById('form-single-tab');
    const bulkTab = document.getElementById('form-bulk-tab');
    const singleBtn = document.getElementById('tab-single-btn');
    const bulkBtn = document.getElementById('tab-bulk-btn');

    if (!singleTab || !bulkTab) return;

    if (type === 'single') {
        singleTab.classList.remove('hidden');
        bulkTab.classList.add('hidden');
        singleBtn.className = "flex-1 pb-3 text-sm font-bold border-b-2 text-brand-500 border-brand-500 transition-all";
        bulkBtn.className = "flex-1 pb-3 text-sm font-bold border-b-2 text-dark-muted border-transparent hover:text-brand-500 transition-all";
    } else {
        singleTab.classList.add('hidden');
        bulkTab.classList.remove('hidden');
        singleBtn.className = "flex-1 pb-3 text-sm font-bold border-b-2 text-dark-muted border-transparent hover:text-brand-500 transition-all";
        bulkBtn.className = "flex-1 pb-3 text-sm font-bold border-b-2 text-brand-500 border-brand-500 transition-all";
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
