<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['admin_user_id'])) {
    // Restore session back to original admin
    $_SESSION['user_id'] = $_SESSION['admin_user_id'];
    $_SESSION['username'] = $_SESSION['admin_username'];
    $_SESSION['role'] = $_SESSION['admin_role'];
    $_SESSION['pelatih_id'] = $_SESSION['admin_pelatih_id'];
    $_SESSION['atlet_id'] = $_SESSION['admin_atlet_id'];
    
    // Clear admin keys
    unset($_SESSION['admin_user_id']);
    unset($_SESSION['admin_username']);
    unset($_SESSION['admin_role']);
    unset($_SESSION['admin_pelatih_id']);
    unset($_SESSION['admin_atlet_id']);
    
    setFlashMessage('success', 'Kembali ke sesi Admin.');
    header('Location: manajemen_user.php');
} else {
    header('Location: dashboard.php');
}
exit;
