<?php
// Check if we are running on production
if (file_exists(__DIR__ . '/config/database.php')) {
    require_once __DIR__ . '/config/database.php';
} else {
    file_put_contents(__DIR__ . '/db_dump.json', json_encode(["error" => "database.php not found"]));
    exit;
}

try {
    $db = getDB();
    
    $atlets = $db->query("SELECT * FROM atlet")->fetchAll();
    $cabangs = $db->query("SELECT * FROM cabang")->fetchAll();
    $sesis = $db->query("SELECT * FROM sesi_latihan")->fetchAll();
    $sabuks = $db->query("SELECT * FROM tingkatan_sabuk")->fetchAll();
    
    $data = [
        "atlets" => $atlets,
        "cabangs" => $cabangs,
        "sesis" => $sesis,
        "sabuks" => $sabuks
    ];
    
    file_put_contents(__DIR__ . '/db_dump.json', json_encode($data, JSON_PRETTY_PRINT));
    echo "Saved to db_dump.json successfully.";
    
} catch (Exception $e) {
    file_put_contents(__DIR__ . '/db_dump.json', json_encode(["error" => $e->getMessage()]));
    echo "Error: " . $e->getMessage();
}
