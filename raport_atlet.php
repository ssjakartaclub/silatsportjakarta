<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

if ($currentRole === 'atlet') {
    setFlashMessage('error', 'Akses ditolak.');
    header('Location: dashboard.php'); exit;
}

// Belt list for dropdowns
$sabukList = $db->query("SELECT nama_sabuk FROM tingkatan_sabuk ORDER BY urutan ASC")->fetchAll(PDO::FETCH_COLUMN);
if (empty($sabukList)) $sabukList = ['Putih', 'Kuning', 'Biru'];

// Athlete list
$atletList = $db->query("SELECT DISTINCT a.id, a.nama_atlet, ac.id_cabang FROM atlet a JOIN atlet_cabang ac ON a.id = ac.id_atlet JOIN cabang c ON ac.id_cabang = c.id WHERE a.status = 'Aktif' AND c.tipe = 'Klub' ORDER BY a.nama_atlet ASC")->fetchAll();

// Fetch all branches
$branchesList = $db->query("SELECT id, nama_cabang FROM cabang WHERE tipe = 'Klub' ORDER BY nama_cabang ASC")->fetchAll();

$editRaport = null;
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'bulk_create') {
        $id_cabang = $_POST['id_cabang'] === 'all' ? null : (int)$_POST['id_cabang'];
        $periode_label = trim($_POST['periode_label']);
        $periode_dari  = $_POST['periode_dari'];
        $periode_sampai= $_POST['periode_sampai'];
        
        $n_teknik      = min(100, max(0, (int)$_POST['nilai_teknik']));
        $n_fisik       = min(100, max(0, (int)$_POST['nilai_fisik']));
        $n_mental      = min(100, max(0, (int)$_POST['nilai_mental']));
        $n_disiplin    = min(100, max(0, (int)$_POST['nilai_disiplin']));
        $n_sikap       = trim($_POST['nilai_sikap'] ?? 'B');
        $n_kemampuan   = trim($_POST['nilai_kemampuan'] ?? 'B');
        
        $catatan_def   = trim($_POST['catatan_pelatih'] ?? 'Siswa menunjukkan perkembangan yang baik.');
        $rekomendasi   = trim($_POST['rekomendasi'] ?? 'Pertahankan kedisiplinan kehadiran dan terus giat berlatih.');
        $status        = in_array($_POST['status'], ['Draft','Diterbitkan']) ? $_POST['status'] : 'Draft';

        // Fetch active athletes matching branch — Klub only
        $sql = "SELECT DISTINCT a.id, a.nama_atlet, a.sabuk, ac.id_cabang FROM atlet a JOIN atlet_cabang ac ON a.id = ac.id_atlet JOIN cabang c ON ac.id_cabang = c.id WHERE a.status = 'Aktif' AND c.tipe = 'Klub'";
        $paramsQuery = [];
        if ($id_cabang) {
            $sql .= " AND ac.id_cabang = ?";
            $paramsQuery[] = $id_cabang;
        }
        $stmtAth = $db->prepare($sql);
        $stmtAth->execute($paramsQuery);
        $athletesList = $stmtAth->fetchAll();

        if (empty($athletesList)) {
            setFlashMessage('error', 'Gagal membuat raport massal: Tidak ada atlet aktif di cabang klub yang dipilih.');
            redirectReferer('raport_atlet.php'); exit;
        }

        $generatedCount = 0;
        $skippedCount = 0;
        $gradeMapVal = ['A' => 3, 'B' => 2, 'C' => 1];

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

            // Map Keaktifan letter grade
            if ($nilai_kehadiran >= 85) {
                $n_keaktifan = 'A';
            } elseif ($nilai_kehadiran >= 70) {
                $n_keaktifan = 'B';
            } else {
                $n_keaktifan = 'C';
            }

            // Tournament matches
            $stmtMatch = $db->prepare("
                SELECT COUNT(*) as total_match 
                FROM pertandingan 
                WHERE id_atlet = ? AND tanggal BETWEEN ? AND ?
            ");
            $stmtMatch->execute([$ath['id'], $periode_dari, $periode_sampai]);
            $total_match = (int)$stmtMatch->fetchColumn();

            // Best achievement
            $stmtBest = $db->prepare("
                SELECT prestasi FROM pertandingan 
                WHERE id_atlet = ? AND tanggal BETWEEN ? AND ?
                ORDER BY 
                    CASE prestasi 
                        WHEN 'Juara 1' THEN 1 
                        WHEN 'Juara 2' THEN 2 
                        WHEN 'Juara 3' THEN 3 
                        ELSE 4 
                    END ASC 
                LIMIT 1
            ");
            $stmtBest->execute([$ath['id'], $periode_dari, $periode_sampai]);
            $prestasi_terbaik = $stmtBest->fetchColumn() ?: '';

            // Fetch lesson materials for this specific club branch
            $stmtMat = $db->prepare("
                SELECT DISTINCT ml.materi 
                FROM materi_latihan ml
                WHERE ml.tanggal BETWEEN ? AND ?
                  AND ml.id_cabang = ?
                ORDER BY ml.tanggal ASC
            ");
            $stmtMat->execute([$periode_dari, $periode_sampai, $ath['id_cabang']]);
            $materi_rows = $stmtMat->fetchAll(PDO::FETCH_COLUMN);
            $materi_text = implode("\n", array_map(function($m) {
                return "- " . trim($m);
            }, $materi_rows));

            $catatan_final = $catatan_def;
            if (!empty($materi_text)) {
                $catatan_final = "Materi yang diperoleh:\n" . $materi_text . "\n\nCatatan:\n" . $catatan_def;
            }

            // Calculate overall score
            $n_keseluruhan = 'B';
            if (isset($gradeMapVal[$n_kemampuan]) && isset($gradeMapVal[$n_sikap]) && isset($gradeMapVal[$n_keaktifan])) {
                $avg_pt = ($gradeMapVal[$n_kemampuan] + $gradeMapVal[$n_sikap] + $gradeMapVal[$n_keaktifan]) / 3;
                if ($avg_pt >= 2.5) {
                    $n_keseluruhan = 'A';
                } elseif ($avg_pt >= 1.5) {
                    $n_keseluruhan = 'B';
                } else {
                    $n_keseluruhan = 'C';
                }
            }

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
                $total_match, $prestasi_terbaik, $catatan_final, $rekomendasi, $status,
                $n_kemampuan, $n_sikap, $n_keaktifan, $n_keseluruhan, $catatan_def, $_SESSION['user_id'], $ath['id_cabang']
            ]);

            $generatedCount++;
        }

        setFlashMessage('success', "Raport massal berhasil dibuat: {$generatedCount} diproses, {$skippedCount} dilewati (sudah ada).");
        redirectReferer('raport_atlet.php'); exit;
    } else {
        $id_atlet      = (int)$_POST['id_atlet'];
        
        // Fetch athlete's club branch
        $stmtC = $db->prepare("SELECT ac.id_cabang FROM atlet_cabang ac JOIN cabang c ON ac.id_cabang = c.id WHERE ac.id_atlet = ? AND c.tipe = 'Klub' LIMIT 1");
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
        $n_hadir       = min(100, max(0, (int)$_POST['nilai_kehadiran']));
        $n_teknik      = min(100, max(0, (int)$_POST['nilai_teknik']));
        $n_fisik       = min(100, max(0, (int)$_POST['nilai_fisik']));
        $n_mental      = min(100, max(0, (int)$_POST['nilai_mental']));
        $n_disiplin    = min(100, max(0, (int)$_POST['nilai_disiplin']));
        $sabuk_awal    = trim($_POST['tingkat_sabuk_awal'] ?? '');
        $sabuk_akhir   = trim($_POST['tingkat_sabuk_akhir'] ?? '');
        $tot_hadir     = (int)($_POST['total_kehadiran'] ?? 0);
        $tot_absen     = (int)($_POST['total_absen'] ?? 0);
        $tot_izin      = (int)($_POST['total_izin'] ?? 0);
        $jml_kjr       = (int)($_POST['jumlah_kejuaraan'] ?? 0);
        $prestasi      = trim($_POST['prestasi_terbaik'] ?? '');
        $catatan       = trim($_POST['catatan_pelatih'] ?? '');
        $rekomendasi   = trim($_POST['rekomendasi'] ?? '');
        $status        = in_array($_POST['status'], ['Draft','Diterbitkan']) ? $_POST['status'] : 'Draft';
        
        // School report fields
        $n_kemampuan   = trim($_POST['nilai_kemampuan'] ?? '');
        $n_sikap       = trim($_POST['nilai_sikap'] ?? '');
        
        // Auto calculate Keaktifan (Kehadiran letter grade) based on Kehadiran percentage (n_hadir)
        if ($n_hadir >= 85) {
            $n_keaktifan = 'A';
        } elseif ($n_hadir >= 70) {
            $n_keaktifan = 'B';
        } else {
            $n_keaktifan = 'C';
        }
        
        // Auto calculate overall score (average of Kemampuan, Sikap, Keaktifan)
        $gradeMapVal = ['A' => 3, 'B' => 2, 'C' => 1];
        if (isset($gradeMapVal[$n_kemampuan]) && isset($gradeMapVal[$n_sikap]) && isset($gradeMapVal[$n_keaktifan])) {
            $avg_pt = ($gradeMapVal[$n_kemampuan] + $gradeMapVal[$n_sikap] + $gradeMapVal[$n_keaktifan]) / 3;
            if ($avg_pt >= 2.5) {
                $n_keseluruhan = 'A';
            } elseif ($avg_pt >= 1.5) {
                $n_keseluruhan = 'B';
            } else {
                $n_keseluruhan = 'C';
            }
        } else {
            $n_keseluruhan = trim($_POST['nilai_keseluruhan'] ?? '');
        }
        
        $deskripsi     = trim($_POST['deskripsi'] ?? '');
 
        $params = [$id_atlet, $periode_label, $periode_dari, $periode_sampai,
                   $n_hadir, $n_teknik, $n_fisik, $n_mental, $n_disiplin,
                   $sabuk_awal, $sabuk_akhir, $tot_hadir, $tot_absen, $tot_izin, $jml_kjr,
                   $prestasi, $catatan, $rekomendasi, $status,
                   $n_kemampuan, $n_sikap, $n_keaktifan, $n_keseluruhan, $deskripsi,
                   $_SESSION['user_id'], $atletCabId];
 
        if ($action === 'create') {
            $stmt = $db->prepare("INSERT INTO raport_atlet
                (id_atlet, periode_label, periode_dari, periode_sampai,
                 nilai_kehadiran, nilai_teknik, nilai_fisik, nilai_mental, nilai_disiplin,
                 tingkat_sabuk_awal, tingkat_sabuk_akhir, total_kehadiran, total_absen, total_izin,
                 jumlah_kejuaraan, prestasi_terbaik, catatan_pelatih, rekomendasi, status,
                 nilai_kemampuan, nilai_sikap, nilai_keaktifan, nilai_keseluruhan, deskripsi, dibuat_oleh, id_cabang)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute($params);
            setFlashMessage('success', 'Raport berhasil dibuat.');
            redirectReferer('raport_atlet.php'); exit;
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
            setFlashMessage('success', 'Raport berhasil diperbarui.');
            redirectReferer('raport_atlet.php'); exit;
        }
    }
}
 
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM raport_atlet WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlashMessage('success', 'Raport dihapus.');
    redirectReferer('raport_atlet.php'); exit;
}
 
