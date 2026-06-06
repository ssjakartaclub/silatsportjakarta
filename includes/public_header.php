<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
$db = getDB();

// Fetch settings if not already fetched
if (!isset($settingsList)) {
    $settingsList = $db->query("SELECT setting_key, setting_value FROM ssj_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
}
$siteTitle = $settingsList['site_title'] ?? 'Silat Sport Jakarta';
$siteDesc = $settingsList['site_description'] ?? 'Silat Sport Jakarta';
$gallery = isset($settingsList['landing_gallery']) ? json_decode($settingsList['landing_gallery'], true) : [];
if (!is_array($gallery)) $gallery = [];
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : '' ?><?= htmlspecialchars($siteTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($siteDesc) ?>">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/img/logo_ssj.png">
    <!-- Outfit Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <!-- FontAwesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind Play CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            200: '#fed7aa',
                            300: '#fdbb74',
                            400: '#fb923c',
                            500: '#f97316',
                            600: '#ea580c',
                            700: '#c2410c',
                            800: '#9a3412',
                            900: '#7c2d12',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .gradient-bg {
            background: radial-gradient(circle at 10% 20%, rgba(254, 215, 170, 0.15) 0%, rgba(255, 255, 255, 0) 60%);
        }
        .bg-grid-pattern {
            background-image: radial-gradient(rgba(234, 88, 12, 0.1) 1px, transparent 1px);
            background-size: 24px 24px;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 font-sans min-h-screen flex flex-col antialiased">

    <!-- Top Navigation Bar -->
    <nav class="sticky top-0 bg-white/95 backdrop-blur-md border-b border-slate-100 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <a href="index.php" class="flex items-center gap-2.5 flex-shrink-0">
                    <img src="assets/img/logo_ssj.png" alt="Logo SSJ" class="w-9 h-9 rounded-xl object-cover border border-slate-100 shadow-sm p-0.5 bg-white">
                    <div class="leading-none">
                        <span class="text-sm font-black text-brand-600 tracking-tight block">Silat Sport Jakarta</span>
                        <span class="text-[9px] text-slate-400 font-semibold uppercase tracking-widest block mt-0.5">SSJ Club</span>
                    </div>
                </a>

                <!-- Desktop Links -->
                <div class="hidden md:flex items-center gap-1">
                    <a href="index.php#home"        class="text-[13px] font-semibold text-slate-500 hover:text-brand-600 hover:bg-slate-50 px-3 py-2 rounded-lg transition-colors">Beranda</a>
                    <a href="tentang_kami.php"       class="text-[13px] font-semibold text-slate-500 hover:text-brand-600 hover:bg-slate-50 px-3 py-2 rounded-lg transition-colors">Tentang</a>
                    <a href="index.php#branches"    class="text-[13px] font-semibold text-slate-500 hover:text-brand-600 hover:bg-slate-50 px-3 py-2 rounded-lg transition-colors">Cabang</a>
                    <a href="index.php#coaches"     class="text-[13px] font-semibold text-slate-500 hover:text-brand-600 hover:bg-slate-50 px-3 py-2 rounded-lg transition-colors">Pelatih</a>
                    <a href="index.php#achievements" class="text-[13px] font-semibold text-slate-500 hover:text-brand-600 hover:bg-slate-50 px-3 py-2 rounded-lg transition-colors">Prestasi</a>
                    <?php if (!empty($gallery)): ?>
                    <a href="galeri.php"            class="text-[13px] font-semibold text-slate-500 hover:text-brand-600 hover:bg-slate-50 px-3 py-2 rounded-lg transition-colors">Galeri</a>
                    <?php endif; ?>
                </div>

                <!-- CTA Buttons -->
                <div class="hidden md:flex items-center gap-2">
                    <button onclick="openCollabModal()" class="bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-4 py-2 rounded-lg transition-all shadow-sm shadow-brand-500/20 flex items-center gap-1.5">
                        <i class="fa-solid fa-file-signature text-[10px]"></i>
                        Ajukan Pelatih
                    </button>
                    <a href="<?= isset($_SESSION['user_id']) ? 'dashboard.php' : 'login.php' ?>" class="text-xs font-bold text-slate-600 hover:text-brand-600 border border-slate-200 hover:border-brand-400 rounded-lg px-3 py-2 transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-right-to-bracket text-[10px]"></i>
                        <?= isset($_SESSION['user_id']) ? 'Dashboard' : 'Masuk' ?>
                    </a>
                </div>

                <!-- Mobile Menu Button -->
                <button id="mobile-menu-btn" class="md:hidden w-9 h-9 flex items-center justify-center text-slate-600 hover:text-brand-600 rounded-lg bg-slate-100 hover:bg-brand-50 transition-all">
                    <i class="fa-solid fa-bars text-sm"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer Links -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-slate-100 px-4 py-3 space-y-1">
            <a href="index.php#home"        onclick="toggleMenu()" class="block text-sm font-semibold text-slate-700 hover:text-brand-600 py-2 px-3 rounded-lg hover:bg-slate-50">Beranda</a>
            <a href="tentang_kami.php"                             class="block text-sm font-semibold text-slate-700 hover:text-brand-600 py-2 px-3 rounded-lg hover:bg-slate-50">Tentang Kami</a>
            <a href="index.php#branches"    onclick="toggleMenu()" class="block text-sm font-semibold text-slate-700 hover:text-brand-600 py-2 px-3 rounded-lg hover:bg-slate-50">Cabang Latihan</a>
            <a href="index.php#coaches"     onclick="toggleMenu()" class="block text-sm font-semibold text-slate-700 hover:text-brand-600 py-2 px-3 rounded-lg hover:bg-slate-50">Dewan Pelatih</a>
            <a href="index.php#achievements" onclick="toggleMenu()" class="block text-sm font-semibold text-slate-700 hover:text-brand-600 py-2 px-3 rounded-lg hover:bg-slate-50">Prestasi</a>
            <a href="galeri.php"                                   class="block text-sm font-semibold text-slate-700 hover:text-brand-600 py-2 px-3 rounded-lg hover:bg-slate-50">Galeri</a>
            <div class="pt-2 border-t border-slate-100 flex gap-2">
                <button onclick="toggleMenu(); openCollabModal()" class="flex-1 text-center bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs py-2.5 rounded-lg">Ajukan Pelatih</button>
                <a href="<?= isset($_SESSION['user_id']) ? 'dashboard.php' : 'login.php' ?>" class="flex-1 text-center border border-slate-200 text-slate-700 font-bold text-xs py-2.5 rounded-lg"><?= isset($_SESSION['user_id']) ? 'Dashboard' : 'Masuk' ?></a>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="flex-grow">
