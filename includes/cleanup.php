<?php
// Script untuk menghapus data absensi yang usianya lebih dari 1 tahun.
// Dipanggil secara lazy (randomized / daily) agar tidak butuh Cron Job.

$cleanup_file = __DIR__ . '/../config/last_cleanup.txt';
$today = date('Y-m-d');

// Cek apakah hari ini sudah pernah dilakukan cleanup
$last_cleanup = file_exists($cleanup_file) ? trim(file_get_contents($cleanup_file)) : '';

if ($last_cleanup !== $today) {
    try {
        // Variabel $db diasumsikan sudah tersedia karena file ini di-include setelah database.php
        
        // 1. Hapus Absen Siswa (Usia > 1 Tahun)
        // Menghapus SEMUA data absensi lama (tunggakan yang lebih dari 1 tahun dianggap hangus/gratis)
        $stmtSiswa = $db->prepare("DELETE FROM absen_siswa WHERE tanggal <= DATE_SUB(NOW(), INTERVAL 1 YEAR)");
        $stmtSiswa->execute();
        
        // 2. Hapus Absen Pelatih (Usia > 1 Tahun)
        $stmtPelatih = $db->prepare("DELETE FROM absen_pelatih WHERE tanggal <= DATE_SUB(NOW(), INTERVAL 1 YEAR)");
        $stmtPelatih->execute();
        
        // Update file marker agar hari ini tidak jalan lagi
        @file_put_contents($cleanup_file, $today);
        
    } catch (Exception $e) {
        // Abaikan error (silent fail) agar tidak mengganggu user experience jika ada masalah db
    }
}
?>
