<?php
require 'config/database.php';
$db = getDB();
try {
    $db->exec("ALTER TABLE pertandingan ADD sertifikat VARCHAR(255) DEFAULT NULL");
    echo "Added sertifikat. ";
} catch (PDOException $e) {
    echo "Error sertifikat: " . $e->getMessage() . " ";
}
try {
    $db->exec("ALTER TABLE pertandingan ADD status_pengajuan ENUM('Disetujui', 'Pending') NOT NULL DEFAULT 'Disetujui'");
    echo "Added status_pengajuan.";
} catch (PDOException $e) {
    echo "Error status_pengajuan: " . $e->getMessage() . " ";
}
