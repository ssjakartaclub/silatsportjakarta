<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

// Handle coach request submission
$successMessage = '';
$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'request_coach') {
        $nama_sekolah = trim($_POST['nama_sekolah']);
        $nama_kontak = trim($_POST['nama_kontak']);
        $no_whatsapp = trim($_POST['no_whatsapp']);
        $alamat = trim($_POST['alamat']);
        $maksud_tujuan = trim($_POST['maksud_tujuan']);

        if (empty($nama_sekolah) || empty($nama_kontak) || empty($no_whatsapp) || empty($alamat) || empty($maksud_tujuan)) {
            $errorMessage = 'Semua kolom formulir wajib diisi!';
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO pengajuan_pelatih (nama_sekolah, nama_kontak, no_whatsapp, alamat, maksud_tujuan, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
                $stmt->execute([$nama_sekolah, $nama_kontak, $no_whatsapp, $alamat, $maksud_tujuan]);
                $successMessage = 'Pengajuan Anda berhasil dikirim! Tim Silat Sport Jakarta akan segera menghubungi Anda melalui WhatsApp.';
            } catch (PDOException $e) {
                $errorMessage = 'Gagal mengirim pengajuan: ' . $e->getMessage();
            }
        }
    }
}

// Fetch settings
$settingsList = $db->query("SELECT setting_key, setting_value FROM ssj_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$siteTitle = $settingsList['site_title'] ?? 'Silat Sport Jakarta';
$siteDesc = $settingsList['site_description'] ?? 'Silat Sport Jakarta';
$heroHeading = $settingsList['hero_heading'] ?? 'Cetak Generasi Berprestasi';
$heroSub = $settingsList['hero_subheading'] ?? 'Penyedia pelatih pencak silat profesional';
$contactWa = $settingsList['contact_whatsapp'] ?? '628123456789';
$aboutText = $settingsList['about_text'] ?? 'SSJ Silat Club';
$socialInstagram = $settingsList['social_instagram'] ?? '';
$socialTiktok = $settingsList['social_tiktok'] ?? '';

$banners = isset($settingsList['landing_banners']) ? json_decode($settingsList['landing_banners'], true) : [];
$gallery = isset($settingsList['landing_gallery']) ? json_decode($settingsList['landing_gallery'], true) : [];
if (!is_array($banners)) $banners = [];
if (!is_array($gallery)) $gallery = [];

// Filter out invalid/non-existent/empty images (e.g. 68-byte placeholder files)
$banners = array_filter($banners, function($b) {
    if (empty($b['image'])) return false;
    $filePath = __DIR__ . '/assets/img/' . $b['image'];
    return file_exists($filePath) && filesize($filePath) > 100;
});
$banners = array_values($banners);

$gallery = array_filter($gallery, function($g) {
    if (empty($g['image'])) return false;
    $filePath = __DIR__ . '/assets/img/' . $g['image'];
    return file_exists($filePath) && filesize($filePath) > 100;
});
$gallery = array_values($gallery);


// Fetch stats
$statAtlet = $db->query("SELECT COUNT(*) FROM atlet WHERE status = 'Aktif'")->fetchColumn();
$statPelatih = $db->query("SELECT COUNT(*) FROM pelatih WHERE status = 'Aktif'")->fetchColumn();
$statCabang = $db->query("SELECT COUNT(*) FROM cabang")->fetchColumn();

// Fetch active head coaches
$headcoaches = $db->query("SELECT p.* FROM pelatih p JOIN users u ON p.id = u.pelatih_id WHERE u.role = 'headcoach'")->fetchAll();
if (empty($headcoaches)) {
    $fallback = $db->query("SELECT * FROM pelatih WHERE status = 'Aktif' ORDER BY id ASC LIMIT 1")->fetch();
    $headcoaches = $fallback ? [$fallback] : [];
}
$excludeIds = array_map(function($hc) { return (int)$hc['id']; }, $headcoaches);
if (empty($excludeIds)) {
    $excludeIds = [0];
}
$placeholders = implode(',', array_fill(0, count($excludeIds), '?'));
$coachesQuery = $db->prepare("SELECT * FROM pelatih WHERE status = 'Aktif' AND id NOT IN ($placeholders) ORDER BY nama_pelatih ASC LIMIT 6");
$coachesQuery->execute($excludeIds);
$coaches = $coachesQuery->fetchAll();

// Fetch branches
$branches = $db->query("SELECT * FROM cabang ORDER BY tipe DESC, nama_cabang ASC LIMIT 9")->fetchAll();

// Fetch recent achievements with cabang (from many-to-many relationship)
$achievements = $db->query("SELECT p.*, p.id_atlet, a.nama_atlet, a.foto, 
                             (SELECT GROUP_CONCAT(c.nama_cabang SEPARATOR ', ') 
                              FROM atlet_cabang ac 
                              JOIN cabang c ON ac.id_cabang = c.id 
                              WHERE ac.id_atlet = a.id) as nama_cabang
                            FROM pertandingan p 
                            JOIN atlet a ON p.id_atlet = a.id 
                            WHERE p.prestasi IN ('Juara 1', 'Juara 2', 'Juara 3') 
                              AND EXISTS (SELECT 1 FROM atlet_cabang ac JOIN cabang c ON ac.id_cabang = c.id WHERE ac.id_atlet = a.id)
                            ORDER BY p.tanggal DESC LIMIT 10")->fetchAll();

// Format Rupiah helper
if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }
}

