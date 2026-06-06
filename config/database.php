<?php
// Mulai session jika belum dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// HTTP Security Headers (Dinonaktifkan agar tidak bentrok dengan anti-bot InfinityFree)
// header("X-Frame-Options: SAMEORIGIN");
// header("X-XSS-Protection: 1; mode=block");
// header("X-Content-Type-Options: nosniff");
// header("Referrer-Policy: strict-origin-when-cross-origin");

define('DB_HOST', 'sql309.infinityfree.com');
define('DB_USER', 'if0_42088467');
define('DB_PASS', 'BELgatCBOIyKQc');
define('DB_NAME', 'if0_42088467_ssj');

function getDB() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]
            );
            return $pdo;
        } catch (PDOException $ex) {
            die("Koneksi Database Gagal: " . $ex->getMessage());
        }
    }
}

// Helper Format Rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Helper Format Tanggal Indonesia
function formatTanggalIndo($tanggal) {
    if (!$tanggal) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $split = explode('-', date('Y-m-d', strtotime($tanggal)));
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

// Helper Flash Message
function setFlashMessage($tipe, $pesan) {
    $_SESSION['flash'] = [
        'tipe' => $tipe,
        'pesan' => $pesan
    ];
}

function showFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        
        $bgColor = 'bg-emerald-500/20 border-emerald-500 text-emerald-400';
        if ($flash['tipe'] === 'error') {
            $bgColor = 'bg-rose-500/20 border-rose-500 text-rose-400';
        } elseif ($flash['tipe'] === 'warning') {
            $bgColor = 'bg-amber-500/20 border-amber-500 text-amber-400';
        } elseif ($flash['tipe'] === 'info') {
            $bgColor = 'bg-sky-500/20 border-sky-500 text-sky-400';
        }
        
        return '
        <div class="mb-6 p-4 rounded-xl border ' . $bgColor . ' flex items-center justify-between backdrop-blur-md animate-fade-in">
            <div class="flex items-center gap-3">
                <i class="fa-solid ' . ($flash['tipe'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation') . ' text-lg"></i>
                <span class="text-sm font-medium">' . $flash['pesan'] . '</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-current opacity-70 hover:opacity-100 transition-opacity">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>';
    }
    return '';
}

function redirectReferer($fallback) {
    if (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
        $referer = $_SERVER['HTTP_REFERER'];
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $refererHost = parse_url($referer, PHP_URL_HOST);
        $refererPath = parse_url($referer, PHP_URL_PATH);
        $refererQuery = parse_url($referer, PHP_URL_QUERY);
        
        if (empty($refererHost) || $refererHost === $host) {
            $redirectUrl = ($refererPath ?: $fallback) . ($refererQuery ? '?' . $refererQuery : '');
            header("Location: " . $redirectUrl);
            exit;
        }
    }
    header("Location: " . $fallback);
    exit;
}
?>