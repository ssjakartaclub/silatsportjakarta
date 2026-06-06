<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'config/database.php';
$db = getDB();

$tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo '<pre>';
echo "Tables:\n";
print_r($tables);

foreach ($tables as $table) {
    echo "\nColumns in $table:\n";
    $cols = $db->query("SHOW COLUMNS FROM $table")->fetchAll(PDO::FETCH_COLUMN);
    print_r($cols);
}
echo '</pre>';
