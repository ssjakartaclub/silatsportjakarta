<?php
require_once __DIR__ . '/config/database.php';
$db = getDB();

// Fetch settings
$settingsList = $db->query("SELECT setting_key, setting_value FROM ssj_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$siteTitle = $settingsList['site_title'] ?? 'Silat Sport Jakarta';
$siteDesc = $settingsList['site_description'] ?? 'Silat Sport Jakarta';

// Fetch all active branches for filter dropdown
$cabangList = $db->query("SELECT id, nama_cabang FROM cabang ORDER BY nama_cabang ASC")->fetchAll();

// Handle filter inputs
$search = trim($_GET['q'] ?? '');
$filterCabang = trim($_GET['cabang'] ?? '');
$filterPrestasi = trim($_GET['prestasi'] ?? '');
$filterTerbaik = trim($_GET['terbaik'] ?? '');

// Build Query
$sql = "SELECT p.*, COALESCE(a.nama_atlet, p.nama_atlet) AS nama_atlet, a.foto, a.id AS id_atlet,
        COALESCE(
            (SELECT GROUP_CONCAT(c.nama_cabang SEPARATOR ', ') 
             FROM atlet_cabang ac 
             JOIN cabang c ON ac.id_cabang = c.id 
             WHERE ac.id_atlet = a.id),
            p.kontingen
        ) as nama_cabang
        FROM pertandingan p 
        LEFT JOIN atlet a ON p.id_atlet = a.id 
        WHERE p.prestasi IN ('Juara 1', 'Juara 2', 'Juara 3')
          AND (a.id IS NULL OR EXISTS (SELECT 1 FROM atlet_cabang ac JOIN cabang c ON ac.id_cabang = c.id WHERE ac.id_atlet = a.id))";
$params = [];

if (!empty($search)) {
    $sql .= " AND (COALESCE(a.nama_atlet, p.nama_atlet) LIKE ? OR p.nama_pertandingan LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filterCabang)) {
    $sql .= " AND (
        EXISTS (SELECT 1 FROM atlet_cabang ac2 WHERE ac2.id_atlet = a.id AND ac2.id_cabang = ?)
        OR (a.id IS NULL AND EXISTS (SELECT 1 FROM cabang c2 WHERE c2.nama_cabang = p.kontingen AND c2.id = ?))
    )";
    $params[] = $filterCabang;
    $params[] = $filterCabang;
}

if (!empty($filterPrestasi)) {
    $sql .= " AND p.prestasi = ?";
    $params[] = $filterPrestasi;
}

if ($filterTerbaik === '1') {
    $sql .= " AND p.pesilat_terbaik = 1";
}

$sql .= " ORDER BY p.tanggal DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$achievements = $stmt->fetchAll();

