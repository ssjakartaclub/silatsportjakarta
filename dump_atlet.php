<?php
require_once __DIR__ . '/config/database.php';

try {
    $db = getDB();
    $atlets = $db->query("SELECT id, nama_atlet, jenis_kelamin, sabuk, id_sesi_latihan FROM atlet")->fetchAll();
    
    file_put_contents(__DIR__ . '/atlet_dump.json', json_encode($atlets, JSON_PRETTY_PRINT));
    echo "Dump saved to atlet_dump.json";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
