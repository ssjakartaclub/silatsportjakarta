<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config/database.php';
$db = getDB();

if (!isset($_SESSION['user_id'])) { 
    header('Location: login.php'); 
    exit; 
}

$role = $_SESSION['role'] ?? '';
if ($role === 'atlet') {
    echo "Akses ditolak. Orang tua/atlet tidak memiliki izin untuk melihat laporan sekolah.";
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$id_cabang = isset($_GET['id_cabang']) ? (int)$_GET['id_cabang'] : 0;
$periode_label = isset($_GET['periode_label']) ? trim($_GET['periode_label']) : '';

// If individual ID is provided, fetch its branch and period label
if ($id > 0) {
    $stmt = $db->prepare("SELECT r.periode_label, r.id_cabang 
                          FROM raport_atlet r 
                          WHERE r.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $id_cabang = (int)$row['id_cabang'];
        $periode_label = $row['periode_label'];
    }
}

if (empty($periode_label)) {
    echo "Periode Laporan tidak ditentukan.";
    exit;
}

// Fetch branch details if selected
$cabangName = "Semua Cabang";
if ($id_cabang > 0) {
    $stmtC = $db->prepare("SELECT nama_cabang FROM cabang WHERE id = ?");
    $stmtC->execute([$id_cabang]);
    $cabangName = $stmtC->fetchColumn() ?: "Semua Cabang";
}

// Fetch all athletes matching branch and period label — Sekolah only
$sql = "SELECT r.*, a.nama_atlet, a.sabuk, a.kelas 
        FROM raport_atlet r 
        JOIN atlet a ON r.id_atlet = a.id
        JOIN cabang c ON r.id_cabang = c.id
        WHERE r.periode_label = ? AND c.tipe = 'Sekolah'";
$params = [$periode_label];

if ($id_cabang > 0) {
    $sql .= " AND r.id_cabang = ?";
    $params[] = $id_cabang;
}

$sql .= " ORDER BY a.nama_atlet ASC";
$stmtReports = $db->prepare($sql);
$stmtReports->execute($params);
$reports = $stmtReports->fetchAll(PDO::FETCH_ASSOC);

$logoPath = __DIR__ . '/logo_ssj.png';
$logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Nilai Sekolah - <?= htmlspecialchars($cabangName) ?> (<?= htmlspecialchars($periode_label) ?>)</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #fff; color: #0f172a; font-size: 11px; line-height: 1.4; padding: 30px; }
        
        .kop-surat { border-bottom: 3px double #0f172a; padding-bottom: 12px; margin-bottom: 20px; text-align: center; display: flex; flex-direction: column; align-items: center; }
        .kop-logo { width: 70px; height: 70px; object-fit: contain; margin-bottom: 8px; }
        .kop-logo-ph { width: 70px; height: 70px; border-radius: 8px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 8px; }
        .kop-text { width: 100%; }
        .kop-text h1 { font-size: 18px; font-weight: 800; text-transform: uppercase; }
        .kop-text p { font-size: 10px; color: #475569; margin-top: 2px; }
        
        .report-title { text-align: center; margin-bottom: 20px; }
        .report-title h2 { font-size: 14px; font-weight: 700; text-transform: uppercase; }
        .report-title p { font-size: 11px; margin-top: 4px; color: #475569; }
 
        .meta-info { margin-bottom: 15px; font-weight: 600; }
 
        .grades-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        .grades-table th, .grades-table td { border: 1px solid #0f172a; padding: 8px 10px; text-align: left; font-size: 10px; }
        .grades-table th { background: #f8fafc; font-weight: 700; text-transform: uppercase; font-size: 9px; text-align: center; }
        .grades-table td.center { text-align: center; }
        .grades-table td.bold { font-weight: 700; }
        
        .desc-text { white-space: pre-line; font-size: 9px; line-height: 1.3; }
 
        .sig-row { display: flex; justify-content: space-between; margin-top: 25px; page-break-inside: avoid; padding: 0 60px; }
        .sig-box { text-align: center; width: 220px; }
        .sig-line { border-top: 1px solid #0f172a; margin-top: 45px; padding-top: 6px; font-weight: 700; }

        .print-btn { position: fixed; bottom: 20px; right: 20px; background: #0f172a; color: #fff; border: none; padding: 10px 20px; border-radius: 30px; font-size: 12px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 15px rgba(0,0,0,0.2); transition: all 0.2s; }
        .print-btn:hover { background: #1e293b; transform: translateY(-2px); }

        @media print {
            .print-btn { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>

    <!-- Letterhead -->
    <div class="kop-surat">
        <?php if ($logoBase64): ?>
            <img class="kop-logo" src="<?= $logoBase64 ?>" alt="Logo SSJ">
        <?php else: ?>
            <div class="kop-logo-ph">🥋</div>
        <?php endif; ?>
        <div class="kop-text">
            <h1>Silat Sport Jakarta (SSJ)</h1>
            <p>Sekretariat: Gg. H. Toha, Tugu, Kec. Cimanggis, Kota Depok, Jawa Barat 16451</p>
            <p>Email: ssjakarta.club@gmail.com | Website: silatsportjakarta.site.je</p>
        </div>
    </div>

    <!-- Title -->
    <div class="report-title">
        <h2>Laporan Nilai Kegiatan Ekstrakurikuler Pencak Silat</h2>
        <p>Periode: <?= htmlspecialchars($periode_label) ?></p>
    </div>

    <div class="meta-info">
        <span>Cabang Latihan: <?= htmlspecialchars($cabangName) ?></span>
    </div>

    <!-- Grades Table -->
    <table class="grades-table">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 25%;">Nama Lengkap</th>
                <th style="width: 10%;">Kelas</th>
                <th style="width: 10%;">Nilai</th>
                <th style="width: 50%;">Deskripsi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($reports)): ?>
                <tr>
                    <td colspan="5" class="center" style="padding: 20px;">Tidak ada data raport untuk periode dan cabang ini.</td>
                </tr>
            <?php else: $no = 1; foreach ($reports as $r): ?>
                <tr>
                    <td class="center"><?= $no++ ?></td>
                    <td class="bold"><?= htmlspecialchars($r['nama_atlet']) ?></td>
                    <td class="center"><?= htmlspecialchars($r['kelas'] ?: '-') ?></td>
                    <td class="center bold" style="font-size: 11px; background: #f8fafc;"><?= htmlspecialchars($r['nilai_keseluruhan'] ?: '-') ?></td>
                    <td>
                        <div class="desc-text"><?= htmlspecialchars($r['deskripsi'] ?: ($r['catatan_pelatih'] ?: '-')) ?></div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <!-- Signature -->
    <div class="sig-row">
        <div class="sig-box">
            <div>Mengetahui,</div>
            <div style="margin-top: 4px;">Kepala Pelatih SSJ</div>
            <div class="sig-line">Muhammad Abdul Ghafur, S. Kom., Gr.</div>
        </div>
        <div class="sig-box">
            <div>Jakarta, <?= date('d F Y') ?></div>
            <div style="margin-top: 4px;">Sekretaris SSJ</div>
            <div class="sig-line">Wicaksono Ikhsan Utomo, S. Kom.</div>
        </div>
    </div>

    <!-- Floating Action Button -->
    <button class="print-btn" onclick="window.print()">🖨 Cetak Laporan</button>

</body>
</html>