$pageTitle = "Semua Prestasi Turnamen";
require_once __DIR__ . '/includes/public_header.php';
?>

    <!-- Main Content -->
    <main class="flex-grow bg-slate-50/50">
        <!-- Banner Title Section -->
        <section class="gradient-bg py-16 border-b border-slate-100 relative overflow-hidden">
            <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full bg-brand-500/5 blur-3xl"></div>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center space-y-4">
                <a href="index.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-600 hover:text-brand-700 transition-colors">
                    <i class="fa-solid fa-arrow-left"></i>
                    Kembali ke Beranda
                </a>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-900 tracking-tight">Prestasi Kejuaraan Atlet</h1>
                <div class="w-16 h-1 bg-brand-500 mx-auto rounded-full"></div>
                <p class="text-sm text-slate-500 max-w-lg mx-auto">Galeri kejuaraan dan pencapaian atlet-atlet Silat Sport Jakarta di berbagai turnamen regional dan nasional.</p>
            </div>
        </section>

        <!-- Filter & Achievements Grid Section -->
        <section class="py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
                
                <!-- Advanced Search & Filter Card -->
                <div class="bg-white border border-slate-200/80 rounded-3xl p-6 shadow-sm">
                    <form action="prestasi.php" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <!-- Search Query -->
                        <div class="lg:col-span-2">
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Cari Atlet / Turnamen</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </span>
                                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Masukkan nama atlet atau kejuaraan..." class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-3 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition-all placeholder:text-slate-400">
                            </div>
                        </div>

                        <!-- Cabang Latihan -->
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Cabang Latihan</label>
                            <select name="cabang" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-3 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white transition-all font-semibold">
                                <option value="">Semua Cabang</option>
                                <?php foreach ($cabangList as $cab): ?>
                                    <option value="<?= (int)$cab['id'] ?>" <?= $filterCabang == $cab['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cab['nama_cabang']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Peringkat Juara -->
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Prestasi</label>
                            <select name="prestasi" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-3 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white transition-all font-semibold">
                                <option value="">Semua Juara</option>
                                <option value="Juara 1" <?= $filterPrestasi === 'Juara 1' ? 'selected' : '' ?>>Juara 1 (Emas)</option>
                                <option value="Juara 2" <?= $filterPrestasi === 'Juara 2' ? 'selected' : '' ?>>Juara 2 (Perak)</option>
                                <option value="Juara 3" <?= $filterPrestasi === 'Juara 3' ? 'selected' : '' ?>>Juara 3 (Perunggu)</option>
                            </select>
                        </div>

                        <!-- Submit Buttons & Checkbox -->
                        <div class="flex flex-col justify-end">
                            <div class="flex items-center gap-2 mb-2">
                                <input type="checkbox" name="terbaik" id="filter_terbaik" value="1" <?= $filterTerbaik === '1' ? 'selected' : '' ?> class="w-4 h-4 rounded border-slate-300 text-brand-500 focus:ring-brand-500 cursor-pointer">
                                <label for="filter_terbaik" class="text-xs font-bold text-slate-600 cursor-pointer flex items-center gap-1 select-none">
                                    <i class="fa-solid fa-crown text-amber-500 text-[10px]"></i> Pesilat Terbaik
                                </label>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="flex-1 bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs py-3 rounded-xl transition-all shadow-sm active:scale-[0.98]">
                                    Cari
                                </button>
                                <?php if (!empty($search) || !empty($filterCabang) || !empty($filterPrestasi) || !empty($filterTerbaik)): ?>
                                    <a href="prestasi.php" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs px-4 py-3 rounded-xl transition-all flex items-center justify-center" title="Reset Filter">
                                        <i class="fa-solid fa-rotate-left"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Achievements Grid -->
                <?php if (empty($achievements)): ?>
                    <div class="text-center py-20 bg-white border border-slate-200/80 rounded-3xl">
                        <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-slate-400 text-2xl mb-4">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900">Tidak ada prestasi yang cocok</h3>
                        <p class="text-xs text-slate-500 mt-1">Coba sesuaikan kata kunci pencarian atau filter Anda.</p>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        <?php foreach ($achievements as $ach): 
                            $medalColor = 'text-slate-400 bg-slate-50 border-slate-200/50';
                            if ($ach['prestasi'] === 'Juara 1') $medalColor = 'text-amber-500 bg-amber-50 border-amber-100';
                            elseif ($ach['prestasi'] === 'Juara 2') $medalColor = 'text-slate-400 bg-slate-100 border-slate-200';
                            elseif ($ach['prestasi'] === 'Juara 3') $medalColor = 'text-amber-800 bg-amber-50 border-amber-200/50';
                        ?>
                            <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm space-y-3 flex flex-col justify-between hover:shadow-md transition-all <?= $ach['id_atlet'] ? 'hover:border-brand-500/30 cursor-pointer group' : '' ?>" <?= $ach['id_atlet'] ? 'onclick="openAtletModal(' . (int)$ach['id_atlet'] . ')" title="Lihat profil ' . htmlspecialchars($ach['nama_atlet']) . '"' : '' ?>>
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
                                <?php if ($ach['id_atlet']): ?>
                                <div class="flex items-center justify-end pt-1">
                                    <span class="text-[9px] font-bold text-brand-500 uppercase tracking-wide opacity-0 group-hover:opacity-100 transition-opacity flex items-center gap-1"><i class="fa-solid fa-user-circle"></i> Lihat Profil</span>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </section>

        <!-- Athlete Profile Modal -->
        <div id="atlet-modal" class="fixed inset-0 z-[90] hidden items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm" onclick="if(event.target === this) closeAtletModal();">
            <div id="atlet-modal-content" class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 transform scale-95 opacity-0 transition-all duration-300 flex flex-col max-h-[90vh] overflow-hidden">
                <!-- Header Skeleton / Loaded -->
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
                    <!-- Stats Row -->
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
                <!-- Info Row -->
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
                <!-- History List -->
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

        <!-- Athlete Photo Zoom Lightbox -->
        <div id="atlet-photo-lightbox" class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm" onclick="closeAtletPhotoLightbox();">
            <button onclick="closeAtletPhotoLightbox()" class="absolute top-4 right-4 text-white/70 hover:text-white transition-colors w-9 h-9 flex items-center justify-center rounded-full hover:bg-white/10 z-10">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
            <img id="atlet-photo-lightbox-img" src="" class="max-w-full max-h-[90vh] rounded-2xl object-contain shadow-2xl border border-white/10 transform scale-95 opacity-0 transition-all duration-300" alt="Foto Lengkap Atlet">
        </div>
    </main>

    <!-- Athlete Profile Modal Script -->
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

<?php
require_once __DIR__ . '/includes/public_footer.php';
?>
