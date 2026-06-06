<?php
require_once __DIR__ . '/includes/auth.php';
if ($currentRole !== 'atlet') {
    setFlashMessage('error', 'Akses ditolak: Halaman ini hanya untuk orang tua / atlet.');
    header('Location: dashboard.php');
    exit;
}

$db = getDB();
$atletId = (int)$_SESSION['atlet_id'];

// Fetch athlete name for pre-filled WA text
$stmtName = $db->prepare("SELECT nama_atlet FROM atlet WHERE id = ?");
$stmtName->execute([$atletId]);
$athleteName = $stmtName->fetchColumn() ?? 'anak saya';

// Fetch coaches with priority given to those in the athlete's branch
$stmtCoach = $db->prepare("
    SELECT DISTINCT p.id, p.nama_pelatih, p.spesialisasi, p.no_telepon, p.foto, p.bio,
           (SELECT GROUP_CONCAT(DISTINCT c.nama_cabang SEPARATOR ', ') 
            FROM absen_pelatih ap 
            JOIN cabang c ON ap.id_cabang = c.id 
            WHERE ap.id_pelatih = p.id) as nama_cabang,
           (SELECT COUNT(*) 
            FROM absen_pelatih ap3
            JOIN atlet_cabang ac3 ON ac3.id_cabang = ap3.id_cabang
            WHERE ap3.id_pelatih = p.id AND ac3.id_atlet = ?) as is_my_coach
    FROM pelatih p
    WHERE p.status = 'Aktif'
    ORDER BY is_my_coach DESC, p.nama_pelatih ASC
");
$stmtCoach->execute([$atletId]);
$coaches = $stmtCoach->fetchAll();

function cleanPhoneForWa($num) {
    $num = preg_replace('/[^0-9]/', '', $num);
    if (str_starts_with($num, '0')) {
        $num = '62' . substr($num, 1);
    }
    return $num;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-white tracking-tight">Hubungi Pelatih SSJ</h2>
    <p class="text-sm text-dark-muted">Kirim pesan langsung ke tim pelatih yang membimbing anak Anda di cabang latihan.</p>
</div>

<?php if (empty($coaches)): ?>
    <div class="bg-dark-card border border-dark-border rounded-2xl p-8 text-center text-dark-muted max-w-lg mx-auto">
        <i class="fa-solid fa-user-tie text-4xl text-slate-500 mb-3 block"></i>
        <p>Belum ada daftar pelatih aktif yang tersedia saat ini.</p>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($coaches as $c): 
            $waNum = cleanPhoneForWa($c['no_telepon']);
            $message = rawurlencode("Halo Pelatih " . $c['nama_pelatih'] . ", saya orang tua dari " . $athleteName . ". Ingin berkonsultasi mengenai perkembangan latihan anak saya di SSJ.");
            $waUrl = "https://wa.me/" . $waNum . "?text=" . $message;
            $hasPhoto = (!empty($c['foto']) && file_exists(__DIR__ . '/assets/img/' . $c['foto']));
        ?>
            <div class="bg-dark-card border border-dark-border rounded-3xl p-6 shadow-xl flex flex-col justify-between hover:border-brand-500/35 transition-all group">
                <div class="space-y-4">
                    <div class="flex items-center gap-4">
                        <?php if ($hasPhoto): ?>
                            <img src="assets/img/<?= htmlspecialchars($c['foto']) ?>" alt="" class="w-14 h-14 rounded-2xl object-cover border border-dark-border group-hover:scale-105 transition-transform">
                        <?php else: ?>
                            <div class="w-14 h-14 rounded-2xl bg-brand-500/10 border border-brand-500/20 text-brand-500 flex items-center justify-center font-bold text-xl uppercase">
                                <?= strtoupper(substr($c['nama_pelatih'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <h3 class="text-sm font-bold text-white"><?= htmlspecialchars($c['nama_pelatih']) ?></h3>
                            <p class="text-[10px] text-brand-400 font-semibold tracking-wider uppercase mt-0.5"><?= htmlspecialchars($c['spesialisasi'] ?: 'Coach') ?></p>
                        </div>
                    </div>

                    <div class="text-xs space-y-2 border-t border-dark-border/40 pt-4">
                        <div>
                            <span class="text-[10px] text-dark-muted font-bold block uppercase tracking-wider">Cabang Latihan</span>
                            <span class="text-white"><?= htmlspecialchars($c['nama_cabang'] ?: 'Klub SSJ (Utama)') ?></span>
                        </div>
                        <?php if (!empty($c['bio'])): ?>
                            <div>
                                <span class="text-[10px] text-dark-muted font-bold block uppercase tracking-wider">Tentang Pelatih</span>
                                <p class="text-slate-300 line-clamp-3 leading-relaxed mt-0.5"><?= htmlspecialchars($c['bio']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-6">
                    <a href="<?= $waUrl ?>" target="_blank" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold text-xs py-3 rounded-xl transition-all shadow-md flex items-center justify-center gap-2">
                        <i class="fa-brands fa-whatsapp text-lg"></i> Hubungi via WhatsApp
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