require_once __DIR__ . '/includes/public_header.php';
?>

    <main class="flex-grow">
        
        <?php if (!empty($banners)): ?>
        <section id="home" class="relative w-full aspect-[16/9] md:aspect-[21/9] bg-slate-950 overflow-hidden border-b border-slate-100">
            <div id="hero-slider" class="relative w-full h-full">
                <?php foreach ($banners as $idx => $slide): ?>
                    <div class="hero-slide absolute inset-0 w-full h-full transition-opacity duration-1000 ease-in-out opacity-0 <?= $idx === 0 ? 'opacity-100 z-10' : 'z-0' ?>" data-index="<?= $idx ?>">
                        <img src="assets/img/<?= htmlspecialchars($slide['image']) ?>" alt="Slide Image" class="w-full h-full object-cover">
                    </div>
                <?php endforeach; ?>
            </div>

            <button onclick="prevSlide()" class="absolute left-4 top-1/2 -translate-y-1/2 w-10 h-10 lg:w-12 lg:h-12 bg-white/15 hover:bg-brand-600 text-white rounded-full flex items-center justify-center backdrop-blur-sm z-30 transition-all border border-white/10">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button onclick="nextSlide()" class="absolute right-4 top-1/2 -translate-y-1/2 w-10 h-10 lg:w-12 lg:h-12 bg-white/15 hover:bg-brand-600 text-white rounded-full flex items-center justify-center backdrop-blur-sm z-30 transition-all border border-white/10">
                <i class="fa-solid fa-chevron-right"></i>
            </button>

            <div class="absolute bottom-6 left-0 right-0 flex justify-center gap-2 z-30">
                <?php foreach ($banners as $idx => $slide): ?>
                    <button onclick="goToSlide(<?= $idx ?>)" class="hero-dot w-3 h-3 rounded-full bg-white/30 border border-white/20 transition-all duration-300 <?= $idx === 0 ? 'bg-brand-500 w-8' : '' ?>" data-index="<?= $idx ?>"></button>
                <?php endforeach; ?>
            </div>
        </section>


        <?php else: ?>
        <section id="home" class="relative py-20 lg:py-32 overflow-hidden gradient-bg bg-white border-b border-slate-100">
            <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-brand-500/5 blur-3xl"></div>
            <div class="absolute left-10 bottom-10 w-80 h-80 rounded-full bg-indigo-500/5 blur-3xl"></div>
            
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                    <div class="lg:col-span-7 space-y-6 text-center lg:text-left">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-black bg-brand-50 text-brand-600 border border-brand-100 uppercase tracking-widest mx-auto lg:mx-0">
                            <i class="fa-solid fa-fire-flame-curved"></i>
                            Silat Sport Jakarta
                        </span>
                        
                        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black text-slate-900 tracking-tight leading-tight">
                            <?= htmlspecialchars($heroHeading) ?>
                        </h1>
                        
                        <p class="text-base sm:text-lg text-slate-600 max-w-xl mx-auto lg:mx-0 leading-relaxed">
                            <?= htmlspecialchars($heroSub) ?>
                        </p>
                        

                    </div>

                    <div class="lg:col-span-5 flex justify-center">
                        <div class="relative w-72 h-72 sm:w-80 sm:h-80 lg:w-96 lg:h-96 rounded-3xl bg-gradient-to-br from-brand-500 to-brand-700 p-8 shadow-2xl flex flex-col justify-between overflow-hidden group">
                            <div class="absolute -inset-full bg-gradient-to-r from-transparent via-white/10 to-transparent transform rotate-45 translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-1000"></div>
                            
                            <div class="flex justify-between items-start">
                                <div class="w-16 h-16 rounded-2xl bg-white p-2 border border-brand-300 shadow-md">
                                    <img src="assets/img/logo_ssj.png" alt="Logo SSJ" class="w-full h-full object-cover">
                                </div>
                                <span class="bg-white/10 border border-white/20 text-white text-[10px] font-black uppercase tracking-widest px-3 py-1 rounded-full">EST. 2023</span>
                            </div>
                            
                            <div class="space-y-2 relative z-10">
                                <h3 class="text-2xl font-black text-white leading-tight">Wadah Pembinaan Atlet Pencak Silat Indonesia</h3>
                                <p class="text-xs text-brand-100 leading-relaxed">Mendidik fisik, melatih teknik, membangun kedisiplinan dan mental juara sejati.</p>
                            </div>
                            
                            <div class="absolute -right-16 -bottom-16 w-48 h-48 rounded-full bg-white/5 border border-white/10"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <section class="bg-white border-b border-slate-100 py-10 shadow-sm relative z-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-3 gap-6 text-center">
                    <div class="space-y-1">
                        <h4 class="text-2xl sm:text-4xl font-black text-brand-600"><?= $statAtlet ?>+</h4>
                        <p class="text-xs sm:text-sm font-semibold text-slate-500 uppercase tracking-wider">Atlet Aktif</p>
                    </div>
                    <div class="border-x border-slate-100 space-y-1">
                        <h4 class="text-2xl sm:text-4xl font-black text-brand-600"><?= $statPelatih ?>+</h4>
                        <p class="text-xs sm:text-sm font-semibold text-slate-500 uppercase tracking-wider">Pelatih Aktif</p>
                    </div>
                    <div class="space-y-1">
                        <h4 class="text-2xl sm:text-4xl font-black text-brand-600"><?= $statCabang ?>+</h4>
                        <p class="text-xs sm:text-sm font-semibold text-slate-500 uppercase tracking-wider">Cabang Sekolah & Klub</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="about" class="py-20 bg-slate-50 relative overflow-hidden">
            <div class="absolute -right-32 -top-32 w-64 h-64 bg-brand-500/5 rounded-full blur-3xl"></div>
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-8 relative z-10">
                <div class="space-y-3">
                    <span class="text-xs font-black text-brand-600 uppercase tracking-widest block">Profil Organisasi</span>
                    <h2 class="text-3xl font-black text-slate-900 tracking-tight">Tentang Silat Sport Jakarta</h2>
                    <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
                </div>
                <p class="text-base text-slate-600 leading-relaxed text-center max-w-3xl mx-auto">
                    <?= nl2br(htmlspecialchars(mb_strimwidth($aboutText, 0, 300, "..."))) ?>
                </p>
                <div class="pt-4">
                    <a href="tentang_kami.php" class="inline-flex items-center gap-2 bg-slate-900 hover:bg-brand-600 text-white font-bold text-xs px-6 py-3.5 rounded-xl transition-all shadow-md hover:scale-[1.02]">
                        <span>Baca Selengkapnya</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </section>

        <section id="branches" class="py-20 bg-white border-y border-slate-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
                <div class="text-center space-y-3">
                    <span class="text-xs font-black text-brand-600 uppercase tracking-widest block">Lokasi Latihan</span>
                    <h2 class="text-3xl font-black text-slate-900 tracking-tight">Cabang & Sekolah Kerja Sama</h2>
                    <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
                    <p class="text-sm text-slate-500 max-w-lg mx-auto">Silat Sport Jakarta mengajar di puluhan sekolah mitra (Ekstrakurikuler) serta cabang latihan klub umum.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php if (empty($branches)): ?>
                        <p class="text-sm text-slate-500 text-center col-span-3 py-6">Belum ada lokasi cabang terdata.</p>
                    <?php else: ?>
                        <?php foreach ($branches as $branch): ?>
                            <div class="p-6 rounded-2xl border border-slate-100 bg-slate-50 shadow-sm flex flex-col justify-between hover:shadow-md hover:border-brand-500/20 transition-all">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <?php if ($branch['tipe'] === 'Klub'): ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-indigo-50 text-indigo-600 border border-indigo-100">Klub Umum</span>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 text-emerald-600 border border-emerald-100">Sekolah</span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 class="text-base font-bold text-slate-900"><?= htmlspecialchars($branch['nama_cabang']) ?></h4>
                                    <?php if (!empty($branch['lokasi'])): ?>
                                        <p class="text-xs text-slate-500 flex items-start gap-1.5 mt-2">
                                            <i class="fa-solid fa-location-dot text-brand-500 mt-0.5 text-xs"></i>
                                            <span><?= htmlspecialchars($branch['lokasi']) ?></span>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($branch['hari_latihan'])): ?>
                                    <div class="text-[11px] text-slate-500 font-bold flex flex-col gap-1 mt-3 pt-3 border-t border-slate-100/60">
                                        <div class="flex items-center gap-1.5">
                                            <i class="fa-solid fa-calendar-days text-brand-500 text-xs"></i>
                                            <span>Hari Latihan: <?= htmlspecialchars($branch['hari_latihan']) ?></span>
                                        </div>
                                        <?php if (!empty($branch['jam_mulai']) && !empty($branch['jam_selesai'])): ?>
                                            <div class="flex items-center gap-1.5">
                                                <i class="fa-solid fa-clock text-brand-500 text-xs"></i>
                                                <span>Jam Latihan: <?= date('H:i', strtotime($branch['jam_mulai'])) ?> - <?= date('H:i', strtotime($branch['jam_selesai'])) ?> WIB</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="flex items-center gap-1 text-[11px] text-slate-500 font-semibold mt-4">
                                        <i class="fa-solid fa-yin-yang text-brand-500 text-xs"></i>
                                        <span>Program Pembinaan SSJ</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section id="coaches" class="py-20 bg-slate-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
                <div class="text-center space-y-3">
                    <span class="text-xs font-black text-brand-600 uppercase tracking-widest block">Tim Pelatih</span>
                    <h2 class="text-3xl font-black text-slate-900 tracking-tight">Dewan Pelatih</h2>
                    <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
                    <p class="text-sm text-slate-500 max-w-lg mx-auto">Kami dipandu oleh dewan pelatih pencak silat profesional.</p>
                </div>

                <?php if (!empty($headcoaches)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 justify-items-center">
                    <?php foreach ($headcoaches as $hc): ?>
                    <div class="relative bg-slate-900 border border-slate-800 rounded-3xl p-8 w-full max-w-xl shadow-2xl flex flex-col sm:flex-row items-center gap-6 overflow-hidden group cursor-pointer transition-transform duration-300 hover:-translate-y-1 hover:shadow-brand-500/5 hover:border-brand-500/20"
                         data-nama="<?= htmlspecialchars($hc['nama_pelatih']) ?>"
                         data-foto="<?= !empty($hc['foto']) && file_exists(__DIR__ . 'assets/img/' . $hc['foto']) ? 'assets/img/' . htmlspecialchars($hc['foto']) : '' ?>"
                         data-spesialisasi="<?= htmlspecialchars($hc['spesialisasi'] ?: 'Pelatih Utama') ?>"
                         data-bio="<?= htmlspecialchars($hc['bio'] ?? 'Kepala Pelatih Silat Sport Jakarta.') ?>"
                         data-role="Head Coach"
                         onclick="openCoachModal(this)">
                        <div class="absolute -right-24 -bottom-24 w-48 h-48 rounded-full bg-brand-500/10 blur-3xl group-hover:bg-brand-500/15 transition-all duration-300"></div>
                        <div class="absolute -left-16 -top-16 w-32 h-32 rounded-full bg-brand-600/5 blur-2xl"></div>

                        <?php if (!empty($hc['foto']) && file_exists(__DIR__ . 'assets/img/' . $hc['foto'])): ?>
                            <img src="assets/img/<?= htmlspecialchars($hc['foto']) ?>" class="w-28 h-28 sm:w-32 sm:h-32 rounded-2xl object-cover border-2 border-brand-500/30 shadow-xl group-hover:scale-[1.03] transition-transform duration-300 flex-shrink-0" alt="Foto Head Coach">
                        <?php else: ?>
                            <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-2xl bg-brand-950 border border-brand-500/30 flex items-center justify-center text-4xl text-brand-500 shadow-xl flex-shrink-0">
                                <i class="fa-solid fa-yin-yang animate-spin-slow"></i>
                            </div>
                        <?php endif; ?>

                        <div class="flex-grow space-y-2 text-center sm:text-left relative z-10">
                            <div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-brand-500/10 text-brand-400 border border-brand-500/20">
                                    <i class="fa-solid fa-crown text-brand-500"></i> Head Coach
                                </span>
                                <h3 class="text-xl font-black text-white mt-2.5 tracking-tight"><?= htmlspecialchars($hc['nama_pelatih']) ?></h3>
                                <p class="text-xs text-brand-400 font-semibold mt-0.5"><?= htmlspecialchars($hc['spesialisasi'] ?: 'Pelatih Utama') ?></p>
                            </div>
                            <?php if (!empty($hc['bio'])): ?>
                            <p class="text-[11px] text-slate-400 leading-relaxed line-clamp-1"><?= htmlspecialchars($hc['bio']) ?></p>
                            <?php endif; ?>
                            <span class="inline-flex items-center gap-1 text-[10px] text-brand-500/60 font-semibold mt-1">
                                <i class="fa-solid fa-circle-info text-[8px]"></i> Klik untuk lihat detail
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php if (empty($coaches)): ?>
                        <p class="text-sm text-slate-500 text-center col-span-3 py-6">Daftar pelatih belum tersedia.</p>
                    <?php else: ?>
                        <?php foreach ($coaches as $coach): ?>
                            <div class="p-5 rounded-2xl border border-slate-100 bg-white shadow-sm flex items-center gap-4 hover:shadow-md hover:border-brand-500/20 transition-all cursor-pointer hover:-translate-y-0.5 duration-200"
                                 data-nama="<?= htmlspecialchars($coach['nama_pelatih']) ?>"
                                 data-foto="<?= !empty($coach['foto']) && file_exists(__DIR__ . '/assets/img/' . $coach['foto']) ? 'assets/img/' . htmlspecialchars($coach['foto']) : '' ?>"
                                 data-spesialisasi="<?= htmlspecialchars($coach['spesialisasi'] ?? 'Coach') ?>"
                                 data-bio="<?= htmlspecialchars($coach['bio'] ?? 'Pelatih Silat Sport Jakarta.') ?>"
                                 data-role="Coach"
                                 onclick="openCoachModal(this)">
                                <?php if (!empty($coach['foto']) && file_exists(__DIR__ . '/assets/img/' . $coach['foto'])): ?>
                                    <img src="assets/img/<?= htmlspecialchars($coach['foto']) ?>" class="w-16 h-16 rounded-xl object-cover border border-brand-100 shadow-sm flex-shrink-0" alt="<?= htmlspecialchars($coach['nama_pelatih']) ?>">
                                <?php else: ?>
                                    <div class="w-16 h-16 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-xl font-black border border-brand-100 flex-shrink-0">
                                        <i class="fa-solid fa-yin-yang"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <h4 class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($coach['nama_pelatih']) ?></h4>
                                    <p class="text-[11px] text-slate-400 mt-0.5 truncate"><?= htmlspecialchars($coach['spesialisasi'] ?? 'Coach') ?></p>
                                    <span class="text-[9px] text-brand-500/50 font-semibold">Klik untuk detail →</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <div id="coach-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm" onclick="if(event.target === this) closeCoachModal();">
            <div class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-100 transform scale-95 opacity-0 transition-all duration-300 flex flex-col" id="coach-modal-content">
                <div class="relative bg-slate-900 text-white p-8 flex flex-col items-center text-center overflow-hidden">
                    <div class="absolute -right-16 -bottom-16 w-36 h-36 rounded-full bg-brand-500/10 blur-2xl"></div>
                    <button onclick="closeCoachModal()" class="absolute top-4 right-4 text-white/70 hover:text-white transition-colors w-8 h-8 flex items-center justify-center rounded-full hover:bg-white/10">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                    <div id="modal-img-container" class="mb-4">
                        </div>
                    <h3 id="modal-nama" class="text-2xl font-black tracking-tight">Nama Pelatih</h3>
                    <span id="modal-role" class="inline-block mt-3 bg-brand-500/20 text-brand-300 text-[10px] px-3 py-1 rounded-full font-black uppercase tracking-wider">Role</span>
                </div>
                <div class="p-6 space-y-5 overflow-y-auto max-h-[50vh]">
                    <div>
                        <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest">Spesialisasi / Keahlian</h4>
                        <p id="modal-spesialisasi" class="text-sm font-semibold text-slate-800 mt-1.5">Spesialisasi</p>
                    </div>
                    <hr class="border-slate-100">
                    <div>
                        <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest">Informasi &amp; Biografi</h4>
                        <div id="modal-bio" class="text-sm text-slate-600 mt-2 leading-relaxed whitespace-pre-line">Bio</div>
                    </div>
                </div>
            </div>
        </div>

        <div id="photo-lightbox" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/90 backdrop-blur-sm" onclick="closeCoachLightbox()">
            <button onclick="closeCoachLightbox()" class="absolute top-5 right-5 text-white/70 hover:text-white w-10 h-10 flex items-center justify-center rounded-full bg-white/10 hover:bg-white/20 transition-all">
                <i class="fa-solid fa-xmark text-xl"></i>
            </button>
            <img id="coach-lightbox-img" src="" alt="" class="max-w-[90vw] max-h-[90vh] rounded-2xl object-contain shadow-2xl border border-white/10">
        </div>

        <script>
            function openCoachModal(element) {
                const nama = element.getAttribute('data-nama');
                const foto = element.getAttribute('data-foto');
                const spesialisasi = element.getAttribute('data-spesialisasi');
                const bio = element.getAttribute('data-bio');
                const role = element.getAttribute('data-role');

                const modal = document.getElementById('coach-modal');
                const content = document.getElementById('coach-modal-content');
                
                document.getElementById('modal-nama').textContent = nama;
                document.getElementById('modal-role').textContent = role;
                document.getElementById('modal-spesialisasi').textContent = spesialisasi || '-';
                document.getElementById('modal-bio').textContent = bio || 'Belum ada deskripsi biografi.';

                const imgContainer = document.getElementById('modal-img-container');
                if (foto) {
                    imgContainer.innerHTML = `<div class="relative group/photo cursor-zoom-in" onclick="event.stopPropagation(); openCoachLightbox('${foto}')" title="Klik untuk perbesar foto">
                        <img src="${foto}" class="w-36 h-36 rounded-2xl object-cover border-2 border-brand-500/30 shadow-xl transition-transform duration-200 group-hover/photo:scale-[1.03]" alt="">
                        <div class="absolute inset-0 rounded-2xl bg-black/0 group-hover/photo:bg-black/25 flex items-center justify-center transition-all duration-200">
                            <i class="fa-solid fa-magnifying-glass-plus text-white text-xl opacity-0 group-hover/photo:opacity-100 transition-opacity duration-200"></i>
                        </div>
                    </div>`;
                } else {
                    imgContainer.innerHTML = `
                        <div class="w-36 h-36 rounded-2xl bg-brand-950 border border-brand-500/30 flex items-center justify-center text-4xl text-brand-500 shadow-lg">
                            <i class="fa-solid fa-yin-yang"></i>
                        </div>`;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => {
                    content.classList.remove('scale-95', 'opacity-0');
                    content.classList.add('scale-100', 'opacity-100');
                }, 10);
            }

            function closeCoachModal() {
                const modal = document.getElementById('coach-modal');
                const content = document.getElementById('coach-modal-content');

                content.classList.remove('scale-100', 'opacity-100');
                content.classList.add('scale-95', 'opacity-0');
                setTimeout(() => {
                    modal.classList.remove('flex');
                    modal.classList.add('hidden');
                }, 300);
            }

            function openCoachLightbox(src) {
                const lb = document.getElementById('photo-lightbox');
                const img = document.getElementById('coach-lightbox-img');
                img.src = src;
                lb.classList.remove('hidden');
                lb.classList.add('flex');
            }

            function closeCoachLightbox() {
                const lb = document.getElementById('photo-lightbox');
                lb.classList.add('hidden');
                lb.classList.remove('flex');
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeCoachModal();
                    closeCoachLightbox();
                }
            });
        </script>

        <section id="achievements" class="py-20 bg-white border-y border-slate-100">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
                <div class="text-center space-y-3">
                    <span class="text-xs font-black text-brand-600 uppercase tracking-widest block">Prestasi Turnamen</span>
                    <h2 class="text-3xl font-black text-slate-900 tracking-tight">Prestasi Kejuaraan Terbaru</h2>
                    <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
                    <p class="text-sm text-slate-500 max-w-lg mx-auto">Rekam jejak prestasi kejuaraan atlet Silat Sport Jakarta.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php if (empty($achievements)): ?>
                        <p class="text-sm text-slate-500 text-center col-span-4 py-6">Belum ada daftar prestasi turnamen.</p>
                    <?php else: ?>
                        <?php foreach ($achievements as $ach): 
                            $medalColor = 'text-slate-400 bg-slate-50 border-slate-200/50';
                            if ($ach['prestasi'] === 'Juara 1') $medalColor = 'text-amber-500 bg-amber-50 border-amber-100';
                            elseif ($ach['prestasi'] === 'Juara 2') $medalColor = 'text-slate-400 bg-slate-100 border-slate-200';
                            elseif ($ach['prestasi'] === 'Juara 3') $medalColor = 'text-amber-800 bg-amber-50 border-amber-200/50';
                        ?>
                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-5 shadow-sm space-y-3 flex flex-col justify-between hover:shadow-md hover:border-brand-500/30 transition-all cursor-pointer group" onclick="openAtletModal(<?= (int)$ach['id_atlet'] ?>)" title="Lihat profil <?= htmlspecialchars($ach['nama_atlet']) ?>">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider border <?= $medalColor ?>">
                                                <i class="fa-solid fa-medal"></i>
                                                <?= htmlspecialchars($ach['prestasi']) ?>
                                            </span>
                                            <?php if (isset($ach['pesilat_terbaik']) && $ach['pesilat_terbaik'] == 1): ?>
                                                <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-500 text-slate-900 border border-amber-300" title="Pesilat Terbaik">
                                                    <i class="fa-solid fa-crown text-[8px]"></i> Terbaik
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-[10px] text-slate-400 font-semibold"><?= date('M Y', strtotime($ach['tanggal'])) ?></span>
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-900"><?= htmlspecialchars($ach['nama_atlet']) ?></h4>
                                    <p class="text-[9px] font-black text-brand-600 uppercase tracking-widest leading-none mt-1"><?= htmlspecialchars($ach['nama_cabang'] ?? 'Cabang Terhapus') ?></p>
                                    <p class="text-[11px] text-slate-500 font-semibold leading-tight mt-1.5"><?= htmlspecialchars($ach['nama_pertandingan']) ?></p>
                                </div>
                                <div class="border-t border-slate-200/60 pt-2.5 flex items-center justify-between text-[10px] text-slate-400 font-semibold">
                                    <span>Kategori: <?= htmlspecialchars($ach['kategori']) ?></span>
                                    <span>Kelas: <?= htmlspecialchars($ach['kelas']) ?></span>
                                </div>
                                <div class="flex items-center justify-end">
                                    <span class="text-[9px] font-bold text-brand-500 uppercase tracking-wide opacity-0 group-hover:opacity-100 transition-opacity flex items-center gap-1"><i class="fa-solid fa-user-circle"></i> Lihat Profil</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="text-center pt-8">
                    <a href="prestasi.php" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-6 py-3.5 rounded-xl shadow-lg shadow-brand-500/10 active:scale-[0.98] transition-all font-semibold">
                        <i class="fa-solid fa-trophy"></i>
                        <span>Lihat Semua Prestasi</span>
                    </a>
                </div>
            </div>
        </section>

        <div id="atlet-modal" class="fixed inset-0 z-[90] hidden items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm" onclick="if(event.target === this) closeAtletModal();">
            <div id="atlet-modal-content" class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 transform scale-95 opacity-0 transition-all duration-300 flex flex-col max-h-[90vh] overflow-hidden">
                <div id="atlet-modal-header" class="relative bg-slate-900 text-white p-6 sm:p-8 overflow-hidden flex-shrink-0">
                    <div class="absolute -right-16 -bottom-16 w-48 h-48 rounded-full bg-brand-500/10 blur-3xl"></div>
                    <button onclick="closeAtletModal()" class="absolute top-4 right-4 text-white/70 hover:text-white transition-colors w-9 h-9 flex items-center justify-center rounded-full hover:bg-white/10 z-10">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 relative z-10">
                        <div id="atlet-modal-foto" class="w-24 h-24 rounded-2xl bg-brand-950 border border-brand-500/30 flex items-center justify-center text-3xl text-brand-500 shadow-lg flex-shrink-0">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div class="text-center sm:text-left space-y-2">
                            <h3 id="atlet-modal-nama" class="text-2xl font-black tracking-tight">Memuat...</h3>
                            <div class="flex flex-wrap gap-2 justify-center sm:justify-start">
                                <span id="atlet-modal-sabuk" class="inline-block text-[10px] px-3 py-1 rounded-full font-black uppercase tracking-wider bg-white/10 text-white">Sabuk</span>
                                <span id="atlet-modal-status" class="inline-block text-[10px] px-3 py-1 rounded-full font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300">Status</span>
                            </div>
                            <p id="atlet-modal-cabang" class="text-[11px] text-brand-300 font-bold uppercase tracking-wide"></p>
                        </div>
                    </div>
                    <div id="atlet-modal-stats" class="mt-4 flex flex-wrap items-center justify-center sm:justify-start gap-x-4 gap-y-2 text-xs bg-white/5 border border-white/10 rounded-xl py-2 px-4 relative z-10 w-fit mx-auto sm:mx-0">
                        <span class="text-white"><strong id="stat-total">-</strong> Kejuaraan</span>
                        <span class="text-white/20">|</span>
                        <span class="text-amber-400 font-bold">🥇 <span id="stat-juara1">-</span> <span class="text-[10px] text-slate-400 font-normal">Juara 1</span></span>
                        <span class="text-white/20">|</span>
                        <span class="text-slate-300 font-bold">🥈 <span id="stat-juara2">-</span> <span class="text-[10px] text-slate-400 font-normal">Juara 2</span></span>
                        <span class="text-white/20">|</span>
                        <span class="text-orange-500 font-bold">🥉 <span id="stat-juara3">-</span> <span class="text-[10px] text-slate-400 font-normal">Juara 3</span></span>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3 px-6 sm:px-8 py-4 border-b border-slate-100 flex-shrink-0 bg-slate-50">
                    <div class="text-center">
                        <p class="text-[9px] text-slate-400 uppercase tracking-widest font-bold mb-0.5">Usia</p>
                        <p id="atlet-modal-umur" class="text-sm font-black text-slate-800">-</p>
                    </div>
                    <div class="text-center border-x border-slate-200">
                        <p class="text-[9px] text-slate-400 uppercase tracking-widest font-bold mb-0.5">Kategori</p>
                        <p id="atlet-modal-kategori" class="text-sm font-black text-slate-800">-</p>
                    </div>
                    <div class="text-center">
                        <p class="text-[9px] text-slate-400 uppercase tracking-widest font-bold mb-0.5">Jenis Kelamin</p>
                        <p id="atlet-modal-jk" class="text-sm font-black text-slate-800">-</p>
                    </div>
                </div>
                <div class="flex-1 overflow-y-auto p-6 sm:p-8 space-y-3">
                    <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Riwayat Kejuaraan</h4>
                    <div id="atlet-modal-history">
                        <div class="text-center py-8 text-slate-400">
                            <i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i>
                            <p class="text-xs">Memuat data...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="atlet-photo-lightbox" class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" onclick="closeAtletPhotoLightbox();">
            <button onclick="closeAtletPhotoLightbox()" class="absolute top-4 right-4 text-white/70 hover:text-white transition-colors w-9 h-9 flex items-center justify-center rounded-full hover:bg-white/10 z-10">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
            <img id="atlet-photo-lightbox-img" src="" class="max-w-full max-h-[90vh] rounded-2xl object-contain shadow-2xl border border-white/10 transform scale-95 opacity-0 transition-all duration-300" alt="Foto Lengkap Atlet">
        </div>

        <?php if (!empty($gallery)): ?>
        <section id="gallery" class="py-20 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
                <div class="text-center space-y-3">
                    <span class="text-xs font-black text-brand-600 uppercase tracking-widest block">Dokumentasi Kegiatan</span>
                    <h2 class="text-3xl font-black text-slate-900 tracking-tight">Galeri Kegiatan Latihan</h2>
                    <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
                    <p class="text-sm text-slate-500 max-w-lg mx-auto">Melihat lebih dekat keseruan, kedisiplinan, dan kekompakan latihan atlet Silat Sport Jakarta di berbagai cabang.</p>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    <?php 
                    $limitedGallery = array_slice($gallery, 0, 8);
                    foreach ($limitedGallery as $idx => $g): 
                    ?>
                        <div class="group relative aspect-[4/3] rounded-2xl overflow-hidden shadow-sm hover:shadow-lg transition-all border border-slate-100 cursor-pointer" onclick="openLightbox(<?= $idx ?>)">
                            <img src="assets/img/<?= htmlspecialchars($g['image']) ?>" alt="Gallery Image" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 animate-fade-in">
                            
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 p-4 flex flex-col justify-end">
                                <p class="text-xs font-bold text-white leading-snug"><?= htmlspecialchars($g['caption'] ?: '') ?></p>
                                <span class="text-[9px] text-brand-400 font-bold uppercase tracking-wider mt-1 flex items-center gap-1">
                                    <i class="fa-solid fa-magnifying-glass-plus"></i> Perbesar
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center pt-8">
                    <a href="galeri.php" class="inline-flex items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs px-6 py-3.5 rounded-xl shadow-lg shadow-brand-500/10 active:scale-[0.98] transition-all">
                        <i class="fa-solid fa-images"></i>
                        <span>Lihat Semua Galeri</span>
                    </a>
                </div>
            </div>
        </section>

        <div id="lightbox" class="fixed inset-0 bg-black/95 backdrop-blur-md z-[100] hidden items-center justify-center p-4">
            <button onclick="closeLightbox()" class="absolute top-6 right-6 text-white/70 hover:text-white text-3xl transition-colors z-20">
                <i class="fa-solid fa-xmark"></i>
            </button>
            
            <button onclick="prevLightbox()" class="absolute left-4 sm:left-6 text-white/70 hover:text-white text-3xl transition-colors hover:scale-110 active:scale-95 bg-slate-900/50 p-3 rounded-full hover:bg-slate-800/80 z-20">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            
            <button onclick="nextLightbox()" class="absolute right-4 sm:right-6 text-white/70 hover:text-white text-3xl transition-colors hover:scale-110 active:scale-95 bg-slate-900/50 p-3 rounded-full hover:bg-slate-800/80 z-20">
                <i class="fa-solid fa-chevron-right"></i>
            </button>

            <div class="max-w-4xl w-full flex flex-col items-center gap-4 relative">
                <img id="lightbox-img" src="" alt="Zoomed Image" class="max-h-[80vh] w-auto max-w-full rounded-2xl shadow-2xl object-contain border border-white/10 select-none">
                <p id="lightbox-caption" class="text-sm font-bold text-slate-200 text-center max-w-xl leading-relaxed"></p>
            </div>
        </div>
        <?php endif; ?>

        <section id="hire" class="py-20 bg-slate-50 relative overflow-hidden">
            <div class="absolute -left-20 -top-20 w-80 h-80 rounded-full bg-brand-500/5 blur-3xl"></div>
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
                <div class="bg-white border border-slate-100 rounded-3xl p-10 md:p-12 shadow-xl space-y-6 max-w-2xl mx-auto">
                    <span class="text-xs font-black text-brand-600 uppercase tracking-widest block">Mitra & Kerjasama</span>
                    <h3 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">Butuh Pelatih Silat Profesional?</h3>
                    <div class="w-12 h-1 bg-brand-500 mx-auto rounded-full"></div>
                    <p class="text-sm text-slate-500 leading-relaxed">Kami membuka program kerjasama ekstrakurikuler sekolah, instansi, perusahaan, maupun bimbingan privat khusus dengan kurikulum prestasi teruji.</p>
                    <div class="pt-4 flex justify-center">
                        <button onclick="openCollabModal()" class="bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs px-8 py-4 rounded-xl shadow-lg shadow-brand-500/20 active:scale-[0.98] transition-all flex items-center gap-2">
                            <i class="fa-solid fa-file-signature"></i>
                            <span>Isi Formulir Pengajuan Pelatih</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <div id="collab-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[100] hidden items-center justify-center p-4">
            <div class="bg-white border border-slate-100 rounded-3xl p-6 sm:p-8 shadow-2xl w-full max-w-xl relative animate-zoom-in max-h-[90vh] overflow-y-auto">
                <button onclick="closeCollabModal()" class="absolute top-6 right-6 text-slate-400 hover:text-slate-650 text-xl transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                </button>
                
                <div class="space-y-6">
                    <div class="text-center space-y-2">
                        <span class="text-xs font-black text-brand-600 uppercase tracking-widest block">FORMULIR PENGAJUAN</span>
                        <h3 class="text-xl font-black text-slate-900 tracking-tight">Kemitraan Pelatih SSJ</h3>
                        <p class="text-[11px] text-slate-500 max-w-xs mx-auto">Silakan isi detail di bawah ini. Tim kami akan segera menghubungi Anda melalui WhatsApp.</p>
                    </div>

                    <?php if (!empty($successMessage)): ?>
                        <div class="p-4 bg-emerald-50 border border-emerald-100 text-emerald-800 text-xs font-bold rounded-xl flex items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-check text-base"></i>
                            <span><?= htmlspecialchars($successMessage) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errorMessage)): ?>
                        <div class="p-4 bg-rose-50 border border-rose-100 text-rose-800 text-xs font-bold rounded-xl flex items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-xmark text-base"></i>
                            <span><?= htmlspecialchars($errorMessage) ?></span>
                        </div>
                    <?php endif; ?>

                    <form action="index.php" method="POST" class="space-y-4">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                        <input type="hidden" name="action" value="request_coach">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Sekolah / Instansi / Individu</label>
                                <input type="text" name="nama_sekolah" placeholder="Contoh: SMPN 12 Jakarta" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Kontak Person</label>
                                <input type="text" name="nama_kontak" placeholder="Contoh: Budi Gunawan" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nomor WhatsApp Aktif</label>
                            <input type="text" name="no_whatsapp" placeholder="Contoh: 081234567890" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Alamat / Lokasi Latihan</label>
                            <textarea name="alamat" rows="2" placeholder="Alamat lengkap lokasi..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required></textarea>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Maksud & Keterangan</label>
                            <textarea name="maksud_tujuan" rows="3" placeholder="Kebutuhan eskul silat untuk 30 siswa SMP, latihan seminggu 2 kali..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all placeholder:text-slate-400" required></textarea>
                        </div>

                        <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-extrabold text-xs py-3.5 rounded-xl shadow-lg shadow-brand-500/10 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Kirim Pengajuan Sekarang</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </main>

    <script>
        function openAtletModal(atletId) {
            const modal   = document.getElementById('atlet-modal');
            const content = document.getElementById('atlet-modal-content');

            // Reset state
            document.getElementById('atlet-modal-nama').textContent    = 'Memuat...';
            document.getElementById('atlet-modal-cabang').textContent   = '';
            document.getElementById('atlet-modal-sabuk').textContent    = '—';
            document.getElementById('atlet-modal-status').textContent   = '—';
            document.getElementById('atlet-modal-umur').textContent     = '—';
            document.getElementById('atlet-modal-kategori').textContent = '—';
            document.getElementById('atlet-modal-jk').textContent       = '—';
            document.getElementById('stat-total').textContent           = '—';
            document.getElementById('stat-juara1').textContent          = '—';
            document.getElementById('stat-juara2').textContent          = '—';
            document.getElementById('stat-juara3').textContent          = '—';
            document.getElementById('atlet-modal-foto').innerHTML       = '<i class="fa-solid fa-spinner fa-spin text-brand-500 text-3xl"></i>';
            document.getElementById('atlet-modal-history').innerHTML    =
                '<div class="text-center py-8 text-slate-400"><i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i><p class="text-xs">Memuat data...</p></div>';

            // Show modal
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            setTimeout(() => {
                content.classList.remove('scale-95', 'opacity-0');
                content.classList.add('scale-100', 'opacity-100');
            }, 10);

            // Fetch data
            fetch('api/atlet_profile.php?id=' + atletId)
                .then(res => res.json())
                .then(data => {
                    if (data.error) {
                        document.getElementById('atlet-modal-nama').textContent = 'Data tidak ditemukan';
                        return;
                    }
                    const a = data.atlet;
                    const s = data.stats;

                    // Header
                    document.getElementById('atlet-modal-nama').textContent = a.nama_atlet;
                    document.getElementById('atlet-modal-cabang').textContent = a.cabang_latihan ? '📍 ' + a.cabang_latihan : '';

                    // Belt badge — use hex color if available
                    const sabukEl = document.getElementById('atlet-modal-sabuk');
                    sabukEl.textContent = 'Sabuk ' + a.sabuk;
                    if (a.sabuk_warna) {
                        sabukEl.style.backgroundColor = a.sabuk_warna + '33';
                        sabukEl.style.color           = a.sabuk_warna;
                        sabukEl.style.borderColor     = a.sabuk_warna + '55';
                        sabukEl.style.border          = '1px solid';
                    }

                    // Status badge
                    const statusEl = document.getElementById('atlet-modal-status');
                    statusEl.textContent = a.status;
                    if (a.status === 'Aktif') {
                        statusEl.className = 'inline-block text-[10px] px-3 py-1 rounded-full font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300';
                    } else {
                        statusEl.className = 'inline-block text-[10px] px-3 py-1 rounded-full font-black uppercase tracking-wider bg-rose-500/20 text-rose-300';
                    }

                    // Info row
                    document.getElementById('atlet-modal-umur').textContent     = a.umur + ' Tahun';
                    document.getElementById('atlet-modal-kategori').textContent = a.kategori_usia;
                    document.getElementById('atlet-modal-jk').textContent       = a.jenis_kelamin;

                    // Stats
                    document.getElementById('stat-total').textContent  = s.total;
                    document.getElementById('stat-juara1').textContent = s.juara1;
                    document.getElementById('stat-juara2').textContent = s.juara2;
                    document.getElementById('stat-juara3').textContent = s.juara3;

                    // Photo
                    const fotoEl = document.getElementById('atlet-modal-foto');
                    if (a.foto) {
                        fotoEl.innerHTML = `<a href="javascript:void(0)" onclick="openAtletPhotoLightbox('${a.foto}')" title="Klik untuk memperbesar"><img src="${a.foto}" class="w-24 h-24 rounded-2xl object-cover border-2 border-brand-500/30 shadow-lg hover:scale-105 transition-transform duration-200 cursor-zoom-in" alt="${a.nama_atlet}"></a>`;
                    } else {
                        fotoEl.innerHTML = '<div class="w-24 h-24 rounded-2xl bg-brand-950 border border-brand-500/30 flex items-center justify-center text-3xl text-brand-500 shadow-lg"><i class="fa-solid fa-user"></i></div>';
                    }

                    // History
                    const histEl = document.getElementById('atlet-modal-history');
                    if (!data.history || data.history.length === 0) {
                        histEl.innerHTML = '<p class="text-xs text-slate-400 text-center py-4">Belum ada riwayat kejuaraan.</p>';
                        return;
                    }
                    const medalMap = {
                        'Juara 1': { bg: 'bg-amber-50',   border: 'border-amber-200',   text: 'text-amber-600',   icon: '🥇' },
                        'Juara 2': { bg: 'bg-slate-50',   border: 'border-slate-200',   text: 'text-slate-500',   icon: '🥈' },
                        'Juara 3': { bg: 'bg-orange-50',  border: 'border-orange-200',  text: 'text-orange-700',  icon: '🥉' },
                    };
                    histEl.innerHTML = data.history.map(h => {
                        const m   = medalMap[h.prestasi] || { bg: 'bg-slate-50', border: 'border-slate-200', text: 'text-slate-500', icon: '🏅' };
                        const tgl = new Date(h.tanggal).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' });
                        return `
                        <div class="flex items-start gap-3 p-3 rounded-xl border ${m.bg} ${m.border}">
                            <span class="text-xl flex-shrink-0 mt-0.5">${m.icon}</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-xs font-bold text-slate-800 leading-tight">${h.nama_pertandingan}</p>
                                    <span class="text-[9px] text-slate-400 font-semibold whitespace-nowrap flex-shrink-0">${tgl}</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 mt-1">
                                    <span class="text-[10px] font-black ${m.text} uppercase tracking-wide">${h.prestasi}</span>
                                    ${h.pesilat_terbaik == 1 ? `<span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-amber-500 text-slate-900 border border-amber-300"><i class="fa-solid fa-crown text-[8px]"></i> Pesilat Terbaik</span>` : ''}
                                    ${h.kontingen ? `<span class="inline-flex text-[9px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-200/50 px-1.5 py-0.5 rounded">${h.kontingen}</span>` : ''}
                                    ${h.kategori ? `<span class="text-[10px] text-slate-500">${h.kategori}</span>` : ''}
                                    ${h.kelas    ? `<span class="text-[10px] text-slate-400">${h.kelas}</span>`    : ''}
                                </div>
                                ${h.catatan ? `<p class="text-[10px] text-slate-400 mt-1 italic">"${h.catatan}"</p>` : ''}
                            </div>
                        </div>`;
                    }).join('');
                })
                .catch(() => {
                    document.getElementById('atlet-modal-nama').textContent = 'Gagal memuat data.';
                });
        }

        function closeAtletModal() {
            const modal   = document.getElementById('atlet-modal');
            const content = document.getElementById('atlet-modal-content');
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.remove('flex');
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }, 300);
        }

        function openAtletPhotoLightbox(src) {
            const lightbox = document.getElementById('atlet-photo-lightbox');
            const img = document.getElementById('atlet-photo-lightbox-img');
            img.src = src;
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
            setTimeout(() => {
                img.classList.remove('scale-95', 'opacity-0');
                img.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeAtletPhotoLightbox() {
            const lightbox = document.getElementById('atlet-photo-lightbox');
            const img = document.getElementById('atlet-photo-lightbox-img');
            img.classList.remove('scale-100', 'opacity-100');
            img.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                lightbox.classList.remove('flex');
                lightbox.classList.add('hidden');
                img.src = '';
            }, 300);
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeAtletModal();
                closeAtletPhotoLightbox();
            }
        });
    </script>

    <script>
        // Lightbox Modal Multi-Image Functions
        let currentLightboxIdx = 0;
        const galleryItems = <?= json_encode(array_map(function($g) {
            return [
                'src' => 'assets/img/' . $g['image'],
                'caption' => $g['caption'] ?: ''
            ];
        }, $limitedGallery ?? [])) ?>;

        function openLightbox(idx) {
            currentLightboxIdx = idx;
            updateLightboxContent();
            const lightbox = document.getElementById('lightbox');
            if (lightbox) {
                lightbox.classList.remove('hidden');
                lightbox.classList.add('flex');
                document.body.style.overflow = 'hidden';
            }
        }
        function updateLightboxContent() {
            const img = document.getElementById('lightbox-img');
            const cap = document.getElementById('lightbox-caption');
            if (img && cap && galleryItems[currentLightboxIdx]) {
                img.src = galleryItems[currentLightboxIdx].src;
                cap.textContent = galleryItems[currentLightboxIdx].caption;
            }
        }
        function nextLightbox() {
            if (galleryItems.length === 0) return;
            currentLightboxIdx = (currentLightboxIdx + 1) % galleryItems.length;
            updateLightboxContent();
        }
        function prevLightbox() {
            if (galleryItems.length === 0) return;
            currentLightboxIdx = (currentLightboxIdx - 1 + galleryItems.length) % galleryItems.length;
            updateLightboxContent();
        }
        function closeLightbox() {
            const lightbox = document.getElementById('lightbox');
            if (lightbox) {
                lightbox.classList.add('hidden');
                lightbox.classList.remove('flex');
                document.body.style.overflow = '';
            }
        }

        // Keyboard navigation for Lightbox
        document.addEventListener('keydown', function(e) {
            const lightbox = document.getElementById('lightbox');
            if (lightbox && !lightbox.classList.contains('hidden')) {
                if (e.key === 'ArrowRight') {
                    nextLightbox();
                } else if (e.key === 'ArrowLeft') {
                    prevLightbox();
                } else if (e.key === 'Escape') {
                    closeLightbox();
                }
            }
        });

        // Hero Carousel Functions
        let currentSlideIdx = 0;
        const slides = document.querySelectorAll('.hero-slide');
        const dots = document.querySelectorAll('.hero-dot');
        let autoPlayInterval;

        function showSlide(index) {
            if (!slides.length) return;
            
            if (index >= slides.length) currentSlideIdx = 0;
            else if (index < 0) currentSlideIdx = slides.length - 1;
            else currentSlideIdx = index;

            slides.forEach((slide, i) => {
                if (i === currentSlideIdx) {
                    slide.classList.remove('opacity-0', 'z-0');
                    slide.classList.add('opacity-100', 'z-10');
                } else {
                    slide.classList.remove('opacity-100', 'z-10');
                    slide.classList.add('opacity-0', 'z-0');
                }
            });

            dots.forEach((dot, i) => {
                if (i === currentSlideIdx) {
                    dot.classList.add('bg-brand-500', 'w-8');
                    dot.classList.remove('bg-white/30');
                } else {
                    dot.classList.remove('bg-brand-500', 'w-8');
                    dot.classList.add('bg-white/30');
                }
            });
        }

        function nextSlide() {
            showSlide(currentSlideIdx + 1);
            resetAutoPlay();
        }

        function prevSlide() {
            showSlide(currentSlideIdx - 1);
            resetAutoPlay();
        }

        function goToSlide(index) {
            showSlide(index);
            resetAutoPlay();
        }

        function startAutoPlay() {
            if (slides.length > 1) {
                autoPlayInterval = setInterval(nextSlide, 5000);
            }
        }

        function resetAutoPlay() {
            clearInterval(autoPlayInterval);
            startAutoPlay();
        }

        document.addEventListener('DOMContentLoaded', () => {
            startAutoPlay();
        });
    </script>

<?php
require_once __DIR__ . '/includes/public_footer.php';
?>