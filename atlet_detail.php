<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

if (!isset($_GET['id'])) {
    setFlashMessage('error', 'ID Atlet tidak ditemukan.');
    header('Location: atlet.php');
    exit;
}

$id = (int)$_GET['id'];

// Fetch Athlete details
$stmt = $db->prepare("SELECT a.*, 
                             GROUP_CONCAT(c.nama_cabang ORDER BY c.nama_cabang SEPARATOR ', ') AS nama_cabang_all,
                             GROUP_CONCAT(c.tipe ORDER BY c.nama_cabang SEPARATOR ', ') AS tipe_cabang_all
                      FROM atlet a 
                      LEFT JOIN atlet_cabang ac ON a.id = ac.id_atlet
                      LEFT JOIN cabang c ON ac.id_cabang = c.id
                      WHERE a.id = ?
                      GROUP BY a.id");
$stmt->execute([$id]);
$atlet = $stmt->fetch();

if (!$atlet) {
    setFlashMessage('error', 'Atlet tidak ditemukan.');
    header('Location: atlet.php');
    exit;
}

// Operasi riwayat dipindah ke atlet_riwayat.php
if (isset($_GET['delete_match']) || isset($_GET['pay_match'])) {
    $qs = $_GET;
    unset($qs['id']);
    header('Location: atlet_riwayat.php?id=' . $id . ($qs ? '&' . http_build_query($qs) : ''));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Location: atlet_riwayat.php?id=' . $id);
    exit;
}

// Birthdate and Age
$age = '-';
if (!empty($atlet['tanggal_lahir']) && $atlet['tanggal_lahir'] !== '0000-00-00') {
    try {
        $birthDate = new DateTime($atlet['tanggal_lahir']);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y . ' Tahun';
    } catch (Exception $e) {}
}

require_once __DIR__ . '/includes/header.php';
?>
<!-- Breadcrumbs & Navigation -->
<div class="mb-6 flex items-center justify-between">
    <a href="atlet.php" class="inline-flex items-center gap-2 text-xs font-semibold text-dark-muted hover:text-brand-500 transition-colors">
        <i class="fa-solid fa-arrow-left-long"></i>
        <span>Kembali ke Database Atlet</span>
    </a>
    <a href="cetak_atlet.php?id=<?= $id ?>" target="_blank" class="inline-flex items-center gap-1.5 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white text-xs font-bold px-3.5 py-2 rounded-xl transition-all shadow-lg shadow-emerald-500/5 active:scale-[0.98]">
        <i class="fa-solid fa-print"></i>
        <span>Cetak Profil Atlet</span>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 max-w-4xl">
    <div class="space-y-6">
        <!-- Profile Card -->
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl relative overflow-hidden flex flex-col items-center text-center">
            <!-- Background Accent -->
            <div class="absolute inset-x-0 top-0 h-24 bg-gradient-to-r from-brand-600 to-brand-500 opacity-20"></div>
            
            <!-- Photo -->
            <div class="relative z-10 mt-6 mb-4">
                <?php if (!empty($atlet['foto']) && file_exists(__DIR__ . '/assets/img/' . $atlet['foto'])): ?>
                    <img src="assets/img/<?= $atlet['foto'] ?>" alt="<?= htmlspecialchars($atlet['nama_atlet']) ?>" class="w-24 h-24 rounded-2xl object-cover border-2 border-brand-500 bg-dark-base shadow-lg">
                <?php else: ?>
                    <div class="w-24 h-24 rounded-2xl bg-brand-500/10 border-2 border-brand-500/20 flex items-center justify-center text-brand-500 shadow-lg">
                        <i class="fa-solid fa-yin-yang text-4xl"></i>
                    </div>
                <?php endif; ?>
                
                <span class="absolute -bottom-1 -right-1 w-7 h-7 rounded-full border border-dark-card flex items-center justify-center text-xs text-white <?= $atlet['jenis_kelamin'] === 'Laki-laki' ? 'bg-sky-500' : 'bg-pink-500' ?>">
                    <i class="fa-solid <?= $atlet['jenis_kelamin'] === 'Laki-laki' ? 'fa-mars' : 'fa-venus' ?>"></i>
                </span>
            </div>

            <h3 class="text-lg font-extrabold text-white mb-1"><?= htmlspecialchars($atlet['nama_atlet']) ?></h3>
            
            <div class="mb-4 flex flex-wrap gap-1 justify-center">
                <?php 
                $cabangNames = explode(', ', $atlet['nama_cabang_all'] ?? '');
                foreach ($cabangNames as $cname):
                    if (empty($cname)) continue;
                ?>
                <span class="inline-flex text-xs font-bold px-3 py-1 rounded-full bg-brand-500/10 text-brand-500 border border-brand-500/20">
                    <?= htmlspecialchars($cname) ?>
                </span>
                <?php endforeach; ?>
            </div>

            <!-- Profile Details List -->
            <div class="w-full text-left space-y-3.5 border-t border-dark-border/60 pt-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-dark-muted font-medium">Tempat Lahir</span>
                    <span class="text-white font-semibold"><?= htmlspecialchars($atlet['tempat_lahir'] ?? '-') ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-dark-muted font-medium">Tanggal Lahir</span>
                    <span class="text-white font-semibold"><?= (!empty($atlet['tanggal_lahir']) && $atlet['tanggal_lahir'] !== '0000-00-00') ? formatTanggalIndo($atlet['tanggal_lahir']) : '-' ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-dark-muted font-medium">Umur</span>
                    <span class="text-white font-semibold"><?= $age ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-dark-muted font-medium">Status</span>
                    <span class="font-bold <?= $atlet['status'] === 'Aktif' ? 'text-emerald-400' : 'text-rose-400' ?>"><?= $atlet['status'] ?></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-dark-muted font-medium">Tingkat Sabuk</span>
                    <?php 
                    $stmtSabukColor = $db->prepare("SELECT warna_hex FROM tingkatan_sabuk WHERE nama_sabuk = ?");
                    $stmtSabukColor->execute([$atlet['sabuk']]);
                    $warnaHex = $stmtSabukColor->fetchColumn();
                    if (!$warnaHex) {
                        $warnaHex = '#cbd5e1'; // default slate color
                    }
                    ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold" style="background-color: <?= $warnaHex ?>1a !important; color: <?= $warnaHex ?> !important; border: 1px solid <?= $warnaHex ?>33 !important;">
                        Sabuk <?= htmlspecialchars($atlet['sabuk']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Kontak Orang Tua / Wali -->
        <?php if (!empty($atlet['no_hp_ortu'])): 
            $phones = array_filter(array_map('trim', explode(',', $atlet['no_hp_ortu'])));
        ?>
        <div class="bg-dark-card border border-dark-border rounded-2xl p-6 shadow-xl">
            <h3 class="text-sm font-bold text-white mb-4 flex items-center gap-2 border-b border-dark-border pb-3">
                <i class="fa-solid fa-phone text-brand-500"></i>
                <span>Kontak Orang Tua / Wali</span>
            </h3>
            <div class="space-y-2.5">
                <?php foreach ($phones as $phone): 
                    $waNumber = preg_replace('/[^0-9]/', '', $phone);
                    if (substr($waNumber, 0, 1) === '0') {
                        $waNumber = '62' . substr($waNumber, 1);
                    }
                ?>
                <div class="flex items-center justify-between p-3 rounded-xl border border-dark-border/70 bg-dark-base/40">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-mobile-screen"></i>
                        </div>
                        <span class="text-sm text-white font-semibold"><?= htmlspecialchars($phone) ?></span>
                    </div>
                    <a href="https://wa.me/<?= $waNumber ?>" target="_blank" class="w-8 h-8 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-all" title="Chat WhatsApp">
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="bg-dark-card border border-dark-border rounded-2xl p-5 shadow-xl space-y-3">
            <h3 class="text-sm font-bold text-dark-text border-b border-dark-border pb-2">Menu Terkait</h3>
            <a href="atlet_berkas.php?id=<?= $id ?>" class="flex items-center gap-3 p-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-700 hover:bg-indigo-500/20 transition-all text-sm font-bold">
                <i class="fa-solid fa-folder-open"></i> Kelola Berkas Atlet
            </a>
            <a href="atlet_riwayat.php?id=<?= $id ?>" class="flex items-center gap-3 p-3 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-700 hover:bg-amber-500/20 transition-all text-sm font-bold">
                <i class="fa-solid fa-medal"></i> Riwayat Kejuaraan
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
