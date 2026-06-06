<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Klub Silat SSJ</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/img/logo_ssj.png">
    <!-- Google Font: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome v6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        dark: {
                            base: '#f8fafc', // Light slate background
                            card: '#ffffff', // Clean white cards
                            border: '#e2e8f0', // Clean gray border
                            text: '#0f172a',  // Dark slate body text
                            muted: '#64748b', // Slate gray muted text
                        },
                        brand: {
                            50: '#fff7ed', // Orange-50
                            100: '#ffedd5', // Orange-100
                            500: '#f97316', // Orange-500
                            600: '#ea580c', // Orange-600
                            700: '#c2410c', // Orange-700
                        }
                    },
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body {
            background-color: #f8fafc;
            color: #0f172a;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f8fafc;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #f97316;
        }

        /* Sidebar Custom Overrides for Brand Orange styling */
        #sidebar {
            background-color: #ea580c !important; /* Brand Orange */
            border-right-color: #ea580c !important;
        }
        #sidebar nav a {
            color: rgba(255, 255, 255, 0.85) !important;
        }
        #sidebar nav a:hover {
            background-color: rgba(255, 255, 255, 0.15) !important;
            color: #ffffff !important;
        }
        #sidebar nav a.bg-brand-500\/10 {
            background-color: #ffffff !important;
            border-color: #ffffff !important;
        }
        #sidebar nav a.bg-brand-500\/10,
        #sidebar nav a.bg-brand-500\/10 *,
        #sidebar nav a.bg-brand-500\/10 span,
        #sidebar nav a.bg-brand-500\/10 i {
            color: #ea580c !important;
        }
        #sidebar nav button {
            color: rgba(255, 255, 255, 0.8) !important;
        }
        #sidebar nav button:hover {
            color: #ffffff !important;
        }
        #sidebar .border-t {
            border-color: rgba(255, 255, 255, 0.25) !important;
        }
        #sidebar h1, #sidebar h4, #sidebar span {
            color: #ffffff !important;
        }
        #sidebar p {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        /* Mobile Header */
        header.md\:hidden {
            background-color: #ea580c !important;
            border-bottom-color: #ea580c !important;
        }
        header.md\:hidden h1 {
            color: #ffffff !important;
        }
        header.md\:hidden p {
            color: rgba(255, 255, 255, 0.85) !important;
        }
        header.md\:hidden button {
            color: #ffffff !important;
        }

        /* Card, borders and divider overrides */
        .bg-dark-card {
            background-color: #ffffff !important;
            border-color: #e2e8f0 !important;
        }
        .bg-dark-base {
            background-color: #f1f5f9 !important;
        }
        .border-dark-border {
            border-color: #e2e8f0 !important;
        }
        .border-dark-border\/80 {
            border-color: rgba(226, 232, 240, 0.8) !important;
        }
        .border-dark-border\/60 {
            border-color: rgba(226, 232, 240, 0.6) !important;
        }
        .divide-dark-border\/60 > * + * {
            border-color: rgba(226, 232, 240, 0.6) !important;
        }
        .text-dark-text {
            color: #0f172a !important;
        }
        .text-dark-muted {
            color: #64748b !important;
        }

        /* Target inactive elements in the sidebar specifically to keep text readable on orange background */
        #sidebar .text-dark-muted,
        #sidebar .text-dark-muted *,
        #sidebar span.text-dark-muted,
        #sidebar i.text-dark-muted {
            color: rgba(255, 255, 255, 0.75) !important;
        }

        /* Ensure hovered items on sidebar have fully visible white text and icons */
        #sidebar nav a:hover,
        #sidebar nav a:hover *,
        #sidebar nav a:hover span,
        #sidebar nav a:hover i {
            color: #ffffff !important;
        }

        /* Prevent white text in main area from being invisible on white background, excluding styled badges, buttons, form inputs, etc. */
        main .text-white:not(button):not(a.bg-brand-500):not(a.bg-brand-600):not(.bg-brand-500 *):not(.bg-brand-600 *):not(.bg-emerald-500 *):not(.bg-rose-500 *):not(.bg-indigo-500 *):not(.bg-sky-500 *):not(.bg-amber-500 *):not(.bg-emerald-600 *):not(.bg-rose-600 *):not(.bg-indigo-600 *):not(.bg-sky-600 *):not(.bg-amber-600 *):not(input):not(select):not(textarea):not(.bg-dark-base):not(.bg-dark-base *) {
            color: #0f172a !important;
        }

        /* Restores white text for elements where it is desired */
        #sidebar,
        #sidebar *,
        header.md\:hidden,
        header.md\:hidden *,
        button.text-white,
        button .text-white,
        button.text-white *,
        .bg-brand-500,
        .bg-brand-500 *,
        .bg-brand-600,
        .bg-brand-600 *,
        .bg-emerald-500,
        .bg-emerald-500 *,
        .bg-emerald-600,
        .bg-emerald-600 *,
        .bg-rose-500,
        .bg-rose-500 *,
        .bg-rose-600,
        .bg-rose-600 *,
        .bg-indigo-500,
        .bg-indigo-500 *,
        .bg-indigo-600,
        .bg-indigo-600 *,
        .bg-sky-500,
        .bg-sky-500 *,
        .bg-sky-600,
        .bg-sky-600 *,
        .bg-amber-500,
        .bg-amber-500 *,
        .bg-amber-600,
        .bg-amber-600 * {
            color: #ffffff !important;
        }

        /* Form inputs: clean light background + dark slate text */
        main input.bg-dark-base,
        main input.bg-dark-card,
        main select.bg-dark-base,
        main select.bg-dark-card,
        main textarea.bg-dark-base,
        main textarea.bg-dark-card {
            color: #0f172a !important;
            background-color: #f8fafc !important;
            border-color: #cbd5e1 !important;
        }
        main input.bg-dark-base::placeholder,
        main input.bg-dark-card::placeholder,
        main textarea.bg-dark-base::placeholder,
        main textarea.bg-dark-card::placeholder {
            color: #94a3b8 !important;
        }
        main input.bg-dark-base:focus,
        main input.bg-dark-card:focus,
        main select.bg-dark-base:focus,
        main select.bg-dark-card:focus,
        main textarea.bg-dark-base:focus,
        main textarea.bg-dark-card:focus {
            border-color: #ea580c !important;
            box-shadow: 0 0 0 1px #ea580c !important;
            outline: none !important;
        }

        /* Custom Color Input Styling to prevent browser squishing */
        main input[type="color"] {
            display: inline-block !important;
            flex-shrink: 0 !important;
            min-width: 44px !important;
            background-color: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 12px !important;
            width: 44px !important;
            height: 44px !important;
            padding: 3px !important;
            cursor: pointer;
            box-sizing: border-box;
        }
        main input[type="color"]::-webkit-color-swatch-wrapper {
            padding: 0 !important;
        }
        main input[type="color"]::-webkit-color-swatch {
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
        }
        main input[type="color"]::-moz-color-swatch {
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
        }

        /* Light/unstyled form inputs (no explicit dark class): clean white background */
        main input[type="text"]:not(.bg-dark-base):not(.bg-dark-card),
        main input[type="password"]:not(.bg-dark-base):not(.bg-dark-card),
        main input[type="date"]:not(.bg-dark-base):not(.bg-dark-card),
        main input[type="number"]:not(.bg-dark-base):not(.bg-dark-card),
        main input[type="email"]:not(.bg-dark-base):not(.bg-dark-card),
        main input[type="file"]:not(.bg-dark-base):not(.bg-dark-card),
        main select:not(.bg-dark-base):not(.bg-dark-card),
        main textarea:not(.bg-dark-base):not(.bg-dark-card) {
            color: #0f172a !important;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
        }
        main input:not(.bg-dark-base):not(.bg-dark-card):focus,
        main select:not(.bg-dark-base):not(.bg-dark-card):focus,
        main textarea:not(.bg-dark-base):not(.bg-dark-card):focus {
            border-color: #ea580c !important;
            box-shadow: 0 0 0 1px #ea580c !important;
            outline: none !important;
        }

        /* Dark select option dropdown text */
        main select.bg-dark-base option,
        main select.bg-dark-card option {
            background-color: #0f172a;
            color: #e2e8f0;
        }

        /* Slate colored badges/buttons contrast adjustments */
        .bg-slate-500\/10, .bg-slate-400\/10, .bg-slate-100\/10 {
            background-color: rgba(100, 116, 139, 0.12) !important;
            border-color: rgba(100, 116, 139, 0.2) !important;
        }
        .bg-slate-500\/10 *, .bg-slate-400\/10 *, .bg-slate-100\/10 *,
        .text-slate-200, .text-slate-300, .text-slate-400, .text-slate-500 {
            color: #475569 !important; /* slate-600 */
        }

        main h1, main h2, main h3, main h4, main h5, main h6 {
            color: #0f172a !important;
        }

        /* Welcome Banner Gradient & internal text */
        main .bg-gradient-to-r.from-dark-card.to-dark-card {
            background: linear-gradient(135deg, #ea580c 0%, #ff7a00 100%) !important;
            border-color: #ea580c !important;
        }
        main .bg-gradient-to-r.from-dark-card.to-dark-card h2,
        main .bg-gradient-to-r.from-dark-card.to-dark-card h3,
        main .bg-gradient-to-r.from-dark-card.to-dark-card h4,
        main .bg-gradient-to-r.from-dark-card.to-dark-card p,
        main .bg-gradient-to-r.from-dark-card.to-dark-card div {
            color: #ffffff !important;
        }
        main .bg-gradient-to-r.from-dark-card.to-dark-card span {
            color: #ffedd5 !important;
        }
        main .bg-gradient-to-r.from-dark-card.to-dark-card p {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        /* Logo Contrast Enhancements */
        #sidebar img[src*="logo"], header.md\:hidden img[src*="logo"] {
            background-color: #ffffff !important;
            padding: 4px !important;
            border-radius: 12px !important;
            border: 1px solid #ea580c !important;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
        }

        /* Color contrast adjustments for light background elements */
        .text-emerald-400 {
            color: #059669 !important; /* Emerald-600 */
        }
        .text-indigo-400 {
            color: #4f46e5 !important; /* Indigo-600 */
        }
        .text-sky-400 {
            color: #0284c7 !important; /* Sky-600 */
        }
        .text-rose-400 {
            color: #dc2626 !important; /* Rose-600 */
        }
        .text-amber-400 {
            color: #d97706 !important; /* Amber-600 */
        }
        .text-zinc-300 {
            color: #71717a !important; /* Zinc-500 */
        }
        .text-amber-700 {
            color: #b45309 !important; /* Amber-700 */
        }

        /* Button overrides */
        .bg-brand-500, .bg-brand-600, .bg-gradient-to-r.from-brand-600 {
            background-color: #ea580c !important;
            background-image: none !important;
            color: #ffffff !important;
        }
        .bg-brand-500\/10 {
            background-color: rgba(234, 88, 12, 0.1) !important;
            color: #ea580c !important;
        }
        .text-brand-500, .text-brand-400 {
            color: #ea580c !important;
        }
        .border-brand-500 {
            border-color: #ea580c !important;
        }
        .hover\:border-brand-500\/35:hover {
            border-color: rgba(234, 88, 12, 0.35) !important;
        }
        .focus\:border-brand-500:focus {
            border-color: #ea580c !important;
        }
        .focus\:ring-brand-500:focus {
            --tw-ring-color: #ea580c !important;
        }
        .shadow-brand-500\/10 {
            box-shadow: 0 4px 6px -1px rgba(234, 88, 12, 0.1), 0 2px 4px -1px rgba(234, 88, 12, 0.06) !important;
        }
        .shadow-brand-500\/5 {
            box-shadow: 0 4px 6px -1px rgba(234, 88, 12, 0.05), 0 2px 4px -1px rgba(234, 88, 12, 0.03) !important;
        }

        /* Confirm Modal Style adjustments */
        #confirm-modal h4 {
            color: #0f172a !important;
        }
        #confirm-modal p {
            color: #64748b !important;
        }
        #confirm-modal button {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }

        /* Flatpickr Light Theme Overrides */
        .flatpickr-calendar {
            background: #ffffff !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05) !important;
            font-family: 'Outfit', sans-serif !important;
        }
        .flatpickr-months {
            background: #f8fafc !important;
            border-radius: 12px 12px 0 0 !important;
            padding: 4px 0 !important;
        }
        .flatpickr-months .flatpickr-month {
            color: #0f172a !important;
            fill: #0f172a !important;
        }
        .flatpickr-months .flatpickr-prev-month,
        .flatpickr-months .flatpickr-next-month {
            color: #64748b !important;
            fill: #64748b !important;
        }
        .flatpickr-months .flatpickr-prev-month:hover,
        .flatpickr-months .flatpickr-next-month:hover {
            color: #ea580c !important;
            fill: #ea580c !important;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months,
        .flatpickr-current-month input.cur-year {
            background: #f8fafc !important;
            color: #0f172a !important;
            font-weight: 700 !important;
            font-size: 13px !important;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months option {
            background: #ffffff !important;
            color: #0f172a !important;
        }
        .flatpickr-weekdays {
            background: #f8fafc !important;
        }
        span.flatpickr-weekday {
            color: #64748b !important;
            font-weight: 700 !important;
            font-size: 10px !important;
        }
        .flatpickr-day {
            color: #0f172a !important;
            border-radius: 8px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
        }
        .flatpickr-day:hover {
            background: #f1f5f9 !important;
            border-color: #f1f5f9 !important;
            color: #0f172a !important;
        }
        .flatpickr-day.today {
            border-color: #ea580c !important;
            color: #ea580c !important;
            font-weight: 700 !important;
        }
        .flatpickr-day.selected,
        .flatpickr-day.selected:hover {
            background: #ea580c !important;
            border-color: #ea580c !important;
            color: #fff !important;
            font-weight: 800 !important;
            box-shadow: 0 4px 12px rgba(234,88,12,0.3) !important;
        }
        .flatpickr-day.flatpickr-disabled,
        .flatpickr-day.prevMonthDay,
        .flatpickr-day.nextMonthDay {
            color: #cbd5e1 !important;
        }
        .numInputWrapper span {
            border-color: #e2e8f0 !important;
        }
        .numInputWrapper span:hover {
            background: #f1f5f9 !important;
        }
        .numInputWrapper span svg path {
            fill: #64748b !important;
        }
    </style>
    <!-- Flatpickr Date Picker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('input[type="date"]').forEach(function(el) {
                flatpickr(el, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'j F Y',
                    locale: {
                        firstDayOfWeek: 1,
                        weekdays: { shorthand: ['Min','Sen','Sel','Rab','Kam','Jum','Sab'], longhand: ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] },
                        months: { shorthand: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'], longhand: ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] }
                    },
                    disableMobile: true
                });
            });
        });
    </script>
