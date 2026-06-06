<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

if (!isset(['user_id'])) {
    header('Location: login.php');
    exit;
}

 = getDB();
 = ['role'];
 = basename(['PHP_SELF']);
?>