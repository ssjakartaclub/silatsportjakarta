<?php
session_start();
require_once __DIR__ . '/config/database.php';
$db = getDB();

// Impersonation is restricted strictly to the admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    setFlashMessage('error', 'Akses ditolak: Hanya admin yang dapat menggunakan fitur login sebagai user.');
    header('Location: login.php');
    exit;
}

if (isset($_GET['id'])) {
    $targetId = (int)$_GET['id'];
    
    // Admin cannot impersonate themselves
    if ($targetId !== (int)$_SESSION['user_id']) {
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$targetId]);
        $targetUser = $stmt->fetch();
        
        if ($targetUser) {
            // Keep track of the original admin's session properties if not already set
            if (!isset($_SESSION['admin_user_id'])) {
                $_SESSION['admin_user_id'] = $_SESSION['user_id'];
                $_SESSION['admin_username'] = $_SESSION['username'];
                $_SESSION['admin_role'] = $_SESSION['role'];
                $_SESSION['admin_pelatih_id'] = $_SESSION['pelatih_id'] ?? null;
                $_SESSION['admin_atlet_id'] = $_SESSION['atlet_id'] ?? null;
            }
            
            // Set the current session variables to match the target user
            $_SESSION['user_id'] = $targetUser['id'];
            $_SESSION['username'] = $targetUser['username'];
            $_SESSION['role'] = $targetUser['role'];
            $_SESSION['pelatih_id'] = $targetUser['pelatih_id'];
            $_SESSION['atlet_id'] = $targetUser['atlet_id'];
            
            setFlashMessage('success', 'Anda sekarang login sebagai ' . htmlspecialchars($targetUser['username']) . '!');
        } else {
            setFlashMessage('error', 'User tidak ditemukan.');
        }
    } else {
        setFlashMessage('error', 'Tidak dapat melakukan impersonasi pada diri sendiri.');
    }
}

header('Location: dashboard.php');
exit;
