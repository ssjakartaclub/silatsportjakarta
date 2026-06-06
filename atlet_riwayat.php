<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Daftar atlet (tanpa ?id=)
if (!isset($_GET['id'])) {
    $searchQuery = $_GET['search'] ?? '';
    $sql = "SELECT a.id, a.nama_atlet, a.foto, a.sabuk, a.status,
                   GROUP_CONCAT(c.nama_cabang ORDER BY c.nama_cabang SEPARATOR ', ') AS nama_cabang_all,
                   (SELECT COUNT(*) FROM pertandingan WHERE id_atlet = a.id) AS jumlah_riwayat
            FROM atlet a
            LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet
            LEFT JOIN cabang c ON ac.id_cabang = c.id
            WHERE 1=1";
    $params = [];
    if ($searchQuery !== '') {
        $sql .= " AND a.nama_atlet LIKE ?";
        $params[] = '%' . $searchQuery . '%';
    }
    $sql .= " GROUP BY a.id ORDER BY a.nama_atlet ASC LIMIT 100";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $atletList = $stmt->fetchAll();
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="mb-8 border-b border-dark-border/60 pb-5">
        <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Riwayat Atlet</h2>
        <p class="text-sm text-dark-muted">Kelola riwayat kejuaraan & pertandingan per atlet. Pembayaran kejuaraan dikelola di menu Kejuaraan.</p>
    </div>
    <form action="atlet_riwayat.php" method="GET" class="mb-6 flex gap-3">
        <input type="text" name="search" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Cari nama atlet..." class="flex-1 bg-dark-base border border-dark-border rounded-xl px-4 py-2.5 text-sm text-dark-text focus:border-brand-500">
        <button type="submit" class="bg-brand-500 text-white text-xs font-bold px-5 py-2.5 rounded-xl">Cari</button>
    </form>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (empty($atletList)): ?>
            <p class="col-span-full text-center text-dark-muted py-10">Tidak ada data atlet.</p>
        <?php else: foreach ($atletList as $a): ?>
            <a href="atlet_riwayat.php?id=<?= $a['id'] ?>" class="bg-dark-card border border-dark-border rounded-2xl p-5 hover:border-brand-500/40 transition-all flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-brand-500/10 text-brand-500 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-medal"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-dark-text truncate"><?= htmlspecialchars($a['nama_atlet']) ?></h3>
                    <p class="text-[11px] text-dark-muted"><?= (int)$a['jumlah_riwayat'] ?> riwayat kejuaraan</p>
                </div>
            </a>
        <?php endforeach; endif; ?>
    </div>
    <?php require_once __DIR__ . '/includes/footer.php';
    exit;
}

$id = (int)$_GET['id'];

