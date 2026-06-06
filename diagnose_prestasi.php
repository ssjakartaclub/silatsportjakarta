<?php
// SSJ Live Database Diagnostics Script
require_once __DIR__ . '/config/database.php';

header('Content-Type: text/plain; charset=UTF-8');
echo "=== SILAT SPORT JAKARTA DATABASE DIAGNOSTICS ===\n\n";

try {
    $db = getDB();
    echo "[OK] Koneksi database berhasil.\n\n";
} catch (Exception $e) {
    echo "[ERROR] Koneksi database gagal: " . $e->getMessage() . "\n";
    exit;
}

$tables = ['atlet', 'cabang', 'atlet_cabang', 'pertandingan', 'tingkatan_sabuk'];

foreach ($tables as $table) {
    try {
        $count = $db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        echo "[OK] Tabel `$table` ditemukan. Jumlah baris: $count\n";
    } catch (PDOException $e) {
        echo "[ERROR] Tabel `$table` TIDAK DITEMUKAN atau bermasalah: " . $e->getMessage() . "\n";
    }
}

echo "\n=== MENCOBA QUERY PRESTASI ===\n";
try {
    $sql = "SELECT p.*, a.nama_atlet, a.id AS id_atlet 
            FROM pertandingan p 
            JOIN atlet a ON p.id_atlet = a.id 
            WHERE p.prestasi IN ('Juara 1', 'Juara 2', 'Juara 3')";
    $res = $db->query($sql)->fetchAll();
    echo "Jumlah data prestasi (tanpa filter cabang): " . count($res) . "\n";
} catch (PDOException $e) {
    echo "[ERROR] Query prestasi dasar gagal: " . $e->getMessage() . "\n";
}

try {
    $sql_filter = "SELECT p.*, a.nama_atlet 
                   FROM pertandingan p 
                   JOIN atlet a ON p.id_atlet = a.id 
                   WHERE p.prestasi IN ('Juara 1', 'Juara 2', 'Juara 3')
                     AND EXISTS (SELECT 1 FROM atlet_cabang ac JOIN cabang c ON ac.id_cabang = c.id WHERE ac.id_atlet = a.id)";
    $res_filter = $db->query($sql_filter)->fetchAll();
    echo "Jumlah data prestasi (dengan filter cabang): " . count($res_filter) . "\n";
} catch (PDOException $e) {
    echo "[ERROR] Query prestasi dengan filter cabang gagal: " . $e->getMessage() . "\n";
}

echo "\n=== REKOMENDASI TINDAKAN ===\n";
echo "1. Jika tabel 'atlet_cabang' atau 'tingkatan_sabuk' tidak ditemukan / kosong, silakan buka URL berikut di browser Anda:\n";
echo "   https://silatsportjakarta.site.je/setup.php\n";
echo "   Ini akan membuat tabel yang kurang dan memigrasikan data atlet secara otomatis.\n";
echo "2. Setelah selesai mendiagnosa, silakan hapus file ini demi keamanan.\n";
?>
