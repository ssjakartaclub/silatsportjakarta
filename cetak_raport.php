<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config/database.php';
$db = getDB();

// Allow: logged-in atlet (parent) viewing their own child's report, or staff
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$role = $_SESSION['role'] ?? '';

$stmtR = $db->prepare("SELECT r.*, a.nama_atlet, a.jenis_kelamin, a.tanggal_lahir, a.sabuk, a.foto,
    c.nama_cabang AS cabang_latihan
    FROM raport_atlet r 
    JOIN atlet a ON r.id_atlet = a.id 
    LEFT JOIN cabang c ON r.id_cabang = c.id
    WHERE r.id = ?");
$stmtR->execute([$id]);
$rap = $stmtR->fetch();

if (!$rap) { echo "Raport tidak ditemukan."; exit; }

// If parent, only allow their own child's raport and only published
if ($role === 'atlet') {
    $atletIdSesi = $_SESSION['atlet_id'] ?? 0;
    if ($rap['id_atlet'] != $atletIdSesi || $rap['status'] !== 'Diterbitkan') {
        echo "Akses ditolak."; exit;
    }
}

$avg = round(($rap['nilai_kehadiran']+$rap['nilai_teknik']+$rap['nilai_fisik']+$rap['nilai_mental']+$rap['nilai_disiplin'])/5);
$predikat = 'Perlu Peningkatan';
if ($avg >= 85) $predikat = 'Sangat Baik';
elseif ($avg >= 70) $predikat = 'Baik';
elseif ($avg >= 55) $predikat = 'Cukup';

$umur = '-';
if (!empty($rap['tanggal_lahir']) && $rap['tanggal_lahir'] !== '0000-00-00') {
    try {
        $umur = (new DateTime($rap['tanggal_lahir']))->diff(new DateTime())->y . ' Tahun';
    } catch (Exception $e) {}
}
$logoPath = __DIR__ . '/logo_ssj.png';
$logoBase64 = file_exists($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Raport <?= htmlspecialchars($rap['nama_atlet']) ?> — <?= htmlspecialchars($rap['periode_label']) ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&display=swap');
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; font-size: 11px; }
        .page { max-width: 720px; margin: 0 auto; background: #fff; min-height: 100vh; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .page { max-width: 100%; box-shadow: none; }
        }

        /* Header */
        .header { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; padding: 28px 32px; display: flex; align-items: center; gap: 20px; }
        .header img { width: 64px; height: 64px; object-fit: contain; }
        .header-logo-placeholder { width: 64px; height: 64px; border-radius: 12px; background: #ea580c22; border: 2px solid #ea580c44; display: flex; align-items: center; justify-content: center; font-size: 28px; }
        .header-info h1 { font-size: 18px; font-weight: 900; letter-spacing: -0.5px; }
        .header-info p { font-size: 10px; color: #94a3b8; margin-top: 2px; }
        .badge-raport { margin-top: 8px; display: inline-block; background: #ea580c22; color: #ea580c; border: 1px solid #ea580c44; padding: 3px 10px; border-radius: 99px; font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }

        /* Profile strip */
        .profile { background: #f1f5f9; border-bottom: 2px solid #e2e8f0; padding: 16px 32px; display: flex; align-items: center; gap: 16px; }
        .profile-photo { width: 52px; height: 52px; border-radius: 10px; object-fit: cover; border: 2px solid #e2e8f0; }
        .profile-photo-ph { width: 52px; height: 52px; border-radius: 10px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #94a3b8; }
        .profile-name { font-size: 15px; font-weight: 900; }
        .profile-meta { font-size: 10px; color: #64748b; margin-top: 3px; }
        .profile-meta span { margin-right: 12px; }

        /* Predikat */
        .predikat-box { margin: 24px 32px 0; display: flex; align-items: center; gap: 12px; background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 14px; padding: 16px 20px; }
        .avg-circle { width: 64px; height: 64px; border-radius: 50%; display: flex; flex-direction: column; align-items: center; justify-content: center; flex-shrink: 0; font-weight: 900; }
        .avg-circle span:first-child { font-size: 22px; line-height: 1; }
        .avg-circle span:last-child { font-size: 8px; font-weight: 600; }
        .predikat-label { font-size: 18px; font-weight: 900; }
        .predikat-sub { font-size: 10px; color: #64748b; margin-top: 2px; }

        /* Scores grid */
        .section { padding: 20px 32px; }
        .section-title { font-size: 10px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 1.2px; margin-bottom: 12px; }
        .scores-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
        .score-card { text-align: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 8px; }
        .score-label { font-size: 9px; color: #64748b; font-weight: 600; margin-bottom: 6px; }
        .score-val { font-size: 20px; font-weight: 900; line-height: 1; }
        .score-bar { height: 4px; border-radius: 99px; background: #e2e8f0; margin-top: 6px; overflow: hidden; }
        .score-bar-fill { height: 100%; border-radius: 99px; }

        /* Stats row */
        .stats-row { display: grid; grid-template-columns: repeat(4,1fr); gap: 10px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; text-align: center; }
        .stat-val { font-size: 18px; font-weight: 900; }
        .stat-lbl { font-size: 9px; color: #64748b; font-weight: 600; margin-top: 2px; }

        /* Belt */
        .belt-row { display: flex; align-items: center; gap: 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 16px; }
        .belt-chip { padding: 3px 12px; border-radius: 99px; font-size: 10px; font-weight: 700; border: 1px solid; }

        /* Notes */
        .note-box { background: #f8fafc; border-left: 3px solid #ea580c; border-radius: 0 10px 10px 0; padding: 12px 14px; font-size: 11px; color: #334155; line-height: 1.6; white-space: pre-line; }

        /* Footer */
        .sig-row { display: flex; justify-content: space-between; padding: 20px 60px; }
        .sig-box { text-align: center; width: 200px; }
        .sig-line { border-top: 1.5px solid #1e293b; margin-top: 48px; padding-top: 6px; font-size: 10px; font-weight: 700; }
        .page-footer { background: #0f172a; color: #64748b; text-align: center; font-size: 9px; padding: 10px; margin-top: 24px; }

        hr.divider { border: none; border-top: 1.5px solid #f1f5f9; margin: 0 32px; }

        /* Print button */
        .print-btn { position: fixed; bottom: 24px; right: 24px; background: #ea580c; color: #fff; border: none; padding: 12px 20px; border-radius: 12px; font-size: 13px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 20px #ea580c55; }
    </style>
</head>
<body>
<div class="page">
    <!-- Header -->
    <div class="header">
        <?php if ($logoBase64): ?>
            <img src="<?= $logoBase64 ?>" alt="Logo SSJ">
        <?php else: ?>
            <div class="header-logo-placeholder">🥋</div>
        <?php endif; ?>
        <div class="header-info">
            <h1>Silat Sport Jakarta</h1>
            <p>Gg. H. Toha, Tugu, Kec. Cimanggis, Kota Depok, Jawa Barat 16451</p>
            <p>ssjakarta.club@gmail.com</p>
            <span class="badge-raport">📋 Raport Perkembangan Atlet</span>
        </div>
        <div style="margin-left:auto;text-align:right;font-size:10px;color:#94a3b8">
            <p style="font-weight:700;color:#fff;font-size:13px"><?= htmlspecialchars($rap['periode_label']) ?></p>
            <p><?= date('d M Y', strtotime($rap['periode_dari'])) ?> – <?= date('d M Y', strtotime($rap['periode_sampai'])) ?></p>
        </div>
    </div>

    <!-- Profile -->
    <div class="profile">
        <?php if (!empty($rap['foto']) && file_exists(__DIR__.'/assets/img/'.$rap['foto'])): ?>
            <img src="assets/img/<?= htmlspecialchars($rap['foto']) ?>" class="profile-photo" alt="">
        <?php else: ?>
            <div class="profile-photo-ph">👤</div>
        <?php endif; ?>
        <div>
            <div class="profile-name"><?= htmlspecialchars($rap['nama_atlet']) ?></div>
            <div class="profile-meta">
                <span>🏫 <?= htmlspecialchars($rap['cabang_latihan'] ?? '-') ?></span>
                <span>🎂 <?= $umur ?></span>
                <span>⚧ <?= htmlspecialchars($rap['jenis_kelamin']) ?></span>
            </div>
        </div>
    </div>

    <!-- Predikat -->
    <?php
    $avgColor = $avg >= 85 ? '#10b981' : ($avg >= 70 ? '#ea580c' : ($avg >= 55 ? '#f59e0b' : '#ef4444'));
    ?>
    <div class="predikat-box" style="border-color:<?= $avgColor ?>33;background:<?= $avgColor ?>08">
        <div class="avg-circle" style="background:<?= $avgColor ?>15;color:<?= $avgColor ?>;border:2px solid <?= $avgColor ?>33">
            <span><?= $avg ?></span>
            <span>/100</span>
        </div>
        <div>
            <div class="predikat-label" style="color:<?= $avgColor ?>"><?= $predikat ?></div>
            <div class="predikat-sub">Nilai Rata-rata Seluruh Aspek Penilaian</div>
        </div>
    </div>

    <!-- Scores -->
    <div class="section">
        <div class="section-title">Penilaian Per Aspek</div>
        <div class="scores-grid">
        <?php
        $aspek = [['Kehadiran',$rap['nilai_kehadiran']],['Teknik',$rap['nilai_teknik']],['Fisik',$rap['nilai_fisik']],['Mental',$rap['nilai_mental']],['Disiplin',$rap['nilai_disiplin']]];
        foreach ($aspek as [$lbl,$val]):
            $c = $val >= 85 ? '#10b981' : ($val >= 70 ? '#ea580c' : ($val >= 55 ? '#f59e0b' : '#ef4444'));
        ?>
            <div class="score-card">
                <div class="score-label"><?= $lbl ?></div>
                <div class="score-val" style="color:<?= $c ?>"><?= $val ?></div>
                <div class="score-bar"><div class="score-bar-fill" style="width:<?= $val ?>%;background:<?= $c ?>"></div></div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>

    <hr class="divider">

    <!-- Stats -->
    <div class="section">
        <div class="section-title">Statistik Periode</div>
        <div class="stats-row">
            <div class="stat-box"><div class="stat-val" style="color:#ea580c"><?= $rap['total_kehadiran'] ?></div><div class="stat-lbl">Total Hadir</div></div>
            <div class="stat-box"><div class="stat-val" style="color:#ef4444"><?= $rap['total_absen'] ?></div><div class="stat-lbl">Total Absen</div></div>
            <div class="stat-box"><div class="stat-val" style="color:#f59e0b"><?= $rap['jumlah_kejuaraan'] ?></div><div class="stat-lbl">Kejuaraan Diikuti</div></div>
            <div class="stat-box"><div class="stat-val" style="color:#10b981;font-size:11px"><?= $rap['prestasi_terbaik'] ? htmlspecialchars($rap['prestasi_terbaik']) : '-' ?></div><div class="stat-lbl">Prestasi Terbaik</div></div>
        </div>
    </div>

    <hr class="divider">

    <!-- Belt progression -->
    <?php if (!empty($rap['tingkat_sabuk_awal']) || !empty($rap['tingkat_sabuk_akhir'])): ?>
    <div class="section">
        <div class="section-title">Perkembangan Tingkatan Sabuk</div>
        <div class="belt-row">
            <span style="color:#64748b;font-weight:600">Awal:</span>
            <span class="belt-chip" style="background:#e2e8f022;color:#64748b;border-color:#e2e8f0"><?= htmlspecialchars($rap['tingkat_sabuk_awal'] ?: '-') ?></span>
            <?php if ($rap['tingkat_sabuk_awal'] !== $rap['tingkat_sabuk_akhir']): ?>
                <span style="color:#ea580c;font-weight:700;font-size:14px">→</span>
                <span class="belt-chip" style="background:#ea580c15;color:#ea580c;border-color:#ea580c44"><?= htmlspecialchars($rap['tingkat_sabuk_akhir'] ?: '-') ?></span>
                <span style="color:#10b981;font-weight:700;font-size:10px">🥋 Naik Sabuk!</span>
            <?php else: ?>
                <span style="color:#64748b;font-size:10px">(Belum naik sabuk pada periode ini)</span>
            <?php endif; ?>
        </div>
    </div>
    <hr class="divider">
    <?php endif; ?>

    <!-- Catatan Pelatih -->
    <?php if (!empty($rap['catatan_pelatih'])): ?>
    <div class="section">
        <div class="section-title">Catatan Pelatih</div>
        <div class="note-box"><?= htmlspecialchars($rap['catatan_pelatih']) ?></div>
    </div>
    <?php endif; ?>

    <!-- Rekomendasi -->
    <?php if (!empty($rap['rekomendasi'])): ?>
    <div class="section">
        <div class="section-title">Rekomendasi Pengembangan</div>
        <div class="note-box" style="border-color:#6366f1"><?= htmlspecialchars($rap['rekomendasi']) ?></div>
    </div>
    <?php endif; ?>

    <hr class="divider">

    <!-- Signature -->
    <div class="sig-row">
        <div class="sig-box">
            <div style="font-size:10px;color:#64748b">Orang Tua / Wali</div>
            <div class="sig-line">( __________________ )</div>
        </div>
        <div class="sig-box">
            <div style="font-size:10px;color:#64748b">Jakarta, <?= date('d F Y') ?></div>
            <div style="font-size:10px;color:#64748b;margin-top:4px">Kepala Pelatih SSJ</div>
            <div class="sig-line">Muhammad Abdul Ghafur, S. Kom., Gr.</div>
        </div>
    </div>

    <div class="page-footer">
        Silat Sport Jakarta — ssjakarta.club@gmail.com | Dokumen ini dicetak secara resmi melalui sistem manajemen SSJ
    </div>
</div>

<button class="print-btn no-print" onclick="window.print()">🖨 Cetak Raport</button>
</body>
</html>
