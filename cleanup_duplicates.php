<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

try {
    // 1. Find names that appear more than once
    $stmt = $db->query("
        SELECT nama_atlet, COUNT(*) as cnt 
        FROM atlet 
        GROUP BY nama_atlet 
        HAVING cnt > 1
    ");
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $deletedCount = 0;
    
    foreach ($duplicates as $d) {
        $nama = $d['nama_atlet'];
        
        // Fetch all records for this name, order by created_at DESC
        // so the newest (the one imported today) is first
        $stmtRecords = $db->prepare("SELECT id, created_at, sabuk, id_cabang FROM atlet WHERE nama_atlet = ? ORDER BY created_at DESC");
        $stmtRecords->execute([$nama]);
        $records = $stmtRecords->fetchAll(PDO::FETCH_ASSOC);
        
        // We only want to keep 1 record (the oldest one, which has all the history)
        // We will delete the other newer ones
        $keepId = null;
        
        // Find the oldest record to keep
        foreach ($records as $r) {
            $keepId = $r['id']; // Since it's ordered DESC, the last one in loop is the oldest
        }
        
        foreach ($records as $r) {
            if ($r['id'] !== $keepId) {
                // Delete from atlet_cabang first
                $delCabang = $db->prepare("DELETE FROM atlet_cabang WHERE id_atlet = ?");
                $delCabang->execute([$r['id']]);
                
                // Delete from atlet
                $delAtlet = $db->prepare("DELETE FROM atlet WHERE id = ?");
                $delAtlet->execute([$r['id']]);
                $deletedCount++;
            }
        }
    }

    echo "<h1>Pembersihan Data Ganda Selesai</h1>";
    if ($deletedCount > 0) {
        echo "<p>Berhasil menghapus <b>$deletedCount</b> data atlet ganda yang baru diimport.</p>";
        echo "<p>Data lama yang sudah ada riwayat sabuk dan cabangnya tetap dipertahankan.</p>";
    } else {
        echo "<p>Tidak ada data ganda yang ditemukan.</p>";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
