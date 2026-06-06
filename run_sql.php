<?php
require_once __DIR__ . '/config/database.php';
header('Content-Type: text/plain');
try {
    $db = getDB();
    $db->exec("ALTER TABLE pertandingan ADD COLUMN kontingen VARCHAR(100) NULL");
    echo "SUCCESS: Column 'kontingen' added successfully to 'pertandingan' table.";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
