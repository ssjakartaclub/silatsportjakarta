<?php
require_once __DIR__ . '/includes/auth.php';
if ($currentRole !== 'atlet') {
    setFlashMessage('error', 'Akses ditolak: Halaman ini hanya untuk orang tua / atlet.');
    header('Location: dashboard.php');
    exit;
}

$db = getDB();
$atletId = (int)$_SESSION['atlet_id'];

// Fetch athlete details (including branch type)
$stmtA = $db->prepare("SELECT a.*, c.nama_cabang, c.tipe AS tipe_cabang FROM atlet a JOIN cabang c ON a.id_cabang = c.id WHERE a.id = ?");
$stmtA->execute([$atletId]);
$student = $stmtA->fetch();

// Fetch published reports with their branch type and name
$stmtRaport = $db->prepare("
    SELECT r.*, c.tipe AS tipe_cabang, c.nama_cabang
    FROM raport_atlet r
    JOIN cabang c ON r.id_cabang = c.id
    WHERE r.id_atlet = ? AND r.status = 'Diterbitkan'
    ORDER BY r.periode_dari DESC
");
$stmtRaport->execute([$atletId]);
$studentRaports = $stmtRaport->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Title -->
<div class="mb-8 border-b border-dark-border/60 pb-5">
    <h2 class="text-2xl font-extrabold text-dark-text tracking-tight">Raport Perkembangan Atlet</h2>
    <p class="text-sm text-dark-muted">Pantau hasil penilaian kualitatif, catatan perkembangan, serta cetak laporan resmi untuk sekolah atau kebutuhan wali.</p>
</div>

<div class="space-y-6">
    <?php if (empty($studentRaports)): ?>
        <div class="bg-dark-card border border-dark-border rounded-3xl p-12 text-center">
            <i class="fa-solid fa-file-circle-xmark text-5xl text-slate-500/30 mb-4 block"></i>
            <h3 class="text-dark-text font-bold text-base">Belum Ada Raport Perkembangan</h3>
            <p class="text-xs text-dark-muted mt-1 max-w-sm mx-auto">Laporan perkembangan berkala akan diterbitkan oleh pelatih Anda setiap periode semester berakhir.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-6">
            <?php foreach ($studentRaports as $rap): 
                $isSekolah = ($rap['tipe_cabang'] === 'Sekolah');
                $nilaiRata = round(($rap['nilai_kehadiran'] + $rap['nilai_teknik'] + $rap['nilai_fisik'] + $rap['nilai_mental'] + $rap['nilai_disiplin']) / 5);
                $predikat  = 'Perlu Peningkatan';
                $predColor = 'text-rose-400 bg-rose-500/10 border-rose-500/20';
                if ($nilaiRata >= 85) { $predikat = 'Sangat Baik'; $predColor = 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20'; }
                elseif ($nilaiRata >= 70) { $predikat = 'Baik'; $predColor = 'text-brand-400 bg-brand-500/10 border-brand-500/20'; }
                elseif ($nilaiRata >= 55) { $predikat = 'Cukup'; $predColor = 'text-amber-400 bg-amber-500/10 border-amber-500/20'; }
            ?>
                <div class="bg-dark-card border border-dark-border rounded-3xl p-6 md:p-8 shadow-xl space-y-6">
                    <!-- Top Summary Bar -->
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-dark-border/40 pb-5">
                        <div class="space-y-1">
                            <span class="text-[10px] font-black text-brand-400 uppercase tracking-widest">Periode Laporan - <?= htmlspecialchars($rap['nama_cabang'] ?? '') ?></span>
                            <h3 class="text-lg font-black text-dark-text"><?= htmlspecialchars($rap['periode_label']) ?></h3>
                            <p class="text-xs text-dark-muted">Tanggal penilaian: <?= date('d M Y', strtotime($rap['periode_dari'])) ?> s/d <?= date('d M Y', strtotime($rap['periode_sampai'])) ?></p>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right hidden sm:block">
                                <span class="text-[9px] font-bold text-dark-muted uppercase tracking-wider block">Predikat Kinerja</span>
                                <span class="text-dark-text font-extrabold text-sm"><?= $nilaiRata ?> / 100</span>
                            </div>
                            <span class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase border <?= $predColor ?>"><?= $predikat ?></span>
                        </div>
                    </div>

                    <!-- Layout: Aspek Grafik & Nilai Huruf Sekolah -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                        <!-- Left Side: Detail Aspek -->
                        <div class="lg:col-span-7 space-y-4">
                            <?php if (!$isSekolah): ?>
                            <h4 class="text-xs font-extrabold text-indigo-400 uppercase tracking-widest">Aspek Penilaian Klub (0-100)</h4>
                            <div class="space-y-3 bg-dark-base/30 p-5 rounded-2xl border border-dark-border/40">
                                <?php
                                $aspek = [
                                    ['Kehadiran Latihan', $rap['nilai_kehadiran'], 'fa-calendar-check', 'text-teal-400'],
                                    ['Kemampuan Teknik', $rap['nilai_teknik'], 'fa-yin-yang', 'text-brand-400'],
                                    ['Fisik & Stamina',  $rap['nilai_fisik'], 'fa-dumbbell', 'text-amber-400'],
                                    ['Karakter/Mental',  $rap['nilai_mental'], 'fa-heart', 'text-rose-400'],
                                    ['Kedisiplinan',     $rap['nilai_disiplin'], 'fa-clock', 'text-indigo-400'],
                                ];
                                foreach ($aspek as [$label, $val, $icon, $colorClass]):
                                    $barColor = $val >= 85 ? 'bg-emerald-500' : ($val >= 70 ? 'bg-brand-500' : ($val >= 55 ? 'bg-amber-500' : 'bg-rose-500'));
                                ?>
                                    <div class="space-y-1.5">
                                        <div class="flex justify-between text-xs font-bold">
                                            <span class="flex items-center gap-2 text-dark-text">
                                                <i class="fa-solid <?= $icon ?> <?= $colorClass ?> w-4"></i>
                                                <?= $label ?>
                                            </span>
                                            <span class="text-dark-text"><?= $val ?>/100</span>
                                        </div>
                                        <div class="h-2 rounded-full bg-dark-border overflow-hidden">
                                            <div class="h-full <?= $barColor ?> rounded-full transition-all duration-500" style="width: <?= $val ?>%"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Right Side: Predikat Laporan Sekolah -->
                        <div class="<?= $isSekolah ? 'lg:col-span-12' : 'lg:col-span-5' ?> space-y-4">
                            <h4 class="text-xs font-extrabold text-emerald-400 uppercase tracking-widest"><?= $isSekolah ? 'Penilaian Ekskul Sekolah' : 'Penilaian Raport Sekolah' ?></h4>
                            <div class="bg-dark-base/30 p-5 rounded-2xl border border-dark-border/40 space-y-3.5">
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="bg-dark-card border border-dark-border p-3.5 rounded-xl text-center">
                                        <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Kemampuan</span>
                                        <span class="text-2xl font-black text-dark-text block mt-1"><?= htmlspecialchars($rap['nilai_kemampuan'] ?: '-') ?></span>
                                    </div>
                                    <div class="bg-dark-card border border-dark-border p-3.5 rounded-xl text-center">
                                        <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Sikap</span>
                                        <span class="text-2xl font-black text-dark-text block mt-1"><?= htmlspecialchars($rap['nilai_sikap'] ?: '-') ?></span>
                                    </div>
                                    <div class="bg-dark-card border border-dark-border p-3.5 rounded-xl text-center">
                                        <span class="text-[9px] text-dark-muted font-bold block uppercase tracking-wider">Keaktifan</span>
                                        <span class="text-2xl font-black text-dark-text block mt-1"><?= htmlspecialchars($rap['nilai_keaktifan'] ?: '-') ?></span>
                                    </div>
                                    <div class="bg-emerald-500/5 border border-emerald-500/20 p-3.5 rounded-xl text-center">
                                        <span class="text-[9px] text-emerald-400 font-bold block uppercase tracking-wider">Nilai Akhir</span>
                                        <span class="text-2xl font-black text-emerald-400 block mt-1"><?= htmlspecialchars($rap['nilai_keseluruhan'] ?: '-') ?></span>
                                    </div>
                                </div>
                                <div class="border-t border-dark-border/40 pt-3 flex items-center justify-between text-xs">
                                    <span class="text-dark-muted">Sabuk Akhir Periode:</span>
                                    <span class="text-indigo-400 font-extrabold uppercase">🥋 <?= htmlspecialchars($rap['tingkat_sabuk_akhir'] ?: $rap['tingkat_sabuk_awal'] ?: 'Sabuk Lama') ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Coach Notes -->
                    <?php if (!empty($rap['deskripsi']) || !empty($rap['catatan_pelatih'])): ?>
                        <div class="bg-dark-base/20 border border-dark-border/40 p-5 rounded-2xl">
                            <span class="text-[9px] text-brand-400 font-black uppercase tracking-widest block mb-2">Deskripsi & Catatan Pelatih</span>
                            <p class="text-xs text-slate-300 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($rap['deskripsi'] ?: $rap['catatan_pelatih']) ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <?php if ($isSekolah): ?>
                            <div class="text-xs text-dark-muted italic flex items-center gap-2">
                                <i class="fa-solid fa-info-circle text-brand-400"></i>
                                Laporan sekolah dikelola oleh pihak sekolah. Hubungi pelatih untuk salinan fisik.
                            </div>
                        <?php else: ?>
                            <a href="cetak_raport.php?id=<?= $rap['id'] ?>" target="_blank" class="bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs px-5 py-3.5 rounded-xl transition-all flex items-center gap-2 shadow-lg shadow-indigo-600/10">
                                <i class="fa-solid fa-print text-sm"></i>
                                <span>Cetak Raport Klub</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
