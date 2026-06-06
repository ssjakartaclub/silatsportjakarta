<?php
// Fix: Set belt to 'Putih' for athletes not found in UKT spreadsheet
require_once __DIR__ . '/config/database.php';

try {
    $db = getDB();
    
    // These are the athlete IDs that were NOT matched in sabuk.xlsx
    $unmatchedIds = [9, 19, 21, 22, 26, 28, 37, 39, 47, 48, 49, 50, 51, 52];
    
    $db->beginTransaction();
    
    $placeholders = implode(',', array_fill(0, count($unmatchedIds), '?'));
    
    // Show current state
    $stmtCheck = $db->prepare("SELECT id, nama_atlet, sabuk FROM atlet WHERE id IN ($placeholders) ORDER BY id");
    $stmtCheck->execute($unmatchedIds);
    $rows = $stmtCheck->fetchAll();
    
    echo "Before update:\n";
    foreach ($rows as $r) {
        echo "  ID {$r['id']}: {$r['nama_atlet']} -> sabuk: " . ($r['sabuk'] ?: 'NULL') . "\n";
    }
    
    // Update all to Putih
    $stmtUpdate = $db->prepare("UPDATE atlet SET sabuk = 'Putih' WHERE id IN ($placeholders)");
    $stmtUpdate->execute($unmatchedIds);
    $count = $stmtUpdate->rowCount();
    
    echo "\nUpdated $count athletes to sabuk Putih.\n";
    
    // Verify
    $stmtVerify = $db->prepare("SELECT id, nama_atlet, sabuk FROM atlet WHERE id IN ($placeholders) ORDER BY id");
    $stmtVerify->execute($unmatchedIds);
    $rows2 = $stmtVerify->fetchAll();
    
    echo "\nAfter update:\n";
    foreach ($rows2 as $r) {
        echo "  ID {$r['id']}: {$r['nama_atlet']} -> sabuk: {$r['sabuk']}\n";
    }
    
    $db->commit();
    echo "\nDone!\n";
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo "ERROR: " . $e->getMessage() . "\n";
}