// Fetch Athlete details
$stmt = $db->prepare("SELECT a.*, 
                             GROUP_CONCAT(c.nama_cabang ORDER BY c.nama_cabang SEPARATOR ', ') AS nama_cabang_all,
                             GROUP_CONCAT(c.tipe ORDER BY c.nama_cabang SEPARATOR ', ') AS tipe_cabang_all
                      FROM atlet a 
                      LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet
                      LEFT JOIN cabang c ON ac.id_cabang = c.id
                      WHERE a.id = ?
                      GROUP BY a.id");
$stmt->execute([$id]);
$atlet = $stmt->fetch();

if (!$atlet) {
    setFlashMessage('error', 'Atlet tidak ditemukan.');
    header('Location: atlet.php');
    exit;
}

// Handle Add Tournament Record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add_match') {
        $nama_pertandingan = trim($_POST['nama_pertandingan']);
        $kontingen = trim($_POST['kontingen'] ?? '');
        $tanggal = $_POST['tanggal'];
        $kategori = trim($_POST['kategori']);
        $kelas = trim($_POST['kelas']);
        $prestasi = trim($_POST['prestasi']);
        $keterangan = trim($_POST['keterangan']);
        $biaya_pendaftaran = isset($_POST['biaya_pendaftaran']) ? (float)$_POST['biaya_pendaftaran'] : 0.0;
        $tipe_pembayaran = $_POST['tipe_pembayaran'] ?? 'Atlet Mandiri';
        $status_pembayaran = $_POST['status_pembayaran'] ?? 'Belum Bayar';
        $pesilat_terbaik = isset($_POST['pesilat_terbaik']) ? 1 : 0;
        $nominal_dibayar = 0.0;

        if (empty($nama_pertandingan) || empty($tanggal) || empty($kategori) || empty($kelas) || empty($prestasi)) {
            setFlashMessage('error', 'Semua kolom bertanda * wajib diisi!');
        } else {
            try {
                $db->beginTransaction();
                
                $id_pengeluaran = null;
                $id_pemasukan = null;
                
                if ($biaya_pendaftaran > 0) {
                    if ($tipe_pembayaran === 'Kas Klub') {
                        $status_pembayaran = 'Lunas';
                        $nominal_dibayar = $biaya_pendaftaran;
                    } else {
                        $nominal_dibayar = isset($_POST['nominal_dibayar']) ? (float)$_POST['nominal_dibayar'] : 0.0;
                        if ($nominal_dibayar >= $biaya_pendaftaran) {
                            $status_pembayaran = 'Lunas';
                            $nominal_dibayar = $biaya_pendaftaran;
                        } elseif ($nominal_dibayar > 0) {
                            $status_pembayaran = 'Dicicil';
                        } else {
                            $status_pembayaran = 'Belum Bayar';
                        }
                    }
                }

                if ($biaya_pendaftaran > 0) {
                    $keterangan_kas = "Pendaftaran Kejuaraan: " . $nama_pertandingan . " - " . $atlet['nama_atlet'];
                    if ($tipe_pembayaran === 'Kas Klub') {
                        // Club pays -> log as expense (pengeluaran)
                        $stmtExp = $db->prepare("INSERT INTO pengeluaran (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                        $stmtExp->execute([$tanggal, $keterangan_kas, $biaya_pendaftaran]);
                        $id_pengeluaran = $db->lastInsertId();
                    } else {
                        // Athlete pays -> if nominal_dibayar > 0, log as income (pemasukan)
                        if ($nominal_dibayar > 0) {
                            $keterangan_kas .= ($status_pembayaran === 'Lunas' ? ' (Lunas)' : ' (Cicilan)');
                            $stmtInc = $db->prepare("INSERT INTO pemasukan (tanggal, keterangan, nominal) VALUES (?, ?, ?)");
                            $stmtInc->execute([$tanggal, $keterangan_kas, $nominal_dibayar]);
                            $id_pemasukan = $db->lastInsertId();
                        }
                    }
                }

                $stmtMatch = $db->prepare("INSERT INTO pertandingan (id_atlet, nama_atlet, nama_pertandingan, tanggal, kategori, kelas, prestasi, keterangan, biaya_pendaftaran, nominal_dibayar, tipe_pembayaran, status_pembayaran, id_pengeluaran, id_pemasukan, pesilat_terbaik, kontingen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtMatch->execute([$id, $atlet['nama_atlet'], $nama_pertandingan, $tanggal, $kategori, $kelas, $prestasi, $keterangan, $biaya_pendaftaran, $nominal_dibayar, $tipe_pembayaran, $status_pembayaran, $id_pengeluaran, $id_pemasukan, $pesilat_terbaik, $kontingen]);
                
                $db->commit();
                setFlashMessage('success', 'Riwayat pertandingan & sinkronisasi kas berhasil disimpan.');
            } catch (PDOException $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                setFlashMessage('error', 'Gagal menambahkan riwayat pertandingan: ' . $e->getMessage());
            }
        }
        header("Location: atlet_riwayat.php?id=" . $id);
        exit;
    }

    // Handle Installment Payment inside Profile
    if ($action === 'pay_installment') {
        $matchId = (int)$_POST['pay_match_id'];
        $amount_to_pay = (float)$_POST['amount_to_pay'];
        
        if ($amount_to_pay <= 0) {
            setFlashMessage('error', 'Nominal pembayaran harus lebih dari 0.');
        } else {
            try {
                $db->beginTransaction();
                
                $stmtFind = $db->prepare("SELECT p.*, a.nama_atlet FROM pertandingan p JOIN atlet a ON p.id_atlet = a.id WHERE p.id = ? AND p.id_atlet = ?");
                $stmtFind->execute([$matchId, $id]);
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
        header("Location: atlet_riwayat.php?id=" . $id);
        exit;
    }
}

// Handle Pay Tournament Record (Set Lunas)
if (isset($_GET['pay_match'])) {
    $matchId = (int)$_GET['pay_match'];
    try {
        $db->beginTransaction();
        
        $stmtFind = $db->prepare("SELECT p.*, a.nama_atlet FROM pertandingan p JOIN atlet a ON p.id_atlet = a.id WHERE p.id = ? AND p.id_atlet = ?");
        $stmtFind->execute([$matchId, $id]);
        $matchRec = $stmtFind->fetch();
        
        if ($matchRec) {
            $remaining = $matchRec['biaya_pendaftaran'] - $matchRec['nominal_dibayar'];
            if ($remaining > 0) {
                // Log in pemasukan (General Income)
                $keterangan_kas = "Pendaftaran Kejuaraan: " . $matchRec['nama_pertandingan'] . " - " . $matchRec['nama_atlet'] . " (Lunas)";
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
    header("Location: atlet_riwayat.php?id=" . $id);
    exit;
}

// Handle Delete Tournament Record
if (isset($_GET['delete_match'])) {
    $matchId = (int)$_GET['delete_match'];
    try {
        $db->beginTransaction();
        
        $stmtFind = $db->prepare("SELECT id_pengeluaran, id_pemasukan FROM pertandingan WHERE id = ? AND id_atlet = ?");
        $stmtFind->execute([$matchId, $id]);
        $matchRec = $stmtFind->fetch();
        
        if ($matchRec) {
            if ($matchRec['id_pengeluaran']) {
                $stmtDelExp = $db->prepare("DELETE FROM pengeluaran WHERE id = ?");
                $stmtDelExp->execute([$matchRec['id_pengeluaran']]);
            }
            if ($matchRec['id_pemasukan']) {
                $stmtDelInc = $db->prepare("DELETE FROM pemasukan WHERE id = ?");
                $stmtDelInc->execute([$matchRec['id_pemasukan']]);
            }
        }
        
        $stmtDel = $db->prepare("DELETE FROM pertandingan WHERE id = ? AND id_atlet = ?");
        $stmtDel->execute([$matchId, $id]);
        
        $db->commit();
        setFlashMessage('success', 'Riwayat pertandingan & sinkronisasi kas berhasil dihapus.');
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setFlashMessage('error', 'Gagal menghapus riwayat: ' . $e->getMessage());
    }
    header("Location: atlet_riwayat.php?id=" . $id);
    exit;
}

// Fetch unique list of championships/tournaments this athlete participated in
$stmtUniqueTournaments = $db->prepare("SELECT DISTINCT nama_pertandingan FROM pertandingan WHERE id_atlet = ? ORDER BY nama_pertandingan ASC");
$stmtUniqueTournaments->execute([$id]);
$uniqueTournaments = $stmtUniqueTournaments->fetchAll();

// Handle filter
$filterKejuaraan = $_GET['filter_kejuaraan'] ?? '';

// Fetch Tournament history with filtering
$sqlMatches = "SELECT * FROM pertandingan WHERE id_atlet = ?";
$paramsMatches = [$id];
if (!empty($filterKejuaraan)) {
    $sqlMatches .= " AND nama_pertandingan = ?";
    $paramsMatches[] = $filterKejuaraan;
}
$sqlMatches .= " ORDER BY tanggal DESC";

$stmtMatches = $db->prepare($sqlMatches);
$stmtMatches->execute($paramsMatches);
$matches = $stmtMatches->fetchAll();

// Birthdate and Age
$birthDate = new DateTime($atlet['tanggal_lahir']);
$today = new DateTime();
$age = $today->diff($birthDate)->y;

require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs & Navigation -->
<div class="mb-6 flex items-center justify-between">
    <a href="atlet_riwayat.php" class="inline-flex items-center gap-2 text-xs font-semibold text-dark-muted hover:text-brand-500 transition-colors">
        <i class="fa-solid fa-arrow-left-long"></i>
        <span>Kembali ke Daftar Riwayat</span>
    </a>
    <div class="flex gap-2">
        <a href="atlet_detail.php?id=<?= $id ?>" class="inline-flex items-center gap-1.5 bg-dark-border text-dark-text text-xs font-bold px-3.5 py-2 rounded-xl hover:bg-dark-border/80 transition-all">
            <i class="fa-solid fa-user"></i> Profil Atlet
        </a>
        <a href="atlet_berkas.php?id=<?= $id ?>" class="inline-flex items-center gap-1.5 bg-indigo-500/10 border border-indigo-500/20 text-indigo-600 text-xs font-bold px-3.5 py-2 rounded-xl transition-all">
            <i class="fa-solid fa-folder"></i> Berkas
        </a>
    </div>
</div>

<div class="mb-4 p-4 bg-dark-card border border-dark-border rounded-xl flex items-center gap-3">
    <div class="w-10 h-10 rounded-lg bg-brand-500/10 text-brand-500 flex items-center justify-center"><i class="fa-solid fa-user"></i></div>
    <div>
        <h3 class="font-bold text-dark-text"><?= htmlspecialchars($atlet['nama_atlet']) ?></h3>
        <p class="text-[11px] text-dark-muted"><?= htmlspecialchars($atlet['nama_cabang_all'] ?? '-') ?></p>
    </div>
</div>

<div class="space-y-6">
        <!-- RIWAYAT ONLY - removed profile/berkas column -->
        <div class="hidden">
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl relative overflow-hidden flex flex-col items-center text-center">
            <!-- Background Accent -->
            <div class="absolute inset-x-0 top-0 h-24 bg-gradient-to-r from-brand-600 to-brand-500 opacity-20"></div>
            
            <!-- Photo -->
            <div class="relative z-10 mt-6 mb-4">
                <?php if (!empty($atlet['foto']) && file_exists(__DIR__ . '/assets/img/' . $atlet['foto'])): ?>
                    <img src="assets/img/<?= $atlet['foto'] ?>" alt="<?= htmlspecialchars($atlet['nama_atlet']) ?>" class="w-24 h-24 rounded-2xl object-cover border-2 border-brand-500 bg-dark-base shadow-lg">
                <?php else: ?>
                    <div class="w-24 h-24 rounded-2xl bg-brand-500/10 border-2 border-brand-500/20 flex items-center justify-center text-brand-500 shadow-lg">
                        <i class="fa-solid fa-yin-yang text-4xl"></i>
                    </div>
                <?php endif; ?>
                
                <span class="absolute -bottom-1 -right-1 w-7 h-7 rounded-full border border-dark-card flex items-center justify-center text-xs text-white <?= $atlet['jenis_kelamin'] === 'Laki-laki' ? 'bg-sky-500' : 'bg-pink-500' ?>">
                    <i class="fa-solid <?= $atlet['jenis_kelamin'] === 'Laki-laki' ? 'fa-mars' : 'fa-venus' ?>"></i>
                </span>
            </div>

            <h3 class="text-lg font-extrabold text-white mb-1"><?= htmlspecialchars($atlet['nama_atlet']) ?></h3>
            
            <div class="mb-4 flex flex-wrap gap-1 justify-center">
                <?php 
                $cabangNames = explode(', ', $atlet['nama_cabang_all'] ?? '');
                foreach ($cabangNames as $cname):
                    if (empty($cname)) continue;
                ?>
                <span class="inline-flex text-xs font-bold px-3 py-1 rounded-full bg-brand-500/10 text-brand-500 border border-brand-500/20">
                    <?= htmlspecialchars($cname) ?>
                </span>
                <?php endforeach; ?>
            </div>

            <!-- Profile Details List -->
            <div class="w-full text-left space-y-3.5 border-t border-dark-border/60 pt-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-dark-muted font-medium">Tempat Lahir</span>
                    <span class="text-white font-semibold"><?= htmlspecialchars($atlet['tempat_lahir']) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-dark-muted font-medium">Tanggal Lahir</span>
                    <span class="text-white font-semibold"><?= formatTanggalIndo($atlet['tanggal_lahir']) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-dark-muted font-medium">Umur</span>
                    <span class="text-white font-semibold"><?= $age ?> Tahun</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-dark-muted font-medium">Status</span>
                    <span class="font-bold <?= $atlet['status'] === 'Aktif' ? 'text-emerald-400' : 'text-rose-400' ?>"><?= $atlet['status'] ?></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-dark-muted font-medium">Tingkat Sabuk</span>
                    <?php 
                    $stmtSabukColor = $db->prepare("SELECT warna_hex FROM tingkatan_sabuk WHERE nama_sabuk = ?");
                    $stmtSabukColor->execute([$atlet['sabuk']]);
                    $warnaHex = $stmtSabukColor->fetchColumn();
                    if (!$warnaHex) {
                        $warnaHex = '#cbd5e1'; // default slate color
                    }
                    ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold" style="background-color: <?= $warnaHex ?>1a !important; color: <?= $warnaHex ?> !important; border: 1px solid <?= $warnaHex ?>33 !important;">
                        Sabuk <?= htmlspecialchars($atlet['sabuk']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Kontak Orang Tua / Wali -->
        <?php if (!empty($atlet['no_hp_ortu'])): 
            $phones = array_filter(array_map('trim', explode(',', $atlet['no_hp_ortu'])));
        ?>
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
            <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-phone text-brand-500"></i>
                <span>Kontak Orang Tua / Wali</span>
            </h3>
            <div class="space-y-2.5">
                <?php foreach ($phones as $phone): 
                    $waNumber = preg_replace('/[^0-9]/', '', $phone);
                    if (substr($waNumber, 0, 1) === '0') {
                        $waNumber = '62' . substr($waNumber, 1);
                    }
                ?>
                <div class="flex items-center justify-between p-3 rounded-xl border border-dark-border/70 bg-dark-base/40">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-mobile-screen"></i>
                        </div>
                        <span class="text-sm text-white font-semibold"><?= htmlspecialchars($phone) ?></span>
                    </div>
                    <a href="https://wa.me/<?= $waNumber ?>" target="_blank" class="w-8 h-8 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-all" title="Chat WhatsApp">
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Brankas Dokumen Digital (Preview & Download) -->
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl space-y-4">
            <h3 class="text-base font-bold text-white mb-2 flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-vault text-brand-500"></i>
                <span>Brankas Berkas digital</span>
            </h3>

            <?php
            $files_list = [
                ['label' => 'Pas Foto Atlet', 'key' => 'foto', 'icon' => 'fa-image', 'color' => 'text-amber-400 bg-amber-500/10 border-amber-500/20'],
                ['label' => 'Kartu Keluarga (KK)', 'key' => 'file_kk', 'icon' => 'fa-id-card', 'color' => 'text-indigo-400 bg-indigo-500/10 border-indigo-500/20'],
                ['label' => 'Kartu Identitas Anak (KIA)', 'key' => 'file_kia', 'icon' => 'fa-id-badge', 'color' => 'text-sky-400 bg-sky-500/10 border-sky-500/20'],
                ['label' => 'Akta Kelahiran', 'key' => 'file_akte', 'icon' => 'fa-file-invoice', 'color' => 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20']
            ];
            
            foreach ($files_list as $file):
                $fileName = $atlet[$file['key']];
                $exists = (!empty($fileName) && file_exists(__DIR__ . '/assets/img/' . $fileName));
            ?>
                <div class="flex items-center justify-between p-3.5 rounded-xl border border-dark-border/70 bg-dark-base/40">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center text-sm border <?= $file['color'] ?>">
                            <i class="fa-solid <?= $file['icon'] ?>"></i>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-white"><?= $file['label'] ?></h4>
                            <p class="text-[10px] <?= $exists ? 'text-emerald-400' : 'text-rose-400' ?>">
                                <i class="fa-solid <?= $exists ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                                <?= $exists ? 'Tersedia' : 'Belum diunggah' ?>
                            </p>
                        </div>
                    </div>
                    <div>
                        <?php if ($exists): 
                            $ext = pathinfo($fileName, PATHINFO_EXTENSION);
                            $isPdf = strtolower($ext) === 'pdf';
                        ?>
                            <div class="flex items-center gap-2">
                                <a href="assets/img/<?= $fileName ?>" target="_blank" class="w-8 h-8 rounded-lg bg-dark-border hover:bg-dark-border/80 border border-dark-border text-white flex items-center justify-center transition-all" title="Buka / Preview">
                                    <i class="fa-solid <?= $isPdf ? 'fa-file-pdf text-rose-400' : 'fa-image text-emerald-400' ?> text-xs"></i>
                                </a>
                                <a href="assets/img/<?= $fileName ?>" download class="w-8 h-8 rounded-lg bg-brand-500/10 border border-brand-500/20 text-brand-400 hover:bg-brand-500 hover:text-white flex items-center justify-center transition-all" title="Unduh File">
                                    <i class="fa-solid fa-download text-xs"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right Column: Tournament History -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Tournament Record Panel -->
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-dark-border pb-4 mb-6">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-medal text-amber-500 animate-pulse"></i>
                    <span>Riwayat Kejuaraan & Pertandingan</span>
                </h3>
                <div class="flex items-center gap-3">
                    <form action="atlet_riwayat.php" method="GET" class="flex items-center gap-2">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <select name="filter_kejuaraan" onchange="this.form.submit()" class="bg-dark-base border border-dark-border rounded-lg px-2.5 py-1.5 text-[11px] text-white focus:outline-none focus:border-brand-500 transition-all font-semibold">
                            <option value="">Semua Kejuaraan</option>
                            <?php foreach ($uniqueTournaments as $ut): ?>
                                <option value="<?= htmlspecialchars($ut['nama_pertandingan']) ?>" <?= $filterKejuaraan === $ut['nama_pertandingan'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ut['nama_pertandingan']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <button onclick="document.getElementById('form-match-container').classList.toggle('hidden')" class="bg-gradient-to-r from-brand-600 to-brand-500 hover:from-brand-500 hover:to-brand-600 text-white font-bold text-xs px-3.5 py-2 rounded-lg transition-all flex items-center gap-1 active:scale-[0.98]">
                        <i class="fa-solid fa-plus text-[10px]"></i>
                        <span>Tambah Prestasi</span>
                    </button>
                </div>
            </div>

            <!-- Form Add Match Record (Hidden by default) -->
            <div id="form-match-container" class="hidden mb-8 p-5 bg-dark-base/50 border border-dark-border/80 rounded-xl animate-fade-in">
                <form action="atlet_riwayat.php?id=<?= $id ?>
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_match">
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Nama Kejuaraan / Turnamen *</label>
                            <input type="text" name="nama_pertandingan" placeholder="Contoh: Piala Walikota Jakarta Timur 2026" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65" required>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Mewakili Kontingen (Sekolah/Klub) *</label>
                            <input type="text" name="kontingen" value="<?= htmlspecialchars($atlet['nama_cabang_all'] ?? '') ?>" placeholder="Contoh: SDN Kebon Baru 11" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65" required>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Tanggal Pelaksanaan *</label>
                            <input type="date" name="tanggal" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Kategori *</label>
                            <select id="match_kategori" name="kategori" onchange="updateMatchKelasOptions()" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                                <option value="Tanding">Tanding</option>
                                <option value="Seni">Seni</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Kelas / Laga *</label>
                            <select id="match_kelas" name="kelas" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all font-semibold" required>
                                <!-- Will be populated by JS -->
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Prestasi / Juara *</label>
                            <select name="prestasi" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all" required>
                                <option value="Juara 1">Juara 1 (Emas)</option>
                                <option value="Juara 2">Juara 2 (Perak)</option>
                                <option value="Juara 3">Juara 3 (Perunggu)</option>
                                <option value="Gugur Penyisihan">Gugur Penyisihan</option>
                                <option value="Gugur Perempat Final">Gugur Perempat Final</option>
                                <option value="Gugur Semifinal">Gugur Semifinal</option>
                                <option value="Peserta (Gugur)">Peserta (Gugur)</option>
                                <option value="Partisipasi">Partisipasi (Lainnya)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Biaya Pendaftaran (Rp)</label>
                            <input type="number" step="any" name="biaya_pendaftaran" value="0" placeholder="Contoh: 150000" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Nominal Dibayar (Rp)</label>
                            <input type="number" step="any" name="nominal_dibayar" value="0" placeholder="Contoh: 50000" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Ditanggung Oleh *</label>
                            <select name="tipe_pembayaran" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                                <option value="Atlet Mandiri">Atlet Mandiri (Masuk Kas)</option>
                                <option value="Kas Klub">Kas Klub (Keluar Kas)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Status Pembayaran Atlet *</label>
                            <select name="status_pembayaran" class="w-full bg-dark-base border border-dark-border rounded-lg px-3 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all">
                                <option value="Belum Bayar">Belum Bayar</option>
                                <option value="Dicicil">Dicicil</option>
                                <option value="Lunas">Lunas</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-dark-muted uppercase tracking-wider mb-2">Catatan Tambahan (Keterangan)</label>
                        <textarea name="keterangan" rows="2" placeholder="Detail pertandingan, lawan di final, skor, dll..." class="w-full bg-dark-base border border-dark-border rounded-lg p-3 text-xs text-white focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-dark-muted/65"></textarea>
                    </div>

                    <div class="flex items-center gap-2 py-1">
                        <input type="checkbox" name="pesilat_terbaik" id="pesilat_terbaik" value="1" class="w-4 h-4 rounded border-dark-border bg-dark-base text-brand-500 focus:ring-brand-500 focus:ring-opacity-25 focus:ring-2 focus:outline-none cursor-pointer">
                        <label for="pesilat_terbaik" class="text-xs font-bold text-white cursor-pointer flex items-center gap-1.5">
                            <i class="fa-solid fa-star text-amber-400"></i> Terpilih sebagai Pesilat Terbaik?
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-dark-border/40">
                        <button type="button" onclick="document.getElementById('form-match-container').classList.add('hidden')" class="bg-dark-border text-white text-xs font-semibold px-4 py-2 rounded-lg hover:bg-dark-border/80 transition-all">
                            Batal
                        </button>
                        <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold px-4 py-2 rounded-lg transition-all shadow-md shadow-brand-500/10">
                            Simpan Pertandingan
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tournament History Timeline List -->
            <div class="relative pl-6 border-l border-dark-border space-y-8">
                <?php if (empty($matches)): ?>
                    <div class="py-6 text-center text-sm text-dark-muted">
                        <i class="fa-solid fa-trophy text-3xl text-dark-border mb-3"></i>
                        <p>Belum ada riwayat kejuaraan yang tercatat untuk atlet ini.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($matches as $match): 
                        // Style medal colors
                        $medalBadge = 'bg-slate-500/10 text-slate-400 border-slate-500/20';
                        $medalIcon = 'fa-medal';
                        if ($match['prestasi'] === 'Juara 1') {
                            $medalBadge = 'bg-amber-500/10 text-amber-400 border-amber-500/20';
                            $medalIcon = 'fa-trophy';
                        } elseif ($match['prestasi'] === 'Juara 2') {
                            $medalBadge = 'bg-zinc-300/10 text-zinc-300 border-zinc-300/25';
                            $medalIcon = 'fa-medal text-zinc-300';
                        } elseif ($match['prestasi'] === 'Juara 3') {
                            $medalBadge = 'bg-amber-700/10 text-amber-600 border-amber-700/25';
                            $medalIcon = 'fa-medal text-amber-700';
                        } elseif (strpos($match['prestasi'], 'Gugur') !== false || strpos($match['prestasi'], 'Peserta') !== false) {
                            $medalBadge = 'bg-rose-500/10 text-rose-400 border-rose-500/20';
                            $medalIcon = 'fa-circle-xmark';
                        }
                    ?>
                        <div class="relative group">
                            <!-- Bullet node -->
                            <?php
                            $bulletBg = 'bg-brand-500';
                            if ($match['prestasi'] === 'Juara 1') {
                                $bulletBg = 'bg-amber-500';
                            } elseif ($match['prestasi'] === 'Juara 2') {
                                $bulletBg = 'bg-zinc-400';
                            } elseif ($match['prestasi'] === 'Juara 3') {
                                $bulletBg = 'bg-amber-700';
                            } elseif (strpos($match['prestasi'], 'Gugur') !== false || strpos($match['prestasi'], 'Peserta') !== false) {
                                $bulletBg = 'bg-rose-500';
                            }
                            ?>
                            <span class="absolute -left-[31px] top-1.5 w-4 h-4 rounded-full border border-dark-card flex items-center justify-center text-[7px] text-white z-10 <?= $bulletBg ?>">
                                <i class="fa-solid fa-circle"></i>
                            </span>

                            <div class="flex flex-col md:flex-row md:items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?= $medalBadge ?>">
                                            <i class="fa-solid <?= $medalIcon ?>"></i>
                                            <?= $match['prestasi'] ?>
                                        </span>
                                        <?php if (isset($match['pesilat_terbaik']) && $match['pesilat_terbaik'] == 1): ?>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-gradient-to-r from-amber-500 to-yellow-400 text-slate-900 border border-amber-300 shadow-sm">
                                                <i class="fa-solid fa-crown text-[8px]"></i> Pesilat Terbaik
                                            </span>
                                        <?php endif; ?>
                                        <span class="text-[11px] text-dark-muted font-medium"><?= formatTanggalIndo($match['tanggal']) ?></span>
                                    </div>
                                    <h4 class="text-sm font-bold text-white group-hover:text-brand-500 transition-colors">
                                        <?= htmlspecialchars($match['nama_pertandingan']) ?>
                                    </h4>
                                    
                                    <div class="flex flex-wrap gap-x-4 gap-y-1.5 mt-2 text-xs text-dark-muted font-medium">
                                        <span>Kategori: <b class="text-white"><?= htmlspecialchars($match['kategori']) ?></b></span>
                                        <span>Kelas: <b class="text-white"><?= htmlspecialchars($match['kelas']) ?></b></span>
                                        <?php if (!empty($match['kontingen'])): ?>
                                            <span>Mewakili: <b class="text-brand-400"><?= htmlspecialchars($match['kontingen']) ?></b></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!empty($match['keterangan'])): ?>
                                        <p class="text-xs text-dark-muted mt-2.5 p-3 rounded-lg border border-dark-border bg-dark-base/30 italic">
                                            "<?= htmlspecialchars($match['keterangan']) ?>"
                                        </p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="shrink-0 flex items-center gap-2 opacity-80 hover:opacity-100 transition-opacity">
                                    <a href="#" onclick="return showCustomConfirm('Apakah Anda yakin ingin menghapus riwayat pertandingan ini?', 'atlet_riwayat.php?id=<?= $id ?>&delete_match=<?= $match['id'] ?>')" class="w-8 h-8 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white flex items-center justify-center transition-all" title="Hapus Riwayat">
                                        <i class="fa-solid fa-trash text-xs"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function updateMatchKelasOptions() {
    const katSelect = document.getElementById('match_kategori');
    const kelasSelect = document.getElementById('match_kelas');
    if (!katSelect || !kelasSelect) return;
    
    const kategori = katSelect.value;
    kelasSelect.innerHTML = '';
    
    let options = [];
    if (kategori === 'Tanding') {
        options = [
            'Kelas Mini',
            'Kelas A', 'Kelas B', 'Kelas C', 'Kelas D', 'Kelas E', 
            'Kelas F', 'Kelas G', 'Kelas H', 'Kelas I', 'Kelas J', 
            'Kelas K', 'Kelas L', 'Kelas M', 'Kelas N', 'Kelas O', 
            'Kelas P', 'Kelas Q', 'Kelas R', 'Kelas S', 'Open'
        ];
    } else if (kategori === 'Seni') {
        options = ['Tunggal', 'Ganda', 'Regu'];
    }
    
    options.forEach(optVal => {
        const opt = document.createElement('option');
        opt.value = optVal;
        opt.textContent = optVal;
        kelasSelect.appendChild(opt);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    updateMatchKelasOptions();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
