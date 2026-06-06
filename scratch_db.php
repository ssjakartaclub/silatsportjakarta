<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();
try {
    $db->exec("ALTER TABLE pertandingan ADD COLUMN kontingen VARCHAR(100) NULL");
    echo "Column kontingen added successfully.\n";
} catch (Exception $e) {
    echo "Error or already exists: " . $e->getMessage() . "\n";
}
?>
