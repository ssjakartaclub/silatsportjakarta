<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

try {
    // 1. Fix missing atlet_cabang mappings
    // Find all athletes that have an id_cabang but are missing from atlet_cabang
    $stmt = $db->query("SELECT id, id_cabang FROM atlet WHERE id NOT IN (SELECT id_atlet FROM atlet_cabang) AND id_cabang IS NOT NULL");
    $missing = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $insertedMappings = 0;
    foreach ($missing as $m) {
        $ins = $db->prepare("INSERT INTO atlet_cabang (id_atlet, id_cabang) VALUES (?, ?)");
        $ins->execute([$m['id'], $m['id_cabang']]);
        $insertedMappings++;
    }

    // 2. Set newly inserted athletes to Usia Dini
    // Assuming we want to fix all recent ones in SDN Kebon Baru 09
    $upd = $db->query("UPDATE atlet SET kategori_usia = 'Usia Dini' WHERE id_cabang = (SELECT id FROM cabang WHERE nama_cabang = 'SDN Kebon Baru 09' LIMIT 1) AND kategori_usia = 'Pra-Remaja'");
    $updatedUsia = $upd->rowCount();

    echo "<h1>Sukses Memperbaiki Data</h1>";
    echo "<p>Total Keterangan Cabang (Badge) Diperbaiki: $insertedMappings</p>";
    echo "<p>Total Kategori Usia Diupdate Jadi Usia Dini: $updatedUsia</p>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
