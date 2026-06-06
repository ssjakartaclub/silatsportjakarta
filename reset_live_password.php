<?php
require 'config/database.php';
try {
    $db = getDB();
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$password]);
    
    echo "<h1>BERHASIL!</h1>";
    echo "<p>Password untuk user <b>admin</b> di database ini telah diubah menjadi <b>admin123</b>.</p>";
    echo "<p>Silakan hapus file ini dari server setelah selesai, lalu coba login kembali.</p>";
} catch (Exception $e) {
    echo "<h1>GAGAL!</h1>";
    echo "Error: " . $e->getMessage();
}