</head>
<body class="min-h-screen flex flex-col md:flex-row overflow-x-hidden font-sans">

    <!-- Mobile Header -->
    <header class="md:hidden w-full bg-dark-card border-b border-dark-border px-4 py-3 flex items-center justify-between z-30 sticky top-0">
        <div class="flex items-center gap-3">
            <img src="assets/img/logo_ssj.png" alt="Logo SSJ" class="w-10 h-10 rounded-xl object-cover border border-dark-border shadow-lg shadow-brand-500/10">
            <div>
                <h1 class="text-base font-bold text-white tracking-tight">Klub Silat SSJ</h1>
                <p class="text-[10px] text-brand-500 font-semibold tracking-wider uppercase">Sistem Manajemen</p>
            </div>
        </div>
        <button id="btn-toggle-sidebar" class="text-white w-10 h-10 rounded-xl hover:bg-dark-border flex items-center justify-center transition-colors">
            <i class="fa-solid fa-bars text-xl"></i>
        </button>
    </header>

    <?php
    $isGroup1Active = in_array($currentPage, ['dashboard.php', 'cabang.php', 'manajemen_user.php', 'profil_pelatih.php']);
    $isGroup2Active = in_array($currentPage, ['atlet.php', 'atlet_detail.php', 'atlet_berkas.php']);
    $isGroupLatihanActive = in_array($currentPage, ['absen_siswa.php', 'absen_sekolah.php', 'sabuk.php', 'sesi_latihan.php', 'raport_atlet.php', 'raport_sekolah.php']);
    $isGroup3Active = in_array($currentPage, ['pelatih.php', 'absen_pelatih.php', 'gaji_pelatih.php', 'pengajuan_pelatih.php']);
    $isGroupKejuaraanActive = in_array($currentPage, ['kejuaraan.php', 'daftar_peserta_kejuaraan.php', 'validasi_prestasi.php', 'atlet_riwayat.php']);
    $isGroup4Active = in_array($currentPage, ['laporan.php', 'pembayaran_kejuaraan.php']);
    
    $pendingPrestasiCount = 0;
    if (in_array($currentRole, ['admin', 'headcoach', 'pelatih'])) {
        try {
            $stmtVP = $db->query("SELECT COUNT(*) FROM pertandingan WHERE status_pengajuan = 'Pending'");
            $pendingPrestasiCount = (int)$stmtVP->fetchColumn();
        } catch (PDOException $e) {
            $pendingPrestasiCount = 0;
        }
    }
    ?>

    <!-- Sidebar (Desktop and Mobile drawer) -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-dark-card/95 border-r border-dark-border py-6 px-4 flex flex-col justify-between z-40 transform -translate-x-full md:translate-x-0 md:static transition-transform duration-300 ease-in-out md:flex overflow-y-auto">
        <div class="flex flex-col gap-8">
            <!-- Header Brand -->
            <div class="hidden md:flex items-center gap-3 px-2">
                <img src="assets/img/logo_ssj.png" alt="Logo SSJ" class="w-12 h-12 rounded-2xl object-cover border border-dark-border shadow-lg shadow-brand-500/10">
                <div>
                    <h1 class="text-lg font-extrabold text-white tracking-tight leading-tight">SSJ CLUB</h1>
                    <p class="text-[10px] text-brand-500 font-bold tracking-widest uppercase">MANAGEMENT SYSTEM</p>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex flex-col gap-3">
                <?php if ($currentRole === 'admin' || $currentRole === 'headcoach'): ?>
                <!-- Group 1: Menu Utama -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-menu-utama')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Menu Utama</span>
                        <i id="chevron-group-menu-utama" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 <?= $isGroup1Active ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="group-menu-utama" class="flex flex-col gap-1 mt-1 transition-all duration-300 <?= $isGroup1Active ? '' : 'hidden' ?>">
                        <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'dashboard.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-chart-line text-base group-hover:scale-110 transition-transform"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="cabang.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'cabang.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-sitemap text-base group-hover:scale-110 transition-transform"></i>
                            <span>Cabang Latihan</span>
                        </a>
                        <a href="profil_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'profil_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-user-circle text-base group-hover:scale-110 transition-transform"></i>
                            <span>Profil Saya</span>
                        </a>
                    </div>
                </div>

                <!-- Group 2: Manajemen Atlet -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-manajemen-atlet')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Manajemen Atlet</span>
                        <i id="chevron-group-manajemen-atlet" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 <?= $isGroup2Active ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="group-manajemen-atlet" class="flex flex-col gap-1 mt-1 transition-all duration-300 <?= $isGroup2Active ? '' : 'hidden' ?>">
                        <a href="atlet.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= ($currentPage == 'atlet.php' || $currentPage == 'atlet_detail.php') ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-user-group text-base group-hover:scale-110 transition-transform"></i>
                            <span>Data Atlet</span>
                        </a>

                        <a href="atlet_berkas.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'atlet_berkas.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-folder-open text-base group-hover:scale-110 transition-transform"></i>
                            <span>Berkas Atlet</span>
                        </a>
                       </div>
                </div>

                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-manajemen-latihan')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Manajemen Latihan</span>
                        <i id="chevron-group-manajemen-latihan" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 <?= $isGroupLatihanActive ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="group-manajemen-latihan" class="flex flex-col gap-1 mt-1 transition-all duration-300 <?= $isGroupLatihanActive ? '' : 'hidden' ?>"><a href="absen_siswa.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'absen_siswa.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-circle-check text-base group-hover:scale-110 transition-transform"></i>
                            <span>Absen Atlet Klub</span>
                        </a>
                        <a href="absen_sekolah.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'absen_sekolah.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-school text-base group-hover:scale-110 transition-transform"></i>
                            <span>Absen Atlet Sekolah</span>
                        </a>
                        <a href="sabuk.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'sabuk.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-graduation-cap text-base group-hover:scale-110 transition-transform"></i>
                            <span>Tingkatan Sabuk</span>
                        </a>
                        <a href="sesi_latihan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'sesi_latihan.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-clock-rotate-left text-base group-hover:scale-110 transition-transform"></i>
                            <span>Sesi Latihan</span>
                        </a>
                        <a href="raport_atlet.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'raport_atlet.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-book-open-reader text-base group-hover:scale-110 transition-transform"></i>
                            <span>Raport Atlet Klub</span>
                        </a>
                        <a href="raport_sekolah.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'raport_sekolah.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-graduation-cap text-base group-hover:scale-110 transition-transform"></i>
                            <span>Raport Atlet Sekolah</span>
                        </a>
                    </div>
                </div>

                <!-- Group 3: Manajemen Pelatih -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-manajemen-pelatih')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Manajemen Pelatih</span>
                        <i id="chevron-group-manajemen-pelatih" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 <?= $isGroup3Active ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="group-manajemen-pelatih" class="flex flex-col gap-1 mt-1 transition-all duration-300 <?= $isGroup3Active ? '' : 'hidden' ?>">
                        <a href="pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-user-tie text-base group-hover:scale-110 transition-transform"></i>
                            <span>Data Pelatih</span>
                        </a>
                        <a href="absen_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'absen_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-clipboard-user text-base group-hover:scale-110 transition-transform"></i>
                            <span>Absen Pelatih</span>
                        </a>
                        <?php if ($currentRole === 'admin' || $currentRole === 'headcoach'): ?>
                        <a href="gaji_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'gaji_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-hand-holding-dollar text-base group-hover:scale-110 transition-transform"></i>
                            <span>Gaji Pelatih</span>
                        </a>
                        <?php endif; ?>
                        <a href="pengajuan_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'pengajuan_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-envelope-open-text text-base group-hover:scale-110 transition-transform"></i>
                            <span>Pengajuan Pelatih</span>
                        </a>
                    </div>
                </div>

                <!-- Group: Kejuaraan (admin & head coach) -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-kejuaraan')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Kejuaraan</span>
                        <i id="chevron-group-kejuaraan" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 <?= $isGroupKejuaraanActive ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="group-kejuaraan" class="flex flex-col gap-1 mt-1 transition-all duration-300 <?= $isGroupKejuaraanActive ? '' : 'hidden' ?>">
                        <a href="kejuaraan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= in_array($currentPage, ['kejuaraan.php', 'daftar_peserta_kejuaraan.php']) ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-trophy text-base group-hover:scale-110 transition-transform"></i>
                            <span>Kejuaraan</span>
                        </a>
                        <a href="validasi_prestasi.php" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'validasi_prestasi.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-list-check text-base group-hover:scale-110 transition-transform"></i>
                                <span>Validasi Prestasi</span>
                            </div>
                            <?php if ($pendingPrestasiCount > 0): ?>
                                <span class="bg-yellow-500/20 text-yellow-500 text-[10px] font-bold px-2 py-0.5 rounded-full border border-yellow-500/30">
                                    <?= $pendingPrestasiCount ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <a href="atlet_riwayat.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'atlet_riwayat.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-medal text-base group-hover:scale-110 transition-transform"></i>
                            <span>Riwayat Atlet</span>
                        </a>
                    </div>
                </div>

                <?php if ($currentRole === 'admin' || $currentRole === 'headcoach'): ?>
                <!-- Group: Keuangan (head coach = laporan saja; admin = penuh) -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-keuangan')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Keuangan</span>
                        <i id="chevron-group-keuangan" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 <?= $isGroup4Active ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="group-keuangan" class="flex flex-col gap-1 mt-1 transition-all duration-300 <?= $isGroup4Active ? '' : 'hidden' ?>">
                        <a href="laporan.php?tab=klub" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= ($currentPage == 'laporan.php' && (!isset($_GET['tab']) || $_GET['tab'] == 'klub')) ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-file-invoice-dollar text-base group-hover:scale-110 transition-transform"></i>
                            <span>Laporan & Kas Klub</span>
                        </a>
                        <a href="laporan.php?tab=kejuaraan" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= ($currentPage == 'laporan.php' && isset($_GET['tab']) && $_GET['tab'] == 'kejuaraan') ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-trophy text-base group-hover:scale-110 transition-transform"></i>
                            <span>Keuangan Kejuaraan & Event</span>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                <?php elseif ($currentRole === 'pelatih'): ?>
                <!-- Group 1: Menu Utama -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-menu-utama')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Menu Utama</span>
                        <i id="chevron-group-menu-utama" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 rotate-180"></i>
                    </button>
                    <div id="group-menu-utama" class="flex flex-col gap-1 mt-1 transition-all duration-300">
                        <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'dashboard.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-chart-line text-base group-hover:scale-110 transition-transform"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="profil_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'profil_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-user-circle text-base group-hover:scale-110 transition-transform"></i>
                            <span>Profil Saya</span>
                        </a>
                    </div>
                </div>

                  <!-- Group 2: Manajemen Atlet -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-manajemen-atlet')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Manajemen Atlet</span>
                        <i id="chevron-group-manajemen-atlet" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 rotate-180"></i>
                    </button>
                    <div id="group-manajemen-atlet" class="flex flex-col gap-1 mt-1 transition-all duration-300">
                        <a href="atlet.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= ($currentPage == 'atlet.php' || $currentPage == 'atlet_detail.php') ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-user-group text-base group-hover:scale-110 transition-transform"></i>
                            <span>Data Atlet</span>
                        </a>

                        <a href="atlet_berkas.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'atlet_berkas.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-folder-open text-base group-hover:scale-110 transition-transform"></i>
                            <span>Berkas Atlet</span>
                        </a>
                    </div>
                </div>
                
                <!-- Group: Manajemen Latihan -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-manajemen-latihan-pelatih')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Manajemen Latihan</span>
                        <i id="chevron-group-manajemen-latihan-pelatih" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 <?= $isGroupLatihanActive ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="group-manajemen-latihan-pelatih" class="flex flex-col gap-1 mt-1 transition-all duration-300 <?= $isGroupLatihanActive ? '' : 'hidden' ?>">
                        <a href="absen_siswa.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'absen_siswa.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-circle-check text-base group-hover:scale-110 transition-transform"></i>
                            <span>Absen Atlet Klub</span>
                        </a>
                        <a href="absen_sekolah.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'absen_sekolah.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-school text-base group-hover:scale-110 transition-transform"></i>
                            <span>Absen Atlet Sekolah</span>
                        </a>
                        <a href="sabuk.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'sabuk.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-graduation-cap text-base group-hover:scale-110 transition-transform"></i>
                            <span>Tingkatan Sabuk</span>
                        </a>
                        <a href="raport_atlet.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'raport_atlet.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-book-open-reader text-base group-hover:scale-110 transition-transform"></i>
                            <span>Raport Atlet Klub</span>
                        </a>
                        <a href="raport_sekolah.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'raport_sekolah.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-graduation-cap text-base group-hover:scale-110 transition-transform"></i>
                            <span>Raport Atlet Sekolah</span>
                        </a>
                    </div>
                </div>

                <!-- Group: Kejuaraan -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-kejuaraan-pelatih')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Kejuaraan</span>
                        <i id="chevron-group-kejuaraan-pelatih" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 <?= $isGroupKejuaraanActive ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="group-kejuaraan-pelatih" class="flex flex-col gap-1 mt-1 transition-all duration-300 <?= $isGroupKejuaraanActive ? '' : 'hidden' ?>">
                        <a href="kejuaraan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= in_array($currentPage, ['kejuaraan.php', 'daftar_peserta_kejuaraan.php']) ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-trophy text-base group-hover:scale-110 transition-transform"></i>
                            <span>Kejuaraan</span>
                        </a>
                        <a href="validasi_prestasi.php" class="flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'validasi_prestasi.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-list-check text-base group-hover:scale-110 transition-transform"></i>
                                <span>Validasi Prestasi</span>
                            </div>
                            <?php if ($pendingPrestasiCount > 0): ?>
                                <span class="bg-yellow-500/20 text-yellow-500 text-[10px] font-bold px-2 py-0.5 rounded-full border border-yellow-500/30">
                                    <?= $pendingPrestasiCount ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <a href="atlet_riwayat.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'atlet_riwayat.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-medal text-base group-hover:scale-110 transition-transform"></i>
                            <span>Riwayat Atlet</span>
                        </a>
                    </div>
                </div>

                <!-- Group 3: Latihan & Gaji -->
                <div class="menu-group">
                    <button type="button" onclick="toggleSidebarGroup('group-manajemen-pelatih')" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase transition-colors">
                        <span>Latihan & Gaji</span>
                        <i id="chevron-group-manajemen-pelatih" class="fa-solid fa-chevron-down text-[8px] transition-transform duration-200 rotate-180"></i>
                    </button>
                    <div id="group-manajemen-pelatih" class="flex flex-col gap-1 mt-1 transition-all duration-300">
                        <a href="absen_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'absen_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-clipboard-user text-base group-hover:scale-110 transition-transform"></i>
                            <span>Absen Pelatih</span>
                        </a>
                        <a href="gaji_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'gaji_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-hand-holding-dollar text-base group-hover:scale-110 transition-transform"></i>
                            <span>Gaji Pelatih</span>
                        </a>
                    </div>
                </div>
                <?php elseif ($currentRole === 'koordinator'): ?>
                <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'dashboard.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                    <div class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border flex items-center justify-center group-hover:border-brand-500/50 transition-colors">
                        <i class="fa-solid fa-chart-line text-xs <?= $currentPage == 'dashboard.php' ? 'text-brand-500' : '' ?>"></i>
                    </div>
                    <span>Dashboard</span>
                </a>
                <a href="absen_siswa.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'absen_siswa.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                    <div class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border flex items-center justify-center group-hover:border-brand-500/50 transition-colors">
                        <i class="fa-solid fa-circle-check text-xs <?= $currentPage == 'absen_siswa.php' ? 'text-brand-500' : '' ?>"></i>
                    </div>
                    <span>Absen Klub</span>
                </a>
                <a href="absen_sekolah.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'absen_sekolah.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                    <div class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border flex items-center justify-center group-hover:border-brand-500/50 transition-colors">
                        <i class="fa-solid fa-school text-xs <?= $currentPage == 'absen_sekolah.php' ? 'text-brand-500' : '' ?>"></i>
                    </div>
                    <span>Absen Sekolah</span>
                </a>
                <a href="kontak_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'kontak_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                    <div class="w-8 h-8 rounded-lg bg-dark-base border border-dark-border flex items-center justify-center group-hover:border-brand-500/50 transition-colors">
                        <i class="fa-solid fa-address-book text-xs <?= $currentPage == 'kontak_pelatih.php' ? 'text-brand-500' : '' ?>"></i>
                    </div>
                    <span>Kontak Pelatih</span>
                </a>

                <?php elseif ($currentRole === 'atlet'): ?>
                <!-- Group 1: Monitoring Prestasi -->
                <div class="menu-group">
                    <button type="button" class="w-full flex items-center justify-between px-3 py-2 text-[10px] font-bold text-dark-muted hover:text-white tracking-widest uppercase cursor-default">
                        <span>Monitoring Anak</span>
                    </button>
                    <div class="flex flex-col gap-1 mt-1">
                        <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'dashboard.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-display text-base group-hover:scale-110 transition-transform"></i>
                            <span>Dashboard Prestasi</span>
                        </a>
                        <a href="profil_atlet.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'profil_atlet.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-user-circle text-base group-hover:scale-110 transition-transform"></i>
                            <span>Profil Atlet</span>
                        </a>
                        <a href="raport_saya.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'raport_saya.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-graduation-cap text-base group-hover:scale-110 transition-transform"></i>
                            <span>Raport Perkembangan</span>
                        </a>
                        <a href="kehadiran_saya.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'kehadiran_saya.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-calendar-check text-base group-hover:scale-110 transition-transform"></i>
                            <span>Riwayat Presensi</span>
                        </a>
                        <a href="prestasi_saya.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'prestasi_saya.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-trophy text-base group-hover:scale-110 transition-transform"></i>
                            <span>Prestasi Turnamen</span>
                        </a>
                        <a href="kontak_pelatih.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'kontak_pelatih.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                            <i class="fa-solid fa-user-tie text-base group-hover:scale-110 transition-transform"></i>
                            <span>Hubungi Pelatih</span>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </nav>
        </div>

            <?php if ($currentRole === 'admin' || $currentRole === 'headcoach'): ?>
             <!-- Extra Settings -->
            <div class="border-t border-dark-border/25 pt-4 flex flex-col gap-1">
                <?php if ($currentRole === 'admin'): ?>
                <a href="manajemen_user.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'manajemen_user.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                    <i class="fa-solid fa-users text-base group-hover:scale-110 transition-transform"></i>
                    <span>Manajemen User</span>
                </a>
                <a href="pengaturan_landing.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all group <?= $currentPage == 'pengaturan_landing.php' ? 'bg-brand-500/10 text-brand-500 border border-brand-500/20 shadow-md shadow-brand-500/5' : 'text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent' ?>">
                    <i class="fa-solid fa-sliders text-base group-hover:scale-110 transition-transform"></i>
                    <span>Pengaturan Website</span>
                </a>
                <?php endif; ?>
                <a href="index.php" target="_blank" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all text-dark-muted hover:text-white hover:bg-dark-border/40 border border-transparent group">
                    <i class="fa-solid fa-globe text-base group-hover:scale-110 transition-transform"></i>
                    <span>Lihat Website</span>
                </a>
            </div>
            <?php endif; ?>

            <!-- Footer Sidebar -->
            <div class="px-2 border-t border-dark-border/25 pt-4 mt-2">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center text-white text-xs font-black">
                        <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-white truncate max-w-[120px]"><?= htmlspecialchars($_SESSION['username']) ?></h4>
                        <p class="text-[9px] text-white/70 font-semibold uppercase tracking-wider"><?= htmlspecialchars($_SESSION['role']) ?></p>
                    </div>
                </div>
                <a href="logout.php" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-rose-500 hover:text-white flex items-center justify-center text-white/80 transition-all" title="Keluar">
                    <i class="fa-solid fa-right-from-bracket text-xs"></i>
                </a>
            </div>
        </div>
    </aside>

    <script>
        function toggleSidebarGroup(id) {
            const group = document.getElementById(id);
            const chevron = document.getElementById('chevron-' + id);
            if (group && chevron) {
                const isHidden = group.classList.contains('hidden');
                if (isHidden) {
                    group.classList.remove('hidden');
                    chevron.classList.add('rotate-180');
                } else {
                    group.classList.add('hidden');
                    chevron.classList.remove('rotate-180');
                }
            }
        }
    </script>

    <!-- Overlay for mobile sidebar -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-30 hidden md:hidden"></div>

    <!-- Main Content Area -->
    <main class="flex-1 p-4 md:p-8 overflow-y-auto max-h-screen">
        <div class="max-w-6xl mx-auto w-full">
            <?php if (isset($_SESSION['admin_user_id'])): ?>
                <div class="mb-6 p-4 rounded-xl border border-amber-500/20 bg-amber-500/10 text-amber-500 flex items-center justify-between backdrop-blur-md">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-user-secret text-lg animate-pulse"></i>
                        <span class="text-sm font-semibold">Mode Impersonasi: Anda sedang login sebagai <strong class="underline"><?= htmlspecialchars($_SESSION['username']) ?></strong> (Role: <?= htmlspecialchars(ucfirst($_SESSION['role'])) ?>)</span>
                    </div>
                    <a href="switch_back.php" class="bg-amber-500 hover:bg-amber-600 text-white font-bold text-[11px] uppercase tracking-wider px-3.5 py-1.5 rounded-lg transition-colors flex items-center gap-1.5">
                        <i class="fa-solid fa-right-from-bracket"></i> Kembali ke Admin
                    </a>
                </div>
            <?php endif; ?>
            <!-- Flash Message Container -->
            <?= showFlashMessage() ?>
