<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

header('Content-Type: application/json');

if ($currentRole === 'atlet') {
    echo json_encode(['error' => 'Akses ditolak.']);
    exit;
}

$id_atlet = (int)($_GET['id_atlet'] ?? 0);
$periode_dari = $_GET['periode_dari'] ?? '';
$periode_sampai = $_GET['periode_sampai'] ?? '';
$id_cabang = (int)($_GET['id_cabang'] ?? 0);

if (empty($id_atlet) || empty($periode_dari) || empty($periode_sampai)) {
    echo json_encode(['error' => 'Parameter tidak lengkap.']);
    exit;
}

try {
    // 1. Fetch attendance counts (filtered by id_cabang if provided)
    $sqlAtt = "
        SELECT 
            SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
            SUM(CASE WHEN status_kehadiran = 'Alpa' THEN 1 ELSE 0 END) as total_alpa,
            SUM(CASE WHEN status_kehadiran IN ('Izin', 'Sakit') THEN 1 ELSE 0 END) as total_izin
        FROM absen_siswa 
        WHERE id_atlet = ? AND tanggal BETWEEN ? AND ?";
    $paramsAtt = [$id_atlet, $periode_dari, $periode_sampai];
    if ($id_cabang > 0) {
        $sqlAtt .= " AND id_cabang = ?";
        $paramsAtt[] = $id_cabang;
    }
    $stmtAtt = $db->prepare($sqlAtt);
    $stmtAtt->execute($paramsAtt);
    $att = $stmtAtt->fetch(PDO::FETCH_ASSOC);

    $total_hadir = (int)($att['total_hadir'] ?? 0);
    $total_alpa = (int)($att['total_alpa'] ?? 0);
    $total_izin = (int)($att['total_izin'] ?? 0);
    $total_pertemuan = $total_hadir + $total_alpa + $total_izin;

    $nilai_kehadiran = 100;
    if ($total_pertemuan > 0) {
        $nilai_kehadiran = round(($total_hadir / $total_pertemuan) * 100);
    }

    // 2. Fetch match statistics
    $stmtMatch = $db->prepare("
        SELECT COUNT(*) as total_match 
        FROM pertandingan 
        WHERE id_atlet = ? AND tanggal BETWEEN ? AND ?
    ");
    $stmtMatch->execute([$id_atlet, $periode_dari, $periode_sampai]);
    $total_match = (int)$stmtMatch->fetchColumn();

    // 3. Fetch best achievement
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
    $stmtBest->execute([$id_atlet, $periode_dari, $periode_sampai]);
    $prestasi_terbaik = $stmtBest->fetchColumn() ?: '';

    // 4. Fetch list of lesson materials
    if ($id_cabang > 0) {
        $stmtMat = $db->prepare("
            SELECT DISTINCT ml.materi 
            FROM materi_latihan ml
            WHERE ml.tanggal BETWEEN ? AND ?
              AND ml.id_cabang = ?
            ORDER BY ml.tanggal ASC
        ");
        $stmtMat->execute([$periode_dari, $periode_sampai, $id_cabang]);
    } else {
        $stmtMat = $db->prepare("
            SELECT DISTINCT ml.materi 
            FROM materi_latihan ml
            WHERE ml.tanggal BETWEEN ? AND ?
              AND ml.id_cabang IN (
                  SELECT id_cabang FROM atlet_cabang WHERE id_atlet = ?
                  UNION
                  SELECT id_cabang FROM atlet WHERE id = ?
              )
            ORDER BY ml.tanggal ASC
        ");
        $stmtMat->execute([$periode_dari, $periode_sampai, $id_atlet, $id_atlet]);
    }
    $materi_rows = $stmtMat->fetchAll(PDO::FETCH_COLUMN);
    $materi_text = implode("\n", array_map(function($m) {
        return "- " . trim($m);
    }, $materi_rows));

    echo json_encode([
        'success' => true,
        'total_hadir' => $total_hadir,
        'total_alpa' => $total_alpa,
        'total_izin' => $total_izin,
        'nilai_kehadiran' => $nilai_kehadiran,
        'jumlah_kejuaraan' => $total_match,
        'prestasi_terbaik' => $prestasi_terbaik,
        'materi_latihan' => $materi_text
    ]);

} catch (PDOException $e) {
    echo json_encode(['error' => 'Gagal menghitung statistik: ' . $e->getMessage()]);
}
