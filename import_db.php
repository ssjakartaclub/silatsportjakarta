<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'config/database.php';

$db = getDB();
$sqlFile = __DIR__ . '/ssj_backup.sql';

if (!file_exists($sqlFile)) {
    die('ssj_backup.sql not found!');
}

$sql = file_get_contents($sqlFile);
try {
    $db->exec($sql);
    echo 'Database imported successfully!';
} catch (PDOException $e) {
    echo 'Error importing database: ' . $e->getMessage();
}
?>
