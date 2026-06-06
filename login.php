<?php
session_start();
require_once __DIR__ . '/config/database.php';
$db = getDB();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Username dan Password wajib diisi!';
    } else {
        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['pelatih_id'] = $user['pelatih_id'];
                $_SESSION['atlet_id'] = $user['atlet_id'];
                
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Username atau Password salah!';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Manajemen Silat Sport Jakarta</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/img/logo_ssj.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { 50:'#fff7ed', 100:'#ffedd5', 400:'#fb923c', 500:'#f97316', 600:'#ea580c', 700:'#c2410c' }
                    },
                    fontFamily: { sans: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        @keyframes slide-in { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }

        body { font-family:'Outfit',sans-serif; }
        .bg-main {
            background: url('assets/img/login_bg_bright.png') no-repeat center center;
            background-size: cover;
            min-height: 100vh;
            position: relative;
            overflow: hidden;
        }
        .bg-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.45) 0%, rgba(255, 255, 255, 0.2) 100%);
            z-index: 1;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(234, 88, 12, 0.18);
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.6);
        }
        .form-card {
            z-index: 10;
            animation: slide-in .5s ease-out forwards;
        }
        
        input:focus { outline: none; }
        .input-field {
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(15, 23, 42, 0.12);
            color: #0f172a;
            transition: all .2s;
        }
        .input-field:focus {
            border-color: #ea580c;
            box-shadow: 0 0 0 3px rgba(234, 88, 12, 0.15);
            background: #ffffff;
        }
        .input-field::placeholder { color: rgba(15, 23, 42, 0.4); }

        .btn-login {
            background: linear-gradient(135deg, #ea580c 0%, #f97316 100%);
            box-shadow: 0 6px 20px rgba(234, 88, 12, 0.25);
            transition: all .2s;
        }
        .btn-login:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(234, 88, 12, 0.35); }
        .btn-login:active { transform: scale(.98); }

        .stat-pill {
            background: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(15, 23, 42, 0.08);
            backdrop-filter: blur(8px);
            color: #475569;
        }
    </style>
</head>
<body class="bg-main flex items-center justify-center p-4 antialiased">

    <!-- Bright Overlay -->
    <div class="bg-overlay"></div>

    <!-- Main Content -->
    <div class="relative z-10 w-full max-w-md form-card">

        <!-- Logo & Branding -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center p-2.5 rounded-3xl mb-4" style="background:rgba(234,88,12,.08);border:1px solid rgba(234,88,12,.18);">
                <img src="assets/img/logo_ssj.png" alt="Logo SSJ" class="w-14 h-14 object-cover rounded-2xl">
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Portal Anggota SSJ</h1>
            <p class="text-[10px] text-brand-600 font-bold uppercase tracking-widest mt-2">Silat Sport Jakarta — Sistem Manajemen Atlet</p>
            
            <!-- Stats pills -->
            <div class="flex items-center justify-center gap-3 mt-5 flex-wrap">
                <div class="stat-pill flex items-center gap-1.5 px-3 py-1.5 rounded-full">
                    <i class="fa-solid fa-shield-halved text-brand-600 text-[10px]"></i>
                    <span class="text-[10px] font-bold text-slate-600">Akses Aman</span>
                </div>
                <div class="stat-pill flex items-center gap-1.5 px-3 py-1.5 rounded-full">
                    <i class="fa-solid fa-users text-brand-600 text-[10px]"></i>
                    <span class="text-[10px] font-bold text-slate-600">Multi-Role</span>
                </div>
                <div class="stat-pill flex items-center gap-1.5 px-3 py-1.5 rounded-full">
                    <i class="fa-solid fa-trophy text-brand-600 text-[10px]"></i>
                    <span class="text-[10px] font-bold text-slate-600">Monitoring Prestasi</span>
                </div>
            </div>
        </div>

        <!-- Form Card -->
        <div class="glass-card rounded-3xl p-8 space-y-6">

            <h2 class="text-base font-bold text-slate-800 flex items-center gap-2 border-b pb-4" style="border-color:rgba(15,23,42,.08)">
                <span class="w-7 h-7 rounded-lg bg-orange-500/10 flex items-center justify-center">
                    <i class="fa-solid fa-right-to-bracket text-brand-600 text-xs"></i>
                </span>
                Silakan Masuk ke Sistem
            </h2>

            <?php if (!empty($error)): ?>
                <div class="p-3.5 rounded-xl flex items-center gap-2.5 text-xs font-semibold" style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.18);color:#b91c1c;">
                    <i class="fa-solid fa-circle-xmark text-red-600"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-5">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider mb-2 text-slate-600" style="color:rgba(15,23,42,.65)">Username Anggota</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center" style="color:rgba(15,23,42,.4)">
                            <i class="fa-solid fa-user text-sm"></i>
                        </span>
                        <input type="text" name="username" id="username" placeholder="Masukkan username Anda"
                               class="input-field w-full rounded-xl pl-10 pr-4 py-3.5 text-sm"
                               required autocomplete="username">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider mb-2 text-slate-600" style="color:rgba(15,23,42,.65)">Kata Sandi</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center" style="color:rgba(15,23,42,.4)">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" name="password" id="password" placeholder="Masukkan kata sandi"
                               class="input-field w-full rounded-xl pl-10 pr-12 py-3.5 text-sm"
                               required autocomplete="current-password">
                        <button type="button" id="toggle-password" onclick="togglePwd()" class="absolute inset-y-0 right-0 pr-3.5 flex items-center" style="color:rgba(15,23,42,.4)" tabindex="-1">
                            <i id="pwd-eye" class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login w-full text-white font-extrabold text-sm py-4 rounded-xl flex items-center justify-center gap-2">
                    <i class="fa-solid fa-sign-in-alt"></i>
                    <span>Masuk ke Sistem</span>
                </button>
            </form>

            <div class="pt-2 flex flex-col gap-2" style="border-top:1px solid rgba(15,23,42,.06)">
                <a href="index.php" class="text-center text-xs font-semibold transition-colors flex items-center justify-center gap-1.5 text-slate-500" style="color:rgba(15,23,42,.5)" onmouseover="this.style.color='#ea580c'" onmouseout="this.style.color='rgba(15,23,42,.5)'">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i>
                    <span>Kembali ke Halaman Utama</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        function togglePwd() {
            const input = document.getElementById('password');
            const eye = document.getElementById('pwd-eye');
            if (input.type === 'password') {
                input.type = 'text';
                eye.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                eye.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>
</html>
