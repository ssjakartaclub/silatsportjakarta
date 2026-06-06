<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

try {
    $db->exec("ALTER TABLE pertandingan 
        ADD COLUMN req_kategori VARCHAR(100) DEFAULT NULL,
        ADD COLUMN req_kelas VARCHAR(50) DEFAULT NULL,
        ADD COLUMN req_status ENUM('Pending', 'Ditolak') DEFAULT NULL,
        ADD COLUMN req_keterangan TEXT DEFAULT NULL
    ");
    echo "Columns added successfully.";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Columns already exist.";
    } else {
        echo "Error: " . $e->getMessage();
    }
}
