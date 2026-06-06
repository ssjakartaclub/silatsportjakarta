<?php
// Public API — returns athlete profile + full championship history as JSON
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=UTF-8');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID tidak valid']);
    exit;
}

try {
    $db = getDB();

    // Fetch athlete basic info + belt + branches
    $stmtAtlet = $db->prepare("
        SELECT 
            a.id,
            a.nama_atlet,
            a.jenis_kelamin,
            a.tanggal_lahir,
            a.kategori_usia,
            a.sabuk,
            a.foto,
            a.status,
            ts.warna_hex AS sabuk_warna,
            (SELECT GROUP_CONCAT(c.nama_cabang SEPARATOR ', ')
             FROM atlet_cabang ac
             JOIN cabang c ON ac.id_cabang = c.id
             WHERE ac.id_atlet = a.id) AS cabang_latihan
        FROM atlet a
        LEFT JOIN tingkatan_sabuk ts ON ts.nama_sabuk = a.sabuk
        WHERE a.id = ?
    ");
    $stmtAtlet->execute([$id]);
    $atlet = $stmtAtlet->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

if (!$atlet) {
    http_response_code(404);
    echo json_encode(['error' => 'Atlet tidak ditemukan']);
    exit;
}

// Calculate age
$birthDate = new DateTime($atlet['tanggal_lahir']);
$today     = new DateTime();
$atlet['umur'] = (int)$birthDate->diff($today)->y;

// Mask photo path
if (!empty($atlet['foto'])) {
    $filePath = __DIR__ . '/../assets/img/' . $atlet['foto'];
    if (!file_exists($filePath) || filesize($filePath) < 100) {
        $atlet['foto'] = '';
    } else {
        $atlet['foto'] = 'assets/img/' . $atlet['foto'];
    }
}

try {
    // Fetch ALL championship history for this athlete
    $stmtHistory = $db->prepare("
        SELECT
            p.id,
            p.nama_pertandingan,
            p.tanggal,
            p.kategori,
            p.kelas,
            p.prestasi,
            p.keterangan AS catatan,
            p.pesilat_terbaik,
            p.kontingen
        FROM pertandingan p
        WHERE p.id_atlet = ?
        ORDER BY p.tanggal DESC
    ");
    $stmtHistory->execute([$id]);
    $history = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database history error: ' . $e->getMessage()]);
    exit;
}

// Stats
$totalKejuaraan = count($history);
$juara1  = count(array_filter($history, fn($h) => $h['prestasi'] === 'Juara 1'));
$juara2  = count(array_filter($history, fn($h) => $h['prestasi'] === 'Juara 2'));
$juara3  = count(array_filter($history, fn($h) => $h['prestasi'] === 'Juara 3'));

echo json_encode([
    'atlet'   => $atlet,
    'history' => $history,
    'stats'   => [
        'total'  => $totalKejuaraan,
        'juara1' => $juara1,
        'juara2' => $juara2,
        'juara3' => $juara3,
    ]
], JSON_UNESCAPED_UNICODE);