if (isset($_GET['terbitkan'])) {
    $db->prepare("UPDATE raport_atlet SET status='Diterbitkan' WHERE id=?")->execute([(int)$_GET['terbitkan']]);
    setFlashMessage('success', 'Raport telah diterbitkan ke orang tua.');
    redirectReferer('raport_atlet.php'); exit;
}
 
if (isset($_GET['edit'])) {
    $s = $db->prepare("SELECT * FROM raport_atlet WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $editRaport = $s->fetch();
}
 
// Fetch all raports with athlete name
$allRaports = $db->query("SELECT r.*, a.nama_atlet FROM raport_atlet r JOIN atlet a ON r.id_atlet = a.id JOIN cabang c ON r.id_cabang = c.id WHERE c.tipe = 'Klub' ORDER BY r.periode_dari DESC, a.nama_atlet ASC")->fetchAll();

// Fetch distinct period labels
$periodLabels = $db->query("SELECT DISTINCT periode_label FROM raport_atlet ORDER BY periode_label DESC")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Raport Perkembangan Atlet</h2>
    <p class="text-sm text-dark-muted">Kelola laporan perkembangan siswa per periode 6 bulanan.</p>
</div>

<div class="space-y-8">

    <!-- Form -->
    <div class="w-full">
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
            <?php if (!$editRaport): ?>
                <!-- Tabs Toggle -->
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
                    <span>Edit Raport</span>
                </h3>
            <?php endif; ?>

            <div id="form-single-tab">
                <form action="raport_atlet.php" method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <input type="hidden" name="action" value="<?= $editRaport ? 'update' : 'create' ?>">
                <?php if ($editRaport): ?><input type="hidden" name="id" value="<?= $editRaport['id'] ?>"><?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Column 1: Identitas & Periode -->
                    <div class="space-y-4">
                        <div class="p-4 rounded-xl border border-dark-border bg-dark-base/10 space-y-3">
                            <span class="text-[10px] font-bold text-brand-400 uppercase tracking-wider block">1. Identitas & Periode</span>
                             <div>
                                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1">Filter Cabang Latihan</label>
                                <select id="filter-cabang-atlet" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all mb-2">
                                    <option value="all">Semua Cabang</option>
                                    <?php foreach ($branchesList as $b): ?>
                                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama_cabang']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1">Atlet</label>
                                <select name="id_atlet" id="raport-atlet-select" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                    <option value="">-- Pilih Atlet --</option>
                                    <?php foreach ($atletList as $a): ?>
                                        <option value="<?= $a['id'] ?>" data-cabang="<?= $a['id_cabang'] ?>" <?= ($editRaport && $editRaport['id_atlet'] == $a['id']) ? 'selected' : '' ?>><?= htmlspecialchars($a['nama_atlet']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1">Label Periode</label>
                                    <input type="text" name="periode_label" value="<?= htmlspecialchars($editRaport['periode_label'] ?? '') ?>" placeholder="Jan-Jun 2026" class="w-full bg-dark-base border border-dark-border rounded-xl px-2.5 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1">Status</label>
                                    <select name="status" class="w-full bg-dark-base border border-dark-border rounded-xl px-2.5 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                        <option value="Draft" <?= (!$editRaport || $editRaport['status'] === 'Draft') ? 'selected' : '' ?>>Draft</option>
                                        <option value="Diterbitkan" <?= ($editRaport && $editRaport['status'] === 'Diterbitkan') ? 'selected' : '' ?>>Diterbitkan</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1">Periode Dari</label>
                                    <input type="date" id="periode_dari" name="periode_dari" value="<?= htmlspecialchars($editRaport['periode_dari'] ?? '') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-2.5 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1">Periode Sampai</label>
                                    <input type="date" id="periode_sampai" name="periode_sampai" value="<?= htmlspecialchars($editRaport['periode_sampai'] ?? '') ?>" class="w-full bg-dark-base border border-dark-border rounded-xl px-2.5 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1">Sabuk Awal</label>
                                    <select name="tingkat_sabuk_awal" class="w-full bg-dark-base border border-dark-border rounded-xl px-2.5 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                        <option value="">--</option>
                                        <?php foreach ($sabukList as $s): ?>
                                            <option value="<?= $s ?>" <?= ($editRaport && $editRaport['tingkat_sabuk_awal'] === $s) ? 'selected' : '' ?>><?= $s ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1">Sabuk Akhir</label>
                                    <select name="tingkat_sabuk_akhir" class="w-full bg-dark-base border border-dark-border rounded-xl px-2.5 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                        <option value="">--</option>
                                        <?php foreach ($sabukList as $s): ?>
                                            <option value="<?= $s ?>" <?= ($editRaport && $editRaport['tingkat_sabuk_akhir'] === $s) ? 'selected' : '' ?>><?= $s ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <button type="button" id="auto-fill-btn" onclick="autoFillStats(event)" class="w-full bg-indigo-600/20 hover:bg-indigo-600/35 text-indigo-400 border border-indigo-500/20 text-[10px] font-bold px-3 py-2.5 rounded-xl transition-all flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>Tarik Statistik Kehadiran</span>
                            </button>
                        </div>
                    </div>

                    <!-- Column 2: Nilai Aspek (0-100) -->
                    <div class="space-y-4">
                        <div class="border border-dark-border rounded-xl p-4 space-y-4 bg-dark-base/10 h-full flex flex-col justify-center">
                            <span class="text-[10px] font-bold text-brand-400 uppercase tracking-wider block mb-2">2. Nilai Aspek (0-100)</span>
                            <?php
                            $fields = ['nilai_kehadiran'=>'Kehadiran','nilai_teknik'=>'Teknik','nilai_fisik'=>'Fisik','nilai_mental'=>'Mental','nilai_disiplin'=>'Disiplin'];
                            foreach ($fields as $fname => $flabel):
                            ?>
                            <div class="flex items-center gap-3">
                                <label class="text-[10px] text-dark-muted w-16 flex-shrink-0"><?= $flabel ?></label>
                                <input type="range" id="raport-range-<?= str_replace('nilai_', '', $fname) ?>" name="<?= $fname ?>" min="0" max="100" value="<?= $editRaport[$fname] ?? 75 ?>" oninput="this.nextElementSibling.textContent=this.value" class="flex-1 accent-brand-500">
                                <span class="text-xs font-bold text-dark-text w-8 text-right"><?= $editRaport[$fname] ?? 75 ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Column 3: Stats, Catatan & Action Buttons -->
                    <div class="space-y-4">
                        <div class="border border-dark-border rounded-xl p-4 space-y-3.5 bg-dark-base/10">
                            <span class="text-[10px] font-bold text-brand-400 uppercase tracking-wider block">3. Detail & Rekomendasi</span>

                            <div class="grid grid-cols-4 gap-2">
                                <div>
                                    <label class="block text-[8px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Hadir</label>
                                    <input type="number" id="raport-total-hadir" name="total_kehadiran" value="<?= $editRaport['total_kehadiran'] ?? 0 ?>" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                </div>
                                <div>
                                    <label class="block text-[8px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Alpa</label>
                                    <input type="number" id="raport-total-alpa" name="total_absen" value="<?= $editRaport['total_absen'] ?? 0 ?>" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                </div>
                                <div>
                                    <label class="block text-[8px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Izin</label>
                                    <input type="number" id="raport-total-izin" name="total_izin" value="<?= $editRaport['total_izin'] ?? 0 ?>" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                </div>
                                <div>
                                    <label class="block text-[8px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Lomba</label>
                                    <input type="number" id="raport-jumlah-kejuaraan" name="jumlah_kejuaraan" value="<?= $editRaport['jumlah_kejuaraan'] ?? 0 ?>" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[9px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Prestasi Terbaik</label>
                                <input type="text" id="raport-prestasi-terbaik" name="prestasi_terbaik" value="<?= htmlspecialchars($editRaport['prestasi_terbaik'] ?? '') ?>" placeholder="Juara 1 Lomba" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">
                            </div>

                            <div>
                                <label class="block text-[9px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Catatan Pelatih</label>
                                <textarea name="catatan_pelatih" id="raport-catatan-pelatih" rows="2" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all"><?= htmlspecialchars($editRaport['catatan_pelatih'] ?? '') ?></textarea>
                            </div>

                            <div>
                                <label class="block text-[9px] font-bold text-dark-muted uppercase tracking-wider mb-0.5">Rekomendasi</label>
                                <textarea name="rekomendasi" rows="2" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all"><?= htmlspecialchars($editRaport['rekomendasi'] ?? '') ?></textarea>
                            </div>

                            <div class="flex gap-2 pt-2">
                                <button type="submit" class="flex-1 bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center justify-center gap-1.5 shadow-lg shadow-brand-500/10">
                                    <i class="fa-solid fa-floppy-disk"></i> Simpan Raport
                                </button>
                                <?php if ($editRaport): ?>
                                    <a href="raport_atlet.php" class="bg-dark-border text-dark-text text-xs font-semibold px-3 py-2.5 rounded-xl hover:bg-dark-border/80 transition-all flex items-center justify-center">Batal</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            </div>

            <!-- Bulk Form Tab -->
            <?php if (!$editRaport): ?>
            <div id="form-bulk-tab" class="hidden">
                <form action="raport_atlet.php" method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <input type="hidden" name="action" value="bulk_create">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Column 1 -->
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Cabang Latihan</label>
                                <select name="id_cabang" class="w-full bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-dark-text focus:outline-none focus:border-brand-500 transition-all" required>
                                    <option value="all">Semua Cabang (Semua Atlet)</option>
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

                        <!-- Column 2 -->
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

                            <div>
                                <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-1.5">Default Catatan Pelatih</label>
                                <textarea name="catatan_pelatih" rows="2" class="w-full bg-dark-base border border-dark-border rounded-xl px-3 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all">Siswa menunjukkan perkembangan yang baik selama periode ini.</textarea>
                            </div>
                        </div>

                        <!-- Column 3 -->
                        <div class="space-y-4">
                            <div class="border border-dark-border rounded-xl p-4 bg-dark-base/30 space-y-2">
                                <p class="text-[10px] font-bold text-dark-muted uppercase tracking-wider">Default Nilai Aspek & Rekomendasi</p>
                                <div class="grid grid-cols-4 gap-2">
                                    <div>
                                        <label class="block text-[8px] font-bold text-dark-muted uppercase mb-1">Teknik</label>
                                        <input type="number" name="nilai_teknik" value="80" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required min="0" max="100">
                                    </div>
                                    <div>
                                        <label class="block text-[8px] font-bold text-dark-muted uppercase mb-1">Fisik</label>
                                        <input type="number" name="nilai_fisik" value="80" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required min="0" max="100">
                                    </div>
                                    <div>
                                        <label class="block text-[8px] font-bold text-dark-muted uppercase mb-1">Mental</label>
                                        <input type="number" name="nilai_mental" value="80" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required min="0" max="100">
                                    </div>
                                    <div>
                                        <label class="block text-[8px] font-bold text-dark-muted uppercase mb-1">Disiplin</label>
                                        <input type="number" name="nilai_disiplin" value="80" class="w-full bg-dark-base border border-dark-border rounded-lg px-2 py-1 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" required min="0" max="100">
                                    </div>
                                </div>

                                <textarea name="rekomendasi" rows="1" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-all" placeholder="Default Rekomendasi...">Pertahankan kedisiplinan kehadiran dan terus giat berlatih.</textarea>
                            </div>

                            <button type="submit" onclick="return confirm('Sistem akan secara otomatis menghitung statistik & membuat raport untuk seluruh atlet di cabang terpilih. Lanjutkan?')" class="w-full bg-gradient-to-r from-brand-600 to-brand-500 text-white font-bold text-xs px-5 py-3 rounded-xl hover:from-brand-500 hover:to-brand-600 transition-all flex items-center justify-center gap-2 shadow-lg shadow-brand-500/10">
                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                <span>Proses Pembuatan Raport Massal</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- List -->
    <div class="w-full">
        <div class="bg-dark-card border border-dark-border rounded-2xl overflow-hidden shadow-xl">
            <div class="px-6 py-4 border-b border-dark-border bg-dark-base/35 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold text-dark-text uppercase tracking-wider block">Daftar Raport</span>
                    <span class="text-[10px] text-dark-muted"><?= count($allRaports) ?> Raport</span>
                </div>
            </div>
            <div class="divide-y divide-dark-border/60">
                <?php if (empty($allRaports)): ?>
                    <div class="py-12 text-center text-dark-muted text-xs">Belum ada raport.</div>
                <?php else: foreach ($allRaports as $rap):
                    $avg = round(($rap['nilai_kehadiran']+$rap['nilai_teknik']+$rap['nilai_fisik']+$rap['nilai_mental']+$rap['nilai_disiplin'])/5);
                    $isDraft = $rap['status'] === 'Draft';
                ?>
                    <div class="p-5 hover:bg-dark-border/10 transition-colors">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <span class="text-sm font-bold text-dark-text"><?= htmlspecialchars($rap['nama_atlet']) ?></span>
                                    <span class="text-[10px] px-2 py-0.5 rounded-full font-black <?= $isDraft ? 'bg-amber-500/10 text-amber-400 border border-amber-500/20' : 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' ?>"><?= $rap['status'] ?></span>
                                </div>
                                <p class="text-[11px] text-brand-400 font-bold"><?= htmlspecialchars($rap['periode_label']) ?></p>
                                <div class="flex items-center gap-4 mt-2 text-[10px] text-dark-muted">
                                    <span>Rata-rata: <strong class="text-dark-text"><?= $avg ?>/100</strong></span>
                                    <span>Hadir: <strong class="text-dark-text"><?= $rap['total_kehadiran'] ?>x</strong></span>
                                    <span>Kejuaraan: <strong class="text-dark-text"><?= $rap['jumlah_kejuaraan'] ?>x</strong></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 flex-shrink-0 flex-wrap justify-end">
                                <?php if ($isDraft): ?>
                                    <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menerbitkan raport ini ke orang tua?', 'raport_atlet.php?terbitkan=<?= $rap['id'] ?>')" class="p-2 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white transition-all text-xs" title="Terbitkan">
                                        <i class="fa-solid fa-paper-plane"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="cetak_raport.php?id=<?= $rap['id'] ?>" target="_blank" class="p-2 rounded-lg bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 hover:bg-indigo-500 hover:text-white transition-all text-xs flex items-center gap-1" title="Cetak Raport Perkembangan">
                                    <i class="fa-solid fa-print"></i>
                                    <span class="text-[9px] font-bold">Klub</span>
                                </a>
                                <a href="raport_atlet.php?edit=<?= $rap['id'] ?>" class="p-2 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-500 hover:bg-amber-500 hover:text-white transition-all text-xs" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus raport ini?', 'raport_atlet.php?delete=<?= $rap['id'] ?>')" class="p-2 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-500 hover:bg-rose-500 hover:text-white transition-all text-xs" title="Hapus">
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
function autoFillStats(event) {
    const atletId = document.getElementById('raport-atlet-select').value;
    const dari = document.getElementById('periode_dari').value;
    const sampai = document.getElementById('periode_sampai').value;

    if (!atletId || !dari || !sampai) {
        if (event) {
            alert('Silakan pilih Atlet, Periode Dari, dan Periode Sampai terlebih dahulu.');
        }
        return;
    }

    // Show loading indicator on button
    const btn = event ? event.currentTarget : document.getElementById('auto-fill-btn');
    let originalText = '';
    if (btn) {
        originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner animate-spin"></i> Menghitung...';
    }

    const selectOpt = document.getElementById('raport-atlet-select').selectedOptions[0];
    const cabangId = selectOpt ? selectOpt.getAttribute('data-cabang') : '';
    fetch(`get_atlet_stats.php?id_atlet=${atletId}&periode_dari=${dari}&periode_sampai=${sampai}&id_cabang=${cabangId}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                if (event) alert(data.error);
            } else {
                // Populate fields
                document.getElementById('raport-total-hadir').value = data.total_hadir;
                document.getElementById('raport-total-alpa').value = data.total_alpa;
                document.getElementById('raport-total-izin').value = data.total_izin;
                document.getElementById('raport-jumlah-kejuaraan').value = data.jumlah_kejuaraan;
                document.getElementById('raport-prestasi-terbaik').value = data.prestasi_terbaik;
                
                // Set Kehadiran range slider & label
                const rangeKehadiran = document.getElementById('raport-range-kehadiran');
                if (rangeKehadiran) {
                    rangeKehadiran.value = data.nilai_kehadiran;
                    rangeKehadiran.nextElementSibling.textContent = data.nilai_kehadiran;
                }

                // Auto calculate Keaktifan (Kehadiran letter grade) based on Kehadiran percentage
                const selKeaktifan = document.querySelector('select[name="nilai_keaktifan"]');
                if (selKeaktifan) {
                    let letter = 'C';
                    if (data.nilai_kehadiran >= 85) {
                        letter = 'A';
                    } else if (data.nilai_kehadiran >= 70) {
                        letter = 'B';
                    }
                    selKeaktifan.value = letter;
                }
                
                // Prepend or set lesson materials into catatan pelatih
                const catatanPelatih = document.getElementById('raport-catatan-pelatih');
                if (catatanPelatih && data.materi_latihan) {
                    // Clean previous materials if any
                    let val = catatanPelatih.value;
                    const marker = "Materi yang diperoleh:";
                    if (val.includes(marker)) {
                        const idx = val.indexOf("\n\nCatatan:\n");
                        if (idx !== -1) {
                            val = val.substring(idx + 11);
                        } else {
                            val = '';
                        }
                    }
                    catatanPelatih.value = `Materi yang diperoleh:\n${data.materi_latihan}\n\nCatatan:\n` + val;
                }
            }
        })
        .catch(err => {
            console.error(err);
            if (event) alert('Gagal mengambil data statistik.');
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
}

document.addEventListener('DOMContentLoaded', () => {
    const selectAtlet = document.getElementById('raport-atlet-select');
    const inputDari = document.getElementById('periode_dari');
    const inputSampai = document.getElementById('periode_sampai');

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

    if (selectAtlet && inputDari && inputSampai) {
        const triggerAutoFill = () => {
            const atletId = selectAtlet.value;
            const dari = inputDari.value;
            const sampai = inputSampai.value;
            if (atletId && dari && sampai) {
                autoFillStats();
            }
        };
        selectAtlet.addEventListener('change', triggerAutoFill);
        inputDari.addEventListener('change', triggerAutoFill);
        inputSampai.addEventListener('change', triggerAutoFill);
    }

    // Auto-calculate overall grade on field change
    const selKemampuan = document.querySelector('select[name="nilai_kemampuan"]');
    const selSikap = document.querySelector('select[name="nilai_sikap"]');
    const selKeaktifan = document.querySelector('select[name="nilai_keaktifan"]');
    const selKeseluruhan = document.querySelector('select[name="nilai_keseluruhan"]');

    if (selKemampuan && selSikap && selKeaktifan && selKeseluruhan) {
        const calculateOverallGrade = () => {
            const kem = selKemampuan.value;
            const sik = selSikap.value;
            const kea = selKeaktifan.value;

            if (!kem || !sik || !kea) return;

            const gradeMap = { 'A': 3, 'B': 2, 'C': 1 };
            const points = gradeMap[kem] + gradeMap[sik] + gradeMap[kea];
            const average = points / 3;

            let overall = 'C';
            if (average >= 2.5) {
                overall = 'A';
            } else if (average >= 1.5) {
                overall = 'B';
            }
            selKeseluruhan.value = overall;
        };

        selKemampuan.addEventListener('change', calculateOverallGrade);
        selSikap.addEventListener('change', calculateOverallGrade);
        selKeaktifan.addEventListener('change', calculateOverallGrade);

        // Also update Keaktifan and Overall Grade when the Kehadiran range slider changes
        const sliderKehadiran = document.getElementById('raport-range-kehadiran');
        if (sliderKehadiran) {
            const updateKeaktifanFromSlider = () => {
                const val = parseInt(sliderKehadiran.value, 10) || 0;
                let letter = 'C';
                if (val >= 85) {
                    letter = 'A';
                } else if (val >= 70) {
                    letter = 'B';
                }
                selKeaktifan.value = letter;
                calculateOverallGrade();
            };
            sliderKehadiran.addEventListener('input', updateKeaktifanFromSlider);
        }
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
